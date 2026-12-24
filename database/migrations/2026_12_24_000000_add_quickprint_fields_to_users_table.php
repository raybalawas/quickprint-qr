<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['super_admin', 'shop_owner'])->default('shop_owner')->after('password');
            $table->string('shop_name')->nullable()->after('role');
            $table->uuid('shop_uuid')->nullable()->unique()->after('shop_name');
            $table->boolean('is_active')->default(true)->after('shop_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['shop_uuid']);
            $table->dropColumn(['role', 'shop_name', 'shop_uuid', 'is_active']);
        });
    }
};
