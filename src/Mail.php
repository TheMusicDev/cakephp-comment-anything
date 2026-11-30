<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything;

use Cake\Core\Configure;
use Cake\ORM\Locator\LocatorAwareTrait;
use TheMusicDev\CommentAnything\Mailer\CommentMailer;
use TheMusicDev\CommentAnything\Model\Entity\Comment;

/**
 * Sends now, or leaves it to the queue worker.
 */
class Mail
{
    use LocatorAwareTrait;

    public const CONFIRM = 'confirm';
    public const WAITING = 'waiting';

    /**
     * @param string $kind CONFIRM or WAITING.
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment About which.
     * @return void
     * @throws \Exception When sent now and the message cannot be sent.
     */
    public function send(string $kind, Comment $comment): void
    {
        if ($kind === self::WAITING && !Configure::read('CommentAnything.ownerEmail')) {
            return;
        }
        if (Configure::read('CommentAnything.queue')) {
            // The id only, so no address or token sits in the queue table.
            $this->fetchTable('Queue.QueuedJobs')
                ->createJob('TheMusicDev/CommentAnything.CommentMail', ['kind' => $kind, 'id' => $comment->id]);

            return;
        }
        $this->deliver($kind, $comment);
    }

    /**
     * @param string $kind CONFIRM or WAITING.
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment About which.
     * @return void
     */
    public function deliver(string $kind, Comment $comment): void
    {
        // Moved on since: nothing to say.
        $mailer = new CommentMailer('default');
        if ($kind === self::CONFIRM && $comment->state === Comment::UNCONFIRMED) {
            $mailer->sendConfirmation($comment);
        } elseif ($kind === self::WAITING && $comment->state === Comment::PENDING) {
            $mailer->sendWaiting($comment);
        }
    }
}
