<?php
/**
 * REST provider.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 1.0.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use LogicException;
use TheFrosty\SatisPress\Container\ServiceLocator;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_REST_Controller;

/**
 * REST provider class.
 *
 * @since 1.0.0
 */
class REST extends AbstractHookProvider
{
    /**
     * REST controllers.
     *
     * @var ServiceLocator
     */
    protected ServiceLocator $controllers;

    /**
     * Constructor.
     *
     * @param ServiceLocator $controllers REST controllers.
     */
    public function __construct(ServiceLocator $controllers)
    {
        $this->controllers = $controllers;
    }

    /**
     * Register hooks.
     *
     * @since 1.0.0
     */
    public function addHooks(): void
    {
        $this->addAction('rest_api_init', [$this, 'registerRestControllers']);
    }

    /**
     * Register REST controllers.
     *
     * @since 1.0.0
     *
     * @throws \LogicException If a registered controller doesn't extend WP_REST_Controller.
     */
    protected function registerRestControllers(): void
    {
        foreach ($this->controllers as $controller) {
            if (!$controller instanceof WP_REST_Controller) {
                throw new LogicException('REST controllers must implement \WP_REST_Controller.');
            }

            $controller->register_routes();
        }
    }
}
