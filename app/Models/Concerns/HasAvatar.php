<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Foto/avatar opcional guardado en la columna id_avatar_file (proyectos y teams).
 * La imagen se sirve por la ruta "{tabla}.avatar" (ej. projects.avatar, teams.avatar).
 */
trait HasAvatar
{
    /**
     * Qué hace (simple):
     * - Devuelve la dirección del avatar, o null si no tiene.
     *
     * Paso a paso:
     * - Lee id_avatar_file sin fallar si la consulta no trajo esa columna.
     * - Arma la ruta "{tabla}.avatar" con ?v=id del archivo (al cambiar la imagen cambia
     *   la dirección y el navegador no muestra la vieja guardada en caché).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - string|null: URL relativa de la imagen.
     *
     * Quién llama a este método y para qué:
     * - ProjectResource, TeamResource y HandleInertiaRequests (submenú de proyectos).
     *
     * A quién llama este método y para qué:
     * - route(): arma la dirección (parámetro = nombre del modelo en singular).
     */
    public function avatarUrl(): ?string
    {
        $fileId = $this->getAttributes()['id_avatar_file'] ?? null;

        if ($fileId === null) {
            return null;
        }

        return route($this->getTable().'.avatar', [Str::singular($this->getTable()) => $this->getKey(), 'v' => $fileId], false);
    }

    /**
     * Qué hace (simple):
     * - Datos mínimos para mostrar el proyecto/team con su miniatura: id, nombre y avatar.
     *
     * Paso a paso:
     * - Junta id, name y avatarUrl(). La consulta debe traer id_avatar_file (si no, avatar = null).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array{id:int,name:string,avatar:string|null}.
     *
     * Quién llama a este método y para qué:
     * - Resources, BuildDashboard, SelectOptions y controladores que listan proyectos o teams
     *   (el frontend los pinta con EntityName: miniatura + nombre).
     *
     * A quién llama este método y para qué:
     * - avatarUrl().
     *
     * @return array{id: int, name: string, avatar: string|null}
     */
    public function toAvatarRef(): array
    {
        return ['id' => (int) $this->getKey(), 'name' => (string) $this->getAttribute('name'), 'avatar' => $this->avatarUrl()];
    }
}
