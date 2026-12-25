<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom pengelompokan permission untuk halaman Hak Akses Role.
 * Diisi oleh PermissionGroupSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('permission.table_names.permissions'), function (Blueprint $table) {
            $table->string('group_name')->nullable()->after('name');
            $table->unsignedInteger('group_order')->default(0)->after('group_name');
            $table->unsignedInteger('order')->default(0)->after('group_order');
            $table->string('description')->nullable()->after('order');
        });
    }

    public function down(): void
    {
        Schema::table(config('permission.table_names.permissions'), function (Blueprint $table) {
            $table->dropColumn(['group_name', 'group_order', 'order', 'description']);
        });
    }
};
