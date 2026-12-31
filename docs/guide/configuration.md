# Configuration

XBackBone is configured at two levels:

- **Environment** (`.env`) — infrastructure settings: URL, database, mail, cache, queue and
  storage drivers. Applied at boot.
- **Runtime settings** — application behaviour managed from the admin **Settings** page,
  changeable without a redeploy.

## Environment reference

### Application

```dotenv
APP_NAME=XBackBone
APP_URL=https://files.example.com
APP_TIMEZONE=UTC
```

| Variable | Description |
| -------- | ----------- |
| `APP_NAME` | Name of your instance, shown in the page titles, link previews and client setups. |
| `APP_URL` | Public base URL. Used to build share links, so set it correctly. |
| `APP_TIMEZONE` | Timezone of the dates. |
| `APP_ENV` | Defaults to `production`. Leave it unset. |
| `APP_DEBUG` | Defaults to `false`. Never turn it on in production: error pages would show your settings to visitors. |

::: warning Keep `APP_KEY` with your backups
`APP_KEY` is generated when you create the project, and it encrypts the
[two-factor](#two-factor-login) secrets. If you restore a database without the key it was used with,
users with two-factor login can't sign in. To change the key, put the old one in `APP_PREVIOUS_KEYS`
so existing secrets can still be read.
:::

### Database

SQLite is the default and requires no server. To use MySQL/MariaDB or PostgreSQL, set the
connection details:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=xbackbone
DB_USERNAME=xbackbone
DB_PASSWORD=secret
```

::: tip
The [web installer](/guide/installation#run-the-installer) writes these values for you
and runs the migrations automatically.
:::

### Storage

```dotenv
FILESYSTEM_DISK=local
```

The default `local` disk stores uploads on the server's filesystem. To use S3, FTP or SFTP, see
the dedicated [Storage backends](/guide/storage) page.

### Cache, queue and sessions

```dotenv
CACHE_STORE=database
QUEUE_CONNECTION=database
SESSION_DRIVER=database
SESSION_LIFETIME=120
```

These default to the database, which works everywhere with no extra services. For higher
throughput, switch them to Redis:

```dotenv
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null
```

::: warning
`QUEUE_CONNECTION` drives media-preview generation. With any value other than `sync`, make sure a
[queue worker](/guide/installation#background-processing) is running.
:::

### Mail

Email is used to confirm new accounts and reset passwords. By default messages are only written to the
log, so configure an SMTP server. Do it before you allow sign-ups: new users can't use their account until
they confirm their address.

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=postmaster@example.com
MAIL_PASSWORD=secret
MAIL_FROM_ADDRESS="files@example.com"
MAIL_FROM_NAME="XBackBone"
```

The connection is encrypted from the start on port 465. On other ports it is encrypted when the server
supports it.

### Previews

These are optional, and the defaults suit most instances:

| Variable | Default | Description |
| -------- | ------- | ----------- |
| `PREVIEWS_MAX_DIMENSION` | `600` | Longest side of a preview, in pixels. |
| `PREVIEWS_QUALITY` | `80` | WebP quality, from 0 to 100. |
| `PREVIEWS_RASTER_SIZE_THRESHOLD` | `524288` | Images up to this size, in bytes, are shown as they are, without a preview. |
| `PREVIEWS_DENSITY` | `150` | Resolution used to draw PDF and SVG previews, in DPI. |
| `PREVIEWS_FRAME_SECONDS` | `1.0` | Second of the video used as its preview. |
| `FFMPEG_PATH`, `FFPROBE_PATH` | `ffmpeg`, `ffprobe` | Set them if the programs are not in the `PATH`. |
| `FFMPEG_TIMEOUT` | `120` | Longest time ffmpeg can take, in seconds. |

### Activity log

XBackBone records notable events (uploads, user and token changes, logins, …) to an activity feed.
It is enabled by default and needs no configuration.

```dotenv
ACTIVITYLOG_ENABLED=true
```

| Variable | Description |
| -------- | ----------- |
| `ACTIVITYLOG_ENABLED` | Set to `false` to stop recording activity entirely. |

Entries are kept until you delete them. To remove the ones older than a year every night, add this to
your crontab:

```txt
0 3 * * * cd /var/www/xbackbone && php xbb activitylog:clean --force >> /dev/null 2>&1
```

### Updates

The [in-app updater](/guide/upgrading#from-the-admin-area) auto-detects Composer. Only set this if
it lives at a non-standard path:

```dotenv
XBB_COMPOSER_BINARY=/usr/local/bin/composer
```

## Runtime settings

Administrators can change these live from the **Settings** page.

Under **General Settings**:

- **Enable user sign up**: let visitors create an account. Off by default.
- **Default theme**: for guests, and for users who haven't chosen their own in their profile.
- **Load remote images in rendered Markdown**: load them from the sites that host them, or show links
  instead. Uploaded images are not affected.
- **Largest Markdown file to render**: larger files only show their source. The default is 128 KB.
- **Make API documentation public**: let anyone open `/docs/api`. By default only signed-in users can.

The other sections:

- **User Management**: create, edit and disable users, and set their role and disk quota.
- **Statistics**: files, storage, views and downloads of the whole instance.
- **Activity Log**: a searchable feed of what happened on the instance. Users see their own activity in
  their profile.
- **Updates**: check for new releases and [upgrade from the browser](/guide/upgrading#from-the-admin-area).

## Two-factor login

Each user can protect their account with a code from an authenticator app, such as Aegis, Google
Authenticator or 1Password. It is optional and off by default.

To turn it on, open **Profile → Two-factor**, confirm your password, scan the QR code and enter the
code the app shows. Then save the **recovery codes**: each one signs you in once if you lose your
phone.

Only password logins ask for a code. Passkeys already require your device and its screen lock, and API
tokens used by upload clients keep working as before.

### When someone is locked out

If a user has lost both their phone and their recovery codes, an administrator can click **Reset
two-factor** next to them in **Settings → User Management**. The user then signs in with only their password
and can set it up again.

If the only administrator is locked out, use the command line on the server:

```bash
php xbb xbackbone:reset-two-factor admin@example.com
php xbb xbackbone:reset-two-factor admin@example.com --apply
```

The first command only shows what would happen. `--apply` makes the change.

## Applying changes

After editing `.env`, refresh the cached configuration and restart the queue workers:

```bash
php xbb optimize
php xbb queue:restart
```

Runtime settings changed from the admin area take effect immediately.
