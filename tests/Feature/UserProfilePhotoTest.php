<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\UserController;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserProfilePhotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('username');
            $table->string('email');
            $table->string('phone_no')->nullable();
            $table->string('photo')->nullable();
            $table->string('password');
            $table->boolean('force_logout')->default(false);
            $table->boolean('status')->default(true);
            $table->boolean('is_super_admin')->default(false);
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->softDeletes();
        });
        Schema::create('user_roles', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_id');
            $table->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_a_user_can_replace_their_profile_photo()
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile_photos/old.png', 'old photo');
        DB::table('roles')->insert(['id' => 1, 'name' => 'Admin']);
        DB::table('users')->insert([
            'id' => 1,
            'name' => 'School Admin',
            'username' => 'schooladmin',
            'email' => 'admin@example.test',
            'photo' => 'profile_photos/old.png',
            'password' => bcrypt('password'),
        ]);
        DB::table('user_roles')->insert(['user_id' => 1, 'role_id' => 1]);
        Auth::login(User::find(1));

        $request = Request::create('/profile', 'POST', [
            'name' => 'School Admin',
            'username' => 'schooladmin',
            'email' => 'admin@example.test',
        ], [], [
            'photo' => UploadedFile::fake()->image('new-profile.png'),
        ]);

        $response = (new UserController(app('hash')))->profile($request);

        $photoPath = User::find(1)->photo;
        $this->assertSame(route('profile'), $response->getTargetUrl());
        $this->assertNotSame('profile_photos/old.png', $photoPath);
        Storage::disk('public')->assertExists($photoPath);
        Storage::disk('public')->assertMissing('profile_photos/old.png');
    }
}
