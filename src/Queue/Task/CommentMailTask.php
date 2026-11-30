<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Queue\Task;

use Queue\Queue\Task;
use TheMusicDev\CommentAnything\Mail;
use TheMusicDev\CommentAnything\Model\Entity\Comment;

class CommentMailTask extends Task
{
    /**
     * @param array<string, mixed> $data `kind` and comment `id`.
     * @param int $jobId Job id.
     * @return void
     */
    public function run(array $data, int $jobId): void
    {
        $comment = $this->fetchTable('TheMusicDev/CommentAnything.Comments')->find()
            ->where(['id' => (int)($data['id'] ?? 0)])
            ->first();
        // Gone since it was queued. An exception from sending fails the job, and the queue tries again.
        if ($comment instanceof Comment) {
            (new Mail())->deliver((string)($data['kind'] ?? ''), $comment);
        }
    }
}
