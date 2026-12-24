# Continuous Integration

Create an API key for each CI service, so that you can revoke one without affecting the others.

Store the key as a secret, and pass it to Composer with the `COMPOSER_AUTH` environment variable. For example, with GitHub Actions:

```yaml
- name: Install dependencies
  run: composer install --no-dev --prefer-dist
  env:
    COMPOSER_AUTH: '{"http-basic": {"packages.example.com": {"username": "${{ secrets.SATISPRESS_API_KEY }}", "password": "satispress"}}}'
```

SatisPress hashes a release when Composer first asks for it. If builds are slow after many plugins were updated, run [`wp satispress warm`](../cli.md#warming-the-cache) on the package server first.

[Back to Index](../index.md)
