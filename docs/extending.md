# Extending SatisPress

Other plugins can change what SatisPress serves, who can access it and where it stores archives. Everything here uses regular WordPress hooks. The class constants are optional, but they save you from typos.

## Serving Other Packages

SatisPress serves the plugins and themes that are chosen in the settings. The `satispress_repositories` filter can add packages that aren't installed on the site, such as the products of a store. Each entry is a `PackageRepository`:

```php
<?php
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\Repository\AbstractRepository;
use TheFrosty\SatisPress\Repository\ManagedPackages;
use TheFrosty\SatisPress\ServiceProvider;

final class ProductRepository extends AbstractRepository
{
    public function __construct(private readonly PackageFactory $factory)
    {
    }

    public function all(): array
    {
        return [
            $this->factory->create(Package::TYPE_PLUGIN)
                ->setName('My Product')
                ->setSlug('my-product')
                ->setType(Package::TYPE_PLUGIN)
                ->setDescription('It does something useful.')
                ->build(),
        ];
    }
}

add_action('satispress_compose', static function ($plugin, $container): void {
    add_filter(
        ManagedPackages::FILTER_REPOSITORIES,
        static fn(array $repositories): array => [
            ...$repositories,
            new ProductRepository($container->get(ServiceProvider::PACKAGE_FACTORY)),
        ]
    );
}, 10, 2);
```

SatisPress adds the releases that are in its storage. To add one, archive it with the release manager, from a URL or from a zip file on the same server:

```php
$release_manager = $container->get(ServiceProvider::RELEASE_MANAGER);
$release_manager->archive(new Release($package, '1.0.0', 'https://example.com/my-product-1.0.0.zip'));
$release_manager->archiveFile(new Release($package, '1.1.0'), '/path/to/my-product-1.1.0.zip');
```

Nothing happens if the release is already archived. Both methods throw a `SatispressException` if they can't archive it, for example because the file isn't a valid package.

## Limiting Access

Users need the `satispress_view_packages` and `satispress_download_packages` [capabilities](security.md#capabilities). SatisPress also checks `satispress_view_package` and `satispress_download_package` with the package, and with the release when there is one, so a `map_meta_cap` filter can limit users to some packages:

```php
<?php
use TheFrosty\SatisPress\Capabilities;

add_filter('map_meta_cap', static function (array $caps, string $cap, int $user_id, array $args): array {
    if ($cap !== Capabilities::VIEW_PACKAGE && $cap !== Capabilities::DOWNLOAD_PACKAGE) {
        return $caps;
    }

    return my_user_owns_package($user_id, $args[0]->getSlug()) ? $caps : ['do_not_allow'];
}, 20, 4);
```

Packages someone can't view are left out of `packages.json`, and their metadata gives a 404 response.

## Authentication Servers

An authentication server turns a request's credentials into a user ID. Implement `TheFrosty\SatisPress\Authentication\Server`, set it on the container and add its ID with the `satispress_authentication_servers` filter:

```php
<?php
use TheFrosty\SatisPress\ServiceProvider;

add_action('satispress_compose', static function ($plugin, $container): void {
    $container->set('my_plugin.authentication', static fn(): MyServer => new MyServer());

    add_filter(ServiceProvider::FILTER_AUTHENTICATION_SERVERS, static function (array $servers): array {
        // API keys have priority 20. The server that rejects requests has priority 100.
        $servers[30] = 'my_plugin.authentication';

        return $servers;
    });
}, 10, 2);
```

The first server whose `checkScheme()` returns `true` handles the request. Its `authenticate()` returns a user ID, or throws an `AuthenticationException`.

## Custom Storage Adapters

Archives are stored in the uploads directory by default. The `satispress_storage` filter can replace that with another place, such as object storage:

```php
<?php
use TheFrosty\SatisPress\ServiceProvider;

add_filter(ServiceProvider::FILTER_STORAGE, static fn(): MyStorage => new MyStorage());
```

Implement `TheFrosty\SatisPress\Storage\Storage`. Paths are relative and look like `my-plugin/my-plugin-1.0.0.zip`.

| Method | What it has to do |
|---|---|
| `checksum($algorithm, $file)` | Return the hash of the file's contents. SatisPress remembers it until `modifiedTime()` changes. |
| `delete($file)` | Delete the file, and its directory when it's empty. |
| `exists($file)` | Return whether the file exists. |
| `listDirectories()` | Return the names of the top-level directories. |
| `listFiles($path)` | Return the names of the zip files in a directory, without its path. |
| `modifiedTime($file)` | Return a Unix timestamp. It also gets directories: return the time a file was last added or removed. |
| `move($source, $destination)` | Store a local file. `$source` is an absolute path, and the file can't stay there. |
| `send($file)` | Return a `Response` that downloads the file, or redirects to a temporary URL. |

`checksum()` and `modifiedTime()` have to throw `FileNotFound` for a file that doesn't exist.

`modifiedTime()` also decides the `Last-Modified` header of the metadata, which lets Composer keep using its cached copy. SatisPress calls it and `exists()` for every release of a package that's requested. If each call is a request to another server, remember the results.

New archives are created in the working directory on the web server before they're moved.

## Container

SatisPress creates its objects with a [PHP-DI](https://php-di.org/) container. The `satispress_compose` action runs before they're created, and receives the plugin and the container. The IDs are constants of `TheFrosty\SatisPress\ServiceProvider`. Use `$container->set()` to replace an entry.

The `satispress_composed` action runs once all hooks are registered.

Prefer a filter when there's one. The container's entries are internal and can change in a minor version.

## Hooks

### Actions

| Action | Arguments | When |
|---|---|---|
| `satispress_compose` | Plugin, container | Before SatisPress creates its objects. |
| `satispress_composed` | Plugin, container | After SatisPress registered its hooks. |
| `satispress_send_release` | `Release` | Before a release is downloaded. |

### Filters

| Filter | Value | Other arguments |
|---|---|---|
| `satispress_archive_excludes` | Names of the top-level files and directories to leave out of an archive. | `Release` |
| `satispress_artifact_validators` | Container IDs of the checks for new archives, by priority. | |
| `satispress_authentication_servers` | Container IDs of the authentication servers, by priority. | |
| `satispress_checksum_cache_ttl` | Seconds to remember checksums. A month by default. | |
| `satispress_debug_mode` | Whether unexpected errors are shown. The value of `WP_DEBUG` by default. | |
| `satispress_delete_orphaned_archives` | Whether to delete the archives of plugins and themes that are no longer installed. | |
| `satispress_enable_update_checker` | Whether SatisPress checks GitHub for its own updates. | |
| `satispress_htaccess_rules` | Lines of the `.htaccess` file in the working directory. | |
| `satispress_is_orphaned_package` | Whether a package's archives can be deleted. | Slug |
| `satispress_package_download_url` | URL that a new release is downloaded from. | `Release` |
| `satispress_plugins` | Plugin files to serve, such as `basic/basic.php`. | |
| `satispress_repositories` | `PackageRepository` objects with the packages to serve. | |
| `satispress_sanitize_settings` | Settings to save. | |
| `satispress_storage` | Where archives are stored. | |
| `satispress_themes` | Slugs of the themes to serve. | |
| `satispress_vendor` | Vendor in the names of the packages. | |
| `satispress_working_directory` | Absolute path of the working directory. | |

[Back to Index](index.md)
