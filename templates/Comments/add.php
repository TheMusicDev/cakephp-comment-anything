<?php
/**
 * The form on its own page: without JavaScript, and when something was wrong.
 *
 * @var \Cake\View\View $this
 * @var string $type
 * @var string $key
 * @var array{title: string, url: string} $subject
 * @var \TheMusicDev\CommentAnything\Model\Entity\Comment|null $parent
 * @var list<string> $errors
 */

$heading = $parent === null ? 'Add a comment' : "Reply to {$parent->name}";
$this->set(['metaTitle' => $heading, 'seoOverride' => ['robots' => 'noindex']]);
?>
<div class="post panel ca-comments">
    <h1><?= h($heading) ?></h1>
    <p>On <a href="<?= h($subject['url']) ?>"><?= h($subject['title']) ?></a></p>
    <?php foreach ($errors as $error) : ?>
        <p class="message error" role="alert"><?= h($error) ?></p>
    <?php endforeach; ?>
    <?php if ($parent !== null) : ?>
        <blockquote><p><?= nl2br(h($parent->body)) ?></p></blockquote>
    <?php endif; ?>
    <?= $this->element('TheMusicDev/CommentAnything.form', compact('type', 'key', 'parent')) ?>
</div>
<?= $this->Html->script('TheMusicDev/CommentAnything.comments', ['defer' => true]) ?>
