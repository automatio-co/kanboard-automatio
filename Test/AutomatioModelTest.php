<?php

use Kanboard\Core\Http\ClientException;
use Kanboard\Core\Http\InvalidStatusException;
use Kanboard\Core\Plugin\Loader;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Plugin\Automatio\Model\AutomatioException;
use Kanboard\Plugin\Automatio\Model\AutomatioModel;
use Kanboard\Plugin\Automatio\Plugin;
use KanboardTests\units\Base;

/**
 * Run from a Kanboard checkout: vendor/bin/phpunit -c tests/units.sqlite.xml plugins/Automatio/Test
 */
class AutomatioModelTest extends Base
{
    private AutomatioModel $model;

    protected function setUp(): void
    {
        parent::setUp();

        $plugin = new Loader($this->container);
        $plugin->scan();

        $this->container['configModel']->save(['automatio_api_key' => 'test-key']);
        (new ProjectModel($this->container))->create(['name' => 'Test']);
        (new TaskCreationModel($this->container))->create(['title' => 'Find a venue', 'project_id' => 1]);
        $this->model = $this->container['automatioModel'];
    }

    private function http(string $method, $answer): void
    {
        $http = $this->createStub('\Kanboard\Core\Http\Client');
        $call = $http->method($method);
        $answer instanceof Exception ? $call->willThrowException($answer) : $call->willReturn(json_encode($answer));
        $this->useHttp($http);
    }

    private function useHttp($http): void
    {
        unset($this->container['httpClient']);
        $this->container['httpClient'] = $http;
    }

    private function start(): void
    {
        $this->http('postJson', ['jobId' => '11111111-2222-3333-4444-555555555555']);
        $this->model->start(['id' => 1], 1, "Find a venue\nfor 30 people", 'kanboard-1');
    }

    private function comments(): array
    {
        return array_column($this->container['commentModel']->getAll(1), 'comment');
    }

    public function testPlugin()
    {
        $plugin = new Plugin($this->container);
        $this->assertSame('Automatio', $plugin->getPluginName());
        $this->assertTrue($this->container['cli']->has('automatio:collect'));
    }

    public function testStartSendsTheGoalOnceWithTheKey()
    {
        $http = $this->createMock('\Kanboard\Core\Http\Client');
        $http->expects($this->once())->method('postJson')->with(
            'https://automatio.ai/api/v1/agent',
            ['goal' => 'Find a venue', 'idempotencyKey' => 'kanboard-1'],
            ['Accept: application/json', 'Authorization: Bearer test-key'],
            true,
            false
        )->willReturn('{"jobId":"abc"}');
        $this->useHttp($http);

        $this->assertSame('abc', $this->model->start(['id' => 1], 1, 'Find a venue', 'kanboard-1'));
        $this->assertSame('Find a venue', $this->model->getRunning(1)['abc']['title']);
    }

    public function testNoKey()
    {
        $this->container['configModel']->save(['automatio_api_key' => '']);
        $this->container['memoryCache']->flush();
        $this->expectException(AutomatioException::class);
        $this->expectExceptionMessage('There is no Automatio API key yet');
        $this->model->start(['id' => 1], 1, 'Find a venue', 'kanboard-1');
    }

    public function testRefusalShowsWhatToDo()
    {
        $this->http('postJson', new InvalidStatusException('', 402, '{"error":"No credits","remedy":{"action":"Buy credits."}}'));

        try {
            $this->model->start(['id' => 1], 1, 'Find a venue', 'kanboard-1');
            $this->fail('No exception');
        } catch (AutomatioException $e) {
            $this->assertSame('No credits Buy credits.', $e->getMessage());
            $this->assertSame([], $this->model->getRunning(1));
        }
    }

    public function testAnswerBecomesOneComment()
    {
        $this->start();

        $this->http('get', ['jobId' => 'x', 'status' => 'running', 'creditsSpent' => 1]);
        $this->assertSame(0, $this->model->collect(1));

        $this->http('get', ['jobId' => 'x', 'status' => 'completed', 'result' => 'Try <b>the</b> "Old Mill".', 'creditsSpent' => 12.4]);
        $this->assertSame(1, $this->model->collectAll());
        $this->assertSame(0, $this->model->collectAll());

        $this->assertSame(["**Asked: Find a venue**\n\nTry <b>the</b> \"Old Mill\".\n\n*Written by Automatio, 12 credits*"], $this->comments());
        $this->assertSame([], $this->model->getRunning(1));
        $this->assertSame('11111111-2222-3333-4444-555555555555', $this->model->getLastRun(1));
    }

    public function testNextRunContinuesTheLastOne()
    {
        $this->container['taskMetadataModel']->save(1, [AutomatioModel::LAST_RUN => 'earlier']);
        $http = $this->createMock('\Kanboard\Core\Http\Client');
        $http->expects($this->once())->method('postJson')->with($this->anything(), $this->callback(
            fn ($values) => $values['conversationId'] === 'earlier'
        ))->willReturn('{"jobId":"abc"}');
        $this->useHttp($http);
        $this->model->start(['id' => 1], 1, 'And the price?', 'kanboard-2', true);
    }

    public function testOtherEndings()
    {
        foreach ([
            'needs an answer' => ['status' => 'awaiting_input', 'result' => null],
            'The run failed' => ['status' => 'failed', 'result' => null],
            'was stopped' => ['status' => 'cancelled', 'result' => null],
            'private account data' => ['status' => 'completed', 'result' => null, 'resultWithheld' => 'google_data'],
        ] as $text => $answer) {
            $this->start();
            $this->http('get', $answer);
            $this->assertSame(1, $this->model->collect(1));
            $comments = $this->comments();
            $this->assertStringContainsString($text, end($comments));
        }
    }

    public function testAnOutageKeepsTheRunAndAnUnknownRunEndsIt()
    {
        $this->start();
        $this->http('get', new ClientException('Unreachable URL'));
        $this->assertSame(0, $this->model->collect(1));
        $this->http('get', new InvalidStatusException('', 500, ''));
        $this->assertSame(0, $this->model->collect(1));
        $this->assertCount(1, $this->model->getRunning(1));

        $this->http('get', new InvalidStatusException('', 404, '{"error":"Not found"}'));
        $this->assertSame(1, $this->model->collect(1));
        $this->assertStringContainsString('could not be read. Not found', $this->comments()[0]);
    }

    public function testALongAnswerFitsAComment()
    {
        $this->start();
        $this->http('get', ['status' => 'completed', 'result' => str_repeat('é', 50000)]);
        $this->assertSame(1, $this->model->collect(1));
        $this->assertLessThan(65535, strlen($this->comments()[0]));
        $this->assertTrue(mb_check_encoding($this->comments()[0], 'UTF-8'));
    }
}
