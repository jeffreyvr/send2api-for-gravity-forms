<?php

declare(strict_types=1);

namespace Send2Api\GravityForms;

if (!defined('ABSPATH')) {
    exit;
}

final class Plugin
{
    public static function boot(): void
    {
        add_action('init', [self::class, 'loadTextdomain']);
        add_action('gform_loaded', [self::class, 'loadAddon'], 5);
        add_action('admin_notices', [self::class, 'noticeIfGravityFormsMissing']);
        add_action('plugins_loaded', [self::class, 'registerUpdater'], 20);
        add_filter('plugin_row_meta', [self::class, 'rowMeta'], 10, 2);
        add_action(Dispatcher::RETRY_HOOK, [Dispatcher::class, 'retry'], 10, 3);
    }

    public static function loadTextdomain(): void
    {
        load_plugin_textdomain(
            'send2api-for-gravity-forms',
            false,
            dirname(plugin_basename(SEND2API_GF_FILE)) . '/languages'
        );
    }

    public static function loadAddon(): void
    {
        if (!method_exists('GFForms', 'include_feed_addon_framework')) {
            return;
        }

        \GFForms::include_feed_addon_framework();
        \GFAddOn::register(Addon::class);
    }

    public static function registerUpdater(): void
    {
        Updater::register(SEND2API_GF_FILE);
    }

    public static function noticeIfGravityFormsMissing(): void
    {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        if (!class_exists('GFForms')) {
            echo '<div class="notice notice-error"><p>' . esc_html__(
                'Send2Api for Gravity Forms needs Gravity Forms to be active. Any Gravity Forms licence works. The official Webhooks Add-On is not required.',
                'send2api-for-gravity-forms'
            ) . '</p></div>';
        }

        $library = SEND2API_GF_DIR . '/vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php';
        if (!class_exists(\YahnisElsts\PluginUpdateChecker\v5\PucFactory::class) && !is_readable($library)) {
            echo '<div class="notice notice-warning"><p>' . esc_html__(
                'Send2Api for Gravity Forms cannot check GitHub for updates because the update library is missing. Install the release zip, or run composer install --no-dev in the plugin directory.',
                'send2api-for-gravity-forms'
            ) . '</p></div>';
        }
    }

    /**
     * @param array<int, string> $links
     * @return array<int, string>
     */
    public static function rowMeta(array $links, string $file): array
    {
        if ($file !== plugin_basename(SEND2API_GF_FILE)) {
            return $links;
        }

        $links[] = '<a href="' . esc_url('https://send2api.com/docs/guides/gravity-forms') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Setup guide', 'send2api-for-gravity-forms') . '</a>';

        return $links;
    }
}
