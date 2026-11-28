<?php

declare(strict_types=1);

namespace Send2Api\GravityForms;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WordPress update checks against GitHub releases.
 *
 * The default repository is https://github.com/jeffreyvr/send2api-for-gravity-forms/
 * Define SEND2API_GF_GITHUB_REPOSITORY in wp-config.php, or use the
 * send2api_gf_github_repository filter, when the published repository differs.
 * A public repository needs no token. For a private repository, define
 * SEND2API_GF_GITHUB_TOKEN. Never put that token in this plugin.
 */
final class Updater
{
    public const DEFAULT_REPOSITORY = 'https://github.com/jeffreyvr/send2api-for-gravity-forms/';

    public static function register(string $pluginFile): void
    {
        $repository = self::repository();
        if ($repository === '') {
            return;
        }

        $library = SEND2API_GF_DIR . '/vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php';
        if (!class_exists(\YahnisElsts\PluginUpdateChecker\v5\PucFactory::class) && is_readable($library)) {
            require_once $library;
        }
        if (!class_exists(\YahnisElsts\PluginUpdateChecker\v5\PucFactory::class)) {
            return;
        }

        try {
            $checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
                $repository,
                $pluginFile,
                'send2api-for-gravity-forms'
            );
        } catch (\Throwable $exception) {
            return;
        }

        $api = method_exists($checker, 'getVcsApi') ? $checker->getVcsApi() : null;
        if (is_object($api) && method_exists($api, 'enableReleaseAssets')) {
            // Install send2api-for-gravity-forms.zip from the release. Skip a
            // release that does not include it. The value 2 is
            // Vcs\Api::REQUIRE_RELEASE_ASSETS. The automatic source archive is
            // wrapped in a folder WordPress does not treat as this plugin.
            $api->enableReleaseAssets('#^send2api-for-gravity-forms\\.zip$#', 2);
        }

        $token = self::token();
        if ($token !== '' && method_exists($checker, 'setAuthentication')) {
            $checker->setAuthentication($token);
        }
    }

    public static function repository(): string
    {
        $url = self::DEFAULT_REPOSITORY;
        if (defined('SEND2API_GF_GITHUB_REPOSITORY') && is_string(SEND2API_GF_GITHUB_REPOSITORY) && SEND2API_GF_GITHUB_REPOSITORY !== '') {
            $url = SEND2API_GF_GITHUB_REPOSITORY;
        }
        if (function_exists('apply_filters')) {
            $filtered = apply_filters('send2api_gf_github_repository', $url);
            if (is_string($filtered) && $filtered !== '') {
                $url = $filtered;
            }
        }

        return preg_match('#^https://github\.com/[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+/?$#', $url) === 1 ? $url : '';
    }

    private static function token(): string
    {
        $token = '';
        if (defined('SEND2API_GF_GITHUB_TOKEN') && is_string(SEND2API_GF_GITHUB_TOKEN)) {
            $token = SEND2API_GF_GITHUB_TOKEN;
        }
        if (function_exists('apply_filters')) {
            $filtered = apply_filters('send2api_gf_github_token', $token);
            if (is_string($filtered)) {
                $token = $filtered;
            }
        }

        return trim($token);
    }
}
