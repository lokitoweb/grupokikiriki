<?php
/**
 * Genera las imágenes de marca de la app (ícono, arranque y logo de respaldo) desde una sola imagen.
 *
 *   php scripts/make_brand_images.php <carpeta: la app o un kit de branding/> <icono.png> [logo.png]
 *
 * build_apk.sh lo usa con el "Ícono de la app" de Marca y app. Ícono con fondo transparente: va sobre
 * blanco; si trae su propio fondo, ese color llena el ícono.
 */
[, $root, $iconFile] = $argv + [2 => null];
$load = function (string $file): GdImage {
    $img = @imagecreatefromstring((string) @file_get_contents($file));
    if (! $img) {
        fwrite(STDERR, "No es una imagen válida: {$file}\n");
        exit(1);
    }
    imagepalettetotruecolor($img);

    return $img;
};
$alpha = fn (GdImage $i, int $x, int $y): int => (imagecolorat($i, $x, $y) >> 24) & 127;

/** Quita el margen transparente */
$trim = function (GdImage $i) use ($alpha): GdImage {
    [$w, $h] = [imagesx($i), imagesy($i)];
    [$x1, $y1, $x2, $y2] = [$w, $h, -1, -1];
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            if ($alpha($i, $x, $y) < 115) {
                $x1 = min($x1, $x); $x2 = max($x2, $x); $y1 = min($y1, $y); $y2 = max($y2, $y);
            }
        }
    }

    return $x2 < 0 ? $i : imagecrop($i, ['x' => $x1, 'y' => $y1, 'width' => $x2 - $x1 + 1, 'height' => $y2 - $y1 + 1]);
};

/** $src centrada y sin deformar dentro de $fill (0 a 1) del lienzo; $bg null = transparente */
$put = function (GdImage $src, string $path, int $w, int $h, float $fill, ?array $bg = null) use ($root): void {
    $out = imagecreatetruecolor($w, $h);
    imagealphablending($out, false);
    imagefill($out, 0, 0, $bg ? imagecolorallocate($out, ...$bg) : imagecolorallocatealpha($out, 255, 255, 255, 127));
    imagealphablending($out, (bool) $bg);
    imagesavealpha($out, ! $bg);
    $k  = min($w * $fill / imagesx($src), $h * $fill / imagesy($src));
    $dw = (int) round(imagesx($src) * $k);
    $dh = (int) round(imagesy($src) * $k);
    imagecopyresampled($out, $src, intdiv($w - $dw, 2), intdiv($h - $dh, 2), 0, 0, $dw, $dh, imagesx($src), imagesy($src));
    @mkdir(dirname("{$root}/{$path}"), 0777, true);
    imagepng($out, "{$root}/{$path}", 9) || exit(1);
};

$icon   = $trim($load($iconFile));
$corner = imagecolorat($icon, 1, 1);
$own    = $alpha($icon, 1, 1) === 0; // la esquina es opaca: la imagen ya trae su fondo
$bg     = $own ? [($corner >> 16) & 255, ($corner >> 8) & 255, $corner & 255] : [255, 255, 255];

$res = 'android/app/src/main/res';
foreach (['mdpi' => 1, 'hdpi' => 1.5, 'xhdpi' => 2, 'xxhdpi' => 3, 'xxxhdpi' => 4] as $dpi => $x) {
    $put($icon, "{$res}/mipmap-{$dpi}/ic_launcher.png", (int) (48 * $x), (int) (48 * $x), $own ? 1 : 0.9, $bg);
    // Ícono adaptativo: de 108 dp el celular muestra 72 y recorta las esquinas
    $put($icon, "{$res}/mipmap-{$dpi}/ic_launcher_foreground.png", (int) (108 * $x), (int) (108 * $x), $own ? 0.667 : 0.6);
    $put($icon, "{$res}/drawable-{$dpi}/splash_logo.png", (int) (180 * $x), (int) (180 * $x), 1);
}
file_put_contents("{$root}/{$res}/values/colors.xml", sprintf(
    "<?xml version=\"1.0\" encoding=\"utf-8\"?>\n<resources>\n    <!-- Color de fondo del ícono (kit de marca: mobile/branding) -->\n    <color name=\"ic_launcher_background\">#%02X%02X%02X</color>\n</resources>\n", ...$bg));

$ios = 'ios/Runner/Assets.xcassets';
foreach (glob("{$root}/{$ios}/AppIcon.appiconset/*.png") as $f) {
    [$w, $h] = getimagesize($f);
    $put($icon, "{$ios}/AppIcon.appiconset/" . basename($f), $w, $h, $own ? 1 : 0.9, $bg);
}
foreach (['' => 1, '@2x' => 2, '@3x' => 3] as $suffix => $x) {
    $put($icon, "{$ios}/LaunchImage.imageset/LaunchImage{$suffix}.png", 180 * $x, 180 * $x, 1);
}
if (isset($argv[3])) {
    $logo = $trim($load($argv[3]));
    $put($logo, 'assets/branding/logo.png', 1024, (int) round(1024 * imagesy($logo) / imagesx($logo)), 1);
}
echo "Imágenes de marca generadas en {$root}\n";
