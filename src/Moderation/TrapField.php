<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Moderation;

/**
 * Bots fill in every field, the hidden one too.
 */
class TrapField implements ModeratorInterface
{
    /**
     * @inheritDoc
     */
    public function check(Submission $submission): Verdict
    {
        return $submission->trap === '' ? Verdict::Approve : Verdict::Spam;
    }
}
