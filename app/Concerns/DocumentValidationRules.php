<?php

namespace App\Concerns;

use App\Enums\DocumentType;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Reglas del documento de identificación del usuario (tipo + número). Se usan en
 * registro, invitación, administración de usuarios y perfil.
 */
trait DocumentValidationRules
{
    /**
     * Qué hace (simple):
     * - Devuelve las reglas para document_type y document_number.
     *
     * Paso a paso:
     * - Pide el tipo y que sea uno de DocumentType.
     * - Pide el número: solo letras y números (los pasaportes llevan letras), máx. 20.
     * - Revisa que ese tipo + número no lo tenga otra persona (incluye eliminados,
     *   porque la base de datos tiene un índice único).
     *
     * Parámetros:
     * - $documentType: tipo enviado en el formulario (para la regla de único).
     * - $userId: usuario que se edita; null al crear (no se ignora a nadie).
     *
     * Retorna:
     * - array: reglas listas para el validador.
     *
     * Quién llama a este método y para qué:
     * - CreateNewUser, InvitationAcceptController, UserRequest, ProfileUpdateRequest.
     *
     * A quién llama este método y para qué:
     * - Rule::enum() y Rule::unique(): tipo válido y documento sin repetir.
     *
     * @return array<string, array<int, Unique|ValidationRule|string>>
     */
    protected function documentRules(mixed $documentType, ?int $userId = null): array
    {
        return [
            'document_type' => ['required', Rule::enum(DocumentType::class)],
            'document_number' => [
                'required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/',
                Rule::unique(User::class)
                    ->where('document_type', is_string($documentType) ? $documentType : null)
                    ->ignore($userId),
            ],
        ];
    }

    /**
     * Nombres en español de los campos del documento para los mensajes de error.
     *
     * @return array<string, string>
     */
    protected function documentAttributes(): array
    {
        return ['document_type' => 'tipo de documento', 'document_number' => 'número de documento'];
    }
}
