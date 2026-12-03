<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Controller;

use Cake\Controller\Controller;
use Cake\Core\Configure;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use TheMusicDev\CommentAnything\Intake;
use TheMusicDev\CommentAnything\Model\Entity\Comment;
use TheMusicDev\CommentAnything\Model\Table\CommentsTable;
use TheMusicDev\CommentAnything\Subjects;

/**
 * The comment and reply form on its own page, and the pages behind the links in
 * the email. Those only show a button: mail scanners open links.
 */
class CommentsController extends Controller
{
    /**
     * @param \Cake\Event\EventInterface<\Cake\Controller\Controller> $event Event.
     * @return void
     */
    public function beforeRender(EventInterface $event): void
    {
        $this->response = $this->response->withHeader('X-Robots-Tag', 'noindex');
        // Some of these addresses hold a private token. Only the two that count comments are measured.
        $counted = in_array($this->request->getParam('action'), ['checkEmail', 'confirmed'], true);
        $this->set('noAnalytics', !$counted);
    }

    /**
     * @param string $type Kind of thing.
     * @param string $key Which one.
     * @return \Cake\Http\Response|null
     */
    public function add(string $type, string $key): ?Response
    {
        $subject = Subjects::find($type, $key) ?? throw new NotFoundException();
        $parent = null;
        $parentId = $this->request->getData('parent_id') ?: $this->request->getQuery('parent');
        if ($parentId) {
            $parent = $this->comments()->replyTarget($type, $key, is_scalar($parentId) ? (int)$parentId : 0)
                ?? throw new NotFoundException();
        }

        $errors = [];
        if ($this->request->is('post')) {
            $user = $this->signedIn();
            $errors = (new Intake())->submit(
                (array)$this->request->getData(),
                $type,
                $key,
                $parent,
                $this->request->clientIp(),
                $user,
            );
            if ($errors === []) {
                $checkEmail = ['_name' => 'comments.check-email', 'type' => $type, 'key' => $key];

                return $this->redirect($user === null ? $checkEmail : $subject['url']);
            }
        }
        $this->set(compact('type', 'key', 'subject', 'parent', 'errors'));

        return null;
    }

    /**
     * @param string $type Kind of thing.
     * @param string $key Which one.
     * @return void
     */
    public function checkEmail(string $type, string $key): void
    {
        $this->set('subject', Subjects::find($type, $key) ?? throw new NotFoundException());
    }

    /**
     * @param string $type Kind of thing.
     * @param string $key Which one.
     * @return void
     */
    public function confirmed(string $type, string $key): void
    {
        $this->set('subject', Subjects::find($type, $key) ?? throw new NotFoundException());
        $this->set('holdAll', (bool)Configure::read('CommentAnything.holdAll'));
    }

    /**
     * @param string $token From the email.
     * @return \Cake\Http\Response|null
     */
    public function confirm(string $token): ?Response
    {
        $comment = $this->byToken($token);
        $days = (int)Configure::read('CommentAnything.confirmDays');
        if ($comment->state === Comment::UNCONFIRMED && $comment->created < DateTime::now()->subDays($days)) {
            throw new NotFoundException();
        }
        // Only the first press moves on, so a comment is counted once.
        if ($this->request->is('post') && $comment->state === Comment::UNCONFIRMED) {
            (new Intake())->confirm($comment);

            return $this->redirect([
                '_name' => 'comments.confirmed',
                'type' => $comment->foreign_type,
                'key' => $comment->foreign_key,
            ])?->withHeader('Referrer-Policy', 'no-referrer');
        }

        $done = $comment->state !== Comment::UNCONFIRMED;
        $this->token(
            $comment,
            $done ? 'Thank you' : 'Confirm your comment',
            match (true) {
                !$done => 'One click and it is sent in.',
                $comment->state === Comment::APPROVED => 'Your comment is published.',
                default => 'Your comment is waiting for approval.',
            },
            $done ? null : 'Confirm comment',
        );

        return null;
    }

    /**
     * @param string $token From the email.
     * @return void
     */
    public function delete(string $token): void
    {
        $comment = $this->byToken($token);
        $done = $this->request->is('post');
        if ($done) {
            $this->comments()->remove($comment);
        }
        $this->token(
            $comment,
            $done ? 'Your comment is deleted' : 'Delete your comment',
            $done
                ? 'Its text, your name and your address are erased.'
                : 'This erases the comment, your name and your address.',
            $done ? null : 'Delete comment',
        );
    }

    /**
     * The signed-in user, when the app has one and the post came from this site:
     * the form has no CSRF token, so nothing else may act as them.
     *
     * @return array{name: string, email: string, owner?: bool}|null
     */
    private function signedIn(): ?array
    {
        $user = Configure::read('CommentAnything.user');
        if (!is_callable($user) || $this->request->getHeaderLine('Sec-Fetch-Site') !== 'same-origin') {
            return null;
        }

        return $user($this->request);
    }

    /**
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment Comment.
     * @param string $heading Heading.
     * @param string $text Line under it.
     * @param string|null $button Button, until pressed.
     * @return void
     */
    private function token(Comment $comment, string $heading, string $text, ?string $button): void
    {
        $subject = Subjects::find($comment->foreign_type, $comment->foreign_key);
        $this->set(compact('heading', 'text', 'button', 'subject'));
        $this->response = $this->response->withHeader('Referrer-Policy', 'no-referrer');
        $this->viewBuilder()->setTemplate('token');
    }

    /**
     * @param string $token From the email.
     * @return \TheMusicDev\CommentAnything\Model\Entity\Comment
     */
    private function byToken(string $token): Comment
    {
        /** @var \TheMusicDev\CommentAnything\Model\Entity\Comment $comment */
        $comment = $this->comments()->find()->where(['token' => $token])->firstOrFail();

        return $comment;
    }

    /**
     * @return \TheMusicDev\CommentAnything\Model\Table\CommentsTable
     */
    private function comments(): CommentsTable
    {
        /** @var \TheMusicDev\CommentAnything\Model\Table\CommentsTable $table */
        $table = $this->fetchTable('TheMusicDev/CommentAnything.Comments');

        return $table;
    }
}
