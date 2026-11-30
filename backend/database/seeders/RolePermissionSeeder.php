<?php

namespace Database\Seeders;

use App\Services\AuthorizationSynchronizer;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(AuthorizationSynchronizer::class)->synchronize();
    }
}
