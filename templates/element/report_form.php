<?php
/**
 * Shared add / edit form for a daily report.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\DailyReport $report
 * @var array<string, string> $priorities
 */
?>
<?= $this->Form->create($report) ?>
<div class="row">
    <div class="col-md-4">
        <?= $this->Form->control('report_date', ['type' => 'date', 'label' => __('Date')]) ?>
    </div>
    <div class="col-md-4">
        <?= $this->Form->control('work_hours', ['type' => 'number', 'step' => '0.5', 'min' => 0, 'max' => 24, 'label' => __('Work hours')]) ?>
    </div>
    <div class="col-md-4">
        <?= $this->Form->control('condition_score', [
            'label' => __('Condition (1 = bad, 5 = great)'),
            'options' => [1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'],
        ]) ?>
    </div>
</div>

<div class="card mb-3 border-primary">
    <div class="card-header bg-primary-subtle"><strong>報告 <?= __('Report') ?></strong>
        <small class="text-muted"><?= __('What did you do today? Results and progress.') ?></small></div>
    <div class="card-body">
        <?= $this->Form->control('report_body', ['type' => 'textarea', 'rows' => 5, 'label' => false]) ?>
    </div>
</div>

<div class="card mb-3 border-info">
    <div class="card-header bg-info-subtle"><strong>連絡 <?= __('Update') ?></strong>
        <small class="text-muted"><?= __('Anything the team should know (optional).') ?></small></div>
    <div class="card-body">
        <?= $this->Form->control('update_body', ['type' => 'textarea', 'rows' => 3, 'label' => false]) ?>
    </div>
</div>

<div class="card mb-3 border-warning">
    <div class="card-header bg-warning-subtle"><strong>相談 <?= __('Consult') ?></strong>
        <small class="text-muted"><?= __('A question or blocker you need help with (optional).') ?></small></div>
    <div class="card-body">
        <?= $this->Form->control('consult_body', ['type' => 'textarea', 'rows' => 3, 'label' => false]) ?>
        <?= $this->Form->control('consult_priority', [
            'label' => __('Priority'),
            'options' => $priorities,
            'empty' => __('(only if you wrote a consult)'),
        ]) ?>
    </div>
</div>

<?= $this->Form->control('tomorrow_plan', ['type' => 'textarea', 'rows' => 2, 'label' => __('Plan for tomorrow')]) ?>

<div class="d-flex gap-2">
    <?php if ($report->isNew() || $report->isSubmittable()) : ?>
        <?= $this->Form->button(__('Save draft'), ['name' => 'intent', 'value' => 'draft', 'class' => 'btn btn-outline-secondary']) ?>
        <?= $this->Form->button(__('Submit to mentor'), ['name' => 'intent', 'value' => 'submit', 'class' => 'btn btn-primary']) ?>
    <?php else : ?>
        <?= $this->Form->button(__('Save'), ['name' => 'intent', 'value' => 'save', 'class' => 'btn btn-primary']) ?>
    <?php endif; ?>
    <?= $this->Html->link(__('Cancel'), $report->isNew() ? ['action' => 'index'] : ['action' => 'view', $report->id], ['class' => 'btn btn-link']) ?>
</div>
<?= $this->Form->end() ?>
