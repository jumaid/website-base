<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Everything a new installation needs: roles and permissions, reference data and the first administrator
 * (`ADMIN_EMAIL` / `ADMIN_PASSWORD`). Safe to re-run.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            ReferenceDataSeeder::class,
        ]);

        $this->seedAdministrator();
    }

    private function seedAdministrator(): void
    {
        $email = config('app.admin.email');
        $password = config('app.admin.password');

        if (blank($email) || blank($password)) {
            $this->command->warn('No administrator created: set ADMIN_EMAIL and ADMIN_PASSWORD, then seed again.');

            return;
        }

        User::query()
            ->firstOrCreate(['email' => $email], [
                'name' => config('app.admin.name'),
                'password' => $password,
                'is_active' => true,
                'is_backend_user' => true,
            ])
            ->assignRole(RolesAndPermissionsSeeder::OWNER_ROLE);
    }
}
