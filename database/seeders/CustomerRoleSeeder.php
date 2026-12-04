<?php

namespace Database\Seeders;

use App\Support\CustomerRole;
use Illuminate\Database\Seeder;

class CustomerRoleSeeder extends Seeder
{
    public function run(): void
    {
        CustomerRole::ensureExists();
    }
}
