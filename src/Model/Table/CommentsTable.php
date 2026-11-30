<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Model\Table;

use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use TheMusicDev\CommentAnything\Model\Entity\Comment;

/**
 * Comments and what can be done with one. Events, each with `comment`:
 * `CommentAnything.waiting`, `CommentAnything.approved`, `CommentAnything.removed`
 * (it stopped being shown).
 */
class CommentsTable extends Table
{
    /**
     * @param array<string, mixed> $config Table config.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('comments');
        $this->setEntityClass(Comment::class);
        $this->addBehavior('Timestamp');
    }

    /**
     * @param string $type Kind of thing.
     * @param string $key Which one.
     * @return list<\TheMusicDev\CommentAnything\Model\Entity\Comment> Top comments, each with `replies`,
     *   oldest first. One that is not shown stays as a gap while it has shown replies.
     */
    public function thread(string $type, string $key): array
    {
        // ponytail: loads a thing's whole thread; page it if one ever holds thousands.
        /** @var list<\TheMusicDev\CommentAnything\Model\Entity\Comment> $all */
        $all = $this->find()
            ->where(['foreign_type' => $type, 'foreign_key' => $key])
            ->orderByAsc('created')->orderByAsc('id')
            ->all()->toList();
        $children = [];
        foreach ($all as $comment) {
            $children[(int)$comment->parent_id][] = $comment;
        }
        $build = function (int $parent) use (&$build, $children): array {
            $shown = [];
            foreach ($children[$parent] ?? [] as $comment) {
                $comment->replies = $build($comment->id);
                if ($comment->state === Comment::APPROVED || $comment->replies !== []) {
                    $shown[] = $comment;
                }
            }

            return $shown;
        };

        return $build(0);
    }

    /**
     * @param \Cake\ORM\Query\SelectQuery<\TheMusicDev\CommentAnything\Model\Entity\Comment> $query Query.
     * @param string $state One of the Comment states.
     * @return \Cake\ORM\Query\SelectQuery<\TheMusicDev\CommentAnything\Model\Entity\Comment>
     */
    public function findInState(SelectQuery $query, string $state): SelectQuery
    {
        return $query->where([$this->aliasField('state') => $state])
            ->orderBy([$this->aliasField('created') => 'DESC', $this->aliasField('id') => 'DESC']);
    }

    /**
     * @param string $type Kind of thing.
     * @param string|null $key One thing, or null for all of that kind.
     * @return array<string, array<string, int>> Key => state => how many.
     */
    public function counts(string $type, ?string $key = null): array
    {
        $query = $this->find();
        $query->select(['foreign_key', 'state', 'total' => $query->func()->count('*')])
            ->where(['foreign_type' => $type] + ($key === null ? [] : ['foreign_key' => $key]))
            ->groupBy(['foreign_key', 'state']);

        $counts = [];
        foreach ($query->all() as $row) {
            $counts[(string)$row->get('foreign_key')][(string)$row->get('state')] = (int)$row->get('total');
        }

        return $counts;
    }

    /**
     * How deep a comment sits: a first comment is 1.
     *
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment Comment.
     * @return int
     */
    public function depth(Comment $comment): int
    {
        $depth = 1;
        while ($comment->parent_id !== null) {
            /** @var \TheMusicDev\CommentAnything\Model\Entity\Comment $comment */
            $comment = $this->get($comment->parent_id);
            $depth++;
        }

        return $depth;
    }

    /**
     * The comment a reply may go under: shown, on the same thing, not too deep.
     *
     * @param string $type Kind of thing.
     * @param string $key Which one.
     * @param int $id Comment.
     * @return \TheMusicDev\CommentAnything\Model\Entity\Comment|null
     */
    public function replyTarget(string $type, string $key, int $id): ?Comment
    {
        /** @var \TheMusicDev\CommentAnything\Model\Entity\Comment|null $parent */
        $parent = $this->find()
            ->where(['id' => $id, 'foreign_type' => $type, 'foreign_key' => $key, 'state' => Comment::APPROVED])
            ->first();
        $max = Configure::read('CommentAnything.maxDepth');

        return $parent === null || ($max !== null && $this->depth($parent) >= (int)$max) ? null : $parent;
    }

    /**
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment Comment.
     * @return void
     */
    public function approve(Comment $comment): void
    {
        if (in_array($comment->state, [Comment::APPROVED, Comment::REMOVED], true)) {
            return;
        }
        $comment->state = Comment::APPROVED;
        $this->saveOrFail($comment);
        $this->announce('approved', $comment);
    }

    /**
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment Comment.
     * @return void
     */
    public function markSpam(Comment $comment): void
    {
        if ($comment->state === Comment::REMOVED) {
            return;
        }
        $shown = $comment->state === Comment::APPROVED;
        $comment->state = Comment::SPAM;
        $this->saveOrFail($comment);
        if ($shown) {
            $this->announce('removed', $comment);
        }
    }

    /**
     * Erases the text and everything about the writer. The row stays, so replies
     * keep their place.
     *
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment Comment.
     * @return void
     */
    public function remove(Comment $comment): void
    {
        $comment->patch([
            'state' => Comment::REMOVED,
            'name' => '',
            'email' => '',
            'body' => '',
            'token' => null,
            'ip_hash' => '',
            'is_owner' => false,
        ]);
        $this->saveOrFail($comment);
        $this->announce('removed', $comment);
    }

    /**
     * The owner's answer, shown at once.
     *
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $parent Comment answered.
     * @param string $name Owner's name.
     * @param string $body Text.
     * @return \TheMusicDev\CommentAnything\Model\Entity\Comment
     */
    public function reply(Comment $parent, string $name, string $body): Comment
    {
        /** @var \TheMusicDev\CommentAnything\Model\Entity\Comment $reply */
        $reply = $this->newEntity([], ['validate' => false]);
        $reply->patch([
            'foreign_type' => $parent->foreign_type,
            'foreign_key' => $parent->foreign_key,
            'parent_id' => $parent->id,
            'name' => $name,
            'email' => '',
            'body' => $body,
            'state' => Comment::APPROVED,
            'held' => false,
            'is_owner' => true,
        ]);
        $this->saveOrFail($reply);
        $this->announce('approved', $reply);

        return $reply;
    }

    /**
     * @param string $what Event.
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment Comment.
     * @return void
     */
    public function announce(string $what, Comment $comment): void
    {
        $this->getEventManager()->dispatch(new Event("CommentAnything.$what", $this, ['comment' => $comment]));
    }
}
