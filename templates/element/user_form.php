<?php
/**
 * Shared add / edit form for users (admin only).
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var array<string, string> $roles
 * @var iterable<int, string> $mentors
 * @var array<string, string> $locales
 */
?>
<div class="card">
    <div class="card-body">
        <?= $this->Form->create($user) ?>
        <?= $this->Form->control('name', ['label' => __('Name')]) ?>
        <?= $this->Form->control('email', ['label' => __('Email')]) ?>
        <?= $this->Form->control('password', [
            'label' => __('Password'),
            'value' => '',
            'required' => $user->isNew(),
        ]) ?>
        <?php if (!$user->isNew()) : ?>
            <div class="form-text mb-3"><?= __('Leave the password empty to keep the current one.') ?></div>
        <?php endif; ?>
        <?= $this->Form->control('role', ['label' => __('Role'), 'options' => $roles]) ?>
        <?= $this->Form->control('mentor_id', [
            'label' => __('Mentor (interns only)'),
            'options' => $mentors,
            'empty' => __('No mentor'),
        ]) ?>
        <?= $this->Form->control('locale', ['label' => __('Language'), 'options' => $locales]) ?>
        <?= $this->Form->control('active', ['label' => __('Active'), 'type' => 'checkbox']) ?>
        <?= $this->Form->button(__('Save'), ['class' => 'btn btn-primary']) ?>
        <?= $this->Html->link(__('Cancel'), ['action' => 'index'], ['class' => 'btn btn-link']) ?>
        <?= $this->Form->end() ?>
    </div>
</div>
