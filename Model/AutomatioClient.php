<?php

namespace Kanboard\Plugin\Automatio\Model;

use Kanboard\Core\Base;
use Kanboard\Core\Http\ClientException;
use Kanboard\Core\Http\InvalidStatusException;

/**
 * Automatio API (https://automatio.ai/api-docs)
 *
 * @package Kanboard\Plugin\Automatio\Model
 */
class AutomatioClient extends Base
{
    const BASE_URL = 'https://automatio.ai';

    /**
     * Start a run. The same idempotency key never starts a second one.
     *
     * @return string Run id
     * @throws AutomatioException
     */
    public function start(string $goal, string $idempotencyKey, string $conversationId = ''): string
    {
        $values = ['goal' => $goal, 'idempotencyKey' => $idempotencyKey];

        if ($conversationId !== '') {
            $values['conversationId'] = $conversationId;
        }

        $answer = $this->request('POST', '/api/v1/agent', $values);

        if (empty($answer['jobId']) || ! is_string($answer['jobId'])) {
            throw new AutomatioException(e('Automatio sent an answer this plugin does not understand.'));
        }

        return $answer['jobId'];
    }

    /**
     * @throws AutomatioException
     */
    public function get(string $runId): array
    {
        return $this->request('GET', '/api/v1/agent/'.rawurlencode($runId));
    }

    private function request(string $method, string $path, array $values = []): array
    {
        $key = trim($this->configModel->get('automatio_api_key'));

        if ($key === '') {
            throw new AutomatioException(e('There is no Automatio API key yet. An administrator adds it in Settings, Integrations.'), 401);
        }

        $headers = ['Accept: application/json', 'Authorization: Bearer '.$key];

        try {
            $body = $method === 'POST'
                ? $this->httpClient->postJson(self::BASE_URL.$path, $values, $headers, true, false)
                : $this->httpClient->get(self::BASE_URL.$path, $headers, true, false);
        } catch (InvalidStatusException $e) {
            throw new AutomatioException($this->getRefusal($e), $e->getStatusCode());
        } catch (ClientException $e) {
            throw new AutomatioException(e('Automatio could not be reached.'));
        }

        $answer = json_decode($body, true);

        if (! is_array($answer)) {
            throw new AutomatioException(e('Automatio sent an answer this plugin does not understand.'));
        }

        return $answer;
    }

    /**
     * Automatio says what was refused (error) and where it is fixed (remedy.action)
     */
    private function getRefusal(InvalidStatusException $e): string
    {
        $answer = json_decode((string) $e->getBody(), true);

        if (! is_array($answer) || empty($answer['error']) || ! is_string($answer['error'])) {
            return e('Automatio answered with status %d.', $e->getStatusCode());
        }

        $action = $answer['remedy']['action'] ?? '';

        return $answer['error'].(is_string($action) && $action !== '' ? ' '.$action : '');
    }
}
