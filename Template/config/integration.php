<h3>Automatio</h3>
<div class="panel">
    <?= $this->form->label(t('API key'), 'automatio_api_key') ?>
    <?= $this->form->password('automatio_api_key', $values, [], ['autocomplete="new-password"']) ?>
    <p class="form-help">
        <?= t('Make a key with "Agent runs" on this page:') ?>
        <a href="https://automatio.ai/integrations?tab=api-keys" target="_blank" rel="noopener noreferrer">automatio.ai/integrations</a>.
        <?= t('Every run is paid with the credits of the account that owns the key. All project members can start runs.') ?>
    </p>
    <div class="form-actions">
        <button class="btn btn-blue"><?= t('Save') ?></button>
    </div>
</div>
