<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\DailyReport $report
 * @var array<string, string> $statuses
 */
/** @var \App\Model\Entity\User $me */
$me = $this->request->getAttribute('identity')->getOriginalData();
$this->assign('title', __('Daily report'));
$priorityColor = ['low' => 'secondary', 'normal' => 'info', 'urgent' => 'danger'];
?>
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h1 class="h3 mb-1"><?= h($report->report_date->i18nFormat('yyyy-MM-dd (EEE)')) ?></h1>
        <div class="text-muted">
            <?= h($report->user->name) ?> ·
            <?= $this->element('status_badge', ['status' => $report->status]) ?>
            · <?= __('{0} h', $this->Number->format((float)$report->work_hours, ['precision' => 1])) ?>
            · <?= __('Condition {0}/5', $report->condition_score) ?>
        </div>
    </div>
    <div class="d-flex gap-2">
        <?php if ($me->can('edit', $report)) : ?>
            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $report->id], ['class' => 'btn btn-outline-primary']) ?>
        <?php endif; ?>
        <?php if ($me->can('submit', $report)) : ?>
            <?= $this->Form->postLink(__('Submit to mentor'), ['action' => 'submit', $report->id], ['class' => 'btn btn-primary']) ?>
        <?php endif; ?>
        <?php if ($me->can('delete', $report)) : ?>
            <?= $this->Form->postLink(__('Delete'), ['action' => 'delete', $report->id], [
                'class' => 'btn btn-outline-danger',
                'confirm' => __('Delete this draft?'),
            ]) ?>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3 border-primary">
    <div class="card-header bg-primary-subtle"><strong>報告 <?= __('Report') ?></strong></div>
    <div class="card-body"><?= nl2br(h($report->report_body)) ?></div>
</div>

<?php if ($report->update_body) : ?>
    <div class="card mb-3 border-info">
        <div class="card-header bg-info-subtle"><strong>連絡 <?= __('Update') ?></strong></div>
        <div class="card-body"><?= nl2br(h($report->update_body)) ?></div>
    </div>
<?php endif; ?>

<?php if ($report->hasConsult()) : ?>
    <div class="card mb-3 border-warning">
        <div class="card-header bg-warning-subtle d-flex justify-content-between">
            <strong>相談 <?= __('Consult') ?></strong>
            <span>
                <?php if ($report->consult_priority) : ?>
                    <span class="badge bg-<?= $priorityColor[$report->consult_priority] ?? 'secondary' ?>"><?= h(__(ucfirst($report->consult_priority))) ?></span>
                <?php endif; ?>
                <span class="badge bg-<?= $report->consult_resolved ? 'success' : 'light text-dark' ?>">
                    <?= $report->consult_resolved ? __('Resolved') : __('Open') ?>
                </span>
            </span>
        </div>
        <div class="card-body"><?= nl2br(h($report->consult_body)) ?></div>
    </div>
<?php endif; ?>

<?php if ($report->tomorrow_plan) : ?>
    <h2 class="h6"><?= __('Plan for tomorrow') ?></h2>
    <p><?= nl2br(h($report->tomorrow_plan)) ?></p>
<?php endif; ?>

<p class="small text-muted mt-4">
    <?php if ($report->submitted_at) : ?>
        <?= __('Submitted {0}', $report->submitted_at->i18nFormat('yyyy-MM-dd HH:mm')) ?>
    <?php endif; ?>
    <?php if ($report->reviewer) : ?>
        · <?= __('Reviewed by {0} on {1}', h($report->reviewer->name), $report->reviewed_at?->i18nFormat('yyyy-MM-dd HH:mm')) ?>
    <?php endif; ?>
</p>

<?= $this->Html->link('← ' . __('Back to list'), ['action' => 'index']) ?>
