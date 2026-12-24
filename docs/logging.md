# Logging

SatisPress implements a [PSR-3 Logger Interface](https://www.php-fig.org/psr/psr-3/) for logging messages when `WP_DEBUG` is enabled. The default implementation only logs messages with a [log level](https://www.php-fig.org/psr/psr-3/#5-psrlogloglevel) of `warning` or higher.

Messages are logged via PHP's `error_log()` function, which typically saves them to the `wp-content/debug.log` file when `WP_DEBUG` is enabled.

## Changing the Log Level

To log more or less information, the log level can be changed in the [PHP-DI](https://php-di.org/) container.

```php
<?php
use TheFrosty\SatisPress\ServiceProvider;

add_action('satispress_compose', static function ($plugin, $container): void {
    $container->set(ServiceProvider::LOGGER_LEVEL, 'debug');
}, 10, 2);
```

_Assigning an empty string or invalid level will prevent messages from being logged, effectively disabling the logger._

## Registering a Custom Logger

The example below demonstrates how to retrieve the SatisPress container and register a new logger to replace the default logger. It uses [Monolog](https://github.com/Seldaek/monolog) to send warning messages through PHP's `error_log()` handler:

```php
<?php
use Monolog\Handler\ErrorLogHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\PsrLogMessageProcessor;
use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\ServiceProvider;

// Replace the logger before SatisPress creates it.
add_action('satispress_compose', static function ($plugin, $container): void {
    $container->set(ServiceProvider::LOGGER, static function (): LoggerInterface {
        $logger = new Logger('satispress');
        $logger->pushHandler(new ErrorLogHandler(ErrorLogHandler::OPERATING_SYSTEM, Level::Warning));
        $logger->pushProcessor(new PsrLogMessageProcessor());

        return $logger;
    });
}, 10, 2);
```

_Monolog should be required with Composer and the autoloader needs to be included before using it in your project._


[Back to Index](index.md)
