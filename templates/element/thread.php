<?php
/**
 * One level of a thread; calls itself for the replies.
 *
 * @var \Cake\View\View $this
 * @var list<\TheMusicDev\CommentAnything\Model\Entity\Comment> $comments
 * @var int $depth
 * @var string $type
 * @var string $key
 * @var int|null $maxDepth
 * @var string|null $parentName Who these answer.
 */
$children = ['depth' => $depth + 1, 'type' => $type, 'key' => $key, 'maxDepth' => $maxDepth];
?>
<ol class="<?= $depth === 1 ? 'ca-thread' : 'ca-replies' ?>">
    <?php foreach ($comments as $comment) : ?>
        <li class="ca-comment" id="comment-<?= $comment->id ?>">
            <div class="ca-card<?= $comment->is_owner ? ' ca-by-owner' : '' ?>">
            <?php if ($comment->state !== 'approved') : ?>
                <p class="ca-removed">Comment removed</p>
            <?php else : ?>
                <p class="ca-meta">
                    <strong class="ca-name"><?= h($comment->name) ?></strong>
                    <?php if ($comment->is_owner) : ?>
                        <span class="ca-owner">Author</span>
                    <?php endif; ?>
                    <?php if (!empty($parentName)) : ?>
                        <span class="ca-to">replying to <?= h($parentName) ?></span>
                    <?php endif; ?>
                    <time datetime="<?= h($comment->created->toIso8601String()) ?>">
                        <?= h($comment->created->i18nFormat('MMM d, y')) ?>
                    </time>
                </p>
                <p class="ca-body"><?= nl2br(h($comment->body)) ?></p>
                <?php if ($maxDepth === null || $depth < $maxDepth) : ?>
                    <?php
                    $reply = ['_name' => 'comments.add', 'type' => $type, 'key' => $key];
                    $reply['?'] = ['parent' => $comment->id];
                    ?>
                    <p class="ca-actions">
                        <a class="ca-reply" rel="nofollow" data-parent="<?= $comment->id ?>"
                            href="<?= $this->Url->build($reply) ?>">Reply</a>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
            </div>
            <?php if ($comment->replies !== []) : ?>
                <?php $replies = ['comments' => $comment->replies, 'parentName' => $comment->name] + $children; ?>
                <?= $this->element('TheMusicDev/CommentAnything.thread', $replies) ?>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>
