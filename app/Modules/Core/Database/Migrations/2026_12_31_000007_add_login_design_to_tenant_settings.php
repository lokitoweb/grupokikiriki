<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Diseño del login de la app (TenantSetting::LOGIN_DESIGNS). NULL: el primero. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_settings', fn (Blueprint $table) => $table->string('login_design', 20)->nullable());
    }

    public function down(): void
    {
        Schema::table('tenant_settings', fn (Blueprint $table) => $table->dropColumn('login_design'));
    }
};
