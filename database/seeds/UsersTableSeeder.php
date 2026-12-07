<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\User;
use App\UserRole;
use App\Http\Helpers\AppHelper;

class UsersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        echo 'seeding users...', PHP_EOL;

        $superUsername = env('SEED_SUPERADMIN_USERNAME', 'tms_superadmin');
        $superEmail = env('SEED_SUPERADMIN_EMAIL', 'wubante92@gmail.com');
        $superPassword = env('SEED_SUPERADMIN_PASSWORD') ?: Str::random(16);

        $adminUsername = env('SEED_ADMIN_USERNAME', 'tms_admin');
        $adminEmail = env('SEED_ADMIN_EMAIL', 'admin@tinishumettischool.com');
        $adminPassword = env('SEED_ADMIN_PASSWORD') ?: Str::random(16);

        $superAdmin = User::create(
            [
                'name' => 'Tinishu Metti High School Super Admin',
                'username' => $superUsername,
                'email' => $superEmail,
                'password' => bcrypt($superPassword),
                'remember_token' => null,
                'is_super_admin' => true
            ]
        );

        $user = User::create(
            [
                'name' => 'Tinishu Metti High School Admin',
                'username' => $adminUsername,
                'email' => $adminEmail,
                'password' => bcrypt($adminPassword),
                'remember_token' => null,
            ]
        );

       UserRole::create(
           [
               'user_id' => $superAdmin->id,
               'role_id' => AppHelper::USER_ADMIN
           ]
       );
        UserRole::create(
            [
                'user_id' => $user->id,
                'role_id' => AppHelper::USER_ADMIN
            ]
        );

        echo PHP_EOL;
        echo '=== Generated Initial Portal Accounts (change on first login) ===', PHP_EOL;
        echo "Super Admin => username: {$superUsername} | email: {$superEmail} | password: {$superPassword}", PHP_EOL;
        echo "Admin       => username: {$adminUsername} | email: {$adminEmail} | password: {$adminPassword}", PHP_EOL;
        echo '=================================================================', PHP_EOL;

    }
}
