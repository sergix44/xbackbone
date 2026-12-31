# ScreenCloud

<Badge type="tip" text="Windows" /> <Badge type="tip" text="macOS" /> <Badge type="tip" text="Linux" />

[ScreenCloud](https://screencloud.net/) is an open-source screen capture and file sharing app for
Windows, macOS and Linux. XBackBone ships a ScreenCloud **uploader plugin** that you install
straight from a link — no manual file editing.

## Set up

1. Sign in to your XBackBone instance.
2. Open **Integrations** from the top menu.
3. On the **ScreenCloud** card, click **Copy install link**.
4. In ScreenCloud, open the uploader/plugin settings and choose to **install a plugin from a URL**,
   then paste the link. ScreenCloud downloads and installs the XBackBone uploader.
5. Select the newly installed uploader (named after your instance, e.g. **XBackBone Uploader**) as your active uploader.

That's it. Capture a screenshot in ScreenCloud and it uploads to your instance, with the share link
ready to copy.

## What the link contains

The install link is a **signed URL** that serves a small plugin package (`main.py`, `metadata.xml`,
`settings.ui`, `icon.png`, and a `config.json`) pre-filled with your instance URL and a personal API
token. The plugin uploads to the [`/api/v1/upload`](/clients/api#upload) endpoint with your token as
a `Bearer` credential and reads the resulting share URL from the response.

The plugin's name, ScreenCloud identifier, and Python class are all derived from your instance's
`APP_NAME`. This means each XBackBone instance generates its own distinct plugin, so you can install
uploaders from several instances in ScreenCloud at once without one overwriting another.

The token is granted only the `resource:upload` [ability](/clients/api#authentication) — enough to
upload new resources; the ScreenCloud plugin has no built-in way to delete them. You can review or
change the token and host later from the plugin's **Upload Settings** dialog inside ScreenCloud.

::: warning Keep your install link private
Anyone who has the link can upload to your account, so treat it like a password. It stops working after
one hour. If it leaks before that, wait until it expires, then revoke the ScreenCloud tokens you don't
recognize from **Profile → Tokens**.
:::

## Troubleshooting

- **The link can't be downloaded.** It is older than one hour: reload the **Integrations** page and copy a
  new one.
- **Uploads fail with a 401 / "Unauthenticated".** The token was revoked or the config is stale —
  install the plugin again with a new link from **Integrations** (or update the token in
  the plugin's settings dialog).
- **Links point to the wrong host.** Install the plugin again after changing your instance's
  `APP_URL`; the URL is baked into the plugin config at generation time.

## See also

- [ShareX](/clients/sharex) / [Xerahs](/clients/xerahs) — config-file based capture clients.
- [REST API](/clients/api) — the endpoint the plugin uploads to, for use from any tool.
