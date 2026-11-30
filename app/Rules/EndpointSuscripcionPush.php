<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EndpointSuscripcionPush implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::permitido($value)) {
            $fail('El servicio de notificaciones de este navegador no está admitido.');
        }
    }

    public static function permitido(string $endpoint): bool
    {
        if (! filter_var($endpoint, FILTER_VALIDATE_URL)) {
            return false;
        }

        $url = parse_url($endpoint);

        if ($url === false || strtolower($url['scheme'] ?? '') !== 'https'
            || ! isset($url['host']) || isset($url['user']) || isset($url['pass']) || isset($url['fragment'])
            || ($url['port'] ?? 443) !== 443) {
            return false;
        }

        $host = strtolower($url['host']);

        foreach (config('webpush.endpoint_hosts', []) as $hostPermitido) {
            if ($host === $hostPermitido || (str_starts_with($hostPermitido, '*.') && str_ends_with($host, substr($hostPermitido, 1)))) {
                return true;
            }
        }

        return false;
    }
}
