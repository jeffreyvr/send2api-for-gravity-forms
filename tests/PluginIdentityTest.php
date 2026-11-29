<?php

declare(strict_types=1);

namespace Send2Api\GravityForms\Tests;

use PHPUnit\Framework\TestCase;
use Send2Api\GravityForms\Updater;

final class PluginIdentityTest extends TestCase
{
    public function test_plugin_header_is_send2api_and_not_a_wordpress_org_package(): void
    {
        $header = (string) file_get_contents(dirname(__DIR__) . '/send2api-for-gravity-forms.php');

        $this->assertStringContainsString('Plugin Name: Send2Api for Gravity Forms', $header);
        $this->assertStringContainsString('Plugin URI: https://send2api.com', $header);
        $this->assertStringContainsString('Requires PHP: 8.0', $header);
        $this->assertStringContainsString('Text Domain: send2api-for-gravity-forms', $header);
        $this->assertStringNotContainsString('Send to API', $header);
        $this->assertStringNotContainsString('wordpress.org', strtolower($header));
        $this->assertDoesNotMatchRegularExpression('/License:\\s*Commercial/i', $header);
    }

    public function test_php_sources_do_not_reuse_the_paid_plugin_identity(): void
    {
        $files = array_merge(
            glob(dirname(__DIR__) . '/*.php') ?: [],
            glob(dirname(__DIR__) . '/includes/*.php') ?: []
        );

        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $contents = (string) file_get_contents($file);
            $this->assertStringNotContainsString('gf-send-to-api', $contents, $file);
            $this->assertStringNotContainsString('GFSendToApi', $contents, $file);
            $this->assertStringNotContainsString('vanrossum.dev/api', $contents, $file);
        }
    }

    public function test_secret_header_matches_the_send2api_guide(): void
    {
        $dispatcher = (string) file_get_contents(dirname(__DIR__) . '/includes/Dispatcher.php');

        $this->assertStringContainsString("'X-Webhook-Secret'", $dispatcher);
        $this->assertStringContainsString("'X-Send2Api-Signature'", $dispatcher);
        $this->assertStringContainsString("'Accept' => 'application/json'", $dispatcher);
    }

    public function test_updates_point_at_a_jeffreyvr_github_repository(): void
    {
        $this->assertSame(
            'https://github.com/jeffreyvr/send2api-for-gravity-forms/',
            Updater::DEFAULT_REPOSITORY
        );
        $this->assertSame(Updater::DEFAULT_REPOSITORY, Updater::repository());
    }
}
