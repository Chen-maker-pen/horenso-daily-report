<?php
/**
 * Intern dashboard.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\DailyReport|null $todayReport
 * @var int $weekCount
 * @var int $weekDays
 * @var iterable<\App\Model\Entity\DailyReport> $needsRevision
 * @var int $openConsultCount
 * @var float|string|null $avgCondition
 * @var iterable<\App\Model\Entity\DailyReport> $recent
 * @var array<string, string> $statuses
 */
/** @var \App\Model\Entity\User $me */
$me = $this->request->getAttribute('identity')->getOriginalData();
$this->assign('title', __('Dashboard'));
?>
<h1 class="h3 mb-3"><?= __('Hello, {0}', h($me->name)) ?></h1>

<div class="card mb-4 <?= $todayReport && $todayReport->status !== 'draft' ? 'border-success' : 'border-warning' ?>">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            <strong><?= __('Today\'s report') ?>:</strong>
            <?php if ($todayReport === null) : ?>
                <?= __('not written yet') ?>
            <?php else : ?>
                <?= $this->element('status_badge', ['status' => $todayReport->status]) ?>
            <?php endif; ?>
        </div>
        <?php if ($todayReport === null) : ?>
            <?= $this->Html->link(__('Write today\'s report'), ['controller' => 'DailyReports', 'action' => 'add'], ['class' => 'btn btn-primary']) ?>
        <?php else : ?>
            <?= $this->Html->link(__('Open report'), ['controller' => 'DailyReports', 'action' => 'view', $todayReport->id], ['class' => 'btn btn-outline-primary']) ?>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <?= $this->element('dashboard/stat_card', [
        'label' => __('Submitted this week'),
        'value' => $weekCount . ' / ' . $weekDays,
        'hint' => __('days so far'),
    ]) ?>
    <?= $this->element('dashboard/stat_card', [
        'label' => __('Needs revision'),
        'value' => count((array)$needsRevision->toArray()),
        'color' => 'warning',
        'url' => ['controller' => 'DailyReports', 'action' => 'index', '?' => ['status' => 'needs_revision']],
    ]) ?>
    <?= $this->element('dashboard/stat_card', [
        'label' => __('Open consults'),
        'value' => $openConsultCount,
        'color' => 'danger',
        'url' => ['controller' => 'DailyReports', 'action' => 'index', '?' => ['open_consult' => 1]],
    ]) ?>
    <?= $this->element('dashboard/stat_card', [
        'label' => __('Avg. condition (7 days)'),
        'value' => $avgCondition === null ? '–' : $this->Number->format((float)$avgCondition, ['precision' => 1]),
        'color' => 'info',
        'hint' => __('1 = bad, 5 = great'),
    ]) ?>
</div>

<?php if (!$needsRevision->isEmpty()) : ?>
    <div class="alert alert-warning">
        <strong><?= __('Your mentor asked for changes on:') ?></strong>
        <?php foreach ($needsRevision as $report) : ?>
            <?= $this->Html->link($report->report_date->i18nFormat('yyyy-MM-dd'), ['controller' => 'DailyReports', 'action' => 'view', $report->id], ['class' => 'alert-link ms-2']) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<h2 class="h5"><?= __('Recent reports') ?></h2>
<div class="list-group mb-4">
    <?php foreach ($recent as $report) : ?>
        <?= $this->Html->link(
            '<span>' . h($report->report_date->i18nFormat('yyyy-MM-dd')) . ' · ' . h($this->Text->truncate($report->report_body, 60)) . '</span>'
                . $this->element('status_badge', ['status' => $report->status]),
            ['controller' => 'DailyReports', 'action' => 'view', $report->id],
            ['escape' => false, 'class' => 'list-group-item list-group-item-action d-flex justify-content-between'],
        ) ?>
    <?php endforeach; ?>
    <?php if ($recent->isEmpty()) : ?>
        <div class="list-group-item text-muted"><?= __('No reports yet.') ?></div>
    <?php endif; ?>
</div>
