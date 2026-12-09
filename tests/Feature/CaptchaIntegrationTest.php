<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CaptchaIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::put('app_settings', []);
    }

    public function test_forgot_page_renders_the_captcha_image()
    {
        $this->get(route('forgot'))
            ->assertOk()
            ->assertSee('<img src="', false)
            ->assertSee('/captcha/default?', false);
    }

    public function test_forgot_form_rejects_an_invalid_captcha()
    {
        $this->get('/captcha/default')->assertOk();

        $this->from(route('forgot'))->post(route('forgot'), [
            'email' => 'student@example.com',
            'captcha' => 'invalid',
        ])->assertRedirect(route('forgot'))
            ->assertSessionHasErrors('captcha');
    }
}
