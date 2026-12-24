# Upgrading

## From 4.x to 5.0

The Composer URLs, API keys, settings and archived releases stay the same, so your projects don't need any changes. SatisPress still needs WordPress 7.0, PHP 8.4 and Composer 2.

### Before you update

- **Update to 4.2.1 first, or update SatisPress on its own.** If 4.2.0 or earlier is updated to 5.0 together with other plugins on the _Dashboard &rarr; Updates_ screen, the update can stop halfway with a fatal error. The site then stays in maintenance mode for up to 10 minutes.
- **Make a backup of the database**, because of the change to API keys.
- **Check for custom code** that uses SatisPress' classes, functions or container. See [Custom code](#custom-code).

With Composer, require the new version:

```bash
composer require thefrosty/satispress:^5.0
```

### API keys

SatisPress 5 only stores a hash of each API key. The first request after the update replaces the existing keys with their hashes. They keep working, but the dashboard only shows their last four characters.

If you go back to 4.x, or restore an older version of the plugin without restoring the database, create new API keys. Version 4 can't read the hashes.

### Custom code

The `satispress_*` hooks and capabilities are the same. If you only use filters such as `satispress_vendor` or `satispress_plugins`, there's nothing to change.

Code that uses SatisPress' classes needs these changes:

| SatisPress 4 | SatisPress 5 |
|---|---|
| Namespace `SatisPress` | `TheFrosty\SatisPress` |
| Methods such as `get_slug()` and `check_scheme()` | `getSlug()` and `checkScheme()` |
| Pimple container: `$container['release.manager']` | [PHP-DI](https://php-di.org/) container: `$container->get('release.manager')`. The IDs are also constants of `ServiceProvider`. |
| `$container['id'] = ...` | `$container->set('id', ...)` |
| `$container->extend('repository.managed', ...)` | The `satispress_repositories` filter |
| Replacing `storage.packages` | The `satispress_storage` filter |
| `SatisPress\plugin()` | The arguments of the `satispress_compose` and `satispress_composed` actions |
| `SatisPress\get_packages_permalink()` | `Route\Composer::getUrl()` for `packages.json`, `Route\Composer::getRepositoryUrl()` for the repository |
| `SatisPress\get_package_metadata_url()` | `Route\Metadata::getUrlTemplate()` |
| `SatisPress\generate_random_string()` | `RandomString::generate()` |
| `SatisPress\sanitize_version()` | `VersionSanitizer::sanitize()` |
| `SatisPress\get_loggable_url()` | `UrlRedactor::redact()` |
| `AuthenticationException::getCode()` with a string | `AuthenticationException::getErrorCode()` |
| `token` in responses of `/satispress/v1/apikeys` | `id` and `last_four`. Only the response that creates a key has `token`. |
| `DELETE /satispress/v1/apikeys/{token}` | `DELETE /satispress/v1/apikeys/{id}?user={user}` |

Classes that implement `Storage\Storage` also need a `listDirectories()` method. See [Extending SatisPress](extending.md) for what's supported.

## From 3.x or `cedaro/satispress`

1. Make sure that every project uses Composer 2. SatisPress 4 and later don't support Composer 1.
2. If SatisPress was installed with Composer, switch to the new package:

   ```bash
   composer remove cedaro/satispress
   composer require thefrosty/satispress:^5.0
   ```

3. Follow the steps for [4.x to 5.0](#from-4x-to-50).

If the site still runs a version before 0.3.0, update to 4.2.1 first. SatisPress 5 doesn't move archives and API keys from those versions.

[Back to Index](index.md)
