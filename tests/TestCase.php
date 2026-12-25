<?php

namespace Tests;

use App\Helpers\ConstantsHelper;
use App\Models\User;
use Database\Seeders\PermissionGroupSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function seedRbac(): void
    {
        $this->seed([PermissionGroupSeeder::class, RoleSeeder::class]);
    }

    protected function makeUser(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }

    protected function root(): User
    {
        return $this->makeUser(ConstantsHelper::ROLE_ROOT);
    }

    /** Header request AJAX seperti dikirim base-ajax.js / helper DataTables. */
    protected function ajax(): static
    {
        return $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
    }

    /** Payload d_payload (JSON base64 url-safe) seperti initAjaxDataTable / select2AjaxInit. */
    protected function dPayload(array $data): array
    {
        return ['d_payload' => rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=')];
    }
}
