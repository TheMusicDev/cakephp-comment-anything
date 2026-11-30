<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Moderation;

use Cake\Core\Configure;

class BlockedWords implements ModeratorInterface
{
    /**
     * @inheritDoc
     */
    public function check(Submission $submission): Verdict
    {
        $text = "$submission->name $submission->email $submission->body";
        foreach ((array)Configure::read('CommentAnything.blockedWords') as $word) {
            if (mb_stripos($text, (string)$word) !== false) {
                return Verdict::Hold;
            }
        }

        return Verdict::Approve;
    }
}
