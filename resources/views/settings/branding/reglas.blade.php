<x-settings.section title="Valores base">
    <div class="cfg-fields is-three">
        <x-settings.field type="number" name="default_grace_minutes" label="Tolerancia de tardanza" icon="hourglass-split" suffix="min" min="0" max="240" :value="$val('default_grace_minutes')" :placeholder="$inh('default_grace_minutes')" />
        <x-settings.field type="number" name="lunch_minutes" label="Tiempo de refrigerio" icon="cup-hot" suffix="min" min="0" max="480" :value="$val('lunch_minutes')" :placeholder="$inh('lunch_minutes')" />
        <x-settings.field type="number" name="vacation_days_per_year" label="Vacaciones por año" icon="sun" suffix="días" min="0" max="60" :value="$val('vacation_days_per_year')" :placeholder="$inh('vacation_days_per_year')" />
    </div>
    <span class="cfg-help">Vacaciones: días calendario que se ganan por cada año cumplido (régimen general: 30). El saldo descuenta las aprobadas.</span>
</x-settings.section>

<x-settings.section title="Condiciones">
    <div class="cfg-tiles">
        @include('settings.partials.bool-setting', ['flag' => 'lunch_paid', 'icon' => 'cup-hot',
            'label' => 'Refrigerio remunerado / pagado',
            'desc'  => 'El descanso registrado no se descuenta del total de horas efectivas laboradas.'])
        @include('settings.partials.bool-setting', ['flag' => 'punch_requires_schedule', 'icon' => 'calendar-check',
            'label' => 'Marcar solo con turno programado',
            'desc'  => 'En días de descanso o sin programación la app no deja marcar entrada. RR. HH. o Gerencia pueden autorizar un día puntual en Asistencia › Marcación fuera de turno.'])
        @if ($has('punch_time_limits'))
            @include('settings.partials.bool-setting', ['flag' => 'punch_time_limits', 'icon' => 'clock',
                'label' => 'No marcar antes de la hora del horario',
                'desc'  => 'La app no deja marcar la entrada, el fin del refrigerio ni la salida antes de su hora (con el margen de abajo). Lo marcado sin conexión se registra igual. Para salir antes, la persona pide un permiso; con el permiso aprobado para ese día puede marcar su salida.'])
        @endif
    </div>
</x-settings.section>

@if ($has('punch_time_limits'))
    <x-settings.section title="Cuántos minutos antes se puede marcar">
        <div class="cfg-fields is-three">
            @foreach ([
                'clock_in_early_minutes'  => ['Entrada', 'box-arrow-in-right', 'Ej.: 1 = horario 8:00, se marca desde 7:59. Las horas se cuentan desde las 8:00.'],
                'break_end_early_minutes' => ['Fin del refrigerio', 'cup-hot', 'Antes de completar el refrigerio. Se descuenta siempre el refrigerio completo.'],
                'clock_out_early_minutes' => ['Salida', 'box-arrow-right', '0 = desde la hora exacta de salida.'],
            ] as $field => [$text, $icon, $help])
                <x-settings.field type="number" :name="$field" :label="$text" :icon="$icon" suffix="min" min="0" max="240" :value="$val($field)" :placeholder="$inh($field)" :help="$help" />
            @endforeach
        </div>
    </x-settings.section>
@endif

@if ($has('trip_work_days') && \App\Modules\ModuleRegistry::enabledFor(app(\App\Modules\Core\Services\TenantContext::class)->getOrNull(), 'Trips'))
    <x-settings.section title="Repartidores y conductores (cargos con «Control por viajes»)" help="No marcan en la app ni tienen faltas ni tardanzas: sus días trabajados salen de la Bitácora de viajes y se comparan con estos días del mes.">
        <div class="cfg-fields">
            <x-settings.field type="number" name="trip_work_days" label="Días de trabajo al mes" icon="signpost-split" suffix="días" min="0" max="31" :value="$val('trip_work_days')" :placeholder="$inh('trip_work_days')" />
            <x-settings.field type="number" name="trip_rest_days" label="Días de descanso al mes" icon="moon-stars" suffix="días" min="0" max="31" :value="$val('trip_rest_days')" :placeholder="$inh('trip_rest_days')" />
        </div>
    </x-settings.section>
@endif

{{-- Ejemplo: cómo parte el día el refrigerio (el script de settings/branding lo actualiza) --}}
@php $lunch = min(240, (int) ($val('lunch_minutes') ?? $inh('lunch_minutes') ?? 60)); @endphp
<div class="cfg-day" style="--l: {{ $lunch }}" data-day aria-hidden="true">
    <strong>Una jornada de 8:00 a 17:00 con ese refrigerio</strong>
    <div class="cfg-day-bar"><span>Trabajo</span><span data-day-lunch>{{ $lunch }} min</span><span>Trabajo</span></div>
    <div class="cfg-day-hours"><span>8:00</span><span>12:00</span><span data-day-back>{{ sprintf('%d:%02d', 12 + intdiv($lunch, 60), $lunch % 60) }}</span><span>17:00</span></div>
</div>
