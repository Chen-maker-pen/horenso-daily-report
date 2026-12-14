<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\DailyReport $report
 */
$this->assign('title', __('New daily report'));
?>
<h1 class="h3 mb-3"><?= __('New daily report') ?></h1>
<?= $this->element('report_form') ?>
