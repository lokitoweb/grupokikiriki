<?php

namespace Tests\Feature;

use App\Modules\Core\Models\TenantSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\CreatesTenants;
use Tests\TestCase;

/** Marca y app › Fondo del inicio de sesión: imágenes que se alternan y segundos de cada una */
class LoginBackgroundsTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('public');
    }

    public function test_login_uses_the_included_backgrounds_until_some_are_uploaded(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('img/login/restaurante-1.webp', false)
            ->assertSee('img/login/restaurante-5.webp', false)
            ->assertSee('data-seconds="8"', false);
    }

    public function test_platform_uploads_backgrounds_as_webp_sets_seconds_and_companies_inherit(): void
    {
        $root = $this->makeUser(null, 'super_admin');

        $this->actingAs($root)->put('/settings/branding', [
            'tab' => 'marca',
            'login_slide_seconds' => 12,
            'login_backgrounds_add' => [
                UploadedFile::fake()->image('oficina.jpg', 2400, 1350),
                UploadedFile::fake()->image('flota.png', 1600, 900),
            ],
        ])->assertSessionHasNoErrors();

        $paths = TenantSetting::rowFor(null)->login_backgrounds;
        $this->assertCount(2, $paths);
        foreach ($paths as $path) {
            $this->assertStringEndsWith('.webp', $path);
            Storage::disk('public')->assertExists($path);
        }
        $this->assertSame(1920, getimagesizefromstring(Storage::disk('public')->get($paths[0]))[0], 'se reduce a 1920 px de ancho');

        auth()->logout();
        $this->get('/login')->assertOk()->assertSee($paths[0], false)->assertSee('data-seconds="12"', false)
            ->assertDontSee('img/login/restaurante-5.webp', false);

        // Una empresa sin fondos propios usa los de la plataforma
        $acme = TenantSetting::forTenant($this->makeTenant('acme'));
        $this->assertCount(2, $acme->loginBackgroundUrls());
        $this->assertSame(12, $acme->loginSlideSeconds());

        // Quitar uno borra el archivo; quitar todos vuelve a las imágenes incluidas
        $this->actingAs($root)->put('/settings/branding', ['tab' => 'marca', 'remove_login_backgrounds' => [$paths[0]]])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($paths[0]);
        $this->assertSame([$paths[1]], TenantSetting::rowFor(null)->login_backgrounds);

        $this->actingAs($root)->put('/settings/branding', ['tab' => 'marca', 'remove_login_backgrounds' => [$paths[1], 'otra/ruta.webp']])->assertSessionHasNoErrors();
        $this->assertNull(TenantSetting::rowFor(null)->login_backgrounds);
        $this->assertCount(count(TenantSetting::DEFAULT_LOGIN_BACKGROUNDS), TenantSetting::forTenant(null)->loginBackgroundUrls());
    }

    public function test_company_admin_has_its_own_backgrounds_with_limits(): void
    {
        $acme  = $this->makeTenant('acme');
        $admin = $this->makeUser($acme, 'company_admin');

        $this->actingAs($admin)->put('/settings/branding', [
            'tab' => 'marca',
            'login_backgrounds_add' => [UploadedFile::fake()->image('sede.jpg', 1920, 1080)],
        ])->assertSessionHasNoErrors();
        $this->assertCount(1, TenantSetting::forTenant($acme->fresh())->loginBackgroundUrls());
        $this->assertCount(count(TenantSetting::DEFAULT_LOGIN_BACKGROUNDS), TenantSetting::forTenant(null)->loginBackgroundUrls(), 'la plataforma no cambia');

        // Más de 8 en total, una imagen chica o segundos fuera de rango: no se guarda
        $many = array_map(fn ($i) => UploadedFile::fake()->image("f{$i}.jpg", 1920, 1080), range(1, 8));
        $this->actingAs($admin)->put('/settings/branding', ['tab' => 'marca', 'login_backgrounds_add' => $many])->assertSessionHasErrors('login_backgrounds_add');
        $this->actingAs($admin)->put('/settings/branding', ['tab' => 'marca', 'login_backgrounds_add' => [UploadedFile::fake()->image('chica.jpg', 300, 200)]])
            ->assertSessionHasErrors('login_backgrounds_add.0');
        $this->actingAs($admin)->put('/settings/branding', ['tab' => 'marca', 'login_slide_seconds' => 2])->assertSessionHasErrors('login_slide_seconds');
        $this->assertCount(1, TenantSetting::rowFor($acme)->login_backgrounds);
    }

    public function test_backgrounds_are_replaced_removed_and_reordered_without_touching_the_platform(): void
    {
        $root = $this->makeUser(null, 'super_admin');
        $save = fn ($user, array $order, array $files = []) => $this->actingAs($user)
            ->put('/settings/branding', ['tab' => 'fondos', 'login_backgrounds_order' => ['', ...$order], 'login_backgrounds_add' => $files])->assertSessionHasNoErrors();
        $photo = fn (string $name) => UploadedFile::fake()->image($name, 1920, 1080);
        $disk  = Storage::disk('public');
        [$a, $b, $c, $d, $e] = TenantSetting::DEFAULT_LOGIN_BACKGROUNDS;

        // Sin cambios sigue heredando
        $save($root, [$a, $b, $c, $d, $e]);
        $this->assertNull(TenantSetting::rowFor(null)?->login_backgrounds);

        // Incluidas: se ordenan, se eliminan y se cambian; una ruta ajena se ignora
        $save($root, [$c, 'new:0', $a, 'tenants/9/otra.webp', '../.env'], [$photo('nueva.jpg')]);
        $list = TenantSetting::rowFor(null)->login_backgrounds;
        $this->assertCount(3, $list);
        $this->assertSame([$c, $a], [$list[0], $list[2]]);
        $disk->assertExists($list[1]);
        $this->assertStringEndsWith($c, TenantSetting::forTenant(null)->loginBackgroundUrls()[0]);
        $this->get('/settings/branding?tab=fondos')->assertOk()->assertSee('data-path="' . $list[1] . '"', false)->assertSee('data-photo-remove', false);
        auth()->logout();
        $this->get('/login')->assertOk()->assertSee($c, false)->assertDontSee($b, false);

        // La empresa parte de las de la plataforma con su propia copia
        $acme  = $this->makeTenant('acme');
        $admin = $this->makeUser($acme, 'company_admin');
        $save($admin, [$list[1], $c]);
        $own = TenantSetting::rowFor($acme)->login_backgrounds;
        $this->assertNotSame($list[1], $own[0]);
        $disk->assertExists($own[0]);
        $this->assertSame($list, TenantSetting::rowFor(null)->login_backgrounds, 'la plataforma no cambia');

        // La plataforma elimina la suya: su archivo se borra y la empresa conserva el propio
        $save($root, [$a]);
        $disk->assertMissing($list[1]);
        $disk->assertExists($own[0]);

        // Eliminar todas vuelve a heredar
        $save($admin, []);
        $disk->assertMissing($own[0]);
        $this->assertNull(TenantSetting::rowFor($acme)->login_backgrounds);
        $this->assertSame([$a], TenantSetting::forTenant($acme->fresh())->loginBackgroundPaths());
    }
}
