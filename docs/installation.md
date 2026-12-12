# Installation

As a standard WordPress plugin, installation is the same as most other plugins. This can be done by uploading the plugin as a zip file, or using Composer.

SatisPress requires PHP 8.4 or later. Version 4.0.0 and later are released from the [thefrosty/satispress](https://github.com/thefrosty/satispress) fork.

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

The package keeps the `cedaro/satispress` name, but [Packagist](https://packagist.org/packages/cedaro/satispress) only has the upstream 3.x releases. Add the fork as a VCS repository to install 4.x:

```bash
composer config repositories.satispress vcs https://github.com/thefrosty/satispress
composer require cedaro/satispress:^4.0
```

[Back to Index](index.md)
