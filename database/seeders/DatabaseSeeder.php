<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * In production deploy.sh runs this on every deploy, so every seeder
     * here must be safe to run again: add only what is missing and never
     * overwrite what was changed in the admin panel.
     */
    public function run(): void
    {
        $this->seedAdmin();

        $this->call([
            ProductSeeder::class,
            SiteContentSeeder::class,
            SmsResponseCodeSeeder::class,
            SchoolFaqSeeder::class,
        ]);
    }

    /**
     * In production the admin account is made only while there is no user
     * at all - once one exists, a changed email or password is never reset
     * and no second default account appears.
     */
    private function seedAdmin(): void
    {
        if (app()->isProduction() && User::query()->exists()) {
            return;
        }

        User::query()->firstOrCreate(
            ['email' => 'admin@nextfusion.com'],
            ['name' => 'Admin', 'password' => 'password'],
        );
    }
}
