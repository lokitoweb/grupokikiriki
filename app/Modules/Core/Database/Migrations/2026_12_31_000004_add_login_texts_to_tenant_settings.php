<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Textos del inicio de sesión, editables en Marca y app. NULL: los de fábrica. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_settings', fn (Blueprint $table) => $table->json('login_texts')->nullable());
    }

    public function down(): void
    {
        Schema::table('tenant_settings', fn (Blueprint $table) => $table->dropColumn('login_texts'));
    }
};
