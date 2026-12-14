<?php
/**
 * @var \App\View\AppView $this
 */
$this->assign('title', __('Login'));
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-4"><?= __('Login') ?></h1>
                <?= $this->Form->create(null) ?>
                <?= $this->Form->control('email', ['type' => 'email', 'label' => __('Email'), 'required' => true, 'autofocus' => true]) ?>
                <?= $this->Form->control('password', ['type' => 'password', 'label' => __('Password'), 'required' => true]) ?>
                <?= $this->Form->button(__('Login'), ['class' => 'btn btn-primary w-100']) ?>
                <?= $this->Form->end() ?>
            </div>
        </div>
        <p class="text-muted small mt-3">
            <?= __('Demo accounts: admin@example.com, tanaka@example.com (mentor), aung@example.com (intern). Password: password123') ?>
        </p>
    </div>
</div>
