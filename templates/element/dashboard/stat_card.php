<?php
/**
 * One number tile on the dashboard.
 *
 * @var \App\View\AppView $this
 * @var string $label
 * @var string|int $value
 * @var string|null $hint
 * @var string|null $color Bootstrap colour name.
 * @var array<string, mixed>|string|null $url
 */
$color ??= 'primary';
$hint ??= null;
$url ??= null;
?>
<div class="col-6 col-md-3">
    <div class="card h-100 border-<?= h($color) ?>">
        <div class="card-body">
            <div class="text-muted small"><?= h($label) ?></div>
            <div class="display-6 fw-semibold text-<?= h($color) ?>"><?= h((string)$value) ?></div>
            <?php if ($hint) : ?>
                <div class="small text-muted"><?= h($hint) ?></div>
            <?php endif; ?>
            <?php if ($url) : ?>
                <?= $this->Html->link(__('View'), $url, ['class' => 'stretched-link small']) ?>
            <?php endif; ?>
        </div>
    </div>
</div>
