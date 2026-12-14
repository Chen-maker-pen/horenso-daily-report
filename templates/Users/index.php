<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\User> $users
 * @var string $keyword
 * @var string $role
 */
use App\Model\Entity\User;

/** @var \App\Model\Entity\User $me */
$me = $this->request->getAttribute('identity')->getOriginalData();
$this->assign('title', __('Users'));
$roleBadge = ['admin' => 'danger', 'mentor' => 'primary', 'intern' => 'success'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= $me->isAdmin() ? __('Users') : __('My interns') ?></h1>
    <?php if ($me->can('add', new User())) : ?>
        <?= $this->Html->link(__('New user'), ['action' => 'add'], ['class' => 'btn btn-primary']) ?>
    <?php endif; ?>
</div>

<?= $this->Form->create(null, ['type' => 'get', 'class' => 'row g-2 mb-3', 'valueSources' => ['query']]) ?>
<div class="col-md-5">
    <?= $this->Form->text('q', ['value' => $keyword, 'class' => 'form-control', 'placeholder' => __('Search name or email')]) ?>
</div>
<?php if ($me->isAdmin()) : ?>
    <div class="col-md-3">
        <?= $this->Form->select('role', [
            'admin' => __('Admin'),
            'mentor' => __('Mentor'),
            'intern' => __('Intern'),
        ], ['value' => $role, 'empty' => __('All roles'), 'class' => 'form-select']) ?>
    </div>
<?php endif; ?>
<div class="col-auto">
    <?= $this->Form->button(__('Search'), ['class' => 'btn btn-outline-secondary']) ?>
    <?= $this->Html->link(__('Reset'), ['action' => 'index'], ['class' => 'btn btn-link']) ?>
</div>
<?= $this->Form->end() ?>

<div class="table-responsive">
    <table class="table table-hover bg-white align-middle">
        <thead>
            <tr>
                <th><?= $this->Paginator->sort('name', __('Name')) ?></th>
                <th><?= $this->Paginator->sort('email', __('Email')) ?></th>
                <th><?= $this->Paginator->sort('role', __('Role')) ?></th>
                <th><?= __('Mentor') ?></th>
                <th><?= __('Status') ?></th>
                <th class="text-end"><?= __('Actions') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user) : ?>
                <tr class="<?= $user->active ? '' : 'text-muted' ?>">
                    <td><?= $this->Html->link($user->name, ['action' => 'view', $user->id]) ?></td>
                    <td><?= h($user->email) ?></td>
                    <td><span class="badge bg-<?= $roleBadge[$user->role] ?? 'secondary' ?>"><?= h(__(ucfirst($user->role))) ?></span></td>
                    <td><?= $user->mentor ? h($user->mentor->name) : '' ?></td>
                    <td><?= $user->active ? __('Active') : __('Inactive') ?></td>
                    <td class="text-end">
                        <?php if ($me->can('edit', $user)) : ?>
                            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $user->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                        <?php endif; ?>
                        <?php if ($me->can('toggleActive', $user)) : ?>
                            <?= $this->Form->postLink(
                                $user->active ? __('Deactivate') : __('Activate'),
                                ['action' => 'toggleActive', $user->id],
                                [
                                    'class' => 'btn btn-sm btn-outline-secondary',
                                    'confirm' => __('Are you sure you want to change the status of {0}?', $user->name),
                                ],
                            ) ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<nav class="d-flex justify-content-between align-items-center">
    <small class="text-muted"><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, {{count}} users')) ?></small>
    <ul class="pagination mb-0">
        <?= $this->Paginator->prev('‹') ?>
        <?= $this->Paginator->numbers() ?>
        <?= $this->Paginator->next('›') ?>
    </ul>
</nav>
