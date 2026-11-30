<?php
/**
 * After the confirm button. No token in the address, so it can be counted.
 *
 * @var \Cake\View\View $this
 * @var array{title: string, url: string} $subject
 * @var bool $holdAll
 */

$this->set(['metaTitle' => 'Comment confirmed', 'seoOverride' => ['robots' => 'noindex']]);
$next = $holdAll ? 'is waiting for approval.' : 'is confirmed. It may wait for approval before it shows.';
?>
<div class="post panel">
    <h1>Thank you</h1>
    <p>Your comment <?= $next ?></p>
    <p><a href="<?= h($subject['url']) ?>"><?= h($subject['title']) ?></a></p>
</div>
