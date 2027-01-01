<?php

namespace Tests\Feature;

use App\Modules\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Feature\Concerns\CreatesTenants;
use Tests\TestCase;

/** Importar colaboradores desde Excel (sisgere FrmIplanilla): solo altas nuevas, todo o nada */
class EmployeeImportTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function csv(string $content): UploadedFile
    {
        $file = tempnam(sys_get_temp_dir(), 'emp') . '.csv';
        file_put_contents($file, $content);

        return new UploadedFile($file, 'planilla.csv', 'text/csv', null, true);
    }

    public function test_preview_then_create_only_new_employees(): void
    {
        $this->seedRoles();
        $acme = $this->makeTenant('acme');
        $hr = $this->makeUser($acme, 'hr_manager');
        $old = $this->makeUser($acme, 'employee');
        $old->update(['document_number' => '40000001']);
        $branch = $this->makeBranch($acme);

        $good = "Colaborador,DNI,Cargo,Correo,Sueldo,Banco,Tipo,Cuenta\n"
            . "NEGREIROS PIZAN ROCIO JANETT,8131621,Asistente,,1500,BCP,Ahorros,191-1\n"   // 7 dígitos: Excel quitó el cero
            . "PEÑA BALTAZAR JAIME,41692865,Conductor,jaime@correo.test,2000,,,\n"
            . "Ya Registrado Uno,40000001,Conductor,,,,,\n";

        $this->actingAs($hr)->post('/employees/import/preview', ['file' => $this->csv("Colaborador,DNI\nSin Dni Valido,123\nOtro Repetido Dos,41692865\nOtro Repetido Tres,41692865\n")])
            ->assertSessionHasErrors('file');
        $this->postJson('/employees/import/preview', ['file' => $this->csv($good)])->assertOk()
            ->assertJsonCount(2, 'new')->assertJsonPath('existing', 1)
            ->assertJsonPath('new.0.dni', '08131621')->assertJsonPath('new.0.last_name', 'Negreiros Pizan')->assertJsonPath('new.0.first_name', 'Rocio Janett');
        $this->assertSame(0, User::where('document_number', '41692865')->count()); // revisar no crea

        $this->postJson('/employees/import', ['file' => $this->csv($good)])->assertStatus(422)->assertJsonValidationErrors('branch_id');
        $this->postJson('/employees/import', ['file' => $this->csv($good), 'branch_id' => $branch->id])->assertOk()->assertJsonPath('created', 2);

        $rocio = User::where('document_number', '08131621')->sole();
        $this->assertSame(['employee', 'active', 'Asistente', '1500.00'], [$rocio->role, $rocio->status, $rocio->position, (string) $rocio->base_salary]);
        $this->assertSame(['BCP', 'savings', '191-1', 'pending'], [$rocio->profile->bank_name, $rocio->profile->bank_account_type, $rocio->profile->bank_account_number, $rocio->profile->payment_info_status]);
        $this->assertTrue($rocio->branches()->wherePivot('is_primary', true)->exists());
        $this->assertSame('jaime@correo.test', User::where('document_number', '41692865')->value('email'));

        // Volver a importar no duplica a nadie
        $this->postJson('/employees/import', ['file' => $this->csv($good), 'branch_id' => $branch->id])->assertOk()->assertJsonPath('created', 0);
        $this->assertSame(1, User::where('document_number', '08131621')->count());
        // Un colaborador común no importa
        $this->assertContains($this->actingAs($old)->postJson('/employees/import/preview', ['file' => $this->csv($good)])->status(), [302, 403]); // sin acceso al panel
    }

    /** Planilla real del cliente: empresa, RUC y mes arriba; fecha como número de Excel; CCI y cargos */
    public function test_payroll_file_with_title_rows_birth_date_cci_and_positions(): void
    {
        $this->seedRoles();
        $acme = $this->makeTenant('acme');
        $otra = $this->makeTenant('otra');
        $hr = $this->makeUser($acme, 'hr_manager');
        $csv = fn (string $salary) => "ACME SAC,,,,,,,,,,\nRUC 20000000001,,,,,,,,,,\n,,,,,,,,,,\n1,2,,3,4,6,13,15,15,15,15\n"
            . "COD,APELLIDOS,NOMBRES,DNI,FECHA NACIMIENTO,CARGO,RMV,BANCO,TIPO DE CUENTA,N° DE CUENTA,N° DE CUENTA INTERBANCARIA\n,,,,,,1130,,,,\n"
            . "1,PRUEBA UNO,ROSA,41111111,30000,GERENTE,{$salary},BCP,AHORROS,310-1-0-90,002-19100123456780125\n"
            . "2,PRUEBA DOS,LUIS,42222222,07/02/1990,MOZO,1230,BBVA ,AHORROS,0011-1,\n3,PRUEBA TRES,EVA,43333333,,mozo,1230,,,,\n";
        $branch = $this->makeBranch($acme);
        $branch2 = $this->makeBranch($otra);

        $this->actingAs($hr)->postJson('/employees/import', ['file' => $this->csv($csv('4000')), 'branch_id' => $branch->id])->assertOk()->assertJsonPath('created', 3);
        $rosa = User::where('document_number', '41111111')->sole();
        $this->assertSame(['1982-02-18', '4000.00', 'GERENTE', '00219100123456780125'], [$rosa->birth_date->toDateString(), (string) $rosa->base_salary, $rosa->position, $rosa->profile->interbank_code]);
        $this->assertTrue($rosa->must_change_password && \Illuminate\Support\Facades\Hash::check('41111111', $rosa->password));
        $this->assertSame('1990-02-07', User::where('document_number', '42222222')->sole()->birth_date->toDateString());
        $this->assertSame(['GERENTE', 'MOZO'], \App\Modules\Core\Models\Position::withoutGlobalScopes()->where('tenant_id', $acme->id)->orderBy('name')->pluck('name')->all());
        $this->assertSame(0, User::where('tenant_id', $acme->id)->whereNotNull('document_number')->whereIn('document_number', ['41111111', '42222222', '43333333'])->whereNull('position_id')->count());

        // La misma persona en otra empresa del grupo: registro aparte, con su sueldo
        app(\App\Modules\Core\Services\TenantContext::class)->clear();
        $this->actingAs($this->makeUser($otra, 'hr_manager'))->postJson('/employees/import', ['file' => $this->csv($csv('4500')), 'branch_id' => $branch2->id])->assertOk()->assertJsonPath('created', 3);
        $both = User::withoutGlobalScopes()->where('document_number', '41111111')->orderBy('id')->get();
        $this->assertSame(['4000.00', '4500.00'], $both->map(fn ($u) => (string) $u->base_salary)->all());
        $this->assertSame(str_replace('@', '-2@', $both[0]->email), $both[1]->email);

        // Fecha imposible o CCI incompleto: se avisa con su fila y no se crea nadie
        $this->postJson('/employees/import/preview', ['file' => $this->csv("TITULO,,,\nDNI,COLABORADOR,NACIMIENTO,CCI\n44444444,RUIZ PEREZ ANA,31/02/1990,\n45555555,SOTO DIAZ LUIS,,123\n")])
            ->assertStatus(422)->assertJsonPath('errors.file.0', fn ($m) => str_contains($m, 'Fila 3: la fecha') && str_contains($m, 'Fila 4: el CCI'));
    }

    public function test_city_column_places_each_employee_in_that_city_branch_like_sisgere(): void
    {
        $this->seedRoles();
        $acme = $this->makeTenant('acme');
        $hr = $this->makeUser($acme, 'hr_manager');
        $lima = $this->makeBranch($acme, ['name' => 'Sede Lima', 'city' => 'Lima']);
        $chiclayo = $this->makeBranch($acme, ['name' => 'Agencia Chiclayo', 'city' => 'Chiclayo']);
        // La sede de otra empresa con la misma ciudad nunca se usa
        $this->makeBranch($this->makeTenant('otra'), ['name' => 'Otra Trujillo', 'city' => 'Trujillo']);

        $csv = "Colaborador,DNI,Ciudad\nRUIZ PEREZ ANA,41111111,CHICLAYO\nSOTO DIAZ LUIS,42222222,\nVEGA LUNA EVA,43333333,Trujillo\n";
        $this->actingAs($hr)->postJson('/employees/import', ['file' => $this->csv($csv), 'branch_id' => $lima->id])->assertOk()->assertJsonPath('created', 3);

        $primary = fn ($dni) => User::where('document_number', $dni)->sole()->primaryBranch()->value('branches.id');
        $this->assertSame([$chiclayo->id, $lima->id, $lima->id], [$primary('41111111'), $primary('42222222'), $primary('43333333')]);
    }
}
