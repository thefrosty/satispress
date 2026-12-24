# Getting Started

To get started using SatisPress, a few things need to be done:

1. Add plugins or themes to the repository
2. Create an API Key to access the repository
3. Configure Composer to connect to the repository

## Add Plugins or Themes to the Repository

When plugins and themes are added to the SatisPress repository the version that is currently installed is cached and saved as an artifact (zip file). New releases are also downloaded and saved as soon as WordPress is aware they're available. 

All cached versions are exposed in `packages.json` so they can be required with Composer -- even versions that haven't yet been installed by WordPress!

On the *Settings &rarr; SatisPress* screen, click the __Add packages__ button and choose the plugins and themes you want to include in your repository. After that, the button is called __Manage packages__.

![Dialog titled Manage packages, with a checkbox for each installed plugin and a search field](images/repository-setup.png)

The **Repository** tab lists the packages and their releases. Click a version number to see how to require it with Composer, or to download it.

![Repository tab with a package's details. A selected release shows its Composer command, its line in composer.json and its download URL](images/repository.png)

## Remove Plugins or Themes

Unchecking a package under __Manage packages__ removes it from the repository right away, and Composer can no longer download it. Its archived releases are kept, so checking it again restores every version.

When you delete a plugin or theme from WordPress, SatisPress stops managing it and deletes its archived releases. Archives of packages that are no longer installed are also cleaned up after SatisPress upgrades. Before deleting a package, remove it from the `composer.json` of any project that requires it: a fresh `composer install` fails for packages that are gone.

To keep archives of deleted plugins and themes, turn the cleanup off:

```php
add_filter( 'satispress_delete_orphaned_archives', '__return_false' );
```

Packages that other plugins add with the [`satispress_repositories` filter](extending.md#serving-other-packages) keep their archives.

## Create an API Key

Cached packages are automatically protected, so you'll need to create an API key on the **Access** tab to access them from Composer. You can search for the user it belongs to by name, username or email address. Copy it right away: SatisPress only stores a hash of the key and can't show it again.

![Access tab with a new API key in a field with a Copy button](images/new-api-key.png)

A key has the same access as the user it belongs to. To create one for someone else, find them by name, username or email address.

![User field with a list of the users that were found](images/select-user.png)

See the documentation on [Security](security.md) for more information.

![Access tab with a list of API keys. Each one shows its last four characters, when it was last used, and Replace and Revoke buttons](images/api-keys.png)

## Configure Composer

Finally, you need to add the SatisPress repository to `composer.json` and connect to it using an API key. The **Composer** tab contains instructions for configuring Composer.

See the documentation on [Composer](composer.md) for more information.

[Back to Index](index.md)
