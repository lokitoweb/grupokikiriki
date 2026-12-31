{{--
    Navegación por secciones de Ajustes: columna fija a la izquierda y, en pantallas angostas, una lista.
    $groups = [grupo => [clave => [etiqueta, ícono, …, 4 => pantalla de la vista previa]]], $tab, $tabsWithError (opcional).
    Cada clave abre #pane-{clave}. panel.js ([data-cfg-picker]) une la lista con la columna.
--}}
<div class="cfg-nav-col">
    <label class="visually-hidden" for="sectionPicker">Sección</label>
    <select id="sectionPicker" class="form-select cfg-nav-select" data-cfg-picker>
        @foreach($groups as $group => $items)
            <optgroup label="{{ $group }}">
                @foreach($items as $key => $item)<option value="{{ $key }}" @selected($tab === $key)>{{ $item[0] }}</option>@endforeach
            </optgroup>
        @endforeach
    </select>
    <div class="nav cfg-nav" role="tablist" aria-orientation="vertical" aria-label="Secciones">
        @foreach($groups as $group => $items)
            <div class="cfg-nav-group" role="presentation">{{ $group }}</div>
            @foreach($items as $key => $item)
                <button class="cfg-nav-link {{ $tab === $key ? 'active' : '' }}" id="tab-{{ $key }}" data-bs-toggle="tab" data-bs-target="#pane-{{ $key }}" data-tab="{{ $key }}" data-view="{{ $item[4] ?? '' }}" type="button" role="tab" aria-controls="pane-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}">
                    <i class="bi bi-{{ $item[1] }}" aria-hidden="true"></i><span>{{ $item[0] }}</span>
                    @if(in_array($key, $tabsWithError ?? [], true))<i class="bi bi-exclamation-circle-fill text-danger ms-auto" title="Tiene datos por corregir"></i>@endif
                </button>
            @endforeach
        @endforeach
    </div>
</div>
