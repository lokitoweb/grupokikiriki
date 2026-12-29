<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cargo o puesto (Atención al cliente, Almacenero, Chofer, Estibador...).
 * Pertenece opcionalmente a un área y cada sede define cuántas plazas tiene.
 *
 * El colaborador guarda position_id y una copia del nombre en users.position,
 * que este modelo mantiene al día cuando se renombra el cargo.
 */
class Position extends Model
{
    use BelongsToTenant;

    /**
     * Cargos habituales en restaurantes y pollerías: [nombre, área sugerida, itinerante].
     * El área se vincula solo si existe en la empresa con ese nombre.
     */
    public const SUGGESTED = [
        ['Administrador(a) de local', 'Administración', false],
        ['Supervisor(a) de sede', 'Administración', false],
        ['Asistente administrativo', 'Administración', false],
        ['Jefe(a) de cocina', 'Cocina', false],
        ['Cocinero(a)', 'Cocina', false],
        ['Hornero / Pollero', 'Cocina', false],
        ['Parrillero(a)', 'Cocina', false],
        ['Ayudante de cocina', 'Cocina', false],
        ['Mozo(a)', 'Salón / Atención al cliente', false],
        ['Anfitrión(a)', 'Salón / Atención al cliente', false],
        ['Atención al cliente', 'Salón / Atención al cliente', false],
        ['Cajero(a)', 'Caja', false],
        ['Motorizado / Delivery', 'Delivery', true],
        ['Almacenero(a)', 'Almacén', false],
        ['Personal de limpieza', 'Limpieza', false],
        ['Técnico de mantenimiento', 'Mantenimiento', false],
        ['Agente de seguridad', 'Seguridad', false],
    ];

    protected $fillable = ['tenant_id', 'department_id', 'name', 'code', 'description', 'is_roaming', 'trip_control', 'is_active', 'required_documents'];

    protected $casts = ['is_roaming' => 'boolean', 'trip_control' => 'boolean', 'is_active' => 'boolean', 'required_documents' => 'array'];

    protected static function booted(): void
    {
        // Quienes ya tenían ese cargo escrito a mano quedan vinculados al crearlo en el catálogo
        static::created(function (Position $position) {
            User::withoutGlobalScopes()
                ->where('tenant_id', $position->tenant_id)->whereNull('position_id')
                ->whereRaw('lower(trim(position)) = ?', [mb_strtolower(trim($position->name))])
                ->update(['position_id' => $position->id, 'position' => $position->name]);
        });

        // La copia del nombre en cada colaborador sigue al catálogo
        static::updated(function (Position $position) {
            if ($position->wasChanged('name')) {
                User::withoutGlobalScopes()->where('position_id', $position->id)->update(['position' => $position->name]);
            }
        });
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_positions')->withPivot(['planned_headcount', 'tenant_id'])->withTimestamps();
    }
}
