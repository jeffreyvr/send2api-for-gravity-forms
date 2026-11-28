<?php
/**
 * Plugin Name: Send2Api for Gravity Forms
 * Plugin URI: https://send2api.com
 * Description: Send Gravity Forms entries to a Send2Api webhook. Works with any Gravity Forms licence. The official Webhooks Add-On is not required.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Requires Plugins: gravityforms
 * Author: Jeffrey van Rossum
 * Author URI: https://send2api.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: send2api-for-gravity-forms
 * Domain Path: /languages
 *
 * @package Send2Api\GravityForms
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('SEND2API_GF_VERSION', '1.0.0');
define('SEND2API_GF_FILE', __FILE__);
define('SEND2API_GF_DIR', __DIR__);

$send2api_gf_autoload = __DIR__ . '/vendor/autoload.php';
if (is_readable($send2api_gf_autoload)) {
    require_once $send2api_gf_autoload;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Send2Api\\GravityForms\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = __DIR__ . '/includes/' . str_replace('\\', '/', $relative) . '.php';
    if (is_readable($path)) {
        require_once $path;
    }
});

Send2Api\GravityForms\Plugin::boot();
