# AGENTS.md

Guidance for AI agents and contributors working in this repository.

## What this is

A WordPress plugin that serves a site's installed plugins and themes as a private Composer 2 repository. It archives each release as a zip, so older versions stay installable, and authenticates Composer with API keys.

This is an independent continuation of [Cedaro's SatisPress](https://github.com/cedaro/satispress). Keep the GPL-2.0-or-later license and the credit to its authors.

It's PHP 8.4 first, and built on [thefrosty/wp-utilities](https://github.com/thefrosty/wp-utilities) and PHP-DI. `develop` is the default branch.

## What has to stay the same

Sites and Composer clients depend on these:

- The `satispress` plugin slug, text domain and folder.
- Composer URLs: `/satispress/packages.json`, `/satispress/p2/{vendor}/{package}.json` and `/satispress/{slug}/{version}`.
- The `satispress_*` hooks, options and capabilities, and the `satispress/v1` REST namespace.
- API keys. A key that works before an upgrade works after it, with `satispress` as the password. The database only has their hashes.
- Archived releases in the working directory.

## Conventions

- Rules come from [TheFrostyCodingStandard](https://github.com/thefrosty/coding-standard). `phpcs-ruleset.xml` only sets this project's files, PHP and WordPress versions and text domain.
- PHP 8.4 with strict types, PSR-12 formatting and camelCase methods. Import functions with `use function`.
- No magic strings or numbers where a constant exists or belongs. Hook priorities and argument counts are written as literals.
- Prefer wp-utilities' helpers over the raw WordPress calls they wrap.
- Only use what the oldest wp-utilities in `composer.json` has. Every plugin's zip has its own copy, and PHP uses the first one it finds for all of them, so a newer class, method or constant can be missing even if SatisPress' own copy has it.
- Don't `composer require` a package that a dependency (such as wp-utilities) already brings.
- WordPress plugins and themes used as dev dependencies come from [WP Packages](https://wp-packages.org/) (`wp-plugin/*`, `wp-theme/*`), never WPackagist.
- Admin screens meet WCAG 2.2 AA.

## Layout

- `satispress.php`: plugin header, `VERSION`, the autoloader, and `Bootstrap::init()`.
- `src/Bootstrap.php`: builds the plugin with wp-utilities' `PluginFactory` and registers the hook providers. Authentication is registered while SatisPress loads, the rest on `plugins_loaded` priority 5, between the `satispress_compose` and `satispress_composed` actions.
- `src/ServiceProvider.php`: the PHP-DI container's entries, with a constant for each ID. Other plugins replace entries in a `satispress_compose` callback with `$container->set()`.
- `src/Container/ServiceLocator.php`: a group of entries that are created when they're used, such as the REST controllers.
- `src/Repository`: where packages come from. `Allowlist` has the plugins and themes chosen in the settings. `ManagedPackages` is everything SatisPress serves, including what other plugins add with the `satispress_repositories` filter.
- `src/Storage`: where archives are stored. The `satispress_storage` filter can replace it, so don't assume that archives are local files outside `Storage\Local`.
- `src/Cli`: WP-CLI commands, which only read arguments and write output.
- `src/Provider`, `src/Screen` and `src/Integration`: hook providers, extending wp-utilities' `AbstractHookProvider`. Callbacks added with `addAction()` and `addFilter()` can be protected. Callbacks passed straight to WordPress, such as `add_submenu_page()`'s, must be public.

- `views`: the admin screens' templates, rendered with wp-utilities' `View`.
- `assets/js`: script modules without a build step, using htm and WordPress' packages. List every file and its imports in `AdminAssets::MODULES`, which gives them versioned URLs.
- `docs`: the documentation. `docs/extending.md` is the public API for other plugins, such as [satispress-edd-licensing](https://github.com/thefrosty/satispress-edd-licensing).

## Upgrades run mixed code

While WordPress replaces SatisPress' files, the request keeps running the old version's code but autoloads classes from the new files. Code that runs after the files are replaced must not load a class that the other version doesn't have. `PackageArchiver` stops archiving for the rest of the request once SatisPress has replaced itself.

Keep code in autoloaded classes. A file of functions stays in memory in its old version during an upgrade, so new classes can't rely on it.

## Commands

```bash
composer phpcs      # lint the PHP files changed against the default branch (or $CHANGED_FILES)
composer phpcs:fix  # fix what PHPCBF can
composer phpunit    # run the tests
composer eslint     # lint the changed JavaScript files
composer refactor   # run Rector ("composer test:refactor" for a dry run)
```

## Tests

Tests in `tests/unit` mirror `src/` and run on the WordPress test suite (wp-phpunit, with core from roots/wordpress), so they need MySQL or MariaDB. Connection settings are in `tests/wp-tests-config.php`.

- Use real options, transients and hooks rather than mocks of WordPress functions.
- `TestCase::createDirectory()` makes a temporary directory that's deleted after the test. `TestCase::setUpdates()` sets the pending plugin or theme updates.
- `tests/ci` has the scripts for `.github/workflows/install.yml`, which installs and updates SatisPress on real sites. `tests/e2e` has the browser and accessibility tests it runs.
- The suite's working directory is temporary. `tests/fixtures` is read-only: SatisPress' own hooks run during tests and would delete archives there.

## Releases

1. On a branch named `release/<version>`, set the version in `satispress.php` (the header and `VERSION`) and `package.json`, and add it to `CHANGELOG.md`.
2. Merge its pull request. `.github/workflows/publish.yml` builds `satispress.zip` with wp-utilities-dev's `publish-plugin` action, publishes the GitHub release and its tag with `create-release`, and updates the store's download with `edd-release`. It fails before releasing anything if the branch's version isn't the one in the plugin's header.

Sites that installed the zip get the update from the latest GitHub release, and Composer sites from Packagist.

For a release candidate, use a version such as `5.0.0-RC1`. It becomes a pre-release, and the store isn't updated. The plugin's version needs the suffix too, or sites that tested it aren't offered the final release.

To release by hand, publish a GitHub release with the version as its tag, and _Set as a pre-release_ checked. When `publish.yml` has added `satispress.zip` to it, edit it to _Set as the latest release_, and `store.yml` updates the store. Don't skip the pre-release: SatisPress 4 offers the source archive, without the dependencies, for a latest release that doesn't have its zip yet.
