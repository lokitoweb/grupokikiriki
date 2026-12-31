{{-- Recordatorios push de entrada y de salida: la misma regla (antes o después, minutos) para cada uno --}}
@php
    $reminders = [
        'entry' => ['title' => 'Recordatorio de entrada (notificación push)', 'word' => 'entrada', 'hour' => 8,
                    'intro'  => 'Aviso al teléfono del colaborador que tiene turno y no marcó su entrada. Llega en Android y en iPhone.',
                    'before' => 'Avisa con anticipación para que llegue a tiempo.',
                    'after'  => 'Avisa solo a quien ya debía marcar y todavía no lo hizo.'],
        'exit'  => ['title' => 'Recordatorio de salida (notificación push)', 'word' => 'salida', 'hour' => 17,
                    'intro'  => 'Aviso al teléfono del colaborador que marcó su entrada y todavía no marcó su salida. Llega en Android y en iPhone.',
                    'before' => 'Avisa que su jornada está por terminar para que no olvide marcar.',
                    'after'  => 'Avisa solo a quien ya terminó su jornada y no marcó la salida.'],
    ];
    $effectiveSettings = \App\Modules\Core\Models\TenantSetting::forTenant($isGlobal ? null : $tenant);
@endphp
@foreach($reminders as $kind => $r)
    @continue(! $has("{$kind}_reminder_minutes") || ! $has("{$kind}_reminder_timing"))
    @php
        $timingField      = "{$kind}_reminder_timing";
        $minutesField     = "{$kind}_reminder_minutes";
        $timingInherited  = $inh($timingField) ?: 'after';
        $timingCurrent    = (string) ($stored($timingField) ?? ($isGlobal ? $timingInherited : ''));
        $minutesInherited = $inh($minutesField) ?? 5;
        $exampleHour      = \Carbon\Carbon::createFromTime($r['hour']);
        $timingOptions    = ($isGlobal ? [] : ['' => ['Heredar de la plataforma', "Actual: {$minutesInherited} min " . ($timingInherited === 'before' ? 'antes' : 'después') . " de la hora de {$r['word']}."]])
            + ['before' => ["Antes de la hora de {$r['word']}", $r['before']], 'after' => ["Después de la hora de {$r['word']}", $r['after']]];
    @endphp
    <x-settings.section :title="$r['title']" :help="$r['intro']">
        <div class="cfg-stack">
            <x-settings.choices :name="$timingField" :prefix="$kind . '_reminder'" legend="Momento del aviso" :options="$timingOptions" :current="$timingCurrent" />
            <x-settings.field type="number" :name="$minutesField" label="Minutos" icon="bell" suffix="min" min="0" max="120" step="1" :value="$stored($minutesField)" :placeholder="$minutesInherited"
                :help="'De 0 a 120. Con 0 se avisa a la hora exacta de ' . $r['word'] . '. Vacío: ' . ($isGlobal ? 'el valor por defecto' : 'el de la plataforma') . ' (' . $minutesInherited . ' min).'" />
            <p class="cfg-lead mb-0"><i class="bi bi-bell"></i> <span>Ejemplo con {{ $r['word'] }} a las {{ hora($exampleHour) }}: el aviso sale a las <strong>{{ hora($exampleHour->copy()->addMinutes($effectiveSettings->reminderOffsetMinutes($kind))) }}</strong> con lo guardado ahora.</span></p>
        </div>
    </x-settings.section>
@endforeach
