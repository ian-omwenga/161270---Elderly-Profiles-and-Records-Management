<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /* Run application database seeders */
    public function run(): void
    {
        $this->call([
            ElderCareSeeder::class,
        ]);
    }
}
