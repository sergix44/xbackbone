# Clients

XBackBone is built around screen-capture and file-sharing tools: connect one, and a screenshot or
a dragged file lands on your instance with the short link already on your clipboard.

You set these up from the **Integrations** page of your instance, which generates a configuration with
your address and a personal upload token already in it.

::: warning Keep your token safe
Generated configurations and scripts embed an API token. Treat it like a password, and revoke it
from **Profile → Tokens** if it is ever exposed, then download a new configuration.
:::

## Capture apps

Install the app, then point it at your server.

| Client | Platforms |
| ------ | --------- |
| [ShareX](/clients/sharex) | Windows |
| [Xerahs](/clients/xerahs) | Windows · macOS · Linux |
| [ScreenCloud](/clients/screencloud) | Windows · macOS · Linux |
| [ishare](/clients/ishare) | macOS |

## Desktop & CLI

Drop-in scripts with native desktop or shell integration.

| Client | Platforms |
| ------ | --------- |
| [Spectacle (KDE)](/clients/spectacle) | Linux · KDE |
| [macOS (Share sheet)](/clients/macos) | macOS |
| [CLI script](/clients/cli-scripts) | Linux · macOS |

## Programmatic access

| Interface | Description |
| --------- | ----------- |
| [REST API](/clients/api) | Upload and delete files from your own code. Every client above uses it under the hood. |

## Any other tool

Don't see your tool? Any client that can send a `multipart/form-data` file with a bearer token can
upload to XBackBone. Point it at the `/api/v1/upload` endpoint of your instance: see the
[REST API](/clients/api) for an example and for how to get a token.
