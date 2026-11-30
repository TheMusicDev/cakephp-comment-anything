<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything;

/**
 * One kind of thing that can be commented on. The app lists its classes in the
 * `CommentAnything.subjects` setting.
 */
interface SubjectInterface
{
    /**
     * @param string $key Which one.
     * @return array{title: string, url: string}|null Null when it does not exist or takes no comments.
     */
    public function find(string $key): ?array;
}
