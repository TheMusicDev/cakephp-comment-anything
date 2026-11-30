<?php
/**
 * The page behind a confirm or delete link.
 *
 * @var \Cake\View\View $this
 * @var string $heading
 * @var string $text
 * @var string|null $button
 * @var array{title: string, url: string}|null $subject
 */

$this->set(['metaTitle' => $heading, 'seoOverride' => ['robots' => 'noindex']]);
// The address holds the token: keep it out of referrers.
$this->append('meta', '<meta name="referrer" content="no-referrer">');
?>
<div class="post panel">
    <h1><?= h($heading) ?></h1>
    <p><?= h($text) ?></p>
    <?php if ($button !== null) : ?>
        <?= $this->Form->create(null) ?>
            <?= $this->Form->button($button, ['class' => 'btn-solid theme-primary']) ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>
    <?php if ($subject !== null) : ?>
        <p><a href="<?= h($subject['url']) ?>"><?= h($subject['title']) ?></a></p>
    <?php endif; ?>
</div>
