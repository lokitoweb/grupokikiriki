<?php

namespace App\Modules\Core\Controllers\Web;

use App\Modules\Core\Controllers\Controller;
use App\Modules\Core\Models\AppRelease;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * GET /app/descargar: APK de la última versión (el universal: se instala en cualquier Android y sobre cualquier versión).
 *
 * Quien escribe la dirección o llega desde otro sitio suele entrar por http:// y Chrome marca «descarga no segura» si
 * algún salto hasta el archivo fue http, aunque termine en https. Por eso ahí se muestra una página (ya en https) que
 * inicia la descarga; desde el panel y la app se va directo al archivo.
 */
class AppDownloadController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|Response
    {
        $release = AppRelease::latestRelease();
        $url = $release?->url();
        abort_unless($url, 404, 'Todavía no hay una versión de la app para descargar.');

        $response = in_array($request->header('Sec-Fetch-Site'), ['none', 'cross-site'], true)
            ? response()->view('app-download', ['url' => $url, 'version' => $release->version])
            : redirect()->away($url);

        return $response->header('Cache-Control', 'no-store')->header('Vary', 'Sec-Fetch-Site');
    }
}
