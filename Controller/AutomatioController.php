<?php

namespace Kanboard\Plugin\Automatio\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Plugin\Automatio\Model\AutomatioException;

/**
 * Ask the agent about a task, and collect its answer while the task is open
 *
 * @package Kanboard\Plugin\Automatio\Controller
 */
class AutomatioController extends BaseController
{
    const MAX_GOAL_LENGTH = 20000;

    public function create(array $values = [], array $errors = [])
    {
        $task = $this->getTask();

        if (empty($values)) {
            $values = [
                'goal' => trim($task['title']."\n\n".$task['description']),
                'idempotency_key' => 'kanboard-'.bin2hex(random_bytes(16)),
            ];
        }

        $this->response->html($this->template->render('Automatio:task/create', [
            'task' => $task,
            'values' => $values,
            'errors' => $errors,
            'has_key' => $this->configModel->get('automatio_api_key') !== '',
            'last_run' => $this->automatioModel->getLastRun($task['id']),
        ]));
    }

    public function save()
    {
        $task = $this->getTask();
        $values = $this->request->getValues();
        $goal = trim($values['goal'] ?? '');

        if ($goal === '') {
            return $this->create($values, ['goal' => [t('Write what the agent should do.')]]);
        }

        if (mb_strlen($goal) > self::MAX_GOAL_LENGTH) {
            return $this->create($values, ['goal' => [t('The maximum length is %d characters', self::MAX_GOAL_LENGTH)]]);
        }

        if (! preg_match('/^kanboard-[0-9a-f]{32}$/', $values['idempotency_key'] ?? '')) {
            return $this->create();
        }

        try {
            $this->automatioModel->start($task, $this->userSession->getId(), $goal, $values['idempotency_key'], ! empty($values['continue']));
        } catch (AutomatioException $e) {
            return $this->create($values, ['goal' => [$e->getMessage()]]);
        }

        $this->flash->success(t('Automatio is working on it. The answer comes as a comment.'));
        $this->response->redirect($this->helper->url->to('TaskViewController', 'show', ['task_id' => $task['id']]), true);
    }

    /**
     * Asked by the task page every few seconds while a run is going
     */
    public function collect()
    {
        $this->checkReusableGETCSRFParam();
        $task = $this->getTask();
        $written = $this->automatioModel->collect($task['id']);

        $this->response->json([
            'written' => $written,
            'running' => count($this->automatioModel->getRunning($task['id'])),
        ]);
    }
}
