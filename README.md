# Send2Api for Gravity Forms

Send Gravity Forms entries to a [Send2Api](https://send2api.com) webhook. Send2Api records the entry under Events and runs the steps you published.

Free for Send2Api customers. No licence key. Updates come from GitHub. Requires Gravity Forms 2.5 or newer. The official Webhooks Add-On is not required.

[Send to API for Gravity Forms](https://vanrossum.dev/products/gf-send-to-api) is a separate paid plugin. It sends entries from WordPress to any REST API. This plugin only posts to a Send2Api webhook, `https://hooks.send2api.com/h/...`.

## Requirements

- WordPress 6.0 or newer
- PHP 8.0 or newer
- Gravity Forms 2.5 or newer
- A Send2Api account

## Install

Download `send2api-for-gravity-forms.zip` from [Releases](https://github.com/jeffreyvr/send2api-for-gravity-forms/releases). In WordPress, open Plugins, Add New, Upload Plugin.

Install that zip. The Source code archive GitHub adds to a release is a different package, and WordPress will not treat it as this plugin.

From a git checkout:

```bash
composer install --no-dev --prefer-dist
```

Copy the folder to `wp-content/plugins/send2api-for-gravity-forms/`.

## Connect a form

1. In Send2Api, create a webhook and copy its URL.
2. On the form, open Settings, Send2Api, Add New, and paste the URL.
3. To ignore other requests to that URL, in Send2Api set Only accept requests from to Gravity Forms (Send2Api add-on) and click Generate a secret. In the feed, turn on Sign requests and paste the secret.
4. Choose named fields or the full entry, save, and submit a test entry.
5. In Send2Api, map the fields and publish.

File uploads are sent as the URL Gravity Forms stored. JSON is limited to 1 MB. Spam entries are not sent. With a payment add-on, the feed can wait until payment is received.

A note on the entry records the result. Open Events in Send2Api for the event id. A 401 means the secret in the feed is not the one Send2Api generated for this webhook.

## Updates

WordPress checks [this repository](https://github.com/jeffreyvr/send2api-for-gravity-forms/) and installs `send2api-for-gravity-forms.zip` from the release.

To publish, set `Version` in `send2api-for-gravity-forms.php` and push that file to `main`. The release workflow builds the zip. A tag must be `v` plus that version. Build the same zip locally with `bash bin/build-release.sh`.

Another repository URL can be set with `SEND2API_GF_GITHUB_REPOSITORY` in `wp-config.php`, or the `send2api_gf_github_repository` filter. A private repository needs `SEND2API_GF_GITHUB_TOKEN`. Do not commit the token.

## Hooks

- `send2api_gf_payload` changes the array before it is encoded. Return an associative array.
- `send2api_gf_webhook_hosts` adds ingest hostnames. The default is `hooks.send2api.com`.

## Development

```bash
composer install
composer test
```

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
