# Storage backends

XBackBone stores uploads through [Flysystem](https://flysystem.thephpleague.com/), so you can keep
files on the local disk or push them to a remote service. Four backends are supported:

- **Local disk** (default)
- **Amazon S3** and S3-compatible services
- **FTP**
- **SFTP**

The active backend is selected with `FILESYSTEM_DISK` in your `.env`, and the
[web installer](/guide/installation#run-the-installer) can configure it for you during
setup.

::: info Content-addressed
Whatever the backend, uploads are **content-addressed**: each file is stored under a fingerprint
derived from its contents, so uploading the same file twice stores the bytes only once.
:::

## Local disk

The default. No extra configuration is required:

```dotenv
FILESYSTEM_DISK=local
```

Files live in `storage/app`. To keep them in another folder, choose it in the web installer or set its
absolute path:

```dotenv
LOCAL_ROOT=/mnt/uploads
```

Make sure the web server user can write to the folder, and that your web server does **not** serve it
directly.

## Amazon S3 (and compatible)

Works with AWS S3 and any S3-compatible provider (MinIO, Backblaze B2, Cloudflare R2,
DigitalOcean Spaces, Wasabi, …).

```dotenv
FILESYSTEM_DISK=s3

AWS_ACCESS_KEY_ID=your-access-key
AWS_SECRET_ACCESS_KEY=your-secret-key
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=your-bucket
AWS_USE_PATH_STYLE_ENDPOINT=false
```

For S3-compatible providers, also set a custom endpoint and usually enable path-style addressing:

```dotenv
AWS_ENDPOINT=https://s3.your-provider.com
AWS_USE_PATH_STYLE_ENDPOINT=true
```

The credentials need permission to read, write and delete the objects of the bucket, and to list
them (`s3:GetObject`, `s3:PutObject`, `s3:DeleteObject` and `s3:ListBucket`).

::: tip
Most non-AWS providers require `AWS_USE_PATH_STYLE_ENDPOINT=true`. If uploads fail with bucket/DNS
errors, that is the first thing to flip.
:::

## FTP

```dotenv
FILESYSTEM_DISK=ftp

FTP_HOST=ftp.example.com
FTP_USERNAME=xbackbone
FTP_PASSWORD=secret
```

| Variable | Default | Description |
| -------- | ------- | ----------- |
| `FTP_PORT` | `21` | Port of the server. |
| `FTP_ROOT` | | Folder to store the files in. |
| `FTP_SSL` | `false` | Set to `true` to encrypt the connection (FTPS). |
| `FTP_PASSIVE` | `true` | Passive mode. |
| `FTP_TIMEOUT` | `30` | Timeout, in seconds. |

## SFTP

```dotenv
FILESYSTEM_DISK=sftp

SFTP_HOST=sftp.example.com
SFTP_USERNAME=xbackbone
SFTP_PASSWORD=secret
```

| Variable | Default | Description |
| -------- | ------- | ----------- |
| `SFTP_PRIVATE_KEY` | | Path of a private key, to sign in with it instead of a password. |
| `SFTP_PASSPHRASE` | | Passphrase of the private key. |
| `SFTP_PORT` | `22` | Port of the server. |
| `SFTP_ROOT` | | Folder to store the files in. |
| `SFTP_TIMEOUT` | `30` | Timeout, in seconds. |

The web installer only asks for a password. To use a private key, add it to `.env` afterwards.

## Switching backends

Files are not moved for you. To change backend on an instance that is already in use:

1. Copy every file from the old backend to the root of the new one, keeping the same names.
2. Change `FILESYSTEM_DISK` and its settings in `.env`.
3. Refresh the cached configuration and restart the queue workers:

   ```bash
   php xbb optimize
   php xbb queue:restart
   ```

::: warning Copy the files first
XBackBone doesn't store a file it already knows. If the old files are missing from the new backend, their
links stop working, and so do new uploads of the same files.
:::
