# Send2Api for Gravity Forms

Send Gravity Forms entries to a [Send2Api](https://send2api.com) webhook. Send2Api records each entry under Events, then runs the steps you published. A step can send a request to your API, send an email, or do both.

This plugin is free for Send2Api customers. It has no licence key. It is not listed on WordPress.org. Updates come from GitHub releases.

It works with any Gravity Forms licence. It does not use the official Gravity Forms Webhooks Add-On.

## How this differs from Send to API for Gravity Forms

[Send to API for Gravity Forms](https://vanrossum.dev/products/gf-send-to-api) is a separate paid plugin by the same maker. It stays on the WordPress site and sends entries to any REST API you configure there. Use that plugin if you are not using Send2Api, or if you want the request built in WordPress.

This plugin only delivers an entry to your Send2Api webhook. The URL has to be a Send2Api ingest URL, `https://hooks.send2api.com/h/...`. Field mapping, login to the destination API, email steps, retries of those steps, and the event log all happen in Send2Api.

## Requirements

- WordPress 6.0 or newer
- PHP 8.0 or newer
- Gravity Forms 2.5 or newer, on Personal, Pro, Elite, Nonprofit, or any other licence
- A Send2Api account

Gravity Forms must be active. The official Webhooks Add-On is not required.

## Install

Install `send2api-for-gravity-forms.zip` from the GitHub releases of this plugin. In WordPress, open Plugins, Add New, Upload Plugin, upload that zip, and activate Send2Api for Gravity Forms.

The plugin directory must stay `wp-content/plugins/send2api-for-gravity-forms/`. WordPress uses that directory when it installs an update.

Do not install the "Source code" archive GitHub attaches to a release. That archive root folder is the repository name plus the ref. WordPress will not treat it as this plugin.

If you have a copy of the repository instead of a release zip, install production dependencies before activating.

```bash
composer install --no-dev --prefer-dist
```

Copy the folder to `wp-content/plugins/send2api-for-gravity-forms/`.

## Connect a form

1. In Send2Api, create a webhook and copy the webhook URL at the top of the editor. The URL works immediately. Until you publish, Send2Api records each entry under Events and runs no steps. That is when you map fields.
2. In WordPress, open the form and go to Settings, Send2Api, Add New.
3. Paste the webhook URL.
4. Choose what to send.
   - Named fields. You pick names such as `email` and `first_name`. In Send2Api those are `{{ input.body.email }}` and `{{ input.body.first_name }}`.
   - Full entry. Gravity Forms field IDs are the keys, with the entry id, creation date in UTC, and source URL. In Send2Api, the first name of a name field is `{{ input.body["1.3"] }}`. After a test entry arrives, the field picker in Send2Api inserts the brackets.
5. You can set a condition, the same way as other Gravity Forms feeds.
6. Save the feed and submit a test entry.
7. In Send2Api, map the fields, then publish. Submit the form once more and follow it under Events.

File upload fields are sent as the URL Gravity Forms stored. This plugin does not send multipart file uploads. JSON requests are limited to 1 MB. A larger entry is not sent, and the entry note says so.

Entries Gravity Forms marks as spam do not run feeds. Editing an entry later does not send it again. When the form has a payment add-on, the feed can wait until payment is received.

### Only accept requests from this site

Anyone who knows the webhook URL can post to it. To ignore other requests, do both of these.

1. In the feed, set Webhook secret to a long random value.
2. In Send2Api, open the trigger's advanced settings and set Only run when to the condition below.

```liquid
input.headers["x-webhook-secret"] == "your-random-value"
```

The plugin sends that value in the `X-Webhook-Secret` header. Requests that fail the condition run nothing and do not count toward the monthly event limit. Gravity Forms encrypts the secret when it can.

The [Gravity Forms guide](https://send2api.com/docs/guides/gravity-forms) shows the same header check.

## When something goes wrong

Send2Api answers before it runs your API or email steps. A slow destination does not hold up the form. This plugin waits up to 8 seconds for that answer.

A note on the entry records the result.

- Accepted entries include the event id, `evt_...`. Open Events in Send2Api to see the request and each step. Send2Api retries a failed step on its own.
- A refused entry quotes Send2Api's error. Field checks return HTTP 422. A missing webhook returns 404. A bad signature returns 401. A payload Send2Api will not accept is also refused. Those are not retried, because sending the same request again will not fix them.
- If the site cannot reach Send2Api, or Send2Api answers 429 or 5xx other than 501, WordPress cron tries again after 1 minute, then after 5 minutes. A 429 uses the `Retry-After` header, waits at least a minute and at most a week, and is tried only once more. The note says when the next try is. WordPress cron has to be running.

An entry that Send2Api has already accepted is not sent again if the feed runs again for that entry.

Gravity Forms logging for this add-on records the feed id, entry id, HTTP status, and event id. It does not record the webhook secret or the submitted values. Turn logging on under Forms, Settings, Logging.

## Updates

WordPress checks GitHub for a new release. The checker is [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) by Yahnis Elsts, bundled with the plugin. There is no WordPress.org update and no paid licence check.

The default repository is `https://github.com/jeffreyvr/send2api-for-gravity-forms/`.

That repository has to exist and be public before sites can update. Until it does, update checks find nothing and WordPress does not offer an update.

To publish a release, follow these steps.

1. Set `Version` in `send2api-for-gravity-forms.php` to the new version, for example `1.1.0`.
2. Changing that file on `main` publishes the release when that version does not exist yet. You can also tag the commit `v1.1.0`, the `v` prefix plus the header version, and push the tag.
3. The release workflow builds `send2api-for-gravity-forms.zip` and attaches it to the GitHub release. Build the same zip locally with `bash bin/build-release.sh`.
4. The zip's root folder must be `send2api-for-gravity-forms/` and must contain `send2api-for-gravity-forms.php`, `includes/`, and `vendor/`. The asset file name must be `send2api-for-gravity-forms.zip`. A release without that asset is ignored. WordPress then does not install GitHub's automatic source archive.

`.github/workflows/release.yml` checks that a tag matches the plugin header and uploads the zip. The workflow needs permission to write repository contents, including releases.

If the GitHub repository uses a different name, point the plugin at it before you ship that build. In `wp-config.php`, define the constant below.

```php
define('SEND2API_GF_GITHUB_REPOSITORY', 'https://github.com/jeffreyvr/your-repo-name/');
```

You can also filter `send2api_gf_github_repository`. The value has to be an `https://github.com/owner/repo` URL.

A private repository needs a token that can read releases. Define `SEND2API_GF_GITHUB_TOKEN` in `wp-config.php`, or return it from the `send2api_gf_github_token` filter. Do not commit the token. A public repository should not set a token.

## Hooks

- `send2api_gf_payload` changes the array before it is encoded. Return an associative array. The feed still posts only to its Send2Api webhook.
- `send2api_gf_webhook_hosts` is a list of extra ingest hostnames, for a staging host. Hostnames must match exactly. The default is `hooks.send2api.com`.

## Development

```bash
composer install
composer test
```

Tests cover the webhook URL, both JSON shapes, Send2Api's response codes, and the retry delays. They do not boot WordPress or Gravity Forms.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
