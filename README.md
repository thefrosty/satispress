<p align="center"><img src="images/banner-1544x500.png" width="772" alt="SatisPress: your WordPress plugins and themes as a private Composer repository"></p>

# SatisPress

[![Latest release](https://img.shields.io/github/v/release/thefrosty/satispress?sort=semver&label=release)](https://github.com/thefrosty/satispress/releases/latest)
[![Packagist version](https://img.shields.io/packagist/v/thefrosty/satispress?label=packagist)](https://packagist.org/packages/thefrosty/satispress)
[![CI](https://img.shields.io/github/actions/workflow/status/thefrosty/satispress/main.yml?event=pull_request&label=CI)](https://github.com/thefrosty/satispress/actions/workflows/main.yml)
[![PHP](https://img.shields.io/badge/php-%3E%3D8.4-777BB4?logo=php&logoColor=white)](https://www.php.net/supported-versions.php)
[![Composer](https://img.shields.io/badge/composer-2.x-885630?logo=composer&logoColor=white)](https://getcomposer.org/)
[![WordPress plugin](https://img.shields.io/badge/wordpress-plugin-21759B?logo=wordpress&logoColor=white)](https://github.com/thefrosty/satispress)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](https://www.gnu.org/licenses/gpl-2.0.html)

Facilitate modern best practices for managing WordPress websites by automating Composer support for private plugins and themes.

> SatisPress was created by [Cedaro](https://github.com/cedaro/satispress), and has been developed further here since version 4. Coming from an earlier version? Read the [upgrade guide](docs/upgrading.md).

## What is Composer?

When managing a WordPress site, multiple environments are usually needed for developing or testing code before deploying it to the live server. This requires being able to easily replicate the site and its dependencies between environments, which is where [Composer](https://getcomposer.org/) comes in.

Composer allows for defining a project's dependencies, where they come from, how to access them, and then installing them from their source.

For WordPress sites, dependencies are usually plugins and themes, and even WordPress itself. Essentially, a single file (`composer.json`) can be shared with another developer and they can rebuild the entire site structure from it.

Composer connects to repositories &mdash; directories that tell it where to find dependencies (packages) and how they should be handled.

[Packagist](https://packagist.org/) is the main Composer repository for PHP packages and [WP Packages](https://wp-packages.org/) provides access to plugins and themes hosted in the directories on WordPress.org.

## What's the problem?

Most commercial plugins and themes (also known as packages) aren't publicly available, so they can't be installed with Composer.

Some common workarounds include:

* Checking the plugin or theme in alongside custom project code in your version control system
* Creating a separate private repository for each plugin or theme and manually updating it as new versions are released

Neither option is ideal and can be a hassle to maintain over time.

Furthermore, access is usually restricted with proprietary licensing schemes that make it difficult to download releases programmatically.

## How does SatisPress help?

SatisPress creates a dynamically updated Composer repository that provides access to private plugins and themes and makes new releases available automatically.

After installing SatisPress (it's a standard WordPress plugin):

1. Choose the plugins and themes that you want to manage
2. SatisPress zips the currently installed versions and stores them in a cache directory
3. When an update for a managed plugin or theme becomes available, SatisPress downloads and saves it alongside previously cached releases
4. A Composer repository is generated that can be included in your `composer.json` file to download any cached plugin or theme

There are several possible workflows, but SatisPress allows you to manage private plugins and themes in a standard WordPress installation, leveraging the built-in update process to handle the myriad licensing schemes that would be impossible to account for outside of WordPress.

It's the missing piece for managing WordPress websites with Composer.

## What if I don't use Composer?

SatisPress can still benefit you since it makes releases downloadable directly from your admin panel, so you don't need to log in to vendors' sites to download updates.

Oftentimes vendors only provide access to the latest release, so you're stuck if something breaks and you didn't save the previous version. With SatisPress, you can download previously cached releases to rollback if needed and compare the code to see what changed.

## Requirements

* WordPress 7.0 or later
* PHP 8.4 or later
* Composer 2 for projects that install packages from a SatisPress repository
* Pretty permalinks enabled (_Settings &rarr; Permalinks_)

## Installation

Install it with Composer:

```bash
composer require thefrosty/satispress:^5.0
```

Or download `satispress.zip` from the [latest release](https://github.com/thefrosty/satispress/releases/latest) and upload it on the _Plugins &rarr; Add New_ screen. Updates from GitHub then show up on the _Plugins_ screen.

See the [installation guide](docs/installation.md) for details.

## Using the repository

Add your SatisPress repository to a project's `composer.json`, using an [API key](docs/security.md#api-keys) to authenticate:

```json
{
	"repositories": {
		"satispress": {
			"type": "composer",
			"url": "https://example.com/satispress/"
		}
	}
}
```

Then require packages with the `satispress` vendor (or your custom vendor):

```bash
composer require satispress/plugin-slug
```

Composer reads `packages.json` and fetches each package's metadata from `/satispress/p2/{vendor}/{package}.json` as needed. See [Composer](docs/composer.md) for authentication and more.

## Extending

Other plugins can serve their own packages, limit who can access them, add ways to authenticate, and store archives somewhere else. See [Extending SatisPress](docs/extending.md).

[SatisPress EDD Licensing](https://github.com/thefrosty/satispress-edd-licensing) uses this to sell Easy Digital Downloads products as Composer packages, with license keys for access.

## Documentation

For installation notes, information about usage, security, and more, see the [documentation](docs/index.md).

## Contributing

Bug reports and pull requests are welcome on [GitHub](https://github.com/thefrosty/satispress/issues). Please report security vulnerabilities privately; see [Security](docs/security.md).

```bash
composer install
composer phpunit  # Tests (requires MySQL; see tests/wp-tests-config.php)
composer phpcs    # Coding standards, on the PHP files changed against the default branch
composer eslint   # JavaScript standard style, on the changed files
```

## Credits

Created by [Brady Vercher](https://www.cedaro.com/) and supported by [Gary Jones](https://gamajo.com).

Maintained by [Austin Passy](https://austin.passy.co/).
