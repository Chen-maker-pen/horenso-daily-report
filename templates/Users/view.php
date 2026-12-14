<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 */
/** @var \App\Model\Entity\User $me */
$me = $this->request->getAttribute('identity')->getOriginalData();
$this->assign('title', $user->name);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= h($user->name) ?></h1>
    <?php if ($me->can('edit', $user)) : ?>
        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $user->id], ['class' => 'btn btn-outline-primary']) ?>
    <?php endif; ?>
</div>
<div class="card mb-4">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3"><?= __('Email') ?></dt>
            <dd class="col-sm-9"><?= h($user->email) ?></dd>
            <dt class="col-sm-3"><?= __('Role') ?></dt>
            <dd class="col-sm-9"><?= h(__(ucfirst($user->role))) ?></dd>
            <?php if ($user->isIntern()) : ?>
                <dt class="col-sm-3"><?= __('Mentor') ?></dt>
                <dd class="col-sm-9"><?= $user->mentor ? h($user->mentor->name) : __('Not assigned') ?></dd>
            <?php endif; ?>
            <dt class="col-sm-3"><?= __('Language') ?></dt>
            <dd class="col-sm-9"><?= $user->locale === 'ja' ? '日本語' : 'English' ?></dd>
            <dt class="col-sm-3"><?= __('Status') ?></dt>
            <dd class="col-sm-9"><?= $user->active ? __('Active') : __('Inactive') ?></dd>
        </dl>
    </div>
</div>
<?php if ($user->isMentor()) : ?>
    <h2 class="h5"><?= __('Interns') ?></h2>
    <?php if (!$user->interns) : ?>
        <p class="text-muted"><?= __('No interns assigned yet.') ?></p>
    <?php else : ?>
        <ul class="list-group">
            <?php foreach ($user->interns as $intern) : ?>
                <li class="list-group-item"><?= $this->Html->link($intern->name, ['action' => 'view', $intern->id]) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
<?php endif; ?>
