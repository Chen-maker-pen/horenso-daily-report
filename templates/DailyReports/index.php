<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\DailyReport> $reports
 * @var array<string, mixed> $filters
 * @var array<int, string> $interns
 * @var array<string, string> $statuses
 */
use App\Model\Entity\DailyReport;

/** @var \App\Model\Entity\User $me */
$me = $this->request->getAttribute('identity')->getOriginalData();
$this->assign('title', __('Daily reports'));
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= $me->isIntern() ? __('My daily reports') : __('Daily reports') ?></h1>
    <?php if ($me->can('add', new DailyReport())) : ?>
        <?= $this->Html->link(__('Write today\'s report'), ['action' => 'add'], ['class' => 'btn btn-primary']) ?>
    <?php endif; ?>
</div>

<?= $this->Form->create(null, ['type' => 'get', 'valueSources' => ['query'], 'class' => 'card card-body mb-3']) ?>
<div class="row g-2 align-items-end">
    <div class="col-md-2">
        <?= $this->Form->control('from', ['type' => 'date', 'label' => __('From'), 'required' => false]) ?>
    </div>
    <div class="col-md-2">
        <?= $this->Form->control('to', ['type' => 'date', 'label' => __('To'), 'required' => false]) ?>
    </div>
    <div class="col-md-2">
        <?= $this->Form->control('status', ['options' => $statuses, 'empty' => __('All'), 'label' => __('Status'), 'required' => false]) ?>
    </div>
    <?php if ($interns) : ?>
        <div class="col-md-2">
            <?= $this->Form->control('user_id', ['options' => $interns, 'empty' => __('All interns'), 'label' => __('Intern'), 'required' => false]) ?>
        </div>
    <?php endif; ?>
    <div class="col-md-2">
        <?= $this->Form->control('q', ['label' => __('Keyword'), 'required' => false]) ?>
    </div>
    <div class="col-md-2">
        <?= $this->Form->control('open_consult', ['type' => 'checkbox', 'label' => __('Open consults only')]) ?>
    </div>
</div>
<div>
    <?= $this->Form->button(__('Search'), ['class' => 'btn btn-outline-secondary']) ?>
    <?= $this->Html->link(__('Reset'), ['action' => 'index'], ['class' => 'btn btn-link']) ?>
</div>
<?= $this->Form->end() ?>

<div class="table-responsive">
    <table class="table table-hover bg-white align-middle">
        <thead>
            <tr>
                <th><?= $this->Paginator->sort('report_date', __('Date')) ?></th>
                <?php if (!$me->isIntern()) : ?>
                    <th><?= $this->Paginator->sort('Users.name', __('Intern')) ?></th>
                <?php endif; ?>
                <th><?= __('Report') ?></th>
                <th><?= __('Consult') ?></th>
                <th><?= $this->Paginator->sort('work_hours', __('Hours')) ?></th>
                <th><?= $this->Paginator->sort('status', __('Status')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reports as $report) : ?>
                <tr>
                    <td class="text-nowrap">
                        <?= $this->Html->link($report->report_date->i18nFormat('yyyy-MM-dd'), ['action' => 'view', $report->id]) ?>
                    </td>
                    <?php if (!$me->isIntern()) : ?>
                        <td><?= h($report->user->name) ?></td>
                    <?php endif; ?>
                    <td><?= h($this->Text->truncate($report->report_body, 60)) ?></td>
                    <td>
                        <?php if ($report->hasConsult()) : ?>
                            <span class="badge bg-<?= $report->consult_resolved ? 'success' : ($report->consult_priority === 'urgent' ? 'danger' : 'warning text-dark') ?>">
                                <?= $report->consult_resolved ? __('Resolved') : __('Open') ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td><?= $this->Number->format((float)$report->work_hours, ['precision' => 1]) ?></td>
                    <td><?= $this->element('status_badge', ['status' => $report->status]) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<nav class="d-flex justify-content-between align-items-center">
    <small class="text-muted"><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, {{count}} reports')) ?></small>
    <ul class="pagination mb-0">
        <?= $this->Paginator->prev('‹') ?>
        <?= $this->Paginator->numbers() ?>
        <?= $this->Paginator->next('›') ?>
    </ul>
</nav>
