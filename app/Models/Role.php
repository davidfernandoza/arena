<?php

namespace App\Models;

use App\Enums\RoleType;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Exceptions\RoleAlreadyExists;
use Spatie\Permission\Guard;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Rol de Spatie con ayudas propias de Arena. Cada rol tiene un tipo (RoleType): de
 * compañía o de plataforma.
 * Bloque K: id_company vacío = rol global (plataforma o plantilla que comparten todas
 * las empresas); con valor = rol propio de esa empresa (solo ella lo ve y lo asigna).
 *
 * @property int|null $id_company
 * @property RoleType $type
 */
class Role extends SpatieRole
{
    use Searchable;

    /**
     * Permiso que convierte a un rol en "de plataforma" (ve todas las empresas).
     */
    public const PLATFORM_PERMISSION = 'companies.view-all';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => RoleType::class, 'id_company' => 'integer'];
    }

    /**
     * Qué hace (simple):
     * - Crea un rol revisando que el nombre no exista en el mismo lugar (bloque K).
     *   Spatie revisa el nombre en todo el sistema; aquí dos empresas pueden tener un
     *   rol con el mismo nombre (por ejemplo "soporte").
     *
     * Paso a paso:
     * - Completa guard_name y deja id_company en null si no viene (rol global).
     * - Si ya hay un rol con ese nombre, guard y empresa (o global), lanza
     *   RoleAlreadyExists, igual que Spatie.
     * - Crea el rol.
     *
     * Parámetros:
     * - $attributes: name, guard_name, type, id_company...
     *
     * Retorna:
     * - static: el rol creado.
     *
     * Quién llama a este método y para qué:
     * - RoleController::store(), seeders y Role::firstOrCreate() / findOrCreate().
     *
     * A quién llama este método y para qué:
     * - Guard::getDefaultName(): guard por defecto. query()->create(): guarda.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function create(array $attributes = [])
    {
        $attributes['guard_name'] ??= Guard::getDefaultName(static::class);
        $attributes['id_company'] ??= null;

        $exists = static::query()
            ->where('name', $attributes['name'])
            ->where('guard_name', $attributes['guard_name'])
            ->where('id_company', $attributes['id_company'])
            ->exists();

        if ($exists) {
            throw RoleAlreadyExists::create((string) $attributes['name'], (string) $attributes['guard_name']);
        }

        return static::query()->create($attributes);
    }

    /**
     * Empresa dueña del rol (null = rol global).
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'id_company');
    }

    /**
     * Qué hace (simple):
     * - Filtra los roles que existen para una empresa: los globales y los propios de
     *   esa empresa (bloque K). Los de otras empresas quedan fuera.
     *
     * Paso a paso:
     * - id_company vacío o igual a $companyId.
     *
     * Parámetros:
     * - $query: consulta de roles en construcción.
     * - $companyId: empresa.
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - RoleController, UserRequest, InvitationRequest y SelectOptions::roles(): solo
     *   mostrar o aceptar roles que la empresa puede usar.
     *
     * A quién llama este método y para qué:
     * - Builder::where().
     *
     * @param  Builder<self>  $query
     */
    public function scopeAvailableTo(Builder $query, int $companyId): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('id_company')->orWhere('id_company', $companyId));
    }

    /**
     * Dice si el rol es global (plataforma o plantilla compartida por todas las empresas).
     */
    public function isGlobal(): bool
    {
        return $this->id_company === null;
    }

    /**
     * Qué hace (simple):
     * - Filtra los roles "de plataforma" (type = platform): los que administran la
     *   plataforma completa, como el super-administrador.
     *
     * Paso a paso:
     * - Agrega a la consulta la condición type = platform.
     *
     * Parámetros:
     * - $query: consulta de roles en construcción.
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - UserRequest y SelectOptions::roles(): impedir que un admin de empresa asigne
     *   o vea un rol de plataforma.
     *
     * A quién llama este método y para qué:
     * - Builder::where(): filtra por el tipo.
     *
     * @param  Builder<self>  $query
     */
    public function scopePlatform(Builder $query): void
    {
        $query->where('type', RoleType::Platform->value);
    }

    /**
     * Qué hace (simple):
     * - Filtra los roles "de compañía" (type = company): los que se asignan dentro de
     *   una empresa (administrador, product manager, cliente...).
     *
     * Paso a paso:
     * - Agrega a la consulta la condición type = company.
     *
     * Parámetros:
     * - $query: consulta de roles en construcción.
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - RoleController::index(): filtro "tipo" de la pantalla Roles.
     *
     * A quién llama este método y para qué:
     * - Builder::where(): filtra por el tipo.
     *
     * @param  Builder<self>  $query
     */
    public function scopeCompany(Builder $query): void
    {
        $query->where('type', RoleType::Company->value);
    }

    /**
     * Qué hace (simple):
     * - Devuelve los nombres de todos los roles del sistema: super-administrador,
     *   administrador y las plantillas de compañía (product manager, cliente).
     *
     * Paso a paso:
     * - Lee los dos roles fijos de config/arena.php.
     * - Agrega los nombres de config('arena.company_role_templates').
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - list<string>: nombres de los roles que no se borran ni se renombran.
     *
     * Quién llama a este método y para qué:
     * - isSystem(): saber si un rol está protegido.
     *
     * A quién llama este método y para qué:
     * - Config::string() / Config::array(): leen los nombres configurados.
     *
     * @return list<string>
     */
    public static function systemNames(): array
    {
        return [
            Config::string('arena.super_admin_role'),
            Config::string('arena.company_admin_role'),
            ...array_map('strval', array_keys(Config::array('arena.company_role_templates'))),
        ];
    }

    /**
     * Qué hace (simple):
     * - Dice si este rol es de sistema: super-administrador, administrador, product
     *   manager o cliente. El sistema los busca por nombre, por eso no se borran, no se
     *   renombran y no cambian de tipo.
     *
     * Paso a paso:
     * - Compara el nombre del rol con la lista de systemNames().
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - bool: true si es un rol de sistema.
     *
     * Quién llama a este método y para qué:
     * - RolePolicy::delete() y RoleRequest: proteger los roles de sistema.
     * - RoleResource: mostrar la etiqueta "Sistema" y bloquear nombre/tipo en el formulario.
     *
     * A quién llama este método y para qué:
     * - systemNames(): lista de nombres protegidos.
     */
    public function isSystem(): bool
    {
        return in_array($this->name, self::systemNames(), true);
    }
}
