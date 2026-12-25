<?php

namespace Database\Seeders;

use App\Helpers\ConstantsHelper;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $root = User::firstOrCreate(
            ['username' => 'root'],
            [
                'name' => 'Root',
                'password' => env('ROOT_PASSWORD', 'password'),
                'is_active' => true,
            ]
        );
        $root->syncRoles([ConstantsHelper::ROLE_ROOT]);
    }
}
