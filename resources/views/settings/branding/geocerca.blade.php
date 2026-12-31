<x-settings.section title="Marcación fuera de geocerca" help="Qué hace el sistema cuando alguien marca fuera del radio de su sucursal.">
    <div class="cfg-stack">
        <x-settings.field type="number" name="default_geofence_radius" label="Radio de geocerca por defecto" icon="geo" suffix="m" min="10" max="5000" :value="$val('default_geofence_radius')" :placeholder="$inh('default_geofence_radius')" help="Se propone al crear una sucursal." />
        @if($isGlobal)
            <p class="cfg-lead mb-0"><i class="bi bi-info-circle"></i> Esta política es específica por empresa (por defecto: rechazar la marcación). Elige una empresa en el selector superior para personalizarla.</p>
        @else
            <x-settings.choices name="geofence_policy" prefix="geo" legend="Política de la empresa" :options="$policies" :current="old('geofence_policy', $values['geofence_policy'])" />
        @endif
    </div>
</x-settings.section>

@if($has('mock_location_policy') || $has('max_time_drift_seconds'))
    @php
        $mockLabels = ['reject' => ['Bloquear marcación', 'La marcación con GPS simulado se rechaza de inmediato.'],
                       'flag'   => ['Marcar como sospechosa', 'Se registra pero queda con aviso de auditoría para revisión.']];
        $mockInherited = $inh('mock_location_policy') ?: 'reject';
        $mockCurrent = (string) ($stored('mock_location_policy') ?? ($isGlobal ? $mockInherited : ''));
        $mockOptions = ($isGlobal ? [] : ['' => ['Heredar de la plataforma', 'Actual: ' . ($mockLabels[$mockInherited][0] ?? $mockInherited) . '.']]) + $mockLabels;
    @endphp
    <x-settings.section title="Seguridad antifraude de marcaciones" help="Detección de simuladores GPS (Fake GPS) y desincronización de hora del dispositivo.">
        <div class="cfg-stack">
            @if($has('mock_location_policy'))
                <x-settings.choices name="mock_location_policy" prefix="mock" legend="Ubicación simulada (Fake GPS)" :options="$mockOptions" :current="$mockCurrent" />
            @endif
            @if($has('max_time_drift_seconds'))
                <x-settings.field type="number" name="max_time_drift_seconds" label="Desfase máximo horario del móvil" icon="stopwatch" suffix="s" min="0" max="86400" step="1" :value="$stored('max_time_drift_seconds')" :placeholder="$inh('max_time_drift_seconds')"
                    help="Diferencia máxima en segundos tolerada respecto al reloj del servidor." />
            @endif
        </div>
    </x-settings.section>
@endif
