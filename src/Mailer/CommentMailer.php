<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Mailer;

use Cake\Core\Configure;
use Cake\Mailer\Mailer;
use Cake\Routing\Router;
use TheMusicDev\CommentAnything\Model\Entity\Comment;
use TheMusicDev\CommentAnything\Subjects;

class CommentMailer extends Mailer
{
    /**
     * The two links a guest gets.
     *
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment Unconfirmed comment.
     * @return void
     */
    public function sendConfirmation(Comment $comment): void
    {
        $link = fn(string $action) => Router::url(['_name' => "comments.$action", 'token' => $comment->token], true);
        $title = Subjects::find($comment->foreign_type, $comment->foreign_key)['title'] ?? '';
        $site = (string)Configure::read('CommentAnything.siteName');
        $days = (int)Configure::read('CommentAnything.confirmDays');

        $this->from()
            ->setTo($comment->email)
            ->setSubject("Confirm your comment on $site")
            ->deliver(implode("\n", [
                "Someone, hopefully you, wrote a comment on \"$title\" with this address.",
                '',
                "Confirm it (the link works for $days days):",
                $link('confirm'),
                '',
                'It appears after it is approved. If it was not you, do nothing.',
                '',
                'Delete the comment, now or later:',
                $link('delete'),
            ]));
    }

    /**
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment Comment waiting for approval.
     * @return void
     */
    public function sendWaiting(Comment $comment): void
    {
        $title = Subjects::find($comment->foreign_type, $comment->foreign_key)['title'] ?? $comment->foreign_key;
        $where = Configure::read('CommentAnything.moderationUrl');

        $this->from()
            ->setTo((string)Configure::read('CommentAnything.ownerEmail'))
            ->setSubject('A comment is waiting for approval')
            ->deliver(implode("\n", [
                "{$comment->name} on \"$title\":",
                '',
                $comment->body,
                '',
                $where === null ? '' : 'Moderate: ' . Router::url($where, true),
            ]));
    }

    /**
     * @return $this
     */
    private function from()
    {
        $from = (string)Configure::read('CommentAnything.fromEmail');

        return $this->setFrom([$from => (string)Configure::read('CommentAnything.siteName') ?: $from]);
    }
}
