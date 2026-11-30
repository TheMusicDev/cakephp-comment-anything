<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Cake\Routing\RouteBuilder;

return static function (RouteBuilder $routes): void {
    $apply = static function (RouteBuilder $builder, string $setting): void {
        $middleware = (array)Configure::read("CommentAnything.$setting");
        if ($middleware !== []) {
            $builder->applyMiddleware(...$middleware);
        }
    };
    $to = static fn(string $action) => ['controller' => 'Comments', 'action' => $action];
    $options = ['path' => '/comments'];

    $connect = static function (RouteBuilder $builder) use ($apply, $to): void {
        // The comment form sits on pages that may be cached, so it has no CSRF token.
        $builder->scope('/', static function (RouteBuilder $open) use ($apply, $to): void {
            $apply($open, 'routeMiddleware');
            $open->connect('/new/{type}/{key}', $to('add'), ['_name' => 'comments.add'])
                ->setPatterns(['type' => '[a-z0-9_-]+', 'key' => '[A-Za-z0-9_-]+'])
                ->setPass(['type', 'key']);
            // The thing is in the address, so page statistics count comments sent and confirmed on each.
            foreach (['check-email' => 'checkEmail', 'confirmed' => 'confirmed'] as $path => $action) {
                $open->connect("/$path/{type}/{key}", $to($action), ['_name' => "comments.$path"])
                    ->setPatterns(['type' => '[a-z0-9_-]+', 'key' => '[A-Za-z0-9_-]+'])
                    ->setPass(['type', 'key']);
            }
        });
        // The pages behind the links in the email.
        $builder->scope('/', static function (RouteBuilder $private) use ($apply, $to): void {
            $apply($private, 'tokenMiddleware');
            foreach (['confirm', 'delete'] as $action) {
                $private->connect("/$action/{token}", $to($action), ['_name' => "comments.$action"])
                    ->setPatterns(['token' => '[a-f0-9]{64}'])
                    ->setPass(['token']);
            }
        });
    };
    $routes->plugin('TheMusicDev/CommentAnything', $options, $connect);
};
