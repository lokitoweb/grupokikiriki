<?php

namespace App\Modules;

use App\Modules\Core\Models\Tenant;
use Illuminate\Http\Request;

/**
 * Catálogo de módulos del ERP (cada carpeta de app/Modules) y su activación
 * por empresa. Los módulos apagados se guardan en tenants.settings.disabled_modules;
 * Core no se puede apagar.
 */
final class ModuleRegistry
{
    public const ALWAYS_ON = ['Core'];

    /** Nombre comercial de cada módulo (formulario de empresas) */
    public const LABELS = [
        'Announcements' => 'Comunicados',
        'Attendance'   => 'Asistencia',
        'Benefits'     => 'Beneficios',
        'Birthdays'    => 'Cumpleaños',
        'CompanyDocs'  => 'Documentos de la empresa',
        'Ethics'       => 'Canal ético',
        'Finance'      => 'Compras y tesorería',
        'HR'           => 'Recursos humanos',
        'Integrations' => 'Integraciones',
        'Onboarding'   => 'Incorporación',
        'Payroll'      => 'Nómina y boletas',
        'Training'     => 'Capacitaciones',
        'Fleet'        => 'Vehículos y combustible',
        'Trips'        => 'Bitácora de viajes',
    ];

    /**
     * Partes de un módulo que se apagan por separado: [módulo que las contiene, sus rutas].
     * En una empresa nueva empiezan apagadas; el Super Admin las activa en Empresas › Módulos.
     */
    public const FEATURES = [
        'Fleet' => ['Finance', ['vehicles.*', 'fuel.*', 'finance-reports.vehicles']],
        'Trips' => ['Attendance', ['attendance.trips.*']],
    ];

    /** @return list<string> Core primero: los demás dependen de él */
    public static function names(): array
    {
        static $names = null;

        if ($names === null) {
            $names = array_map('basename', glob(__DIR__ . '/*', GLOB_ONLYDIR) ?: []);
            usort($names, fn ($a, $b) => [$a !== 'Core', $a] <=> [$b !== 'Core', $b]);
        }

        return $names;
    }

    /** Módulos que una empresa puede apagar */
    public static function optional(): array
    {
        return array_values(array_diff([...self::names(), ...array_keys(self::FEATURES)], self::ALWAYS_ON));
    }

    public static function enabledFor(?Tenant $tenant, string $module): bool
    {
        if (isset(self::FEATURES[$module])) {
            // «Todas las empresas»: se ve si alguna empresa la usa
            return $tenant === null
                ? once(fn () => Tenant::all()->contains(fn (Tenant $t) => self::enabledFor($t, $module)))
                : self::enabledFor($tenant, self::FEATURES[$module][0]) && ! in_array($module, (array) $tenant->setting('disabled_modules', []), true);
        }

        return $tenant === null
            || in_array($module, self::ALWAYS_ON, true)
            || ! in_array($module, (array) $tenant->setting('disabled_modules', []), true);
    }

    /** ¿La ruta de esta request pertenece a un módulo apagado para la empresa? */
    public static function blocks(Request $request, ?Tenant $tenant): bool
    {
        $module = $request->route()?->getAction('module');
        foreach (self::FEATURES as $feature => [, $routes]) {
            if ($request->routeIs(...$routes)) {
                $module = $feature;
            }
        }

        return is_string($module) && ! self::enabledFor($tenant, $module);
    }
}
