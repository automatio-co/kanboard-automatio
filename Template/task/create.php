<div class="page-header">
    <h2><?= t('Ask Automatio') ?></h2>
</div>
<?php if (! $has_key): ?>
    <p class="alert"><?= t('There is no Automatio API key yet. An administrator adds it in Settings, Integrations.') ?></p>
<?php else: ?>
<form method="post" action="<?= $this->url->href('AutomatioController', 'save', ['plugin' => 'Automatio', 'task_id' => $task['id']]) ?>" autocomplete="off">
    <?= $this->form->csrf() ?>
    <?= $this->form->hidden('idempotency_key', $values) ?>

    <?= $this->form->label(t('What should the agent do?'), 'goal') ?>
    <?= $this->form->textarea('goal', $values, $errors, ['autofocus', 'required', 'rows="8"']) ?>
    <?php if ($last_run !== ''): ?>
        <?= $this->form->checkbox('continue', t('Continue from the last answer on this task'), 1, ! empty($values['continue'])) ?>
    <?php endif ?>
    <p class="form-help"><?= t('This text is sent to Automatio. The answer comes as a comment on this task and spends Automatio credits.') ?></p>

    <?= $this->modal->submitButtons(['submitLabel' => t('Start')]) ?>
</form>
<?php endif ?>
