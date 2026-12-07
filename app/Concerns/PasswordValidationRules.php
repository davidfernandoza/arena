<?php

namespace App\Concerns;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Qué hace (simple):
     * - Reglas de una contraseña nueva. Si se pasa el número de documento, además impide
     *   que la contraseña sea igual a él. Toca seguridad (contraseñas).
     *
     * Paso a paso:
     * - Pide contraseña segura (Password::default()) y confirmada.
     * - Si llega $documentNumber, agrega notDocumentNumberRule().
     *
     * Parámetros:
     * - $documentNumber: opcional. null = no compara con el documento (la administración
     *   sí puede poner el documento como contraseña inicial; eso obliga a cambiarla).
     *
     * Retorna:
     * - array: reglas para el campo "password".
     *
     * Quién llama a este método y para qué:
     * - CreateNewUser, InvitationAcceptController, PasswordUpdateRequest y PasswordResetCodeController
     *   (con documento: la persona elige su propia contraseña).
     * - UserRequest (sin documento: contraseña inicial que pone la administración).
     *
     * A quién llama este método y para qué:
     * - notDocumentNumberRule(): bloquear contraseña = documento.
     *
     * @return array<int, Closure|Password|ValidationRule|array<mixed>|string>
     */
    protected function passwordRules(mixed $documentNumber = null): array
    {
        $rules = ['required', 'string', Password::default(), 'confirmed'];

        if ($documentNumber !== null) {
            $rules[] = $this->notDocumentNumberRule($documentNumber);
        }

        return $rules;
    }

    /**
     * Get the validation rules used to validate the current password.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function currentPasswordRules(): array
    {
        return ['required', 'string', 'current_password'];
    }

    /**
     * Qué hace (simple):
     * - Regla que falla si la contraseña es igual al número de documento.
     *
     * Paso a paso:
     * - Si el documento está vacío o no es texto, no valida nada.
     * - Si la contraseña es igual al documento, falla con un mensaje en español.
     *
     * Parámetros:
     * - $documentNumber: número de documento de la persona.
     *
     * Retorna:
     * - Closure: regla para el validador.
     *
     * Quién llama a este método y para qué:
     * - passwordRules().
     *
     * A quién llama este método y para qué:
     * - __('users.password_same_as_document'): mensaje del error.
     */
    private function notDocumentNumberRule(mixed $documentNumber): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($documentNumber): void {
            if (is_string($documentNumber) && $documentNumber !== '' && $value === $documentNumber) {
                $fail(__('users.password_same_as_document'));
            }
        };
    }
}
