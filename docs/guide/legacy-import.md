# Legacy import

Coming from XBackBone 3? XBackBone can **migrate your users and uploads** and keep old share links
working. The old instance is only read, never changed.

You can run the import in two ways:

- During setup, from the [web installer](/guide/installation#_4-run-the-guided-installer)'s import
  step, or
- Any time afterwards, from the command line.

## What gets migrated

- **Users** keep their password, role, disk quota and registration date. Users who were disabled
  stay disabled.
- **Uploads** are copied into your configured [storage backend](/guide/storage), with their name,
  date and visibility.
- **Old links keep working.** They are permanently redirected to the new ones, so existing embeds
  and shared links don't break:

  | Old link | Opens |
  | -------- | ----- |
  | `/{userCode}/{code}` and `/{userCode}/{code}.png` | the preview page |
  | `/{userCode}/{code}/raw` and `/{userCode}/{code}/raw.png` | the file |
  | `/{userCode}/{code}/download` | the download |

::: warning Keep the same domain
Old links can only be redirected if the new instance answers on the address of the old one.
:::

## What changes for your users

- **They sign in with their email**, no longer with their username. Capital letters don't matter.
- **They have to set up their clients again.** API tokens are not migrated, so ShareX and the other
  tools need a new configuration from the **Integrations** page.
- **LDAP login no longer exists.** Users who came from LDAP sign in with the last password they used on
  the old instance. If the old instance made up an email for them, set the real one in
  **Settings → Users**.
- **Tags, personal preferences and the old deletion links** are not migrated.

## Before you start

You need, from the server where the new instance runs:

- **The old database.** Its details are in the `config.php` of the old instance. With SQLite it is a
  file, usually `resources/database/xbackbone.db`.
- **The old files**, as a folder that the new instance can read, usually `storage/`. If the old
  instance kept them on a remote storage (S3, FTP, Dropbox, Google Cloud), copy them to a local folder
  first, keeping the same subfolders.

::: warning Back up first
Imports write users and resources into your new database and storage. Take a backup before you
start, and verify a handful of migrated links afterwards.
:::

## Running the import

Run the command from the root of the new instance. Add `--dry-run` first, to see what would be
imported without writing anything.

From SQLite:

```bash
php xbb xbackbone:import \
  --driver=sqlite \
  --db-file=/var/www/old/resources/database/xbackbone.db \
  --storage-path=/var/www/old/storage \
  --dry-run
```

From MySQL or MariaDB:

```bash
php xbb xbackbone:import \
  --db-host=127.0.0.1 \
  --db-database=xbackbone \
  --db-username=xbackbone \
  --db-password=secret \
  --storage-path=/var/www/old/storage \
  --dry-run
```

If the numbers look right, run the same command without `--dry-run`. You can run it again at any
time: users and uploads that are already there are skipped.

### Useful options

| Option | What it does |
| ------ | ------------ |
| `--with-previews` | Generates the previews of the imported files. It needs a [queue worker](/guide/installation#_5-background-processing). |
| `--orphans=admin` | Gives the uploads without an owner to the first administrator, instead of skipping them. Add `--admin-id` to choose another user. |
| `--on-missing-file=fail` | Stops when a file is missing from the old storage, instead of skipping it. |

Run `php xbb xbackbone:import --help` for the full list.

::: tip Do it once, on a quiet instance
Run the import before opening the new instance to users.
:::
