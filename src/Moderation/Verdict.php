<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Moderation;

/**
 * Ordered: a higher value is stricter.
 */
enum Verdict: int
{
    case Approve = 0;
    case Hold = 1;
    case Spam = 2;
}
