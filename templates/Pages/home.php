<?php
/**
 * Temporary home page. Replaced by the role-based dashboard in Step 6.
 *
 * @var \App\View\AppView $this
 */
/** @var \App\Model\Entity\User $me */
$me = $this->request->getAttribute('identity')->getOriginalData();
$this->assign('title', __('Home'));
?>
<div class="p-4 bg-white rounded shadow-sm">
    <h1 class="h3"><?= __('Welcome, {0}', h($me->name)) ?></h1>
    <p class="text-muted mb-0">
        <?= __('You are logged in as {0}. Daily reports and the dashboard are coming in the next steps.', h(__(ucfirst($me->role)))) ?>
    </p>
</div>
