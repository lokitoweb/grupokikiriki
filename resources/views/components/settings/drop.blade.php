{{--
    Zona para arrastrar archivos o hacer clic. El input cubre la zona (clic y teclado de siempre);
    panel.js ([data-drop]) recibe lo soltado, muestra el nombre y permite deshacer.
--}}
@props(['name', 'accept', 'label', 'hint', 'id' => null, 'invalid' => false])
<div class="cfg-drop {{ $invalid ? 'is-invalid' : '' }} {{ $attributes->get('class') }}" data-drop>
    {{ $slot }}
    <div class="cfg-drop-text"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i><span><strong>Arrastra aquí</strong> o haz clic<small>{{ $hint }}</small></span></div>
    <input type="file" id="{{ $id ?? $name }}" name="{{ $name }}" accept="{{ $accept }}" aria-label="{{ $label }}" {{ $attributes->except('class') }}>
</div>
