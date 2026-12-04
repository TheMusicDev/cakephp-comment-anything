<?php
declare(strict_types=1);

namespace CommentAnythingTestApp\Subject;

use TheMusicDev\CommentAnything\SubjectInterface;

/**
 * The kind of thing the tests comment on: two pages, and one that takes no comments.
 */
class ThingsSubject implements SubjectInterface
{
    /**
     * @inheritDoc
     */
    public function find(string $key): ?array
    {
        return match ($key) {
            'first' => ['title' => 'First thing', 'url' => 'http://localhost/things/first'],
            'second' => ['title' => 'Second thing', 'url' => 'http://localhost/things/second'],
            default => null,
        };
    }
}
