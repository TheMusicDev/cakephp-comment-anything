<?php
/**
 * @var \Cake\View\View $this
 * @var string $type
 * @var string $key
 * @var list<\TheMusicDev\CommentAnything\Model\Entity\Comment> $thread
 * @var int|null $maxDepth
 * @var int $total
 */
$first = ['comments' => $thread, 'depth' => 1, 'type' => $type, 'key' => $key, 'maxDepth' => $maxDepth];
?>
<section class="ca-comments" id="comments">
    <h2>Comments<?= $total > 0 ? " ($total)" : '' ?></h2>
    <?php if ($thread === []) : ?>
        <p class="ca-empty">No comments yet.</p>
    <?php else : ?>
        <?= $this->element('TheMusicDev/CommentAnything.thread', $first) ?>
    <?php endif; ?>
    <div class="ca-new">
        <h3>Add a comment</h3>
        <?= $this->element('TheMusicDev/CommentAnything.form', ['type' => $type, 'key' => $key, 'parent' => null]) ?>
    </div>
</section>
<?= $this->Html->script('TheMusicDev/CommentAnything.comments', ['defer' => true]) ?>
