# Upgrading

XBackBone's application logic lives in the versioned `xbackbone/core` Composer package, while your
deployment is the thin `app` skeleton. Upgrading (or rolling back) is therefore a matter of
changing **one version constraint** and updating dependencies.

::: tip Why this is nice
Because the core is a package, an upgrade doesn't touch your `.env` or your uploads. You can also
[downgrade](#downgrade) if a release misbehaves.
:::

## Before you upgrade

- Take a **backup** of your database (`xbb.db` in the project folder with SQLite), your uploaded files and
  your `.env` file, which holds the `APP_KEY` that [two-factor login](/guide/configuration#two-factor-login) depends on. Upgrades can
  change the database, and that is not always reversible.
- Note your **current version**, so you can go back to it: `composer show xbackbone/core`.

## From the admin area

The easiest way to upgrade is from the browser — no shell access required. As an admin, open
**Settings → Updates**:

1. XBackBone shows your **current version** and the **latest release**. The result is cached for six
   hours: click **Check for updates** to look again. Release candidates are only offered while you are
   running one.
2. Click **Upgrade to latest**. XBackBone rewrites the `xbackbone/core`
   requirement in the skeleton's `composer.json`, runs Composer, and then applies the new
   migrations, rebuilds the caches and restarts the queue workers for you. Progress is streamed
   live on the page.

::: warning Requirements
The web server user must be able to run Composer and to write to the whole project folder, including
`vendor/`, `composer.json` and `composer.lock`. If Composer lives at a non-standard path, set
`XBB_COMPOSER_BINARY` in your `.env`. Otherwise, upgrade from the command line.
:::

## From the command line

This runs the same steps as the button in the admin area. Run it from the project root, as the user who owns
the files:

```bash
php xbb xbackbone:upgrade
```

It installs the latest release. Add `--to=4.1.0` to choose a version.

### Step by step

To run each step yourself, for example in a deployment script:

```bash
php xbb down
composer require xbackbone/core:^4.1 --with-all-dependencies
php xbb migrate --force
php xbb optimize
php xbb queue:restart
php xbb up
```

## Downgrade

Require the exact version you want to go back to. A range such as `^4.0` would install the newest 4.x
again:

```bash
composer require xbackbone/core:4.0.0 --with-all-dependencies
php xbb optimize
php xbb queue:restart
```

::: warning Migrations are not undone
If the newer version changed the database, going back to the old package doesn't change it back. Restore
your database backup if the old version needs it.
:::
