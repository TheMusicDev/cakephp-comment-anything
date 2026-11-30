<?php
/**
 * Plain HTML with no CSRF token, so pages carrying it can be cached.
 *
 * @var \Cake\View\View $this
 * @var string $type
 * @var string $key
 * @var \TheMusicDev\CommentAnything\Model\Entity\Comment|null $parent
 */

use Cake\Core\Configure;

// What was typed, to put back after a problem.
$value = function (string $field): string {
    $entered = $this->getRequest()->getData($field);

    return h(is_string($entered) ? $entered : '');
};
$nameMax = (int)Configure::read('CommentAnything.nameMax');
$bodyMax = (int)Configure::read('CommentAnything.bodyMax');
$action = $this->Url->build(['_name' => 'comments.add', 'type' => $type, 'key' => $key]);
?>
<form class="ca-form" method="post" action="<?= $action ?>">
    <input type="hidden" name="parent_id" value="<?= $parent?->id ?>">
    <input type="hidden" name="seconds" value="">
    <div hidden><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <label class="form-label">Name
        <input class="form-control" type="text" name="name" required autocomplete="name"
            maxlength="<?= $nameMax ?>" value="<?= $value('name') ?>">
    </label>
    <label class="form-label">Email (not shown)
        <input class="form-control" type="email" name="email" required autocomplete="email"
            maxlength="254" value="<?= $value('email') ?>">
    </label>
    <label class="form-label">Comment
        <textarea class="form-control" name="body" required rows="5"
            maxlength="<?= $bodyMax ?>"><?= $value('body') ?></textarea>
    </label>
    <button class="btn-solid theme-primary" type="submit">Send</button>
    <p class="ca-note">We email you a link to confirm. The comment appears after it is approved.</p>
</form>
