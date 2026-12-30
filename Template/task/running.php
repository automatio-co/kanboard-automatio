<?php if ($this->user->hasProjectAccess('AutomatioController', 'collect', $task['project_id'])): ?>
    <?php $runs = $this->task->automatioModel->getRunning($task['id']) ?>
    <?php if (! empty($runs)): ?>
    <div class="alert alert-info js-automatio-running"
         data-url="<?= $this->url->href('AutomatioController', 'collect', ['plugin' => 'Automatio', 'task_id' => $task['id'], 'csrf_token' => $this->app->getToken()->getReusableCSRFToken()]) ?>">
        <?php foreach ($runs as $run): ?>
            <div><i class="fa fa-spinner fa-pulse fa-fw" aria-hidden="true"></i> <?= t('Automatio is working on: %s', $run['title'] ?? '') ?></div>
        <?php endforeach ?>
    </div>
    <?php endif ?>
<?php endif ?>
