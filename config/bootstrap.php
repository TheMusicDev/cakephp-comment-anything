<?php
declare(strict_types=1);

use Cake\Core\Configure;

$defaults = require __DIR__ . DIRECTORY_SEPARATOR . 'app_default.php';
Configure::write('CommentAnything', (array)Configure::read('CommentAnything') + $defaults['CommentAnything']);
