<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\DailyReport $report
 * @var array<string, string> $statuses
 * @var \App\Model\Entity\Comment $newComment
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

<?php if ($report->status === 'needs_revision' && $me->id === $report->user_id) : ?>
    <div class="alert alert-warning">
        <?= __('Your mentor asked for changes. Read the comments below, edit the report and submit it again.') ?>
    </div>
<?php endif; ?>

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
        <div class="card-body">
            <?= nl2br(h($report->consult_body)) ?>
            <?php if ($me->can('resolveConsult', $report)) : ?>
                <div class="mt-3">
                    <?= $this->Form->postLink(__('Mark consult as resolved'), ['action' => 'resolveConsult', $report->id], [
                        'class' => 'btn btn-sm btn-outline-success',
                    ]) ?>
                </div>
            <?php endif; ?>
        </div>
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

<?php if ($me->can('review', $report)) : ?>
    <div class="card mb-4 border-success">
        <div class="card-header bg-success-subtle"><strong><?= __('Mentor review') ?></strong></div>
        <div class="card-body">
            <?= $this->Form->create(null, ['url' => ['action' => 'review', $report->id]]) ?>
            <?= $this->Form->control('comment', [
                'type' => 'textarea',
                'rows' => 3,
                'label' => __('Feedback (required when sending back)'),
            ]) ?>
            <div class="d-flex gap-2">
                <?= $this->Form->button(__('Approve'), ['name' => 'decision', 'value' => 'approve', 'class' => 'btn btn-success']) ?>
                <?= $this->Form->button(__('Send back for revision'), ['name' => 'decision', 'value' => 'revise', 'class' => 'btn btn-outline-warning']) ?>
            </div>
            <?= $this->Form->end() ?>
        </div>
    </div>
<?php endif; ?>

<h2 class="h5 mt-4" id="comments"><?= __('Comments') ?> <span class="badge bg-secondary"><?= count($report->comments) ?></span></h2>
<?php if (!$report->comments) : ?>
    <p class="text-muted"><?= __('No comments yet.') ?></p>
<?php endif; ?>
<?php foreach ($report->comments as $comment) : ?>
    <div class="card mb-2 <?= $comment->user_id === $report->user_id ? '' : 'border-success' ?>">
        <div class="card-body py-2">
            <div class="d-flex justify-content-between small text-muted mb-1">
                <span>
                    <strong><?= h($comment->user->name) ?></strong>
                    <span class="badge bg-light text-dark"><?= h(__(ucfirst($comment->user->role))) ?></span>
                </span>
                <span>
                    <?= h($comment->created->i18nFormat('yyyy-MM-dd HH:mm')) ?>
                    <?php if ($me->can('delete', $comment)) : ?>
                        · <?= $this->Form->postLink(__('Delete'), ['controller' => 'Comments', 'action' => 'delete', $comment->id], [
                            'class' => 'text-danger',
                            'confirm' => __('Delete this comment?'),
                        ]) ?>
                    <?php endif; ?>
                </span>
            </div>
            <?= nl2br(h($comment->body)) ?>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($me->can('comment', $report)) : ?>
    <?= $this->Form->create($newComment, ['url' => ['controller' => 'Comments', 'action' => 'add', $report->id], 'class' => 'mt-3']) ?>
    <?= $this->Form->control('body', ['type' => 'textarea', 'rows' => 2, 'label' => __('Add a comment')]) ?>
    <?= $this->Form->button(__('Post comment'), ['class' => 'btn btn-outline-primary']) ?>
    <?= $this->Form->end() ?>
<?php elseif ($report->status === 'draft') : ?>
    <p class="text-muted small"><?= __('Comments open after you submit the report.') ?></p>
<?php endif; ?>

<div class="mt-4"><?= $this->Html->link('← ' . __('Back to list'), ['action' => 'index']) ?></div>
