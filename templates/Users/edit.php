<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 */
$this->assign('title', __('Edit user'));
?>
<h1 class="h3 mb-3"><?= __('Edit {0}', h($user->name)) ?></h1>
<?= $this->element('user_form') ?>
