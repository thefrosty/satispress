# WP-CLI

## Warming the Cache

SatisPress archives and hashes releases when they're first needed. After a deployment or a batch of updates, that can make the next `composer install` slow. Do the work ahead of time with:

```shell
wp satispress warm
```

It archives the installed version and the pending update of every managed package, and hashes all of their archives. Add slugs to only do that for some packages, or use `--type=plugin` or `--type=theme`:

```shell
wp satispress warm my-plugin my-other-plugin
```

The command exits with an error if a package has a problem, so you can use it in a deployment script.

## Status

```shell
wp satispress status
```

This lists the managed packages with their installed and latest versions, the number of archived releases, and the last time an archive was added or removed. It takes slugs, `--type` and `--format` (`table`, `csv`, `json` or `yaml`).

[Back to Index](index.md)
