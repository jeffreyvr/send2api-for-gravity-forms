# Send2Api for Gravity Forms

Send Gravity Forms entries to a [Send2Api](https://send2api.com) webhook. Send2Api records each entry under Events, then runs the steps you published: a request to your API, an email, or both.

This plugin is free for Send2Api customers. It has no licence key of its own. It is not listed on WordPress.org. Updates are installed from GitHub releases.

It works with any Gravity Forms licence. The official Gravity Forms Webhooks Add-On is not required and is not used.

## How this differs from Send to API for Gravity Forms

[Send to API for Gravity Forms](https://vanrossum.dev/products/gf-send-to-api) is a separate paid plugin by the same maker. It stays on the WordPress site and sends entries to any REST API you configure there. People who are not using Send2Api, or who want the request built entirely in WordPress, should use that plugin.

This plugin only delivers an entry to the customer’s Send2Api webhook. The webhook URL has to be a Send2Api ingest URL (`https://hooks.send2api.com/h/…`). Field mapping, authentication to the destination API, email steps, retries of those steps, and the event log all happen in Send2Api.

## Requirements

- WordPress 6.0 or newer
- PHP 8.0 or newer
- Gravity Forms 2.5 or newer, on any licence (Personal, Pro, Elite, Nonprofit, or another)
- A Send2Api account

The official Webhooks Add-On is not required. Gravity Forms must be active.

## Install

Install the release zip named `send2api-for-gravity-forms.zip` from the GitHub releases of this plugin. In WordPress, go to **Plugins → Add New → Upload Plugin**, upload that zip, and activate **Send2Api for Gravity Forms**.

The plugin directory must stay `wp-content/plugins/send2api-for-gravity-forms/`. WordPress uses that directory when it installs an update.

Do not install the “Source code” archive GitHub attaches to a release. That archive is wrapped in a folder WordPress will not recognise as this plugin.

If you have a copy of the repository instead of a release zip, install production dependencies before activating:

```bash
composer install --no-dev --prefer-dist
```

Copy the folder to `wp-content/plugins/send2api-for-gravity-forms/`.

## Connect a form

1. In Send2Api, create a webhook and copy the webhook URL at the top of the editor. The URL works immediately. Until you publish, Send2Api records each entry under Events and does not run any steps, which is the right moment to map fields.
2. In WordPress, open the form and go to **Settings → Send2Api → Add New**.
3. Paste the webhook URL.
4. Choose what to send:
   - **Named fields** (recommended). You pick names such as `email` and `first_name`. In Send2Api those are `{{ input.body.email }}` and `{{ input.body.first_name }}`.
   - **Full entry**. Gravity Forms field IDs are the keys, together with the entry id, creation date (UTC), and source URL. In Send2Api a name field’s first name is `{{ input.body["1.3"] }}`. The field picker in Send2Api inserts the brackets for you after a test entry arrives.
5. Optionally set a condition, the same way as other Gravity Forms feeds.
6. Save the feed and submit a test entry.
7. In Send2Api, map the fields, then publish. Submit the form once more and follow it under Events.

File upload fields are sent as the URL Gravity Forms stored, not as a file upload. Send2Api’s own file-upload handling is for multipart requests, which this plugin does not send. JSON requests are limited to 1 MB; a larger entry is not sent, and the entry note says so.

Entries Gravity Forms marks as spam do not run feeds. Editing an entry later does not send it again. A feed can wait until payment is received; that option is on the feed when the form has a payment add-on.

### Only accept requests from this site

Anyone who knows the webhook URL can post to it. To ignore other requests:

1. In the feed, set **Webhook secret** to a long random value.
2. In Send2Api, open the trigger’s advanced settings and set **Only run when** to:

```liquid
input.headers["x-webhook-secret"] == "your-random-value"
```

The plugin sends that value in the `X-Webhook-Secret` header. Requests that fail the condition run nothing and do not count toward the monthly event limit. The secret is stored with Gravity Forms’ encryption when that is available.

The same header check is described in the [Gravity Forms guide](https://send2api.com/docs/guides/gravity-forms).

## When something goes wrong

Send2Api answers before it runs your API or email steps, so a slow destination does not hold up the form. This plugin waits up to 8 seconds for that answer.

On the entry, a note from Send2Api records the result:

- Accepted entries include the event id (`evt_…`). Open Events in Send2Api to see the request and each step. Send2Api retries a failed step on its own.
- A refused entry quotes Send2Api’s error. Field checks (HTTP 422), a missing webhook (404), a bad signature (401), and a payload Send2Api will not accept are not retried, because sending the same request again will not fix them.
- If the site cannot reach Send2Api, or Send2Api answers 429 or 5xx (except 501), WordPress cron tries again: after 1 minute, then 5 minutes. A 429 uses the `Retry-After` header, at least a minute and at most a week, and is tried only once more. The note says when the next try is. WordPress cron has to be running.

An entry that Send2Api has already accepted is not sent a second time if the feed runs again for that entry.

Gravity Forms logging for this add-on records the feed id, entry id, HTTP status, and event id. It does not record the webhook secret or the submitted values. Turn logging on under **Forms → Settings → Logging**.

## Updates

WordPress checks GitHub for a new release. The checker is [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) by Yahnis Elsts, bundled with the plugin. There is no WordPress.org update and no paid licence check.

The default repository is:

```text
https://github.com/jeffreyvr/send2api-for-gravity-forms/
```

That repository has to exist and be public before sites can update. Until it does, update checks find nothing and WordPress does not offer an update.

To publish a release:

1. Set `Version` in `send2api-for-gravity-forms.php` to the new version, for example `1.1.0`.
2. Tag that commit `v1.1.0` (the `v` prefix plus the header version) and push the tag.
3. The release workflow builds `send2api-for-gravity-forms.zip` and attaches it to the GitHub release. You can build the same zip locally:

```bash
bash bin/build-release.sh
```

4. The zip’s root folder must be `send2api-for-gravity-forms/` and must contain `send2api-for-gravity-forms.php`, `includes/`, and `vendor/`. The asset file name must be `send2api-for-gravity-forms.zip`. A release without that asset is ignored, so WordPress never installs GitHub’s automatic source archive.

Pushing a tag `v*` runs `.github/workflows/release.yml`, which checks that the tag matches the plugin header and uploads the zip. The release needs permission to write to the repository’s releases.

If the GitHub repository is created under a different name, point the plugin at it before you ship that build. In `wp-config.php`:

```php
define('SEND2API_GF_GITHUB_REPOSITORY', 'https://github.com/jeffreyvr/your-repo-name/');
```

Or filter `send2api_gf_github_repository`. The value has to be an `https://github.com/owner/repo` URL.

A private repository needs a token that can read releases. Define `SEND2API_GF_GITHUB_TOKEN` in `wp-config.php`, or return it from the `send2api_gf_github_token` filter. Do not commit the token. A public repository should not set a token.

## Hooks

- `send2api_gf_payload` — adjust the array before it is encoded. Return an associative array. This still posts only to the feed’s Send2Api webhook.
- `send2api_gf_webhook_hosts` — list of extra ingest hostnames, for a staging host. Exact hostnames only. The default is `hooks.send2api.com`.

## Development

```bash
composer install
composer test
```

Tests cover the webhook URL, both JSON shapes, Send2Api’s response codes, and the retry delays. They do not boot WordPress or Gravity Forms.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
