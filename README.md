# TheMusicDev/CommentAnything

Comments on anything: a type and a key. Threads, email confirmation, moderation. The plugin holds the data and rules; the app builds its admin screens and styling.

## Setup

```bash
bin/cake plugin load TheMusicDev/CommentAnything
bin/cake migrations migrate -p TheMusicDev/CommentAnything
```

Say what takes comments with one class per type:

```php
// config/app.php
'CommentAnything' => [
    'subjects' => ['article' => \App\Comments\ArticleSubject::class], // implements SubjectInterface
    'fromEmail' => 'support@example.com',
    'siteName' => 'Example',
    'ownerEmail' => 'support@example.com',
    'tokenMiddleware' => ['csrf'], // route middleware with CSRF, for the emailed links
],
```

Put the thread and form on a page:

```php
<?= $this->cell('TheMusicDev/CommentAnything.Comments', ['article', $slug]) ?>
```

For database records, `addBehavior('TheMusicDev/CommentAnything.Commentable', ['type' => 'product'])` gives `commentThread($record)`; `field` picks what goes in the key (default: the id).

## How a comment gets in

- Guests give a name and email, and open a link to confirm. With `holdAll` (default) it then waits for approval
- Moderators (`moderators` setting, `ModeratorInterface`) answer approve, hold or spam; the strictest wins. Included: hidden trap field (spam), sent too fast or without JavaScript (hold), too many links (hold), blocked words (hold)
- Spam is stored, gets the same answer as anything else and **no email**
- `perHour` comments per IP address and per email address
- The confirmation link works `confirmDays` days; unconfirmed comments are deleted after that, when the next comment is sent. The delete link does not expire and erases the text, name, address and IP hash

## Counting

After sending, a guest lands on `/comments/check-email/{type}/{key}`; after confirming, on `/comments/confirmed/{type}/{key}`. Page statistics can count both per thing.

**Warning: your layout must honor `noAnalytics`.** The confirm and delete pages carry the commenter's token in their address, and anyone holding that token can confirm or erase the comment. Every page of the plugin other than the two above sets the `noAnalytics` view variable. The plugin only sets it: your layout has to skip all analytics and other third-party tracking scripts when it is true, or those scripts will receive the token.

With `themusicdev/analytics`, that means both calls:

```php
<?= $this->get('noAnalytics') ? '' : $this->Analytics->head() ?>
<?= $this->get('noAnalytics') ? '' : $this->Analytics->bodyEnd() ?>
```

## CSRF and caching

The form is plain HTML with no CSRF token, so the page carrying it can be cached and sets no cookie. For the same reason a signed-in user (the `user` setting) is trusted only on a same-origin post (`Sec-Fetch-Site`). Emailed links only show a button; nothing changes on a GET.

## For the app

- Table `TheMusicDev/CommentAnything.Comments`: `thread()`, `find('inState', state: ...)`, `approve()`, `markSpam()`, `remove()`, `reply()`
- Events with `comment`: `CommentAnything.waiting`, `.approved`, `.removed`. Purge cached pages on the last two
- Templates are plain markup with class names starting `ca-`; override them in `templates/plugin/TheMusicDev/CommentAnything/`
- `queue => true` sends mail through `dereuromark/cakephp-queue`
- All settings, with defaults: [config/app_default.php](config/app_default.php)

## Not built

Turnstile, reply and approval emails, closing comments: see the app's `docs/comments.md`.
