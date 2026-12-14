<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 */
$this->assign('title', __('New user'));
?>
<h1 class="h3 mb-3"><?= __('New user') ?></h1>
<?= $this->element('user_form') ?>
