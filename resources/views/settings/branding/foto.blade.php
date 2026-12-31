{{-- Una foto del fondo. $path = ruta guardada ('' en la plantilla de las nuevas), $url = imagen --}}
<figure class="cfg-photo" draggable="true" data-drop data-path="{{ $path }}">
    <div class="cfg-photo-img"><img @if($url) src="{{ $url }}" @endif alt="Foto de fondo" draggable="false"><span class="cfg-photo-num"></span></div>
    <div class="cfg-photo-tools">
        <button type="button" data-photo-move="-1" title="Mover antes" aria-label="Mover antes"><i class="bi bi-arrow-left"></i></button>
        <button type="button" data-photo-change title="Cambiar la foto"><i class="bi bi-arrow-repeat"></i><span>Cambiar</span></button>
        <button type="button" data-photo-remove title="Eliminar la foto"><i class="bi bi-trash3"></i><span>Eliminar</span></button>
        <button type="button" data-photo-move="1" title="Mover después" aria-label="Mover después"><i class="bi bi-arrow-right"></i></button>
    </div>
    <input type="file" accept="image/jpeg,image/png,image/webp" aria-label="Elegir la foto que la reemplaza" hidden>
</figure>
