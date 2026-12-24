<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use LogicException;
use TheFrosty\SatisPress\Container\ServiceLocator;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_REST_Controller;
use function sprintf;

/**
 * Registers SatisPress' REST API routes.
 * @package TheFrosty\SatisPress\Provider
 */
class REST extends AbstractHookProvider
{
    /**
     * REST constructor.
     * @param ServiceLocator $controllers REST API controllers.
     */
    public function __construct(private readonly ServiceLocator $controllers)
    {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('rest_api_init', [$this, 'registerRoutes']);
    }

    /**
     * Register the controllers' routes.
     * @throws LogicException If something else is registered as a controller.
     */
    protected function registerRoutes(): void
    {
        foreach ($this->controllers as $controller) {
            if (!$controller instanceof WP_REST_Controller) {
                throw new LogicException(sprintf('REST controllers must extend %s.', WP_REST_Controller::class));
            }

            $controller->register_routes();
        }
    }
}
