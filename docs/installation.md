# Installation

As a standard WordPress plugin, installation is the same as most other plugins. This can be done by uploading the plugin as a zip file, or using Composer.

SatisPress requires WordPress 7.0 or later and PHP 8.4 or later. Version 4.0.0 and later are released from the [thefrosty/satispress](https://github.com/thefrosty/satispress) fork.

## Zip File

1. Download the [latest release](https://github.com/thefrosty/satispress/releases/latest) from GitHub (use the asset named `satispress.zip`, not the source code archive).
2. Go to the _Plugins &rarr; Add New_ screen in your WordPress admin panel and click the __Upload Plugin__ button at the top.
3. Upload the zipped archive.
4. Click the __Activate Plugin__ link after installation completes.

### Updates

SatisPress installed from a release zip checks this repository's GitHub releases and shows updates on the _Plugins_ screen like any other plugin, using [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker). Only published (non-prerelease) releases with a `satispress.zip` asset are offered.

The built-in update checker turns itself off when:

* SatisPress was installed with Composer. Update it with `composer update` instead.
* The plugin directory is a Git checkout.
* [Git Updater](https://github.com/afragen/git-updater) is active. Git Updater handles updates through the `GitHub Plugin URI` header instead.

Use the `satispress_enable_update_checker` filter to override this:

```php
add_filter( 'satispress_enable_update_checker', '__return_false' );
```

*__Note__: If you're using Git Updater to install SatisPress, copy the full URL to the [latest release asset](https://github.com/thefrosty/satispress/releases/latest) (the asset named `satispress.zip`). Using the repository URL alone won't work.*

## Composer

Version 4.0.0 and later are published as `thefrosty/satispress`:

```bash
composer require thefrosty/satispress:^4.0
```

The upstream `cedaro/satispress` package on Packagist only has 3.x releases. To switch an existing project, remove the old package first, since both install to the same `satispress` plugin directory:

```bash
composer remove cedaro/satispress
composer require thefrosty/satispress:^4.0
```

[Back to Index](index.md)
