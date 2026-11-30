<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Moderation;

use Cake\Core\Configure;

/**
 * Sent sooner than a person could. Without JavaScript the time is unknown, and
 * the comment is only held.
 */
class TooFast implements ModeratorInterface
{
    /**
     * @inheritDoc
     */
    public function check(Submission $submission): Verdict
    {
        $least = (float)Configure::read('CommentAnything.minSeconds');

        return $submission->seconds === null || $submission->seconds < $least ? Verdict::Hold : Verdict::Approve;
    }
}
