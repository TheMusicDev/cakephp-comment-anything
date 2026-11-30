<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $foreign_type
 * @property string $foreign_key
 * @property int|null $parent_id
 * @property string $name
 * @property string $email
 * @property string $body
 * @property string $state
 * @property bool $held
 * @property bool $is_owner
 * @property string|null $token
 * @property string $ip_hash
 * @property \Cake\I18n\DateTime|null $confirmed
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property list<\TheMusicDev\CommentAnything\Model\Entity\Comment> $replies
 */
class Comment extends Entity
{
    public const UNCONFIRMED = 'unconfirmed';
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const SPAM = 'spam';
    public const REMOVED = 'removed';

    /**
     * Rows are built by the plugin, never straight from a request.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = ['*' => true, 'id' => false];

    protected array $_hidden = ['email', 'token', 'ip_hash'];
}
