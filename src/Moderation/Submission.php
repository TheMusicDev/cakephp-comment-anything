<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Moderation;

/**
 * A comment as it arrived.
 */
final class Submission
{
    /**
     * @param string $name Name given.
     * @param string $email Address given.
     * @param string $body Text.
     * @param string $trap The hidden field people never see.
     * @param float|null $seconds Time the form was open, or null when the browser did not say.
     */
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $body,
        public readonly string $trap = '',
        public readonly ?float $seconds = null,
    ) {
    }
}
