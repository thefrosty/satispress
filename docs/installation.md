# Installation

As a standard WordPress plugin, installation is the same as most other plugins. This can be done by uploading the plugin as a zip file, or using Composer.

SatisPress requires WordPress 7.0 or later and PHP 8.4 or later. Read the [upgrade guide](upgrading.md) before you update from SatisPress 4 or earlier.

## Composer

SatisPress is on Packagist, and it's a good fit for a site that you already manage with Composer:

```bash
composer require thefrosty/satispress:^5.0
```

The site has to load its own `vendor/autoload.php`, for example in `wp-config.php`, like [Bedrock](https://roots.io/bedrock/) does. SatisPress' dependencies are installed there too. Update it with `composer update`: WordPress doesn't check for updates and won't update it automatically.

The original `cedaro/satispress` package only has releases up to 3.x. Remove it first, because both install to the `satispress` plugin directory:

```bash
composer remove cedaro/satispress
```

## Zip File

1. Download `satispress.zip` from the [latest release](https://github.com/thefrosty/satispress/releases/latest) on GitHub. Don't use the source code archive, because it doesn't have the dependencies.
2. Go to the _Plugins &rarr; Add New_ screen in your WordPress admin panel and click the __Upload Plugin__ button at the top.
3. Upload the zip file.
4. Click the __Activate Plugin__ link after installation completes.

Or use WP-CLI:

```bash
wp plugin install https://github.com/thefrosty/satispress/releases/latest/download/satispress.zip --activate
```

### Updates

SatisPress checks its GitHub releases and shows updates on the _Plugins_ screen like any other plugin, using [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker). It leaves out prereleases, and releases without a `satispress.zip` file.

It doesn't check for updates when:

* SatisPress was installed with Composer.
* The plugin directory is a Git checkout.
* [Git Updater](https://github.com/afragen/git-updater) is active, which handles updates through the `GitHub Plugin URI` header.

Use the `satispress_enable_update_checker` filter to override this:

```php
add_filter('satispress_enable_update_checker', '__return_false');
```

[Back to Index](index.md)
