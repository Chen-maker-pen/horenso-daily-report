<?php
/**
 * Admin dashboard.
 *
 * @var \App\View\AppView $this
 * @var array<string, int> $roleCounts
 * @var int $submittedToday
 * @var int $activeInterns
 * @var int $waitingCount
 * @var int $openConsultCount
 * @var array<int, array{mentor: \App\Model\Entity\User, interns: int, waiting: int}> $mentorRows
 */
$this->assign('title', __('Dashboard'));
?>
<h1 class="h3 mb-3"><?= __('Team overview') ?></h1>

<div class="row g-3 mb-4">
    <?= $this->element('dashboard/stat_card', [
        'label' => __('Submitted today'),
        'value' => $submittedToday . ' / ' . $activeInterns,
        'hint' => __('active interns'),
    ]) ?>
    <?= $this->element('dashboard/stat_card', [
        'label' => __('Waiting for review'),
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
        'label' => __('Active users'),
        'value' => array_sum($roleCounts),
        'color' => 'secondary',
        'hint' => __('{0} admin, {1} mentors, {2} interns', $roleCounts['admin'] ?? 0, $roleCounts['mentor'] ?? 0, $roleCounts['intern'] ?? 0),
        'url' => ['controller' => 'Users', 'action' => 'index'],
    ]) ?>
</div>

<h2 class="h5"><?= __('Mentors') ?></h2>
<table class="table bg-white">
    <thead>
        <tr>
            <th><?= __('Mentor') ?></th>
            <th class="text-end"><?= __('Interns') ?></th>
            <th class="text-end"><?= __('Waiting for review') ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($mentorRows as $row) : ?>
            <tr>
                <td><?= $this->Html->link($row['mentor']->name, ['controller' => 'Users', 'action' => 'view', $row['mentor']->id]) ?></td>
                <td class="text-end"><?= $row['interns'] ?></td>
                <td class="text-end">
                    <span class="badge bg-<?= $row['waiting'] > 0 ? 'warning text-dark' : 'success' ?>"><?= $row['waiting'] ?></span>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
