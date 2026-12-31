{{-- Valen para toda la plataforma, solo el Super Admin --}}
@php
    $loginTexts = array_replace($effective->loginTexts(), (array) old('login_texts', []));
    $textBlocks = [
        ['En la web', 'Encabezado de la tarjeta donde se escribe el correo y la contraseña.', ['title' => 'Título', 'subtitle' => 'Texto debajo del título']],
        ['En la app del celular', 'Saludo que ve el colaborador al abrir la app.', ['app_title' => 'Título en la app', 'app_subtitle' => 'Texto debajo, en la app']],
        ['Datos destacados', 'La franja con tres datos que acompaña al formulario en la web.', ['metric1' => 'Dato 1', 'metric1_text' => 'Texto del dato 1', 'metric2' => 'Dato 2', 'metric2_text' => 'Texto del dato 2', 'metric3' => 'Dato 3', 'metric3_text' => 'Texto del dato 3']],
        ['Pie de página', '{empresa} pone el nombre comercial y {año} el año actual.', ['footer' => 'Texto al pie de la página']],
    ];
@endphp
<p class="cfg-lead"><i class="bi bi-info-circle"></i> Lo que dejes vacío no aparece en la pantalla.</p>
@foreach($textBlocks as [$title, $help, $fields])
    <x-settings.section :title="$title" :help="$help">
        <div class="{{ isset($fields['metric1']) ? 'cfg-pairs' : 'cfg-stack' }}">
            @foreach($fields as $key => $label)
                <x-settings.field name="login_texts[{{ $key }}]" id="login_texts_{{ $key }}" error="login_texts.{{ $key }}" :label="$label" maxlength="120" :value="$loginTexts[$key]" data-login-text="{{ $key }}" />
            @endforeach
        </div>
    </x-settings.section>
@endforeach
