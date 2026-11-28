<?php

declare(strict_types=1);

namespace Send2Api\GravityForms;

if (!defined('ABSPATH')) {
    exit;
}

class Addon extends \GFFeedAddOn
{
    protected $_version = SEND2API_GF_VERSION;

    protected $_min_gravityforms_version = '2.5';

    protected $_slug = 'send2api-gf';

    protected $_path = 'send2api-for-gravity-forms/send2api-for-gravity-forms.php';

    protected $_full_path = SEND2API_GF_FILE;

    protected $_title = 'Send2Api for Gravity Forms';

    protected $_short_title = 'Send2Api';

    private static ?Addon $instance = null;

    public function __construct()
    {
        $this->_path = plugin_basename(SEND2API_GF_FILE);
        $this->_full_path = SEND2API_GF_FILE;
        $this->_version = SEND2API_GF_VERSION;
        $this->_title = __('Send2Api for Gravity Forms', 'send2api-for-gravity-forms');
        $this->_short_title = __('Send2Api', 'send2api-for-gravity-forms');

        parent::__construct();
    }

    public static function get_instance(): Addon
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function init(): void
    {
        parent::init();

        $this->add_delayed_payment_support([
            'option_label' => esc_html__('Send the entry to Send2Api only after payment is received.', 'send2api-for-gravity-forms'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function minimum_requirements(): array
    {
        return [
            'php' => [
                'version' => '8.0',
            ],
            'wordpress' => [
                'version' => '6.0',
            ],
        ];
    }

    public function get_menu_icon(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7.25 5.5a2.25 2.25 0 1 0 0 4.5h.1a.75.75 0 0 1 0 1.5h-.1a3.75 3.75 0 1 1 0-7.5h.2a.75.75 0 0 1 0 1.5h-.2Zm9.5 0a2.25 2.25 0 1 1 0 4.5h-.1a.75.75 0 0 0 0 1.5h.1a3.75 3.75 0 1 0 0-7.5h-.2a.75.75 0 0 0 0 1.5h.2ZM8.4 10.75h7.2a.75.75 0 0 1 0 1.5H8.4a.75.75 0 0 1 0-1.5ZM12 15a2.25 2.25 0 1 0 0 4.5 2.25 2.25 0 0 0 0-4.5Z"/></svg>';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function feed_settings_fields(): array
    {
        return [
            [
                'title' => esc_html__('Send2Api feed', 'send2api-for-gravity-forms'),
                'fields' => [
                    [
                        'name' => 'intro',
                        'type' => 'html',
                        'html' => $this->intro_html(),
                    ],
                    [
                        'name' => 'feedName',
                        'label' => esc_html__('Name', 'send2api-for-gravity-forms'),
                        'type' => 'text',
                        'required' => true,
                        'class' => 'medium',
                        'tooltip' => esc_html__('Shown in the feed list. Send2Api does not see this name.', 'send2api-for-gravity-forms'),
                    ],
                    [
                        'name' => 'webhookUrl',
                        'label' => esc_html__('Webhook URL', 'send2api-for-gravity-forms'),
                        'type' => 'text',
                        'required' => true,
                        'class' => 'large',
                        'tooltip' => esc_html__('Copy this from the top of the webhook in Send2Api. It looks like https://hooks.send2api.com/h/…', 'send2api-for-gravity-forms'),
                        'validation_callback' => [$this, 'validate_webhook_url'],
                    ],
                    [
                        'name' => 'webhookSecret',
                        'label' => esc_html__('Webhook secret', 'send2api-for-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'tooltip' => esc_html__('Optional. Sent as the request header X-Webhook-Secret. In the Send2Api trigger, set Only run when so that header matches this value. The setup guide shows the condition.', 'send2api-for-gravity-forms'),
                        'validation_callback' => [$this, 'validate_webhook_secret'],
                    ],
                    [
                        'name' => 'bodyType',
                        'label' => esc_html__('What to send', 'send2api-for-gravity-forms'),
                        'type' => 'radio',
                        'default_value' => 'named',
                        'choices' => [
                            [
                                'label' => esc_html__('Named fields. You choose names such as email. In Send2Api, use {{ input.body.email }}.', 'send2api-for-gravity-forms'),
                                'value' => 'named',
                            ],
                            [
                                'label' => esc_html__('Full entry, by field ID. Includes the entry id, date, and source URL. In Send2Api, field 1.3 is read with bracket notation.', 'send2api-for-gravity-forms'),
                                'value' => 'entry',
                            ],
                        ],
                    ],
                    [
                        'name' => 'fieldMap',
                        'label' => esc_html__('Fields', 'send2api-for-gravity-forms'),
                        'type' => 'generic_map',
                        'key_field' => [
                            'title' => esc_html__('Name in Send2Api', 'send2api-for-gravity-forms'),
                            'placeholder' => 'email',
                        ],
                        'value_field' => [
                            'title' => esc_html__('Form field', 'send2api-for-gravity-forms'),
                        ],
                        'tooltip' => esc_html__('Use a name like email or first_name. Send2Api reads it as input.body.email.', 'send2api-for-gravity-forms'),
                        'dependency' => [
                            'field' => 'bodyType',
                            'values' => ['named'],
                        ],
                        'validation_callback' => [$this, 'validate_field_map'],
                    ],
                    [
                        'name' => 'feedCondition',
                        'type' => 'feed_condition',
                        'label' => esc_html__('Condition', 'send2api-for-gravity-forms'),
                        'checkbox_label' => esc_html__('Enable condition', 'send2api-for-gravity-forms'),
                        'instructions' => esc_html__('Send this entry to Send2Api only when the condition matches.', 'send2api-for-gravity-forms'),
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function feed_list_columns(): array
    {
        return [
            'feedName' => esc_html__('Name', 'send2api-for-gravity-forms'),
            'webhookUrl' => esc_html__('Send2Api webhook', 'send2api-for-gravity-forms'),
        ];
    }

    /**
     * @param array<string, mixed> $feed
     */
    public function get_column_value_webhookUrl(array $feed): string
    {
        $url = (string) rgars($feed, 'meta/webhookUrl');

        return esc_html($url);
    }

    /**
     * Current Gravity Forms passes a settings field object. Older builds passed an array.
     */
    public function validate_webhook_url(object|array $field, mixed $value): void
    {
        if (!is_string($value) || trim($value) === '') {
            return;
        }

        if (WebhookUrl::canonical($value, WebhookUrl::allowedHosts()) === null) {
            $this->reject_setting(
                $field,
                esc_html__('Paste the webhook URL from Send2Api. It looks like https://hooks.send2api.com/h/…', 'send2api-for-gravity-forms')
            );
        }
    }

    /**
     * Current Gravity Forms passes a settings field object. Older builds passed an array.
     */
    public function validate_webhook_secret(object|array $field, mixed $value): void
    {
        if (!is_string($value) || $value === '') {
            return;
        }

        $length = strlen($value);
        if ($length < 8 || $length > 200 || preg_match('/[[:cntrl:]]/', $value) === 1) {
            $this->reject_setting(
                $field,
                esc_html__('Use a secret of 8 to 200 characters, on one line, or leave it empty.', 'send2api-for-gravity-forms')
            );
        }
    }

    /**
     * Current Gravity Forms passes a settings field object. Older builds passed an array.
     */
    public function validate_field_map(object|array $field, mixed $value): void
    {
        if ($this->get_setting('bodyType') !== 'named') {
            return;
        }

        $rows = is_array($value) ? $value : [];
        $seen = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $key = isset($row['key']) ? (string) $row['key'] : '';
            if ($key === 'gf_custom') {
                $key = isset($row['custom_key']) ? (string) $row['custom_key'] : '';
            }
            $key = trim($key);

            $selector = isset($row['value']) ? (string) $row['value'] : '';
            $custom = isset($row['custom_value']) ? trim((string) $row['custom_value']) : '';
            if ($key === '' && ($selector === '' || $selector === 'gf_custom') && $custom === '') {
                continue;
            }

            if (!Payload::isFieldKey($key)) {
                $label = str_replace('%', '%%', $key === ''
                    ? __('(empty)', 'send2api-for-gravity-forms')
                    : $key);
                $this->reject_setting(
                    $field,
                    sprintf(
                        /* translators: %s: rejected field name */
                        __('%s needs to be a name like email or first_name. Names cannot start with a number or contain a dot.', 'send2api-for-gravity-forms'),
                        $label
                    )
                );

                return;
            }

            if ($selector === '' || ($selector === 'gf_custom' && $custom === '')) {
                $this->reject_setting(
                    $field,
                    sprintf(
                        /* translators: %s: field name in the Send2Api payload */
                        esc_html__('Choose a form field for %s.', 'send2api-for-gravity-forms'),
                        str_replace('%', '%%', $key)
                    )
                );

                return;
            }

            if (isset($seen[$key])) {
                $this->reject_setting(
                    $field,
                    sprintf(
                        /* translators: %s: duplicated field name */
                        esc_html__('The name %s is used more than once.', 'send2api-for-gravity-forms'),
                        str_replace('%', '%%', $key)
                    )
                );

                return;
            }

            $seen[$key] = true;
        }

        if ($seen === []) {
            $this->reject_setting($field, esc_html__('Add at least one field to send.', 'send2api-for-gravity-forms'));
        }
    }

    /**
     * Gravity Forms 2.5+ hands the callback a settings field object and expects set_error().
     * Older builds passed an array into set_field_error().
     */
    private function reject_setting(object|array $field, string $message): void
    {
        if (is_object($field) && method_exists($field, 'set_error')) {
            $field->set_error($message);

            return;
        }

        if (is_object($field)) {
            $name = isset($field->name) ? (string) $field->name : '';
            $field = ['name' => $name];
        }

        $this->set_field_error($field, $message);
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>|bool
     */
    public function save_feed_settings($feed_id, $form_id, $settings)
    {
        if (isset($settings['webhookSecret']) && is_string($settings['webhookSecret']) && $settings['webhookSecret'] !== '') {
            $encrypted = $this->encrypt_secret($settings['webhookSecret']);
            if ($encrypted !== null) {
                $settings['webhookSecret'] = $encrypted;
            }
        }

        return parent::save_feed_settings($feed_id, $form_id, $settings);
    }

    /**
     * @return array<string, mixed>|false
     */
    public function get_feed($id)
    {
        $feed = parent::get_feed($id);
        if (!is_array($feed) || empty($feed['meta']['webhookSecret']) || !is_string($feed['meta']['webhookSecret'])) {
            return $feed;
        }

        $feed['meta']['webhookSecret'] = $this->decrypt_secret($feed['meta']['webhookSecret']);

        return $feed;
    }

    /**
     * @param array<string, mixed> $feed
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $form
     */
    public function process_feed($feed, $entry, $form): void
    {
        (new Dispatcher($this))->send($feed, $entry, $form, 1);
    }

    /**
     * @param array<string, mixed> $feed
     */
    public function webhook_target(array $feed): ?string
    {
        return WebhookUrl::canonical((string) rgars($feed, 'meta/webhookUrl'), WebhookUrl::allowedHosts());
    }

    /**
     * @param array<string, mixed> $feed
     */
    public function webhook_secret(array $feed): string
    {
        $stored = rgars($feed, 'meta/webhookSecret');

        return is_string($stored) ? $this->decrypt_secret($stored) : '';
    }

    /**
     * @param array<string, mixed> $feed
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $form
     * @return array<string, mixed>
     */
    public function mapped_fields(array $feed, array $entry, array $form): array
    {
        $rows = rgars($feed, 'meta/fieldMap');
        if (!is_array($rows)) {
            return [];
        }

        $fields = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $key = isset($row['key']) ? (string) $row['key'] : '';
            if ($key === 'gf_custom') {
                $key = isset($row['custom_key']) ? (string) $row['custom_key'] : '';
            }
            $key = trim($key);
            if ($key === '') {
                continue;
            }

            $selector = isset($row['value']) ? (string) $row['value'] : '';
            if ($selector === 'gf_custom') {
                $custom = isset($row['custom_value']) ? (string) $row['custom_value'] : '';
                $fields[$key] = class_exists('GFCommon')
                    ? \GFCommon::replace_variables($custom, $form, $entry, false, false, false, 'text')
                    : $custom;
                continue;
            }

            if ($selector === '') {
                $fields[$key] = '';
                continue;
            }

            $fields[$key] = $this->get_field_value($form, $entry, $selector);
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $feed
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $form
     * @return array<string, mixed>
     */
    public function filter_payload(array $payload, array $feed, array $entry, array $form): array
    {
        if (!function_exists('apply_filters')) {
            return $payload;
        }

        $filtered = apply_filters('send2api_gf_payload', $payload, $feed, $entry, $form);

        return is_array($filtered) ? $filtered : $payload;
    }

    public function note(int $entryId, string $message): void
    {
        if (!class_exists('GFAPI')) {
            return;
        }

        \GFAPI::add_note($entryId, 0, 'Send2Api', $message, 'send2api');
    }

    /**
     * @return array<string, mixed>
     */
    public function recall(int $entryId, int $feedId): array
    {
        if (!function_exists('gform_get_meta')) {
            return [];
        }

        $meta = gform_get_meta($entryId, $this->meta_key($feedId));

        return is_array($meta) ? $meta : [];
    }

    /**
     * @param array<string, mixed> $meta
     */
    public function remember(int $entryId, int $feedId, array $meta): void
    {
        if (!function_exists('gform_update_meta')) {
            return;
        }

        $meta['updated_at'] = gmdate('c');
        gform_update_meta($entryId, $this->meta_key($feedId), $meta);
    }

    private function meta_key(int $feedId): string
    {
        return 'send2api_gf_' . $feedId;
    }

    private function intro_html(): string
    {
        $events = '<a href="' . esc_url('https://send2api.com/docs/events') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Events', 'send2api-for-gravity-forms') . '</a>';
        $guide = '<a href="' . esc_url('https://send2api.com/docs/guides/gravity-forms') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Setup guide', 'send2api-for-gravity-forms') . '</a>';

        return '<p>' . sprintf(
            /* translators: 1: link to the Send2Api events docs, 2: link to the Gravity Forms guide */
            esc_html__('Paste a Send2Api webhook URL. When the form is submitted, this feed posts the entry there. Send2Api records it under %1$s and runs the steps you published. The official Webhooks Add-On is not required. %2$s.', 'send2api-for-gravity-forms'),
            $events,
            $guide
        ) . '</p>';
    }

    private function encrypt_secret(string $secret): ?string
    {
        if (!class_exists('GFCommon') || !method_exists('GFCommon', 'openssl_encrypt')) {
            return null;
        }

        $encrypted = \GFCommon::openssl_encrypt($secret);
        if (!is_string($encrypted) || $encrypted === '' || $encrypted === $secret) {
            return null;
        }

        return 's2a1:' . $encrypted;
    }

    private function decrypt_secret(string $stored): string
    {
        if (!str_starts_with($stored, 's2a1:')) {
            return $stored;
        }

        $payload = substr($stored, 5);
        if ($payload === '' || !class_exists('GFCommon') || !method_exists('GFCommon', 'openssl_decrypt')) {
            return $stored;
        }

        $plain = \GFCommon::openssl_decrypt($payload);
        if (!is_string($plain) || $plain === '') {
            return $stored;
        }

        return $plain;
    }
}
