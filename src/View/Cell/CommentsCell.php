<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\View\Cell;

use Cake\Core\Configure;
use Cake\View\Cell;
use TheMusicDev\CommentAnything\Model\Entity\Comment;

/**
 * A thing's thread and the form under it:
 * `<?= $this->cell('TheMusicDev/CommentAnything.Comments', [$type, $key]) ?>`
 */
class CommentsCell extends Cell
{
    /**
     * @param string $type Kind of thing.
     * @param string $key Which one.
     * @return void
     */
    public function display(string $type, string $key): void
    {
        /** @var \TheMusicDev\CommentAnything\Model\Table\CommentsTable $comments */
        $comments = $this->fetchTable('TheMusicDev/CommentAnything.Comments');
        $this->set([
            'type' => $type,
            'key' => $key,
            'thread' => $comments->thread($type, $key),
            'total' => $comments->counts($type, $key)[$key][Comment::APPROVED] ?? 0,
            'maxDepth' => Configure::read('CommentAnything.maxDepth'),
        ]);
    }
}
