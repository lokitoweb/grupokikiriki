<x-settings.section title="Marcación desde el celular" help="Lo que la app exige al registrar una entrada o salida." flush>
    @foreach([
        'selfie_required'         => ['Selfie obligatoria', 'Solicita una fotografía facial al marcar entrada y salida.'],
        'face_detection_required' => ['Detección de rostro biométrica', 'La app verifica que exista un rostro visible en la selfie antes de enviar la marcación.'],
        'offline_mode_enabled'    => ['Marcación sin conexión (Offline)', 'Si no hay red, la app almacena temporalmente la marcación y la transmite al recuperar señal.'],
        'self_password_change'    => ['Cambio autónomo de contraseña', 'El colaborador puede cambiar su contraseña desde Mi perfil cuando lo desee.'],
    ] as $flag => [$label, $desc])
        <div class="cfg-row">
            @include('settings.partials.bool-setting', ['flag' => $flag, 'label' => $label, 'desc' => $desc])
        </div>
    @endforeach
</x-settings.section>

<x-settings.section title="Límites de la marcación">
    <div class="cfg-fields">
        <div id="offlineHoursRow">
            <x-settings.field type="number" name="offline_max_hours" label="Antigüedad máxima permitida offline" icon="clock-history" suffix="horas" min="1" max="72" :value="$val('offline_max_hours')" :placeholder="$inh('offline_max_hours')"
                help="Entre 1 y 72 horas. Si supera este umbral, requerirá regularización por RRHH." />
        </div>
        <x-settings.field type="number" name="max_gps_accuracy_meters" label="Precisión GPS mínima requerida" icon="crosshair" suffix="m" min="10" max="1000" :value="$val('max_gps_accuracy_meters')" :placeholder="$inherited->maxGpsAccuracy()"
            help="Si la dispersión del sensor excede este valor, solo se aceptará si todo el radio de error cae dentro de la geocerca." />
    </div>
</x-settings.section>
