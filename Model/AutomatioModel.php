<?php

namespace Kanboard\Plugin\Automatio\Model;

use Kanboard\Core\Base;

/**
 * The runs of a task: started, collected, written as a comment
 *
 * A run that is still going is one row of the task's metadata. Whoever removes
 * that row writes the comment, so an answer is never written twice.
 *
 * @package Kanboard\Plugin\Automatio\Model
 */
class AutomatioModel extends Base
{
    const PREFIX = 'automatio_run_';
    const LAST_RUN = 'automatio_last_run';
    const METADATA_TABLE = 'task_has_metadata';

    /** A run nobody could read for this long is given up */
    const GIVE_UP_AFTER = 172800;

    /** MySQL keeps at most 65,535 bytes in a comment */
    const MAX_ANSWER_BYTES = 60000;

    /** MySQL keeps at most 255 characters in a metadata value */
    const MAX_TITLE_LENGTH = 80;

    /**
     * @throws AutomatioException
     */
    public function start(array $task, int $userId, string $goal, string $idempotencyKey, bool $continueLastRun = false): string
    {
        $lastRun = $continueLastRun ? $this->getLastRun($task['id']) : '';
        $runId = $this->automatioClient->start($goal, $idempotencyKey, $lastRun);

        $this->taskMetadataModel->save($task['id'], [
            self::PREFIX.$runId => json_encode(['user' => $userId, 'started' => time(), 'title' => $this->getTitle($goal)]),
        ]);

        return $runId;
    }

    public function getLastRun(int $taskId): string
    {
        return $this->taskMetadataModel->get($taskId, self::LAST_RUN);
    }

    /**
     * Runs of one task that have no comment yet: id => details
     */
    public function getRunning(int $taskId): array
    {
        $runs = [];

        foreach ($this->taskMetadataModel->getAll($taskId) as $name => $value) {
            if (str_starts_with($name, self::PREFIX)) {
                $runs[substr($name, strlen(self::PREFIX))] = (array) json_decode($value, true);
            }
        }

        return $runs;
    }

    /**
     * Look at the runs of one task and write a comment for each one that has ended
     *
     * @return int Number of comments written
     */
    public function collect(int $taskId): int
    {
        $written = 0;

        foreach ($this->getRunning($taskId) as $runId => $run) {
            $comment = $this->getComment($runId, $run);

            if ($comment === '' || ! $this->claim($taskId, $runId)) {
                continue;
            }

            $id = $this->commentModel->create([
                'task_id' => $taskId,
                'user_id' => $run['user'] ?? 0,
                'comment' => $comment,
            ]);

            if ($id === false) {
                $this->taskMetadataModel->save($taskId, [self::PREFIX.$runId => json_encode($run)]);
                continue;
            }

            $this->taskMetadataModel->save($taskId, [self::LAST_RUN => $runId]);
            $written++;
        }

        return $written;
    }

    /**
     * Look at the runs of all tasks
     */
    public function collectAll(): int
    {
        $taskIds = $this->db->table(self::METADATA_TABLE)
            ->ilike('name', self::PREFIX.'%')
            ->findAllByColumn('task_id');

        return array_sum(array_map([$this, 'collect'], array_unique($taskIds)));
    }

    private function claim(int $taskId, string $runId): bool
    {
        return $this->db->table(self::METADATA_TABLE)
            ->eq('task_id', $taskId)
            ->eq('name', self::PREFIX.$runId)
            ->remove();
    }

    /**
     * The comment for a run, empty while there is nothing to write
     */
    private function getComment(string $runId, array $run): string
    {
        try {
            $answer = $this->automatioClient->get($runId);
        } catch (AutomatioException $e) {
            $tooOld = time() - ($run['started'] ?? 0) > self::GIVE_UP_AFTER;
            return $e->isFinal() || $tooOld ? $this->format($run, e('The answer could not be read.').' '.$e->getMessage()) : '';
        }

        $result = trim((string) ($answer['result'] ?? ''));
        $credits = (int) round((float) ($answer['creditsSpent'] ?? 0));

        switch ($answer['status'] ?? '') {
            case 'completed':
                $text = $result !== '' ? $result : $this->getMissingResult($answer);
                break;
            case 'awaiting_input':
                $text = trim($result."\n\n".e('The agent needs an answer from you before it can go on. Open Automatio to give it: %s', AutomatioClient::BASE_URL));
                break;
            case 'failed':
                $text = trim(e('The run failed.')."\n\n".$result);
                break;
            case 'cancelled':
                $text = trim(e('The run was stopped.')."\n\n".$result);
                break;
            default:
                return '';
        }

        return $this->format($run, $text, $credits);
    }

    private function getMissingResult(array $answer): string
    {
        return empty($answer['resultWithheld'])
            ? e('The run ended without a written answer.')
            : e('The answer uses private account data, so it is only shown in Automatio: %s', AutomatioClient::BASE_URL);
    }

    private function format(array $run, string $text, int $credits = 0): string
    {
        if (strlen($text) > self::MAX_ANSWER_BYTES) {
            $text = mb_strcut($text, 0, self::MAX_ANSWER_BYTES)."\n\n".e('The answer was longer than a comment can be. The rest is in Automatio.');
        }

        $footer = $credits > 0 ? "\n\n*".e('Written by Automatio, %d credits', $credits).'*' : "\n\n*".e('Written by Automatio').'*';

        return '**'.e('Asked: %s', $run['title'] ?? '')."**\n\n".$text.$footer;
    }

    private function getTitle(string $goal): string
    {
        $line = trim(preg_replace('/[\s*_`\[\]]+/u', ' ', strtok($goal, "\r\n")));

        return mb_strlen($line) > self::MAX_TITLE_LENGTH ? mb_substr($line, 0, self::MAX_TITLE_LENGTH - 1).'…' : $line;
    }
}
