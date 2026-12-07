<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\File;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Entrega la foto de perfil de un usuario, el logo de una empresa y el avatar de un
 * proyecto o team desde el disco privado (nunca hay URL pública). Solo los ve gente de
 * la misma empresa o de plataforma.
 */
class ProfileImageController extends Controller
{
    /**
     * Qué hace (simple):
     * - Muestra la foto de perfil de un usuario.
     *
     * Paso a paso:
     * - Revisa que quien pide sea de la misma empresa o de plataforma (si no, 404).
     * - Entrega la imagen con caché larga (la dirección cambia si cambia la foto).
     *
     * Parámetros:
     * - $user: dueño de la foto.
     * - $actor: usuario con sesión.
     *
     * Retorna:
     * - StreamedResponse: la imagen.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /users/{user}/avatar (etiquetas <img> del menú, listas, comentarios).
     *
     * A quién llama este método y para qué:
     * - canSee(), stream().
     */
    public function avatar(User $user, #[CurrentUser] User $actor): StreamedResponse
    {
        abort_unless($this->canSee($actor, $user->id_company), 404);

        return $this->stream($user->id_avatar_file);
    }

    /**
     * Qué hace (simple):
     * - Muestra el logo de una empresa.
     *
     * Paso a paso:
     * - Revisa que quien pide sea de esa empresa o de plataforma (si no, 404).
     * - Entrega la imagen con caché larga.
     *
     * Parámetros:
     * - $company: empresa dueña del logo.
     * - $actor: usuario con sesión.
     *
     * Retorna:
     * - StreamedResponse: la imagen.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /companies/{company}/logo (menú lateral, Empresas, asistente).
     *
     * A quién llama este método y para qué:
     * - canSee(), stream().
     */
    public function logo(Company $company, #[CurrentUser] User $actor): StreamedResponse
    {
        abort_unless($this->canSee($actor, $company->id), 404);

        return $this->stream($company->id_logo_file);
    }

    /**
     * Qué hace (simple):
     * - Entrega el avatar de un proyecto. Solo gente de su empresa o de plataforma.
     *
     * Paso a paso:
     * - El proyecto llega por la ruta (CompanyScope ya oculta los de otras empresas).
     * - Revisa canSee() y entrega el archivo con stream().
     *
     * Parámetros:
     * - $project: proyecto de la ruta. $actor: usuario logueado.
     *
     * Retorna:
     * - StreamedResponse: la imagen (o 404 si no tiene o no la puede ver).
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /projects/{project}/avatar (Project::avatarUrl()).
     *
     * A quién llama este método y para qué:
     * - canSee(), stream().
     */
    public function projectAvatar(Project $project, #[CurrentUser] User $actor): StreamedResponse
    {
        abort_unless($this->canSee($actor, $project->id_company), 404);

        return $this->stream($project->id_avatar_file);
    }

    /**
     * Qué hace (simple):
     * - Entrega el avatar de un team. Solo gente de su empresa o de plataforma.
     *
     * Paso a paso:
     * - El team llega por la ruta (CompanyScope ya oculta los de otras empresas).
     * - Revisa canSee() y entrega el archivo con stream().
     *
     * Parámetros:
     * - $team: team de la ruta. $actor: usuario logueado.
     *
     * Retorna:
     * - StreamedResponse: la imagen (o 404 si no tiene o no la puede ver).
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /teams/{team}/avatar (Team::avatarUrl()).
     *
     * A quién llama este método y para qué:
     * - canSee(), stream().
     */
    public function teamAvatar(Team $team, #[CurrentUser] User $actor): StreamedResponse
    {
        abort_unless($this->canSee($actor, $team->id_company), 404);

        return $this->stream($team->id_avatar_file);
    }

    /**
     * Qué hace (simple):
     * - Dice si alguien puede ver imágenes de una empresa: si es de esa empresa o de plataforma.
     *
     * Paso a paso:
     * - Compara empresas o revisa el permiso companies.view-all.
     *
     * Parámetros:
     * - $actor: usuario con sesión.
     * - $companyId: empresa dueña de la imagen.
     *
     * Retorna:
     * - bool.
     *
     * Quién llama a este método y para qué:
     * - avatar() y logo().
     *
     * A quién llama este método y para qué:
     * - User::can().
     */
    private function canSee(User $actor, int $companyId): bool
    {
        return $actor->id_company === $companyId || $actor->can('companies.view-all');
    }

    /**
     * Qué hace (simple):
     * - Envía el archivo de imagen desde el disco privado.
     *
     * Paso a paso:
     * - Busca el registro de files (404 si no hay imagen o no existe en el disco).
     * - Responde en línea, sin "adivinar" el tipo, con caché privada de un año.
     *
     * Parámetros:
     * - $fileId: id del archivo o null.
     *
     * Retorna:
     * - StreamedResponse.
     *
     * Quién llama a este método y para qué:
     * - avatar() y logo().
     *
     * A quién llama este método y para qué:
     * - Storage::disk()->response().
     */
    private function stream(?int $fileId): StreamedResponse
    {
        $file = $fileId !== null ? File::query()->find($fileId) : null;
        $disk = Storage::disk(Config::string('arena.files.disk'));
        abort_unless($file !== null && $disk->exists($file->server_name), 404);

        return $disk->response($file->server_name, $file->name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ], 'inline');
    }
}
