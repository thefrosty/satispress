# Changelog

## [Unreleased]

## [5.0.1] - 2026-12-25

### Changed

* The link to your repository on the _Composer_ tab opens in a new tab.

## [5.0.0] - 2026-12-24

SatisPress is now built on [thefrosty/wp-utilities](https://github.com/thefrosty/wp-utilities) and PHP-DI instead of Cedaro's packages. Composer URLs, API keys, settings and archives stay the same. Read the [upgrade guide](docs/upgrading.md) before you update, especially if you have custom code.

### Added

* Other plugins can serve their own packages with the `satispress_repositories` filter, and store archives somewhere else with the `satispress_storage` filter. `ReleaseManager::archiveFile()` archives a release from a file on the same server. See [Extending SatisPress](docs/extending.md).
* `wp satispress warm` archives and hashes releases ahead of time, and `wp satispress status` lists the managed packages. See [WP-CLI](docs/cli.md).
* The Plugins screen says that updates are managed with Composer for Composer installs, and WordPress doesn't update them automatically.
* API keys can be replaced with a new one, which is useful if you lose a key. Replacing and revoking a key have to be confirmed.
* The user field for API keys searches by name, username and email address, so it works on sites with many users.

### Changed

* **Breaking:** API keys are stored as hashes, and only shown once. Existing keys keep working. See [#50](https://github.com/thefrosty/satispress/issues/50).
* **Breaking:** The API keys REST endpoint identifies keys by `id` instead of `token`.
* **Breaking:** The namespace is `TheFrosty\SatisPress`, methods are in camelCase, and `src/functions.php` is gone.
* **Breaking:** Other plugins get a PHP-DI container in the `satispress_compose` action, instead of Pimple.
* The settings screen meets WCAG 2.2 AA, and works on phones.
* Metadata requests need 2 database queries for checksums, regardless of the number of releases. It was one for each release.
* The settings screen only checks once a day whether the server passes the authorization header on, instead of every time it's opened.
* The release zip has a `satispress` directory, so WP-CLI installs it in the right place.

### Fixed

* Checksums are updated when an archive changes outside SatisPress, such as by a backup or a deployment. See [#63](https://github.com/thefrosty/satispress/issues/63).
* A plugin that was updated could be archived under its old version.
* A new release isn't offered as an update until its zip is ready. Until then, sites could get GitHub's source archive, which doesn't have the dependencies.
* An API key could come back if a request used it while it was being revoked. Keys are also case-sensitive now.
* Errors are shown when a package can't be added or removed, and adding several packages quickly no longer loses some of them.
* Plugins and themes with a dot in their directory name can be added.
* Unexpected errors are logged, instead of only becoming a 500 response.
* Author URLs in the metadata aren't HTML-escaped.

## [4.2.1] - 2026-12-24

* Fixed SatisPress archiving other plugins after it replaced its own files in a bulk update. The request was still running the old version, but loading classes from the new one. When the versions differ enough, as with the upcoming 5.0, that's a fatal error in the middle of the update. Install this version before updating to 5.0.

## [4.2.0] - 2026-12-23

* `packages.json` and the `p2/` metadata now only include packages the user can view (`satispress_view_package`, checked per package). A package the user can't view is reported as not found. Integrations can use this to limit a user to some packages.
* Added the `satispress_is_orphaned_package` filter, so integrations that serve packages that aren't installed plugins or themes can keep their archives during cleanup.
* The `satispress_authentication_servers` filter now runs when a request is authenticated instead of while SatisPress loads, so plugins that load after SatisPress can add authentication servers.

## [4.1.0] - 2026-12-23

* Deleting a plugin or theme now removes it from the managed packages and deletes its archived releases. Archives of packages that are no longer installed are also deleted after SatisPress upgrades, including the upgrade to this version. To keep them, add the `satispress_delete_orphaned_archives` filter before upgrading.

* Added plugin directory banners and icons in `images/`. The icons are added to SatisPress' plugin data (`all_plugins`), its plugin details (`plugins_api`) and its update rows (`site_transient_update_plugins`), using a copy of wp-utilities' `AddPluginIcons` until SatisPress moves to [thefrosty/wp-utilities](https://github.com/thefrosty/wp-utilities).

## [4.0.1] - 2026-12-12

* Fixed a fatal error (`Call to undefined function SatisPress\sanitize_version()`) when upgrading from 3.x to 4.0.0. The 4.0 helpers in `src/functions.php` are now wrappers around `VersionSanitizer`, `UrlRedactor` and `Route\Metadata::get_url_template()`, which classes call directly. SatisPress also skips archiving packages for the rest of the request when it upgrades itself, and a unit test fails if a class calls a `functions.php` function added after 3.0.0.

## [4.0.0] - 2026-12-12

* SatisPress now declares `Requires at least: 7.0`, so WordPress won't activate it on older versions.
* Fixed a race in the Access screen where API keys could be requested before the user ID was set (`?user=null`), which the API keys endpoint now rejects.
* With `WP_DEBUG` enabled, requests for unknown SatisPress routes or packages (e.g. `/satispress/p2/packages.json`) now return a 404 instead of an uncaught `HttpException`. Unexpected exceptions are still rethrown in debug mode.
* **Breaking:** The Composer package is now `thefrosty/satispress` (was `cedaro/satispress`). Projects need to `composer remove cedaro/satispress` and `composer require thefrosty/satispress`.
* Added update checks for release zip installs using [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker). SatisPress checks this fork's GitHub releases and only installs the built `satispress.zip` asset. The checker is off for Composer installs, Git checkouts, and when Git Updater is active; override with the `satispress_enable_update_checker` filter.
* Updates, support and documentation links now point to the [thefrosty/satispress](https://github.com/thefrosty/satispress) fork (`GitHub Plugin URI`, `Plugin URI`, Composer/npm metadata, admin help links). Vulnerabilities are reported through the fork's private security advisories.
* Existing sites no longer need an admin visit after upgrading: if the `/satispress/p2/` rewrite rule is missing (e.g. after an update via WP-CLI, auto-updates or a deployment), rules are flushed on the next request.
* Per-package metadata is minified with [composer/metadata-minifier](https://github.com/composer/metadata-minifier) (`"minified": "composer/2.0"`), so each version only lists what changed from the previous one.
* Unknown SatisPress routes and `latest` downloads for packages without releases now return a 404 instead of a 500. Package downloads are sent as `application/zip` with `X-Content-Type-Options: nosniff`. Unreadable archives are rejected by the hidden directory validator, non-array settings no longer cause a fatal error, and a missing `REQUEST_URI` no longer triggers warnings.
* Storage protection: the `.htaccess` rules now work on Apache 2.2 and 2.4, `index.php` files prevent directory listings, and both are refreshed on every upgrade. Added an nginx rule to the security docs.
* Package download URLs are no longer written to logs with their query string, fragment or credentials, which often hold license keys. Rejected or partial downloads are removed from the temp directory, and errors (not just exceptions) are formatted in logs.
* Hardened the API keys REST endpoint: deleting a key checks capabilities before looking up the token, so the response no longer reveals whether a token exists; listing or creating keys for an unknown user returns a 404 instead of a fatal error; `user` is required when listing keys.
* Fixed a fatal error during plugin and theme update checks when an update row has no `new_version`, and sanitized update versions before archiving them.
* **Breaking:** Dropped Composer v1 support. `packages.json` is now a Composer v2 root index (`metadata-url` and `available-packages`), and each package's versions are served from `/satispress/p2/{vendor}/{package}.json`. Composer only fetches metadata for the packages it needs, and per-package `Last-Modified`/`304 Not Modified` responses let it reuse cached metadata. Composer 1 clients get a warning to upgrade. See [cedaro/satispress#226](https://github.com/cedaro/satispress/issues/226) and [cedaro/satispress#225](https://github.com/cedaro/satispress/issues/225).
* Rewrite rules are flushed when SatisPress is upgraded so new routes are registered.
* Fixed plugins and themes with extra text in their version header (e.g. `2.7 | built on 11.12.2020 11:47`) being left out of `packages.json`. Versions Composer can't parse are reduced to their leading version number (`2.7`). See [cedaro/satispress#202](https://github.com/cedaro/satispress/issues/202).
* Added `published-time` to each version in `packages.json` so Composer 2.11's cooldown policy works with SatisPress repositories. The time is when SatisPress first stored the release artifact. See [cedaro/satispress#229](https://github.com/cedaro/satispress/issues/229).
* Fixed a fatal error during upgrades when a plugin or theme update transient row has a `package` URL but no `new_version` (e.g. rows added by Git Updater). Plugin and theme rows are now read the same way whether they're arrays or objects. See [cedaro/satispress#227](https://github.com/cedaro/satispress/issues/227).
* Added `#[\SensitiveParameter]` to API key token parameters so they're redacted from stack traces. See [#10](https://github.com/thefrosty/satispress/issues/10).

## [3.0.0] - 2026-07-12

* Added a storage adapter to cache checksums.
* Reworked when cached releases are added to a package to prevent all plugins and themes from being searched (instead of only managed packages).
* Determined package type after an upgrade from provided info to prevent errors.
* Renamed the whitelist repository to managed.
* Updated cedaro/wp-plugin dependency to ^1.0.
* Updated psr/log to ^3.0.
* Removed the return type for PackageArchive:archive_on_upgrade() to prevent errors.
* Updated API Key REST controller to check permissions using the API Key user instead of the passed user.
* Minor code and doc clean up.

## [2.0.1] - 2025-12-04

* Fixed the search functionality in the package selector sidebar. See [#223].
* Switched to using thunks instead of generators in the React data stores.
* Added psr/log to the built zip file for release. See [#215].
* Prevented notices in the console from core React components. See [#222]. Props [@thefrosty](https://github.com/thefrosty)
* Explicitly marked nullable types for PHP 8.4+ compatibility. See [#221]. Props [@andronocean](andronocean)
* Prevented PHP deprecation notices caused by string interpolation. See [#220]. Props [@hirasso](https://github.com/hirasso)

## [2.0.0] - 2024-10-10

* SatisPress now requires PHP 8+.
* Updated Composer dependencies. The latest versions of PSR packages and the Pimple container may prevent conflicts with other plugins.
* Added return type hints for classes implementing `ArrayAccess`. This prevents errors in PHP 8+.
* Fixed a fatal error in the Envato integration. See [#182]. Props [@BjornKraft](https://github.com/BjornKraft)
* Added `satispress_debug_mode` filter to prevent exceptions from being thrown in the request handler. See [#211].
* Fixed output of `code` tags in the admin.
* Prevented errors when header names aren't strings. See [#192].
* Fixed formatting of the authors array in `package.json`. See [#185]. Props [@NielsdeBlaauw](https://github.com/NielsdeBlaauw)
* Added the package name to the information displayed on the Repository tab in the admin. See [#191]. Props [@tyrann0us](https://github.com/tyrann0us)
* Fixed numerous WPCS warnings and errors after updating to WPCS 3.

## [1.0.4] - 2022-05-02

* Allowed SatisPress dependencies to require `composer/installers` version 1 or 2. Props [@LucasDemea](https://github.com/LucasDemea)
* Removed `node_modules` from the list of directories to be automatically excluded for cases where a package depends on it existing. Props [@tyrann0us](https://github.com/tyrann0us)

## [1.0.3] - 2022-01-07

* Added a search field in the package selector sidebar. Props [@DavidSingh3](https://github.com/DavidSingh3)
* Added support for composer/installers 2.0+ for packages served by SatisPress. Props [@tyrann0us](https://github.com/tyrann0us)
* Added support for PHP 8.

## [1.0.2] - 2021-07-27

* Fixed a parse error in the Envato Market integration.
* Skipped releases without a SemVer compliant version string in the Composer repository transformer to prevent fatal errors. [See #160](https://github.com/cedaro/satispress/issues/160). Props [@DavidSingh3](https://github.com/DavidSingh3)
* Removed the trace from `\SatisPress\Logger\format_exception()` to prevent fatal errors.

## [1.0.1] - 2021-04-12

* Fixed the validation logic in the hidden directory validator and updated the test. See [#142](https://github.com/cedaro/satispress/issues/142). Props [@patrick-leb](https://github.com/patrick-leb) for troubleshooting and help in resolving this issue.
* Fixed a fatal error in the Envato Market adapter. See [#153](https://github.com/cedaro/satispress/issues/153)

## [1.0.0] - 2021-03-03

* Updated the admin interface to make it easier to manage the repository from a single screen.
* Introduced REST endpoints for managing SatisPress resources:
	* `/satispress/v1/packages`
	* `/satispress/v1/plugins`
	* `/satispress/v1/themes`
* Removed the meta capability check from the Composer repository transformer. This allowed packages or individual releases to be filtered from `packages.json`, but prevented the transformer from being used in other scenarios.
* Removed a type hint from the `upgrader_post_install` to prevent fatal errors when a `WP_Error` object is passed as a parameter. See [#152](https://github.com/cedaro/satispress/issues/152)

## [0.7.2] - 2021-02-11

* Fixed an incorrect variable name in the `HiddenDirectoryValidator` that caused a fatal error.
* Added a Health Check feature to display admin notices for common configuration issues.
* Fixed authentication integration tests to check for the correct exception type after preventing `AuthenticationException`s from being thrown in [a2415c7](https://github.com/cedaro/satispress/commit/a2415c7eaf2f3b7f4bb81baf7bed22cb19aad26e).
* Moved validator tests to the integration test suite.
* Removed the `PclZip` development dependency from `composer.json`. WordPress uses a patched version and in cases where it was inadvertently installed, it could cause issues. See [#149](https://github.com/cedaro/satispress/issues/149).

## [0.7.1] - 2021-02-04

* There weren't any changes in this release. The version number was bumped to allow Composer to install updates from the previously botched release process.

## [0.7.0] - 2021-01-28

* Introduced validators to prevent invalid artifacts from being cached when downloaded from the vendor.
* Introduced adapters for downloading artifacts from vendors that use a non-standard update process.
* Added a field to the SatisPress package list screen to copy the CLI command for requiring a package in `composer.json`.
* Fixed a bug with the logger not logging messages above the specified log level.

## [0.6.0] - 2021-01-11

* Added the `satispress_package_download_url` filter. This can be used to ignore update requests from vendors with custom update routines that cause invalid artifacts to be downloaded.
* Created missing artifacts from source for the currently installed version of a package when viewing the `packages.json` endpoint. This allows updates made through FTP, git, or the admin UI to be archived automatically and included in `packages.json` without having to perform any additional manual steps. See [#131](https://github.com/cedaro/satispress/issues/131)
* Archived packages automatically when they're upgraded in the WordPress admin panel.
* Coerced package download URLs retrieved from the `update_plugins` and `update_themes` transients to strings before using them to prevent fatal errors caused by packages that inject unexpected data. See [#106](https://github.com/cedaro/satispress/issues/106)
* Updated `dealerdirect/phpcodesniffer-composer-installer` for Composer 2 compatibility. Props [@aaronware](https://github.com/aaronware) 
* Updated `composer/semver` dependency to version 3.2.

## [0.5.2] - 2020-12-01

* Cast meta keys to strings in `SatisPress\Authentication\ApiKey\ApiKeyRepository::find_for_user()` to prevent fatal errors in some situations [#133](https://github.com/cedaro/satispress/issues/133).
* Fixed a fatal error when `wp_parse_url()` returned `null` [#135](https://github.com/cedaro/satispress/pull/135). Props [@danielbachhuber](https://github.com/danielbachhuber)
* Moved functionality for determining excluded files to `SatisPress\Archiver::get_excluded_files()`.

## [0.5.1] - 2020-03-03

* Stopped throwing authentication exceptions when `WP_DEBUG` is enabled so HTTP challenge headers could be sent and allow clients to display a login prompt. [#105](https://github.com/cedaro/satispress/issues/105).
* Prevented a fatal error in the authentication provider when URLs couldn't be parsed [#122](https://github.com/cedaro/satispress/pull/122). Props [@BrianHenryIE](https://github.com/BrianHenryIE)
* Handled cases when the server doesn't define the request method to prevent a notice [#122](https://github.com/cedaro/satispress/pull/122). Props [@BrianHenryIE](https://github.com/BrianHenryIE)
* Allowed settings to be saved when SatisPress is used in multisite mode [#119](https://github.com/cedaro/satispress/issues/119).
* Removed a couple of dead or superfluous lines of code.

## [0.5.0] - 2019-09-25

* Added the `.` (dot) character to the list of allowed characters for package slugs. See [#108](https://github.com/cedaro/satispress/issues/108)
* Removed the `/coverage`, `/docs`, `/dist`, and `/tests` directories from the default excludes. This is a breaking change in the sense that files in those directories will now be included unless they're configured to be excluded via a filter or `.distignore`. See [#103](https://github.com/cedaro/satispress/issues/103)
* Added a `.distignore` to exclude development files if SatisPress is added to the repository.
* Delegated the event handler for toggling plugins on the *Manage Plugins* screen to fix a bug preventing plugins from being toggled if the list of plugins had been filtered. See [#107](https://github.com/cedaro/satispress/issues/107)
* Removed internal array keys from the package repository classes to prevent an error when a theme and plugin have the same slug. See [#109](https://github.com/cedaro/satispress/issues/109)

## [0.4.1] - 2019-06-20

* Added support for `.distignore` files to customize which files are excluded from generated artifacts ([#100](https://github.com/cedaro/satispress/issues/100)). Props [@TimothyBJacobs](https://github.com/TimothyBJacobs)
* Prevented a fatal error when the request path is `null` ([#98](https://github.com/cedaro/satispress/issues/98)). Props [@danielbachhuber](https://github.com/danielbachhuber)

## [0.4.0] - 2019-04-02

* Packages names have been lowercased and invalid characters will be removed to prevent errors when Composer 2.0 is released ([#90](https://github.com/cedaro/satispress/issues/90)). This may require updates to `composer.json` if your project requires packages with uppercase characters.
* Refactored authentication servers to prevent conflicts with plugins that call `determine_current_user` earlier than expected ([#94](https://github.com/cedaro/satispress/issues/94)). This changes the server interface and will require code updates if you're using custom authentication server.
* Introduced a default logger implementation to surface issues in `debug.log` when debug mode is enabled. By default, only messages with a `warning` level or higher will be logged ([#86](https://github.com/cedaro/satispress/issues/86)). 
* Updated the sanitization rules for custom vendor names to align more closely with Composer's rules.
* Introduced a testing suite and tests.
* Fixed the documented method for disabling authentication ([#93](https://github.com/cedaro/satispress/pull/93)). Props [@rickard-berg](https://github.com/rickard-berg)
* Sorted releases just before building a package to ensure they're always in the expected order.
* Fixed the permalink for `packages.json` when rewrites aren't enabled.

## [0.3.2] - 2019-02-01

* Improved the method for discovering package updates to make caching more reliable.

## [0.3.1] - 2018-12-19

* Displayed an admin notice and prevented SatisPress from loading if required dependencies were missing ([#76](https://github.com/cedaro/satispress/issues/76)).
* Fixed a bug causing downloads to fail for plugins that have slugs with uppercase characters ([#83](https://github.com/cedaro/satispress/issues/83)).
* Assigned the injected logger to a local property in the Upgrade provider to prevent a fatal error when upgrades failed ([#85](https://github.com/cedaro/satispress/issues/85)).

## [0.3.0] - 2018-08-31

This is a major rewrite that helps shift SatisPress from an experimental concept to a working solution for managing WordPress plugins and themes as Composer packages.

Major changes include:

* PHP 7.0 or later is required.
* Packages and endpoints require [authentication](docs/security.md) by default.
* A random suffix is applied to the cache directory to prevent visitors from guessing its location.
* Earlier versions cached packages from source just before updating a plugin or theme. Plugins and themes are now immediately cached from source when they're whitelisted. If you're upgrading from an older version of SatisPress, artifacts should be automatically created for any uncached packages.
* Pending theme and plugin updates are downloaded directly from the vendor and exposed in `packages.json`, so updating is no longer required to expose new releases to Composer.
* [Capabilities](docs/security.md#capabilities) were added for viewing and downloading packages, as well as managing SatisPress options. Only administrators have access by default.
* The storage layer was abstracted to make it swappable.

[Unreleased]: https://github.com/thefrosty/satispress/compare/5.0.1...HEAD
[5.0.1]: https://github.com/thefrosty/satispress/compare/5.0.0...5.0.1
[5.0.0]: https://github.com/thefrosty/satispress/compare/4.2.1...5.0.0
[4.2.1]: https://github.com/thefrosty/satispress/compare/4.2.0...4.2.1
[4.2.0]: https://github.com/thefrosty/satispress/compare/4.1.0...4.2.0
[4.1.0]: https://github.com/thefrosty/satispress/compare/4.0.1...4.1.0
[4.0.1]: https://github.com/thefrosty/satispress/compare/4.0.0...4.0.1
[4.0.0]: https://github.com/thefrosty/satispress/compare/3.0.0...4.0.0
[3.0.0]: https://github.com/cedaro/satispress/compare/v2.0.1...v3.0.0
[2.0.1]: https://github.com/cedaro/satispress/compare/v2.0.0...v2.0.1
[2.0.0]: https://github.com/cedaro/satispress/compare/v1.0.4...v2.0.0
[1.0.4]: https://github.com/cedaro/satispress/compare/v1.0.3...v1.0.4
[1.0.3]: https://github.com/cedaro/satispress/compare/v1.0.2...v1.0.3
[1.0.2]: https://github.com/cedaro/satispress/compare/v1.0.1...v1.0.2
[1.0.1]: https://github.com/cedaro/satispress/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/cedaro/satispress/compare/v0.7.2...v1.0.0
[0.7.2]: https://github.com/cedaro/satispress/compare/v0.7.1...v0.7.2
[0.7.1]: https://github.com/cedaro/satispress/compare/v0.7.0...v0.7.1
[0.7.0]: https://github.com/cedaro/satispress/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/cedaro/satispress/compare/v0.5.2...v0.6.0
[0.5.2]: https://github.com/cedaro/satispress/compare/v0.5.1...v0.5.2
[0.5.1]: https://github.com/cedaro/satispress/compare/v0.5.0...v0.5.1
[0.5.0]: https://github.com/cedaro/satispress/compare/v0.4.1...v0.5.0
[0.4.1]: https://github.com/cedaro/satispress/compare/v0.4.0...v0.4.1
[0.4.0]: https://github.com/cedaro/satispress/compare/v0.3.2...v0.4.0
[0.3.2]: https://github.com/cedaro/satispress/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/cedaro/satispress/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/cedaro/satispress/compare/v0.2.3...v0.3.0
