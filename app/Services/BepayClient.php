<?php

namespace App\Services;

use Dotenv\Dotenv;
use Dotenv\Exception\InvalidFileException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BepayClient
{
    public const API = 'https://app.bepay.com.co';

    public const MONEDA = 'COP';

    public function configurado(int $cuenta): bool
    {
        return $this->credenciales($cuenta) !== null;
    }

    /** @return array{ide?: string, url?: string|null, total?: mixed, rechazado?: bool} */
    public function crear(int $cuenta, array $datos): array
    {
        try {
            $respuesta = $this->solicitar($cuenta, 'POST', '/api/v1/checkout/transactions', [
                'type' => 'link',
                'account_id' => $cuenta,
                'currency_code' => self::MONEDA,
                ...$datos,
            ]);
        } catch (ConnectionException) {
            return [];
        }

        if ($respuesta === null || in_array($respuesta->status(), [400, 401, 403, 422], true)
            || ($respuesta->successful() && $respuesta->json('success') === false)) {
            return ['rechazado' => true];
        }

        $datos = $this->datos($respuesta);
        $ide = $this->identificador($datos ?? []);
        if ($ide === null) {
            return [];
        }

        return ['ide' => $ide, 'url' => $this->urlCheckout($datos['link'] ?? null), 'total' => $datos['total'] ?? null];
    }

    public function consultar(int $cuenta, string $ide): ?array
    {
        try {
            return $this->datos($this->solicitar($cuenta, 'GET', '/api/v1/checkout/transactionStatus', [
                'Token' => $ide,
                'account_id' => $cuenta,
            ]));
        } catch (ConnectionException) {
            return null;
        }
    }

    /** @return array{ide: string, url: string|null, total: mixed}|null */
    public function recuperar(int $cuenta, string $referencia): ?array
    {
        try {
            $resultados = $this->datos($this->solicitar($cuenta, 'GET',
                '/api/v1/transactions/getTransactionsBy/'.$cuenta.'/extra_2/'.rawurlencode($referencia)));
        } catch (ConnectionException) {
            return null;
        }

        $registros = $resultados['data'] ?? $resultados;
        if (! is_array($registros) || ! array_is_list($registros) || count($registros) !== 1 || ! is_array($registros[0])) {
            return null;
        }

        $registro = $registros[0];
        $referenciaRemota = $registro['transaction_extra2'] ?? $registro['extra2'] ?? $referencia;
        $ide = $this->identificador($registro);
        if ($referenciaRemota !== $referencia || $ide === null) {
            return null;
        }

        return [
            'ide' => $ide, 'url' => $this->urlCheckout($registro['link'] ?? null),
            'total' => $registro['transaction_total'] ?? $registro['total'] ?? null,
        ];
    }

    public function identificador(array $datos): ?string
    {
        $valores = array_intersect_key($datos, array_fill_keys(['ide', 'transaction_ide', 'transacton_ide'], true));
        $ide = reset($valores);

        return is_string($ide) && preg_match('/^[!-~]{1,255}$/D', $ide)
            && count(array_filter($valores, fn (mixed $valor): bool => $valor !== $ide)) === 0 ? $ide : null;
    }

    /** @return array{email: string, password: string}|null */
    private function credenciales(int $cuenta): ?array
    {
        $tenantId = (string) tenant('id');
        if (! preg_match('/^[A-Za-z0-9_-]+$/D', $tenantId) || $cuenta < 1) {
            return null;
        }

        $directorio = rtrim(config('bepay.directorio_credenciales'), '/');
        $porIglesia = $directorio.'/'.$tenantId.'.env';
        $archivo = is_file($porIglesia) ? $porIglesia : $directorio.'/.env';
        if (! is_readable($archivo)) {
            return null;
        }

        $contenido = file_get_contents($archivo);
        if ($contenido === false) {
            return null;
        }
        try {
            $datos = Dotenv::parse($contenido);
        } catch (InvalidFileException) {
            return null;
        }

        $propietario = $datos['BEPAY_TENANT_ID'] ?? ($archivo === $porIglesia ? $tenantId : null);
        $email = $datos['BEPAY_AUTH_EMAIL'] ?? '';
        $clave = $datos['BEPAY_AUTH_PASSWORD'] ?? '';
        if ($propietario !== $tenantId || (string) $cuenta !== ($datos['BEPAY_ACCOUNT_ID'] ?? null)
            || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $clave === '') {
            return null;
        }

        return ['email' => $email, 'password' => $clave];
    }

    private function solicitar(int $cuenta, string $metodo, string $ruta, array $datos = []): ?Response
    {
        $credenciales = $this->credenciales($cuenta);
        if ($credenciales === null) {
            return null;
        }

        $clave = 'bepay:token:'.hash_hmac('sha256', json_encode([tenant('id'), $cuenta, $credenciales]), config('app.key'));
        $token = $this->token($clave, $credenciales);
        if ($token === null) {
            return null;
        }

        $opciones = [$metodo === 'GET' ? 'query' : 'json' => $datos];
        $respuesta = $this->peticion()->withToken($token)->send($metodo, $ruta, $opciones);
        if ($respuesta->unauthorized()) {
            Cache::forget($clave);
            if ($token = $this->token($clave, $credenciales)) {
                return $this->peticion()->withToken($token)->send($metodo, $ruta, $opciones);
            }
        }

        return $respuesta;
    }

    private function token(string $clave, array $credenciales): ?string
    {
        if (is_string($cifrado = Cache::get($clave))) {
            try {
                return Crypt::decryptString($cifrado);
            } catch (DecryptException) {
                Cache::forget($clave);
            }
        }

        try {
            $respuesta = $this->peticion()->post('/api/v1/get-access-token', $credenciales);
        } catch (ConnectionException) {
            return null;
        }

        $token = $respuesta->json('data');
        if (! $respuesta->successful() || $respuesta->json('success') !== true
            || ! is_string($token) || ! preg_match('/^[!-~]{1,2048}$/D', $token)) {
            return null;
        }

        Cache::put($clave, Crypt::encryptString($token), now()->addMinutes(10));

        return $token;
    }

    private function peticion(): PendingRequest
    {
        return Http::baseUrl(self::API)->acceptJson()->asJson()->withoutRedirecting()->connectTimeout(4)->timeout(12);
    }

    private function datos(?Response $respuesta): ?array
    {
        if (! $respuesta?->successful() || $respuesta->json('success') !== true) {
            return null;
        }

        $datos = $respuesta->json('data');

        return is_array($datos) ? $datos : null;
    }

    private function urlCheckout(mixed $url): ?string
    {
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $partes = parse_url($url);
        $host = strtolower($partes['host'] ?? '');
        if (($partes['scheme'] ?? '') !== 'https' || isset($partes['user']) || isset($partes['pass'])
            || ($partes['port'] ?? 443) !== 443) {
            return null;
        }

        return in_array($host, ['bepay.com.co', 'bepay.net.co', ...config('bepay.hosts_checkout')], true)
            || Str::endsWith($host, ['.bepay.com.co', '.bepay.net.co']) ? $url : null;
    }
}
