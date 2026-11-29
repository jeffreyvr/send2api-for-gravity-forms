# Changelog

## 1.0.0

- Turn on Sign requests and paste the secret generated on the webhook in Send2Api.
- After you save, the secret is shown masked. Paste a new secret to replace it.
- A feed that already has a webhook secret keeps sending that header until Sign requests is turned on.
- If the signature does not match, the entry note tells you to check the secret.
- A secret that cannot be read is not sent, and saving the rest of the feed leaves it stored.
- A retry that cannot load the entry or the form is tried again, then recorded as failed.
- WordPress offers an update only when the release includes send2api-for-gravity-forms.zip.

## 0.1.4

- The form settings icon uses the original Send2Api stroke, kept visible against Gravity Forms' fill rule.

## 0.1.3

- The form settings icon is a filled Send2Api mark, so Gravity Forms can paint it.

## 0.1.2

- The form settings tab uses the Send2Api icon.
- The requirement is Gravity Forms 2.5 or newer.

## 0.1.1

- Saving a feed no longer fatals on current Gravity Forms. The settings validators accept the settings field object.

## 0.1.0

- Send a Gravity Forms entry to a Send2Api webhook URL without the official Webhooks Add-On.
- Named fields or the full entry, matching the Send2Api Gravity Forms guide.
- Optional `X-Webhook-Secret` header, entry notes, and a short retry when Send2Api does not accept the request.
- Update checks against GitHub releases. No licence key and no WordPress.org listing.
