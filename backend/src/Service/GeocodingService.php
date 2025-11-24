<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class GeocodingService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient
    ) {
    }

    /**
     * Géocode une adresse et retourne les coordonnées (latitude, longitude)
     * Utilise l'API Nominatim d'OpenStreetMap (gratuite, sans clé API)
     */
    public function geocodeAddress(string $address, string $city, string $country): ?array
    {
        try {
            // Construire la requête de recherche
            $query = urlencode("$address, $city, $country");
            
            // Appel à l'API Nominatim
            $response = $this->httpClient->request('GET', 'https://nominatim.openstreetmap.org/search', [
                'query' => [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 1,
                    'addressdetails' => 1
                ],
                'headers' => [
                    'User-Agent' => 'ColivUp/1.0 (contact@colivup.com)' // Requis par Nominatim
                ]
            ]);

            $data = $response->toArray();

            if (empty($data)) {
                return null;
            }

            $result = $data[0];
            
            return [
                'latitude' => (float) $result['lat'],
                'longitude' => (float) $result['lon']
            ];
        } catch (\Exception $e) {
            // En cas d'erreur, on retourne null (la propriété sera créée sans coordonnées)
            error_log('Erreur de géocodage: ' . $e->getMessage());
            return null;
        }
    }
}

