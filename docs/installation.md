# Installation

As a standard WordPress plugin, installation is the same as most other plugins. This can be done by uploading the plugin as a zip file, or using Composer.

SatisPress requires PHP 8.4 or later. Version 4.0.0 and later are released from the [thefrosty/satispress](https://github.com/thefrosty/satispress) fork.

## Zip File

1. Download the [latest release](https://github.com/thefrosty/satispress/releases/latest) from GitHub (use the asset named `satispress-{version}.zip`).
2. Go to the _Plugins &rarr; Add New_ screen in your WordPress admin panel and click the __Upload Plugin__ button at the top.
3. Upload the zipped archive.
4. Click the __Activate Plugin__ link after installation completes.

### Updates

[Git Updater](https://github.com/afragen/git-updater) can be used to receive notifications and install updates when new releases are available.

*__Note__: If you're using Git Updater to install SatisPress, copy the full URL to the [latest release asset](https://github.com/thefrosty/satispress/releases/latest) (the asset named `satispress-{version}.zip`). Using the repository URL alone won't work.*

## Composer

Version 4.0.0 and later are published as `thefrosty/satispress`:

```bash
composer require thefrosty/satispress
```

The upstream `cedaro/satispress` package on Packagist only has 3.x releases. To switch an existing project, remove the old package first, since both install to the same `satispress` plugin directory:

```bash
composer remove cedaro/satispress
composer require thefrosty/satispress
```

[Back to Index](index.md)
