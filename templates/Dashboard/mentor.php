<?php
/**
 * Mentor dashboard.
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\User> $interns
 * @var array<int, \App\Model\Entity\DailyReport> $todayByIntern
 * @var int $waitingCount
 * @var iterable<\App\Model\Entity\DailyReport> $waiting
 * @var int $openConsultCount
 * @var iterable<\App\Model\Entity\DailyReport> $openConsults
 * @var iterable<\App\Model\Entity\DailyReport> $lowCondition
 * @var array<string, string> $statuses
 */
/** @var \App\Model\Entity\User $me */
$me = $this->request->getAttribute('identity')->getOriginalData();
$this->assign('title', __('Dashboard'));
$internCount = count($interns->toArray());
$priorityColor = ['low' => 'secondary', 'normal' => 'warning text-dark', 'urgent' => 'danger'];
?>
<h1 class="h3 mb-3"><?= __('Hello, {0}', h($me->name)) ?></h1>

<div class="row g-3 mb-4">
    <?= $this->element('dashboard/stat_card', [
        'label' => __('Submitted today'),
        'value' => count($todayByIntern) . ' / ' . $internCount,
        'hint' => __('of your interns'),
        'color' => count($todayByIntern) === $internCount ? 'success' : 'primary',
    ]) ?>
    <?= $this->element('dashboard/stat_card', [
        'label' => __('Waiting for your review'),
        'value' => $waitingCount,
        'color' => 'warning',
        'url' => ['controller' => 'DailyReports', 'action' => 'index', '?' => ['status' => 'submitted']],
    ]) ?>
    <?= $this->element('dashboard/stat_card', [
        'label' => __('Open consults'),
        'value' => $openConsultCount,
        'color' => 'danger',
        'url' => ['controller' => 'DailyReports', 'action' => 'index', '?' => ['open_consult' => 1]],
    ]) ?>
    <?= $this->element('dashboard/stat_card', [
        'label' => __('Low condition (3 days)'),
        'value' => count($lowCondition->toArray()),
        'color' => 'info',
        'hint' => __('score 2 or below'),
    ]) ?>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <h2 class="h5"><?= __('Today') ?></h2>
        <ul class="list-group mb-4">
            <?php foreach ($interns as $intern) : ?>
                <?php $report = $todayByIntern[$intern->id] ?? null; ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <?= $this->Html->link($intern->name, ['controller' => 'Users', 'action' => 'view', $intern->id]) ?>
                    <?php if ($report) : ?>
                        <?= $this->Html->link(
                            $this->element('status_badge', ['status' => $report->status]),
                            ['controller' => 'DailyReports', 'action' => 'view', $report->id],
                            ['escape' => false],
                        ) ?>
                    <?php else : ?>
                        <span class="badge bg-light text-dark"><?= __('Not submitted yet') ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <h2 class="h5"><?= __('Open consults (相談)') ?></h2>
        <div class="list-group mb-4">
            <?php foreach ($openConsults as $report) : ?>
                <?= $this->Html->link(
                    '<div class="d-flex justify-content-between"><strong>' . h($report->user->name) . '</strong>'
                        . '<span class="badge bg-' . ($priorityColor[$report->consult_priority] ?? 'secondary') . '">'
                        . h(__(ucfirst((string)$report->consult_priority))) . '</span></div>'
                        . '<div class="small">' . h($this->Text->truncate((string)$report->consult_body, 90)) . '</div>',
                    ['controller' => 'DailyReports', 'action' => 'view', $report->id],
                    ['escape' => false, 'class' => 'list-group-item list-group-item-action'],
                ) ?>
            <?php endforeach; ?>
            <?php if ($openConsults->isEmpty()) : ?>
                <div class="list-group-item text-muted"><?= __('No open consults.') ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <h2 class="h5"><?= __('Waiting for your review') ?></h2>
        <div class="list-group mb-4">
            <?php foreach ($waiting as $report) : ?>
                <?= $this->Html->link(
                    '<span>' . h($report->report_date->i18nFormat('yyyy-MM-dd')) . ' · ' . h($report->user->name) . '</span>'
                        . ($report->hasConsult() ? '<span class="badge bg-warning text-dark">相談</span>' : ''),
                    ['controller' => 'DailyReports', 'action' => 'view', $report->id],
                    ['escape' => false, 'class' => 'list-group-item list-group-item-action d-flex justify-content-between'],
                ) ?>
            <?php endforeach; ?>
            <?php if ($waiting->isEmpty()) : ?>
                <div class="list-group-item text-muted"><?= __('All caught up.') ?></div>
            <?php endif; ?>
        </div>

        <?php if (!$lowCondition->isEmpty()) : ?>
            <h2 class="h5"><?= __('Check in with') ?></h2>
            <ul class="list-group mb-4">
                <?php foreach ($lowCondition as $report) : ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <?= $this->Html->link($report->user->name, ['controller' => 'DailyReports', 'action' => 'view', $report->id]) ?>
                        <span class="text-muted small">
                            <?= h($report->report_date->i18nFormat('yyyy-MM-dd')) ?> · <?= __('condition {0}/5', $report->condition_score) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
