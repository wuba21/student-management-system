<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::put('app_settings', []);
    }

    public function test_language_choice_persists_across_requests_for_amharic_and_english()
    {
        $this->from(route('login'))
            ->get(route('setLocale', 'am'))
            ->assertRedirect(route('login'));

        $this->assertSame('am', session('user_locale'));
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('ለመግባት የተጠቃሚ ስምዎን እና የይለፍ ቃልዎን ያስገቡ');

        $this->from(route('login'))
            ->get(route('setLocale', 'en'))
            ->assertRedirect(route('login'));

        $this->assertSame('en', session('user_locale'));
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Use your username and password to log in');
    }

    public function test_unsupported_language_cannot_be_selected()
    {
        $this->get(route('setLocale', 'fr'))->assertNotFound();
        $this->assertNull(session('user_locale'));
    }

    public function test_amharic_backend_and_site_catalogs_cover_the_english_keys()
    {
        foreach (['backend', 'site'] as $group) {
            $english = require resource_path('lang/en/' . $group . '.php');
            $amharic = require resource_path('lang/am/' . $group . '.php');

            $this->assertSame([], array_diff(array_keys($english), array_keys($amharic)), $group);
        }
    }
}
