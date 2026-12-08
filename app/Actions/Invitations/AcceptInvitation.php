<?php

namespace App\Actions\Invitations;

use App\Actions\Files\ReplaceImage;
use App\Models\Invitation;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Acepta una invitación: crea la cuenta de la persona dentro de la empresa.
 */
class AcceptInvitation
{
    public function __construct(private readonly ReplaceImage $replaceImage) {}

    /**
     * Qué hace (simple):
     * - Crea el usuario de la invitación con su documento, la contraseña que eligió, su rol
     *   y sus teams.
     *   Toca seguridad: crea cuentas a partir de una invitación.
     *
     * Paso a paso:
     * - Vuelve a buscar la invitación (ya validada por el enlace del correo) y revisa que siga sirviendo (no vencida, no
     *   aceptada, no cancelada, empresa activa, rol de compañía).
     * - La bloquea en la transacción para que dos clics seguidos no creen dos cuentas.
     * - Si el correo ya tiene cuenta, se detiene con un error.
     * - Crea el usuario con el nombre que confirmó (puede corregirlo) y el correo de la
     *   invitación, ya verificado (el enlace llegó a ese correo; el correo no se puede cambiar).
     * - Le da el rol y los teams de la invitación (solo teams que siguen en esa empresa).
     * - Marca la invitación como aceptada.
     *
     * Parámetros:
     * - $invitationId: invitación validada por el enlace del correo (guardada en la sesión).
     * - $account: datos validados que escribe el invitado: full_name, password, document_type
     *   y document_number.
     * - $avatar: foto de perfil opcional (ya validada; ReplaceImage ignora lo que no sea archivo).
     *
     * Retorna:
     * - User: la cuenta creada.
     *
     * Quién llama a este método y para qué:
     * - InvitationAcceptController::store(): terminar el registro del invitado.
     *
     * A quién llama este método y para qué:
     * - Invitation::findUsableById(): revisa que siga vigente.
     * - User::assignRole() / syncPivot(): rol y teams.
     * - ReplaceImage::handle(): foto de perfil (opcional).
     *
     * @param  array{full_name: string, password: string, document_type: string, document_number: string}  $account
     *
     * @throws ValidationException si la invitación ya no sirve o el correo ya tiene cuenta.
     */
    public function handle(int $invitationId, array $account, mixed $avatar = null): User
    {
        return DB::transaction(function () use ($invitationId, $account, $avatar): User {
            $invitation = Invitation::findUsableById($invitationId);

            $locked = $invitation === null ? null : Invitation::query()
                ->withoutGlobalScope(CompanyScope::class)
                ->whereKey($invitation->id)
                ->whereNull('accepted_at')
                ->lockForUpdate()
                ->first();

            if ($invitation === null || $locked === null) {
                throw ValidationException::withMessages(['password' => 'Esta invitación ya no es válida.']);
            }

            if (User::withTrashed()->where('email', $invitation->email)->exists()) {
                throw ValidationException::withMessages(['password' => 'Ya existe una cuenta con este correo. Inicia sesión.']);
            }

            $user = new User([
                'id_company' => $invitation->id_company,
                'full_name' => $account['full_name'],
                'email' => $invitation->email,
                'document_type' => $account['document_type'],
                'document_number' => $account['document_number'],
                'password' => $account['password'],
            ]);
            $user->email_verified_at = now();
            $user->save();

            // Foto de perfil opcional (bloque V).
            $this->replaceImage->handle($user, 'id_avatar_file', $avatar);

            $user->assignRole($invitation->role);

            $teamIds = $invitation->teams()
                ->withoutGlobalScope(CompanyScope::class)
                ->where('teams.id_company', $invitation->id_company)
                ->pluck('teams.id')
                ->map(fn ($id): int => (int) $id)
                ->all();
            $user->syncPivot($user->teams()->withoutGlobalScope(CompanyScope::class), $teamIds);

            $locked->forceFill(['accepted_at' => now()])->save();

            return $user;
        });
    }
}
