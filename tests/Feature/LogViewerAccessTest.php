<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LogViewerAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::put('app_settings', []);
    }

    public function test_guests_cannot_open_the_log_viewer()
    {
        $this->get('/logs')->assertUnauthorized();
    }

    public function test_log_viewer_rejects_destructive_api_requests()
    {
        $user = new User();
        $user->is_super_admin = true;
        $user->force_logout = false;

        $this->actingAs($user)
            ->post('/logs/api/delete-multiple-files')
            ->assertStatus(405);
    }
}
