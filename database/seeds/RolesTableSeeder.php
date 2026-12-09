<?php

use Illuminate\Database\Seeder;
use App\Role;
use App\Http\Helpers\AppHelper;
use Illuminate\Support\Facades\DB;

class RolesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roles = [
            AppHelper::USER_ADMIN => 'Admin',
            AppHelper::USER_TEACHER => 'Teacher',
            AppHelper::USER_STUDENT => 'Student',
            AppHelper::USER_PARENTS => 'Parents',
            AppHelper::USER_ACCOUNTANT => 'Accountant',
            AppHelper::USER_LIBRARIAN => 'Librarian',
            AppHelper::USER_RECEPTIONIST => 'Receptionist',
        ];

        DB::transaction(function () use ($roles) {
            foreach ($roles as $id => $name) {
                $existingRole = Role::withTrashed()
                    ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                    ->first();

                if ($existingRole) {
                    if ((int) $existingRole->id !== (int) $id || $existingRole->trashed()) {
                        throw new RuntimeException(
                            "Cannot initialize role {$name}: its existing record conflicts with the required system role ID {$id}."
                        );
                    }

                    continue;
                }

                if (Role::withTrashed()->whereKey($id)->exists()) {
                    throw new RuntimeException(
                        "Cannot initialize role {$name}: system role ID {$id} is already in use."
                    );
                }

                DB::table('roles')->insert([
                    'id' => $id,
                    'name' => $name,
                    'deletable' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'created_by' => 0,
                    'updated_by' => 0,
                ]);
            }

            $registrar = Role::withTrashed()
                ->whereRaw('LOWER(name) = ?', ['registrar'])
                ->first();

            if ($registrar && $registrar->trashed()) {
                throw new RuntimeException('Cannot initialize role Registrar: its existing record is deleted.');
            }

            if (!$registrar) {
                DB::table('roles')->insert([
                    'name' => 'Registrar',
                    'deletable' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'created_by' => 0,
                    'updated_by' => 0,
                ]);
            }
        });
    }

}
