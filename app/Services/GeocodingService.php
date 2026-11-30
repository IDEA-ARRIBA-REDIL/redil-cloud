<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeocodingService
{
    /**
     * Consulta direcciones o lugares usando LocationIQ Forward Geocoding API.
     *
     * @return array<int, array{lat: string, lon: string, display_name: string, addresstype: string}>
     */
    public function buscar(string $consulta, int $limite = 5): array
    {
        $consultaLimpia = trim($consulta);
        $apiKey = (string) config('services.locationiq.key');

        if ($consultaLimpia === '' || $apiKey === '') {
            return [];
        }

        $baseUrl = rtrim((string) config('services.locationiq.base_url', 'https://us1.locationiq.com/v1'), '/');

        try {
            $response = Http::timeout(5)->get("{$baseUrl}/search", [
                'key' => $apiKey,
                'q' => $consultaLimpia,
                'format' => 'json',
                'limit' => $limite,
                'accept-language' => 'es',
            ]);

            if (! $response->successful()) {
                return [];
            }

            $datos = $response->json();
            if (! is_array($datos)) {
                return [];
            }

            $resultados = [];
            foreach ($datos as $item) {
                if (! is_array($item) || empty($item['lat']) || empty($item['lon'])) {
                    continue;
                }

                $resultados[] = [
                    'lat' => (string) $item['lat'],
                    'lon' => (string) $item['lon'],
                    'display_name' => (string) ($item['display_name'] ?? ''),
                    'addresstype' => (string) ($item['addresstype'] ?? $item['type'] ?? $item['class'] ?? 'road'),
                ];
            }

            return $resultados;
        } catch (Throwable $e) {
            Log::warning('Error consultando LocationIQ: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Obtiene las coordenadas iniciales (latitud y longitud) para centrar un mapa.
     *
     * @return array{lat: string, lon: string}|null
     */
    public function obtenerCoordenadasIniciales(string $consulta): ?array
    {
        $resultados = $this->buscar($consulta, 1);

        if (empty($resultados)) {
            return null;
        }

        return [
            'lat' => $resultados[0]['lat'],
            'lon' => $resultados[0]['lon'],
        ];
    }

    /**
     * Indica si la API Key de LocationIQ se encuentra configurada.
     */
    public function estaConfigurado(): bool
    {
        return ! empty(config('services.locationiq.key'));
    }
}
