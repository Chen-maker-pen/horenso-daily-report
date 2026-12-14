<?php
/**
 * Coloured badge for a report status.
 *
 * @var \App\View\AppView $this
 * @var string $status
 * @var array<string, string> $statuses
 */
$colors = ['draft' => 'secondary', 'submitted' => 'primary', 'needs_revision' => 'warning', 'reviewed' => 'success'];
?>
<span class="badge bg-<?= $colors[$status] ?? 'secondary' ?>"><?= h($statuses[$status] ?? $status) ?></span>
