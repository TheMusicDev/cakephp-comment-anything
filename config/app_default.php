<?php

use TheMusicDev\CommentAnything\Moderation\BlockedWords;
use TheMusicDev\CommentAnything\Moderation\LinkLimit;
use TheMusicDev\CommentAnything\Moderation\TooFast;
use TheMusicDev\CommentAnything\Moderation\TrapField;

return [
    'CommentAnything' => [
        // Type => class implementing TheMusicDev\CommentAnything\SubjectInterface.
        'subjects' => [],
        // How deep a thread may go, counting the first comment. Null: no limit.
        'maxDepth' => null,
        'nameMax' => 50,
        'bodyMax' => 5000,
        // Names guests may not use.
        'reservedNames' => ['admin'],
        // Comments an hour for one IP address, and for one email address.
        'perHour' => 5,
        // Days a confirmation link works. Unconfirmed comments are then deleted.
        'confirmDays' => 7,
        // Classes implementing Moderation\ModeratorInterface. The strictest answer wins.
        'moderators' => [TrapField::class, TooFast::class, LinkLimit::class, BlockedWords::class],
        // True: every comment waits for approval, whatever the moderators say.
        'holdAll' => true,
        'minSeconds' => 3,
        'maxLinks' => 2,
        'blockedWords' => [],
        // Mail. `ownerEmail` gets one notice per waiting comment; empty for none.
        'fromEmail' => '',
        'siteName' => '',
        'ownerEmail' => '',
        // Where the owner moderates: anything Router::url() takes.
        'moderationUrl' => null,
        // True: mail goes through dereuromark/cakephp-queue.
        'queue' => false,
        // Callable (ServerRequest): ?array{name: string, email: string, owner?: bool} for signed-in users.
        'user' => null,
        // Route middleware for the pages behind the emailed links (they need CSRF), and for the rest.
        'tokenMiddleware' => [],
        'routeMiddleware' => [],
    ],
];
