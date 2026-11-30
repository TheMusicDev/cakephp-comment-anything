<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything;

use Cake\Core\Configure;
use Cake\I18n\DateTime;
use Cake\Log\Log;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Utility\Security;
use Cake\Validation\Validator;
use Exception;
use TheMusicDev\CommentAnything\Model\Entity\Comment;
use TheMusicDev\CommentAnything\Moderation\ModeratorInterface;
use TheMusicDev\CommentAnything\Moderation\Submission;
use TheMusicDev\CommentAnything\Moderation\Verdict;

/**
 * Takes one comment: checks it, saves it and sends the mail.
 */
class Intake
{
    use LocatorAwareTrait;

    /**
     * @param array<array-key, mixed> $data Form fields: name, email, body, website (trap), seconds.
     * @param string $type Kind of thing.
     * @param string $key Which one.
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment|null $parent Comment answered.
     * @param string $ip Sender's address; only a keyed hash is kept.
     * @param array{name: string, email: string, owner?: bool}|null $user Signed-in user.
     * @return list<string> What is wrong; empty when taken (spam is taken too, silently).
     */
    public function submit(
        array $data,
        string $type,
        string $key,
        ?Comment $parent,
        string $ip,
        ?array $user = null,
    ): array {
        $text = fn(string $field) => is_string($data[$field] ?? null) ? trim($data[$field]) : '';
        $name = $user['name'] ?? $text('name');
        $email = mb_strtolower($user['email'] ?? $text('email'));
        $body = str_replace("\r\n", "\n", $text('body'));

        $errors = $this->validate($name, $email, $body, $user !== null);
        if ($errors !== []) {
            return $errors;
        }

        /** @var \TheMusicDev\CommentAnything\Model\Table\CommentsTable $comments */
        $comments = $this->fetchTable('TheMusicDev/CommentAnything.Comments');
        $comments->deleteAll([
            'state' => Comment::UNCONFIRMED,
            'created <' => DateTime::now()->subDays((int)Configure::read('CommentAnything.confirmDays')),
        ]);

        $hash = hash_hmac('sha256', $ip, Security::getSalt());
        $hourAgo = DateTime::now()->subHours(1);
        $limit = (int)Configure::read('CommentAnything.perHour');
        foreach (['ip_hash' => $hash, 'email' => $email] as $column => $value) {
            $recent = [$column => $value, 'created >' => $hourAgo];
            if ($user === null && $comments->find()->where($recent)->count() >= $limit) {
                return ['Too many comments in the last hour. Try again later.'];
            }
        }

        $seconds = $text('seconds');
        $open = is_numeric($seconds) ? (float)$seconds : null;
        $verdict = $user === null
            ? $this->judge(new Submission($name, $email, $body, $text('website'), $open))
            : Verdict::Hold;
        $owner = (bool)($user['owner'] ?? false);

        /** @var \TheMusicDev\CommentAnything\Model\Entity\Comment $comment */
        $comment = $comments->newEntity([], ['validate' => false]);
        $comment->patch([
            'foreign_type' => $type,
            'foreign_key' => $key,
            'parent_id' => $parent?->id,
            'name' => $name,
            'email' => $email,
            'body' => $body,
            'ip_hash' => $hash,
            'is_owner' => $owner,
            'held' => !$owner && ((bool)Configure::read('CommentAnything.holdAll') || $verdict !== Verdict::Approve),
            'token' => bin2hex(random_bytes(32)),
            'state' => match (true) {
                $verdict === Verdict::Spam => Comment::SPAM,
                $user === null => Comment::UNCONFIRMED,
                $owner => Comment::APPROVED,
                default => Comment::PENDING,
            },
        ]);
        $comments->saveOrFail($comment);

        if ($comment->state === Comment::APPROVED) {
            $comments->announce('approved', $comment);
        } elseif ($comment->state === Comment::PENDING) {
            $this->waiting($comment);
        } elseif ($comment->state === Comment::UNCONFIRMED) {
            // Spam gets no mail: the form must not be a way to send any.
            try {
                (new Mail())->send(Mail::CONFIRM, $comment);
            } catch (Exception $e) {
                Log::error('Comment confirmation not sent: ' . $e->getMessage());
                $comments->deleteOrFail($comment);

                return ['We could not send the email. Try again later.'];
            }
        }

        return [];
    }

    /**
     * The commenter proved the address.
     *
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment Unconfirmed comment.
     * @return void
     */
    public function confirm(Comment $comment): void
    {
        if ($comment->state !== Comment::UNCONFIRMED) {
            return;
        }
        /** @var \TheMusicDev\CommentAnything\Model\Table\CommentsTable $comments */
        $comments = $this->fetchTable('TheMusicDev/CommentAnything.Comments');
        $comment->confirmed = DateTime::now();
        $comment->state = Comment::PENDING;
        $comments->saveOrFail($comment);
        if ($comment->held) {
            $this->waiting($comment);
        } else {
            $comments->approve($comment);
        }
    }

    /**
     * @param \TheMusicDev\CommentAnything\Model\Entity\Comment $comment Pending comment.
     * @return void
     */
    private function waiting(Comment $comment): void
    {
        /** @var \TheMusicDev\CommentAnything\Model\Table\CommentsTable $comments */
        $comments = $this->fetchTable('TheMusicDev/CommentAnything.Comments');
        $comments->announce('waiting', $comment);
        try {
            (new Mail())->send(Mail::WAITING, $comment);
        } catch (Exception $e) {
            // The comment is saved and listed for the owner either way.
            Log::error('Comment notice not sent: ' . $e->getMessage());
        }
    }

    /**
     * @param \TheMusicDev\CommentAnything\Moderation\Submission $submission What was sent.
     * @return \TheMusicDev\CommentAnything\Moderation\Verdict The strictest answer.
     */
    private function judge(Submission $submission): Verdict
    {
        $verdict = Verdict::Approve;
        foreach ((array)Configure::read('CommentAnything.moderators') as $class) {
            $moderator = new $class();
            assert($moderator instanceof ModeratorInterface);
            $answer = $moderator->check($submission);
            $verdict = $answer->value > $verdict->value ? $answer : $verdict;
        }

        return $verdict;
    }

    /**
     * @param string $name Name.
     * @param string $email Address.
     * @param string $body Text.
     * @param bool $signedIn Name and address come from the app.
     * @return list<string>
     */
    private function validate(string $name, string $email, string $body, bool $signedIn): array
    {
        $nameMax = (int)Configure::read('CommentAnything.nameMax');
        $bodyMax = (int)Configure::read('CommentAnything.bodyMax');
        $validator = (new Validator())
            ->notEmptyString('body', 'Write a comment.')
            ->maxLength('body', $bodyMax, "Keep the comment under $bodyMax characters.");
        if (!$signedIn) {
            $reserved = array_map(mb_strtolower(...), (array)Configure::read('CommentAnything.reservedNames'));
            $validator
                ->notEmptyString('name', 'Enter your name.')
                ->maxLength('name', $nameMax, "Keep the name under $nameMax characters.")
                ->add('name', 'free', [
                    'rule' => fn(string $value) => !in_array(mb_strtolower($value), $reserved, true),
                    'message' => 'That name is taken. Use another.',
                ])
                ->email('email', false, 'That email address does not look right.')
                ->notEmptyString('email', 'Enter your email address.');
        }

        $errors = [];
        foreach ($validator->validate(compact('name', 'email', 'body')) as $messages) {
            // One message a field is enough.
            $errors[] = implode(' ', array_slice(array_filter((array)$messages, is_string(...)), 0, 1));
        }

        return $errors;
    }
}
