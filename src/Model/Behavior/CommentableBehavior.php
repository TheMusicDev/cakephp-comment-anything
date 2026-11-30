<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Model\Behavior;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Behavior;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Comments for the records of a table:
 * `$this->addBehavior('TheMusicDev/CommentAnything.Commentable', ['type' => 'product'])`.
 * `field` names what goes in the comment's key (default: the primary key).
 */
class CommentableBehavior extends Behavior
{
    use LocatorAwareTrait;

    protected array $_defaultConfig = ['type' => '', 'field' => 'id'];

    /**
     * @param \Cake\Datasource\EntityInterface $record Record.
     * @return list<\TheMusicDev\CommentAnything\Model\Entity\Comment> Its thread.
     */
    public function commentThread(EntityInterface $record): array
    {
        /** @var \TheMusicDev\CommentAnything\Model\Table\CommentsTable $comments */
        $comments = $this->fetchTable('TheMusicDev/CommentAnything.Comments');

        $key = (string)$record->get((string)$this->getConfig('field'));

        return $comments->thread((string)$this->getConfig('type'), $key);
    }
}
