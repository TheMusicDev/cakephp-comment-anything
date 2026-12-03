<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Test\TestCase;

use Cake\Core\Configure;
use Cake\TestSuite\TestCase;
use TheMusicDev\CommentAnything\Model\Entity\Comment;
use TheMusicDev\CommentAnything\Model\Table\CommentsTable;

class CommentsTest extends TestCase
{
    private CommentsTable $comments;

    protected function setUp(): void
    {
        parent::setUp();
        /** @var \TheMusicDev\CommentAnything\Model\Table\CommentsTable $comments */
        $comments = $this->fetchTable('TheMusicDev/CommentAnything.Comments');
        $this->comments = $comments;
        $this->comments->deleteAll([]);
    }

    protected function tearDown(): void
    {
        $this->comments->deleteAll([]);
        parent::tearDown();
    }

    public function testThreadShowsApprovedAndKeepsAGapWhereRepliesNeedOne(): void
    {
        $first = $this->comment('first', null);
        $reply = $this->comment('reply', $first->id);
        $this->comment('waiting', null, Comment::PENDING);
        $alone = $this->comment('alone', null);

        $this->comments->remove($first);
        $this->comments->remove($alone);

        $thread = $this->comments->thread('thing', 'a');
        $this->assertCount(1, $thread, 'removed with no replies, and unapproved, are not shown');
        $this->assertSame(Comment::REMOVED, $thread[0]->state);
        $this->assertSame('', $thread[0]->body);
        $this->assertSame('', $thread[0]->email);
        $this->assertNull($thread[0]->token);
        $this->assertSame($reply->id, $thread[0]->replies[0]->id);
        $this->assertSame([], $this->comments->thread('other', 'a'));
    }

    public function testDepthLimitIsASetting(): void
    {
        $first = $this->comment('first', null);
        $second = $this->comment('second', $first->id);

        $this->assertNotNull($this->comments->replyTarget('thing', 'a', $second->id), 'no limit by default');
        Configure::write('CommentAnything.maxDepth', 2);
        $this->assertNull($this->comments->replyTarget('thing', 'a', $second->id));
        $this->assertNotNull($this->comments->replyTarget('thing', 'a', $first->id));
        $this->assertNull($this->comments->replyTarget('thing', 'b', $first->id), 'not another thing\'s comment');
    }

    public function testBehaviorGivesARecordItsThread(): void
    {
        $this->comment('first', null);
        $table = $this->fetchTable('Things', ['className' => 'Cake\ORM\Table', 'table' => 'comments']);
        $table->addBehavior('TheMusicDev/CommentAnything.Commentable', ['type' => 'thing', 'field' => 'slug']);
        /** @var \TheMusicDev\CommentAnything\Model\Behavior\CommentableBehavior $behavior */
        $behavior = $table->getBehavior('Commentable');

        $thread = $behavior->commentThread($table->newEntity(['slug' => 'a'], ['validate' => false])->set('slug', 'a'));
        $this->assertSame('first', $thread[0]->body);
    }

    private function comment(string $body, ?int $parent, string $state = Comment::APPROVED): Comment
    {
        /** @var \TheMusicDev\CommentAnything\Model\Entity\Comment $comment */
        $comment = $this->comments->newEntity([], ['validate' => false]);
        $comment->patch([
            'foreign_type' => 'thing', 'foreign_key' => 'a', 'parent_id' => $parent, 'name' => 'N',
            'email' => 'n@example.test', 'body' => $body, 'state' => $state, 'token' => bin2hex(random_bytes(32)),
        ]);

        return $this->comments->saveOrFail($comment);
    }
}
