<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

/**
 * Códigos numéricos de un solo uso que llegan por correo (en vez de enlaces con token).
 * Toca seguridad. Cada código tiene un "propósito" para que el de verificar correo no
 * sirva para restablecer la contraseña y viceversa:
 * - self::VERIFY_EMAIL: verificar el correo.
 * - self::RESET_PASSWORD: restablecer la contraseña.
 *
 * Reglas (config arena.one_time_codes):
 * - Nunca se guarda en claro: en caché queda su HMAC (con APP_KEY).
 * - Vence a los expire_minutes; fallar no alarga el vencimiento.
 * - Máximo max_attempts intentos fallidos; después hay que pedir otro.
 * - Pedir uno nuevo invalida el anterior. Si el correo del usuario cambió, deja de servir.
 */
class OneTimeCode
{
    public const VERIFY_EMAIL = 'verify-email';

    public const RESET_PASSWORD = 'reset-password';

    /**
     * Qué hace (simple):
     * - Crea un código nuevo para el usuario y lo devuelve en claro para el correo.
     *
     * Paso a paso:
     * - Genera un número aleatorio seguro del largo configurado (con ceros a la izquierda).
     * - Guarda en caché su HMAC, el correo, 0 intentos y el vencimiento.
     *
     * Parámetros:
     * - $purpose: para qué sirve (VERIFY_EMAIL o RESET_PASSWORD).
     * - $user: dueño del código.
     *
     * Retorna:
     * - string: el código en claro (solo para el correo).
     *
     * Quién llama a este método y para qué:
     * - User::sendEmailVerificationNotification(): código para verificar el correo.
     * - PasswordResetCodeController::send(): código para restablecer la contraseña.
     *
     * A quién llama este método y para qué:
     * - random_int(): número aleatorio criptográficamente seguro.
     * - Cache::put(): guarda el HMAC con su vencimiento.
     */
    public function issue(string $purpose, User $user): string
    {
        $length = Config::integer('arena.one_time_codes.length');
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(Config::integer('arena.one_time_codes.expire_minutes'));

        Cache::put($this->key($purpose, $user), [
            'hash' => $this->hash($code),
            'email' => $user->email,
            'attempts' => 0,
            'expires_at' => $expiresAt->getTimestamp(),
        ], $expiresAt);

        return $code;
    }

    /**
     * Qué hace (simple):
     * - Dice si el código escrito es el correcto. Si lo es, lo borra (sirve una sola vez).
     *
     * Paso a paso:
     * - Si no hay código guardado (vencido o nunca pedido), falla.
     * - Si el correo cambió o ya se gastaron los intentos, lo borra y falla.
     * - Compara HMAC en tiempo constante (hash_equals).
     * - Si no coincide, suma un intento (mismo vencimiento); si coincide, lo borra.
     *
     * Parámetros:
     * - $purpose: para qué se pidió el código.
     * - $user: quien lo escribe.
     * - $code: lo que escribió en la pantalla.
     *
     * Retorna:
     * - bool: true si el código es válido.
     *
     * Quién llama a este método y para qué:
     * - VerifyEmailCodeController::store(): verificar el correo.
     * - PasswordResetCodeController::update(): restablecer la contraseña.
     *
     * A quién llama este método y para qué:
     * - Cache::get()/put()/forget(): leer, contar intentos y borrar.
     */
    public function verify(string $purpose, User $user, string $code): bool
    {
        $key = $this->key($purpose, $user);
        $stored = Cache::get($key);

        if (! is_array($stored)) {
            return false;
        }

        if ($stored['email'] !== $user->email || $stored['attempts'] >= Config::integer('arena.one_time_codes.max_attempts')) {
            Cache::forget($key);

            return false;
        }

        if (! hash_equals($stored['hash'], $this->hash($code))) {
            $stored['attempts']++;
            Cache::put($key, $stored, now()->setTimestamp($stored['expires_at']));

            return false;
        }

        Cache::forget($key);

        return true;
    }

    private function key(string $purpose, User $user): string
    {
        return "one-time-code:{$purpose}:{$user->id}";
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) Config::get('app.key'));
    }
}
