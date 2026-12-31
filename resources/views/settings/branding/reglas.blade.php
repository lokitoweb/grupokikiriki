<x-settings.section title="Parámetros operativos predeterminados" help="Valores base propuestos al crear nuevos turnos y sucursales.">
    <div class="cfg-fields">
        <x-settings.field type="number" name="default_grace_minutes" label="Tolerancia de tardanza" icon="hourglass-split" suffix="min" min="0" max="240" :value="$val('default_grace_minutes')" :placeholder="$inh('default_grace_minutes')" />
        <x-settings.field type="number" name="lunch_minutes" label="Tiempo de refrigerio" icon="cup-hot" suffix="min" min="0" max="480" :value="$val('lunch_minutes')" :placeholder="$inh('lunch_minutes')" />
        <x-settings.field type="number" name="vacation_days_per_year" label="Vacaciones por año de servicio" icon="sun" suffix="días" wide min="0" max="60" :value="$val('vacation_days_per_year')" :placeholder="$inh('vacation_days_per_year')"
            help="Días calendario que se ganan por cada año cumplido (régimen general: 30). El saldo descuenta las vacaciones aprobadas." />
    </div>
    <div class="cfg-switches">
        @include('settings.partials.bool-setting', ['flag' => 'lunch_paid',
            'label' => 'Refrigerio remunerado / pagado',
            'desc'  => 'El descanso registrado no se descuenta del total de horas efectivas laboradas.'])
    </div>
</x-settings.section>

<x-settings.section title="Cuándo se puede marcar">
    @include('settings.partials.bool-setting', ['flag' => 'punch_requires_schedule',
        'label' => 'Marcar solo con turno programado',
        'desc'  => 'En días de descanso o sin programación la app no deja marcar entrada. RR. HH. o Gerencia pueden autorizar un día puntual en Asistencia › Marcación fuera de turno.'])
    @if ($has('punch_time_limits'))
        <div class="cfg-switches mb-3">
            @include('settings.partials.bool-setting', ['flag' => 'punch_time_limits',
                'label' => 'No marcar antes de la hora del horario',
                'desc'  => 'La app no deja marcar la entrada, el fin del refrigerio ni la salida antes de su hora (con el margen de abajo). Lo marcado sin conexión se registra igual. Para salir antes, la persona pide un permiso; con el permiso aprobado para ese día puede marcar su salida.'])
        </div>
        <div class="cfg-fields is-three">
            @foreach ([
                'clock_in_early_minutes'  => ['Entrada', 'box-arrow-in-right', 'Ej.: 1 = horario 8:00, se marca desde 7:59. Las horas se cuentan desde las 8:00.'],
                'break_end_early_minutes' => ['Fin del refrigerio', 'cup-hot', 'Antes de completar el refrigerio. Se descuenta siempre el refrigerio completo.'],
                'clock_out_early_minutes' => ['Salida', 'box-arrow-right', '0 = desde la hora exacta de salida.'],
            ] as $field => [$text, $icon, $help])
                <x-settings.field type="number" :name="$field" :label="$text . ': minutos antes'" :icon="$icon" suffix="min" min="0" max="240" :value="$val($field)" :placeholder="$inh($field)" :help="$help" />
            @endforeach
        </div>
    @endif
</x-settings.section>

@if ($has('trip_work_days') && \App\Modules\ModuleRegistry::enabledFor(app(\App\Modules\Core\Services\TenantContext::class)->getOrNull(), 'Trips'))
    <x-settings.section title="Repartidores y conductores (cargos con «Control por viajes»)" help="No marcan en la app ni tienen faltas ni tardanzas: sus días trabajados salen de la Bitácora de viajes y se comparan con estos días del mes.">
        <div class="cfg-fields">
            <x-settings.field type="number" name="trip_work_days" label="Días de trabajo al mes" icon="signpost-split" suffix="días" min="0" max="31" :value="$val('trip_work_days')" :placeholder="$inh('trip_work_days')" />
            <x-settings.field type="number" name="trip_rest_days" label="Días de descanso al mes" icon="moon-stars" suffix="días" min="0" max="31" :value="$val('trip_rest_days')" :placeholder="$inh('trip_rest_days')" />
        </div>
    </x-settings.section>
@endif
