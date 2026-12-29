<?php

namespace Tests\Feature;

use App\Modules\Core\Models\TenantSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesTenants;
use Tests\TestCase;

/** Marca y app › Créditos del desarrollador («Powered by …») */
class DeveloperCreditTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_super_admin_edits_the_credit_shown_on_login_and_panel(): void
    {
        $this->seedRoles();
        $tenant = $this->makeTenant('Empresa Uno');
        $admin = $this->makeUser($tenant, 'company_admin');
        $root = $this->makeUser(null, 'super_admin');
        TenantSetting::platform();
        $this->get('/login')->assertSee('Powered by')->assertSee('href="https://www.esolutionsnetperu.com/"', false)->assertSee('ESOLUTIONSNET');

        $data = ['tab' => 'marca', 'credit_label' => 'Desarrollado por', 'credit_name' => 'Otra Empresa', 'credit_url' => 'https://otra.example', 'credit_on_login' => '1', 'credit_on_panel' => '1'];
        $this->actingAs($root)->put('/settings/branding', $data)->assertSessionHasNoErrors();
        $this->put('/settings/branding', ['credit_url' => 'javascript:alert(1)'] + $data)->assertSessionHasErrors('credit_url');
        $this->put('/settings/branding', ['credit_name' => ''] + $data)->assertSessionHasErrors('credit_name');

        // La empresa lo ve, pero no lo edita
        $this->actingAs($admin)->get('/settings/branding')->assertSee('Desarrollado por')->assertSee('href="https://otra.example"', false)->assertDontSee('name="credit_name"', false);
        $this->put('/settings/branding', ['credit_name' => 'Cambiado'] + $data);
        $this->assertSame(['label' => 'Desarrollado por', 'name' => 'Otra Empresa', 'url' => 'https://otra.example'], TenantSetting::forTenant($tenant)->credit('panel'));

        // Sin página queda sin enlace; oculto en el login sigue en el menú
        $this->actingAs($root)->put('/settings/branding', ['credit_url' => '', 'credit_on_login' => '0'] + $data)->assertSessionHasNoErrors();
        $this->assertNull(TenantSetting::forTenant($tenant)->credit('login'));
        $this->assertNull(TenantSetting::forTenant($tenant)->credit('panel')['url']);
        auth()->logout();
        $this->get('/login')->assertDontSee('Otra Empresa');
    }

    public function test_super_admin_edits_or_hides_the_login_texts(): void
    {
        $this->seedRoles();
        $admin = $this->makeUser($this->makeTenant('Empresa Uno'), 'company_admin');
        $root  = $this->makeUser(null, 'super_admin');
        $this->get('/login')->assertSee('Sistema de Asistencias')->assertSee('© ' . date('Y'))->assertSee('Control de asistencia')->assertDontSee('Transportes');

        $texts = ['footer' => 'Pollerías • {empresa}', 'metric1' => '', 'metric1_text' => '', 'subtitle' => ''];
        $this->actingAs($root)->put('/settings/branding', ['tab' => 'marca', 'trade_name' => 'Kikiriki', 'login_texts' => $texts])->assertSessionHasNoErrors();
        $this->get('/settings/branding')->assertOk()->assertSee('Pollerías • {empresa}');
        $this->put('/settings/branding', ['tab' => 'marca', 'login_texts' => ['otro' => 'x']])->assertSessionHasErrors('login_texts');

        // La empresa no los edita
        $this->actingAs($admin)->put('/settings/branding', ['tab' => 'marca', 'login_texts' => ['footer' => 'Cambiado']]);
        auth()->logout();
        $this->get('/login')->assertSee('Pollerías • Kikiriki')->assertDontSee('Control de asistencia')->assertDontSee('Ingresa tus credenciales')
            ->assertSee('Planillas')->assertDontSee('Cambiado')->assertDontSee('no-ribbon');

        // Sin ningún dato queda solo la tarjeta
        $this->actingAs($root)->put('/settings/branding', ['tab' => 'marca', 'login_texts' => array_fill_keys(array_keys(TenantSetting::DEFAULT_LOGIN_TEXTS), '')])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/login')->assertOk()->assertSee('no-ribbon')->assertDontSee('metric-cell');
    }
}
