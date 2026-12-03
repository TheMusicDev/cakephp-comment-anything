<?php
declare(strict_types=1);

namespace CommentAnythingTestApp;

use Cake\Core\Configure;
use Cake\Error\Middleware\ErrorHandlerMiddleware;
use Cake\Http\BaseApplication;
use Cake\Http\MiddlewareQueue;
use Cake\Routing\Middleware\RoutingMiddleware;

/**
 * The smallest application that installs the plugin the way a host does: error handling, then routing. The queue
 * plugin is loaded because `CommentAnything.queue` leaves the sending to its worker.
 */
class Application extends BaseApplication
{
    /**
     * @inheritDoc
     */
    public function bootstrap(): void
    {
        parent::bootstrap();
        $this->addPlugin('Queue');
        $this->addPlugin('TheMusicDev/CommentAnything', ['path' => ROOT . DS]);
    }

    /**
     * @inheritDoc
     */
    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        return $middlewareQueue
            ->add(new ErrorHandlerMiddleware(Configure::read('Error', [])))
            ->add(new RoutingMiddleware($this));
    }
}
