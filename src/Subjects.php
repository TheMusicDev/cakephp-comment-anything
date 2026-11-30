<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything;

use Cake\Core\Configure;

class Subjects
{
    /**
     * @param string $type Kind of thing.
     * @param string $key Which one.
     * @return array{title: string, url: string}|null
     */
    public static function find(string $type, string $key): ?array
    {
        $class = ((array)Configure::read('CommentAnything.subjects'))[$type] ?? null;
        if ($class === null) {
            return null;
        }
        $subject = new $class();
        assert($subject instanceof SubjectInterface);

        return $subject->find($key);
    }
}
