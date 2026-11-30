<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Moderation;

use Cake\Core\Configure;

class LinkLimit implements ModeratorInterface
{
    /**
     * @inheritDoc
     */
    public function check(Submission $submission): Verdict
    {
        $links = (int)preg_match_all('#https?://|\bwww\.#i', $submission->name . ' ' . $submission->body);

        return $links > (int)Configure::read('CommentAnything.maxLinks') ? Verdict::Hold : Verdict::Approve;
    }
}
