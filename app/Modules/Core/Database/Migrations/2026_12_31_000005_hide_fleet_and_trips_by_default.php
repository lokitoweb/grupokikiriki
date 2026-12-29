<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Vehículos, Combustible y Bitácora de viajes empiezan ocultos; el Super Admin los activa en Empresas › Módulos. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('tenants')->get(['id', 'settings']) as $tenant) {
            $settings = (array) json_decode((string) $tenant->settings, true);
            $settings['disabled_modules'] = array_values(array_unique([...(array) ($settings['disabled_modules'] ?? []), 'Fleet', 'Trips']));
            DB::table('tenants')->where('id', $tenant->id)->update(['settings' => json_encode($settings)]);
        }
    }

    public function down(): void
    {
        // Se activan desde el panel
    }
};
