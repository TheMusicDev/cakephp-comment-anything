<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Cake\Mailer\Mailer;
use Cake\Mailer\TransportFactory;

// Intentionally minimal: BaseApplication::bootstrap() requires this file. The mailer needs an
// Email.default profile and its transport; EmailTrait replaces real sending during tests.
TransportFactory::setConfig(['default' => ['className' => 'Mail', 'host' => 'localhost']]);
Mailer::setConfig(['default' => ['transport' => 'default', 'from' => 'site@example.test']]);
Configure::delete('EmailTransport');
Configure::delete('Email');
