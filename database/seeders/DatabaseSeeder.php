<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SettingSeeder::class,
            ExpenseCategorySeeder::class,
            ServiceSeeder::class,
            SopTemplateSeeder::class,
        ]);

        if (config('calseus.seed_demo')) {
            $this->call(DemoSeeder::class);
        }
    }
}
