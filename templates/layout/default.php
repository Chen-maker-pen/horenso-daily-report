<?php
/**
 * Main layout (Bootstrap 5).
 *
 * @var \App\View\AppView $this
 */
/** @var \App\Model\Entity\User|null $me */
$me = $this->request->getAttribute('identity')?->getOriginalData();
$appName = __('Ho-Ren-So Daily Report');
$language = (string)$this->request->getAttribute('language', 'en');
?>
<!DOCTYPE html>
<html lang="<?= h($language) ?>">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($appName) ?>: <?= $this->fetch('title') ?></title>
    <?= $this->Html->meta('icon') ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-md navbar-dark bg-dark mb-4">
        <div class="container">
            <?= $this->Html->link(($language === 'ja' ? '' : '報連相 ') . $appName, '/', ['class' => 'navbar-brand']) ?>
            <?php if ($me) : ?>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="<?= __('Toggle navigation') ?>">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="mainNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item"><?= $this->Html->link(__('Home'), '/', ['class' => 'nav-link']) ?></li>
                        <li class="nav-item">
                            <?= $this->Html->link(__('Daily reports'), ['controller' => 'DailyReports', 'action' => 'index'], ['class' => 'nav-link']) ?>
                        </li>
                        <?php if ($me->isAdmin()) : ?>
                            <li class="nav-item">
                                <?= $this->Html->link(__('Users'), ['controller' => 'Users', 'action' => 'index'], ['class' => 'nav-link']) ?>
                            </li>
                        <?php elseif ($me->isMentor()) : ?>
                            <li class="nav-item">
                                <?= $this->Html->link(__('My interns'), ['controller' => 'Users', 'action' => 'index'], ['class' => 'nav-link']) ?>
                            </li>
                        <?php endif; ?>
                    </ul>
                    <span class="navbar-text me-3">
                        <?= h($me->name) ?>
                        <span class="badge bg-secondary"><?= h($me->roleLabel()) ?></span>
                    </span>
                    <?= $this->Form->postLink(
                        __('Logout'),
                        ['controller' => 'Users', 'action' => 'logout'],
                        ['class' => 'btn btn-outline-light btn-sm'],
                    ) ?>
                </div>
            <?php endif; ?>
            <div class="btn-group btn-group-sm ms-md-3" role="group" aria-label="<?= __('Language') ?>">
                <?php foreach (['en' => 'EN', 'ja' => '日本語'] as $code => $label) : ?>
                    <?= $this->Form->postLink($label, ['controller' => 'Language', 'action' => 'change', $code], [
                        'class' => 'btn ' . ($language === $code ? 'btn-light' : 'btn-outline-light'),
                    ]) ?>
                <?php endforeach; ?>
            </div>
        </div>
    </nav>
    <main class="container">
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?= $this->fetch('script') ?>
</body>
</html>
