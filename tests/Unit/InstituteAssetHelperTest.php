<?php

namespace Tests\Unit;

use App\Http\Helpers\AppHelper;
use Tests\TestCase;

class InstituteAssetHelperTest extends TestCase
{
    public function test_it_falls_back_when_institute_asset_is_empty_or_missing()
    {
        $emptySettings = ['institute_settings' => ['favicon' => '', 'logo' => '   ']];
        $missingFileSettings = ['institute_settings' => ['favicon' => 'missing-file.png', 'logo' => 'missing-logo.png']];

        $this->assertStringEndsWith('/images/favicon.png', AppHelper::instituteAsset('favicon', 'images/favicon.png', $emptySettings));
        $this->assertStringEndsWith('/images/logo-md.png', AppHelper::instituteAsset('logo', 'images/logo-md.png', $emptySettings));
        $this->assertStringEndsWith('/images/favicon.png', AppHelper::instituteAsset('favicon', 'images/favicon.png', $missingFileSettings));
        $this->assertStringEndsWith('/images/logo-lg.png', AppHelper::instituteAsset('logo', 'images/logo-lg.png', $missingFileSettings));
    }

    public function test_it_returns_storage_logo_url_when_file_exists_on_public_disk()
    {
        $logoDir = public_path('storage/logo');
        if (!is_dir($logoDir)) {
            @mkdir($logoDir, 0775, true);
        }
        $testFile = 'phpunit-test-logo.png';
        $fullPath = $logoDir . DIRECTORY_SEPARATOR . $testFile;
        file_put_contents($fullPath, 'png');

        try {
            $settings = ['institute_settings' => ['favicon' => $testFile]];
            $this->assertStringEndsWith('/storage/logo/' . $testFile, AppHelper::instituteAsset('favicon', 'images/favicon.png', $settings));
        } finally {
            @unlink($fullPath);
        }
    }
}
