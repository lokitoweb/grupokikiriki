<x-settings.section title="Límites">
    <div class="cfg-fields">
        <x-settings.field type="number" name="default_geofence_radius" label="Radio de geocerca por defecto" icon="geo" suffix="m" min="10" max="5000" :value="$val('default_geofence_radius')" :placeholder="$inh('default_geofence_radius')" help="Se propone al crear una sucursal." />
        @if($has('max_time_drift_seconds'))
            <x-settings.field type="number" name="max_time_drift_seconds" label="Desfase máximo horario del móvil" icon="stopwatch" suffix="s" min="0" max="86400" step="1" :value="$stored('max_time_drift_seconds')" :placeholder="$inh('max_time_drift_seconds')"
                help="Diferencia máxima en segundos tolerada respecto al reloj del servidor." />
        @endif
    </div>
</x-settings.section>

<x-settings.section title="Si marca fuera de la geocerca">
    <div class="cfg-stack">
        @if($isGlobal)
            <p class="cfg-hint"><i class="bi bi-info-circle" aria-hidden="true"></i><span>Esta política es específica por empresa (por defecto: rechazar la marcación). Elige una empresa en el selector superior para personalizarla.</span></p>
        @else
            <x-settings.choices name="geofence_policy" prefix="geo" :options="$policies" :current="old('geofence_policy', $values['geofence_policy'])" />
        @endif
    </div>
</x-settings.section>

@if($has('mock_location_policy'))
    @php
        $mockLabels = ['reject' => ['Bloquear marcación', 'La marcación con GPS simulado se rechaza de inmediato.'],
                       'flag'   => ['Marcar como sospechosa', 'Se registra pero queda con aviso de auditoría para revisión.']];
        $mockInherited = $inh('mock_location_policy') ?: 'reject';
        $mockCurrent = (string) ($stored('mock_location_policy') ?? ($isGlobal ? $mockInherited : ''));
        $mockOptions = ($isGlobal ? [] : ['' => ['Heredar de la plataforma', 'Actual: ' . ($mockLabels[$mockInherited][0] ?? $mockInherited) . '.']]) + $mockLabels;
    @endphp
    <x-settings.section title="Si usa una ubicación simulada (Fake GPS)">
        <div class="cfg-stack">
            <x-settings.choices name="mock_location_policy" prefix="mock" :options="$mockOptions" :current="$mockCurrent" />
        </div>
    </x-settings.section>
@endif

<div class="cfg-map" aria-hidden="true">
    <svg viewBox="0 0 900 240" preserveAspectRatio="xMidYMid slice"><g fill="none" stroke="currentColor" stroke-width="14"><path d="M-20 60H920M-20 190H920M250-10V250M385-10L365 250M555-10L580 250M700-10V250"/></g><circle cx="450" cy="122" r="80" fill="var(--brand)" fill-opacity=".18" stroke="var(--brand)" stroke-width="2" stroke-dasharray="6 5"/><circle cx="450" cy="122" r="9" fill="var(--brand)"/><circle cx="488" cy="150" r="7" fill="#10b981"/><circle cx="546" cy="60" r="7" fill="#dc2626"/></svg>
    <ul><li style="--c: var(--brand)">Sucursal</li><li style="--c: #10b981">Dentro del radio</li><li style="--c: #dc2626">Fuera del radio</li></ul>
</div>
