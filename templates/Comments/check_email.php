<?php
/**
 * After a comment is sent.
 *
 * @var \Cake\View\View $this
 * @var array{title: string, url: string} $subject
 */

$this->set(['metaTitle' => 'Check your email', 'seoOverride' => ['robots' => 'noindex']]);
?>
<div class="post panel">
    <h1>Check your email</h1>
    <p>We sent you a link. Open it to confirm your comment.</p>
    <p><a href="<?= h($subject['url']) ?>"><?= h($subject['title']) ?></a></p>
</div>
