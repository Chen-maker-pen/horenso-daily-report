<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\DailyReport $report
 */
$this->assign('title', __('Edit daily report'));
?>
<h1 class="h3 mb-3"><?= __('Edit report for {0}', $report->report_date->i18nFormat('yyyy-MM-dd')) ?></h1>
<?= $this->element('report_form') ?>
