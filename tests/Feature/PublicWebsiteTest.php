<?php

namespace Tests\Feature;

use App\SiteMeta;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $schema = Schema::connection('sqlite');
        $schema->create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('phone_no')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->boolean('force_logout')->default(false);
            $table->enum('status', ['0', '1'])->default('1');
            $table->boolean('is_super_admin')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->boolean('deletable')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('user_roles', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_id');
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('group')->default('Other');
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('roles_permissions', function (Blueprint $table) {
            $table->unsignedInteger('role_id');
            $table->unsignedInteger('permission_id');
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('users_permissions', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('permission_id');
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('sliders', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->string('image')->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('about_contents', function (Blueprint $table) {
            $table->increments('id');
            $table->text('why_content')->nullable();
            $table->string('key_point_1_title')->nullable();
            $table->text('key_point_1_content')->nullable();
            $table->string('key_point_2_title')->nullable();
            $table->text('key_point_2_content')->nullable();
            $table->string('key_point_3_title')->nullable();
            $table->text('key_point_3_content')->nullable();
            $table->string('key_point_4_title')->nullable();
            $table->text('key_point_4_content')->nullable();
            $table->string('key_point_5_title')->nullable();
            $table->text('key_point_5_content')->nullable();
            $table->text('about_us')->nullable();
            $table->text('who_we_are')->nullable();
            $table->text('intro_video_embed_code')->nullable();
            $table->string('video_site_link')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('about_sliders', function (Blueprint $table) {
            $table->increments('id');
            $table->string('image')->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('site_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('app_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('testimonials', function (Blueprint $table) {
            $table->increments('id');
            $table->string('writer')->nullable();
            $table->text('comments')->nullable();
            $table->string('photo')->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('events', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug')->nullable();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_photo')->nullable();
            $table->text('cover_video')->nullable();
            $table->string('slider_1')->nullable();
            $table->string('slider_2')->nullable();
            $table->string('slider_3')->nullable();
            $table->string('tags')->nullable();
            $table->timestamp('event_time')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('class_profiles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('image_sm')->nullable();
            $table->string('image_lg')->nullable();
            $table->string('teacher')->nullable();
            $table->string('room_no')->nullable();
            $table->string('capacity')->nullable();
            $table->string('shift')->nullable();
            $table->text('short_description')->nullable();
            $table->text('description')->nullable();
            $table->text('outline')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('teacher_profiles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('designation')->nullable();
            $table->string('image')->nullable();
            $table->text('description')->nullable();
            $table->string('facebook')->nullable();
            $table->string('instagram')->nullable();
            $table->string('twitter')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('app_metas')->insert([
            [
                'meta_key' => 'frontend_website',
                'meta_value' => '1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'meta_key' => 'institute_settings',
                'meta_value' => json_encode([
                    'name' => 'TINISHU METTI HIGH SCHOOL',
                    'short_name' => 'METTI',
                    'phone_no' => '0922373958',
                    'email' => 'wubante92@gmail.com',
                    'address' => 'Gambella,Majang Zone,Metti Town',
                    'website_link' => 'https://github.com/wuba21/student-management-system',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function test_public_website_pages_render_fallback_institute_info_and_navigation_links()
    {
        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('TINISHU METTI HIGH SCHOOL')
            ->assertSee('0922373958')
            ->assertSee('Gambella,Majang Zone,Metti Town')
            ->assertSee(route('report.marksheet_pub'), false)
            ->assertSee(route('login'), false)
            ->assertSee(route('admissions.index'), false);

        foreach (['/class', '/teachers', '/events', '/gallery', '/contact-us', '/faq', '/timeline'] as $path) {
            $this->get($path)->assertOk();
        }

        $this->get('/contact-us')
            ->assertOk()
            ->assertSee('0922373958')
            ->assertSee('Gambella,Majang Zone,Metti Town');

        $this->get('/class-details/non-existent-class')->assertNotFound();
    }

    public function test_site_settings_update_preserves_existing_images_when_omitted()
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => 'super@example.com',
            'phone_no' => '0911000000',
            'password' => Hash::make('secret123'),
            'status' => '1',
        ]);
        $admin->is_super_admin = true;
        $admin->email_verified_at = now();
        $admin->two_factor_secret = 'configured-for-route-test';
        $admin->two_factor_confirmed_at = now();
        $admin->save();

        SiteMeta::create([
            'meta_key' => 'settings',
            'meta_value' => json_encode([
                'name' => 'TINISHU METTI HIGH SCHOOL',
                'short_name' => 'METTI',
                'logo' => 'existing-logo.png',
                'logo2x' => 'existing-logo2x.png',
                'favicon' => 'existing-favicon.png',
                'facebook' => '',
                'instagram' => '',
                'twitter' => '',
                'youtube' => '',
            ]),
        ]);
        Cache::forget('website_settings');

        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->post('/site/settings', [
                'name' => 'TINISHU METTI HIGH SCHOOL',
                'short_name' => 'METTI',
                'facebook' => 'https://facebook.com/tinishumetti',
                'instagram' => '',
                'twitter' => '',
                'youtube' => '',
            ])
            ->assertRedirect(route('site.settings'));

        $updated = json_decode(SiteMeta::where('meta_key', 'settings')->value('meta_value'), true);

        $this->assertSame('existing-logo.png', $updated['logo']);
        $this->assertSame('existing-logo2x.png', $updated['logo2x']);
        $this->assertSame('existing-favicon.png', $updated['favicon']);
        $this->assertSame('https://facebook.com/tinishumetti', $updated['facebook']);
    }

    public function test_contact_us_sends_email_to_institute_email_when_site_contact_email_is_empty()
    {
        config(['app.mail_receiver' => 'old-receiver@example.com']);
        Mail::shouldReceive('raw')
            ->once()
            ->withArgs(function ($body, $callback) {
                $mailer = \Mockery::mock();
                $mailer->shouldReceive('to')->once()->with('wubante92@gmail.com')->andReturnSelf();
                $mailer->shouldReceive('replyTo')->once()->with('visitor@example.com', 'Abebe Bikila')->andReturnSelf();
                $mailer->shouldReceive('subject')->once()->with('[Abebe Bikila] Admission Question')->andReturnSelf();
                $callback($mailer);

                return $body === 'When does registration open?';
            });

        $this->post('/contact-us', [
            'name' => 'Abebe Bikila',
            'email' => 'visitor@example.com',
            'subject' => 'Admission Question',
            'message' => 'When does registration open?',
        ])->assertOk()->assertJson([
            'info' => 'success',
        ]);
    }

    public function test_contact_us_prefers_configured_site_contact_email()
    {
        SiteMeta::create([
            'meta_key' => 'contact_email',
            'meta_value' => 'wubante92@gmail.com',
        ]);

        Mail::shouldReceive('raw')
            ->once()
            ->withArgs(function ($body, $callback) {
                $mailer = \Mockery::mock();
                $mailer->shouldReceive('to')->once()->with('wubante92@gmail.com')->andReturnSelf();
                $mailer->shouldReceive('replyTo')->once()->with('parent@example.com', 'Kebede Tadesse')->andReturnSelf();
                $mailer->shouldReceive('subject')->once()->with('[Kebede Tadesse] Contact Message')->andReturnSelf();
                $callback($mailer);

                return str_contains($body, 'Hello from parent');
            });

        $this->post('/contact-us', [
            'name' => 'Kebede Tadesse',
            'email' => 'parent@example.com',
            'subject' => '',
            'message' => 'Hello from parent portal test',
        ])->assertOk()->assertJson([
            'info' => 'success',
        ]);
    }
}
