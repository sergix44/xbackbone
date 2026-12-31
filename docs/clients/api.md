# REST API

XBackBone exposes a **versioned REST API** (currently **v1**) for uploading and deleting files
programmatically. It's what every client integration uses under the hood, and you can call it
directly from your own code or tooling.

::: tip Per-instance OpenAPI docs
Every instance serves an interactive OpenAPI reference for its own version at **`/docs/api`**. You need to
be signed in to see it, unless an administrator makes it public in **Settings → General Settings**.
:::

## Authentication

Every request is authenticated with a personal access token, sent as a `Bearer` credential:

```
Authorization: Bearer <token>
```

Tokens come with the configurations you download from the **Integrations** page. To get one for your own
code, download the **CLI** script and copy the value of `XBB_TOKEN_DEFAULT`, near the top of the file.

Each token can only do what its abilities allow: `resource:upload` to upload and `resource:delete` to delete.
**Profile → Tokens** lists all your tokens, with their name, abilities and last use. You can revoke them
there at any time.

Also send `Accept: application/json`, so that errors come back as JSON.

## Upload

```
POST /api/v1/upload
```

A `multipart/form-data` request with one of:

- `file`: the file to upload;
- `data`: some text, to create a paste. If it is a web address, it becomes a short link instead.

The optional `name` sets the name of the upload.

```bash
curl https://files.example.com/api/v1/upload \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -F "file=@screenshot.png"
```

It returns `201 Created`. These are the fields you will use most:

```json
{
  "data": {
    "type": "IMAGE",
    "filename": "screenshot.png",
    "mime": "image/png",
    "size": 188621,
    "preview_url": "https://files.example.com/yQkG",
    "preview_ext_url": "https://files.example.com/yQkG.png",
    "raw_url": "https://files.example.com/raw/yQkG.png",
    "deletion_url": "https://files.example.com/delete/yQkG?signature=..."
  }
}
```

- `preview_ext_url` is the link to share, and `raw_url` is the file itself.
- `deletion_url` deletes the upload when opened, without signing in. Keep it private.

| Status | Meaning |
| ------ | ------- |
| `401` | The token is missing, wrong or revoked. |
| `403` | The token doesn't have the ability this needs. |
| `413` | The upload would exceed your disk quota, or is larger than the server accepts. |
| `422` | The request has neither `file` nor `data`, or the file is larger than PHP's `upload_max_filesize`. |

## Delete

```
DELETE /api/v1/resources/{code}
```

Deletes the resource identified by its short `code` — the same code embedded in its share URL.
Returns `204 No Content`. You must own the resource, or be an administrator, and the
token needs the `resource:delete` ability.
