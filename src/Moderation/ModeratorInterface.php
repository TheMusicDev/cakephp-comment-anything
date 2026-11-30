<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Moderation;

interface ModeratorInterface
{
    /**
     * @param \TheMusicDev\CommentAnything\Moderation\Submission $submission What was sent.
     * @return \TheMusicDev\CommentAnything\Moderation\Verdict
     */
    public function check(Submission $submission): Verdict;
}
