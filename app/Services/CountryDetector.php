<?php

namespace App\Services;

class CountryDetector
{
    /**
     * Country bounding boxes: [minLat, maxLat, minLng, maxLng].
     *
     * @var array<string, array{float, float, float, float}>
     */
    private const BOUNDS = [
        // North America
        'US' => [24.5, 49.5, -125.0, -66.5],
        'CA' => [41.7, 83.1, -141.0, -52.6],
        'MX' => [14.5, 32.7, -118.4, -86.7],

        // Europe
        'GB' => [49.9, 60.9, -8.6, 1.8],
        'IE' => [51.4, 55.4, -10.5, -5.5],
        'FR' => [41.3, 51.1, -5.1, 9.6],
        'DE' => [47.3, 55.1, 5.9, 15.0],
        'ES' => [36.0, 43.8, -9.3, 3.3],
        'PT' => [36.9, 42.2, -9.5, -6.2],
        'IT' => [36.6, 47.1, 6.6, 18.5],
        'NL' => [50.8, 53.5, 3.4, 7.1],
        'BE' => [49.5, 51.5, 2.5, 6.4],
        'CH' => [45.8, 47.8, 5.9, 10.5],
        'AT' => [46.4, 49.0, 9.5, 17.2],
        'SE' => [55.3, 69.1, 11.1, 24.2],
        'NO' => [57.9, 71.2, 4.6, 31.1],
        'DK' => [54.6, 57.8, 8.1, 15.2],
        'FI' => [59.8, 70.1, 20.6, 31.6],
        'PL' => [49.0, 54.8, 14.1, 24.2],
        'CZ' => [48.6, 51.1, 12.1, 18.9],

        // Asia-Pacific
        'JP' => [24.0, 45.5, 122.9, 153.9],
        'KR' => [33.1, 38.6, 124.6, 131.9],
        'IN' => [6.7, 35.5, 68.1, 97.4],
        'AU' => [-43.6, -10.7, 113.2, 153.6],
        'NZ' => [-47.3, -34.4, 166.4, 178.6],
        'SG' => [1.2, 1.5, 103.6, 104.0],

        // South America
        'BR' => [-33.8, 5.3, -73.9, -34.8],
        'AR' => [-55.1, -21.8, -73.6, -53.6],
        'CO' => [-4.2, 13.4, -79.0, -66.9],
        'CL' => [-55.9, -17.5, -75.6, -66.9],

        // Middle East & Africa
        'AE' => [22.6, 26.1, 51.6, 56.4],
        'IL' => [29.5, 33.3, 34.3, 35.9],
        'ZA' => [-34.8, -22.1, 16.5, 32.9],
        'NG' => [4.3, 13.9, 2.7, 14.7],
        'KE' => [-4.7, 5.0, 33.9, 41.9],
    ];

    /**
     * @var array<string, string>
     */
    private const COUNTRY_NAMES = [
        'US' => 'United States',
        'CA' => 'Canada',
        'MX' => 'Mexico',
        'GB' => 'United Kingdom',
        'IE' => 'Ireland',
        'FR' => 'France',
        'DE' => 'Germany',
        'ES' => 'Spain',
        'PT' => 'Portugal',
        'IT' => 'Italy',
        'NL' => 'Netherlands',
        'BE' => 'Belgium',
        'CH' => 'Switzerland',
        'AT' => 'Austria',
        'SE' => 'Sweden',
        'NO' => 'Norway',
        'DK' => 'Denmark',
        'FI' => 'Finland',
        'PL' => 'Poland',
        'CZ' => 'Czech Republic',
        'JP' => 'Japan',
        'KR' => 'South Korea',
        'IN' => 'India',
        'AU' => 'Australia',
        'NZ' => 'New Zealand',
        'SG' => 'Singapore',
        'BR' => 'Brazil',
        'AR' => 'Argentina',
        'CO' => 'Colombia',
        'CL' => 'Chile',
        'AE' => 'United Arab Emirates',
        'IL' => 'Israel',
        'ZA' => 'South Africa',
        'NG' => 'Nigeria',
        'KE' => 'Kenya',
    ];

    /**
     * Detect country from latitude/longitude using bounding boxes.
     */
    public static function detect(?float $latitude, ?float $longitude): ?string
    {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        foreach (self::BOUNDS as $code => [$minLat, $maxLat, $minLng, $maxLng]) {
            if ($latitude >= $minLat && $latitude <= $maxLat
                && $longitude >= $minLng && $longitude <= $maxLng) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Get the full country code => name mapping.
     *
     * @return array<string, string>
     */
    public static function countries(): array
    {
        return self::COUNTRY_NAMES;
    }

    /**
     * Get the display name for a country code.
     */
    public static function name(string $code): string
    {
        return self::COUNTRY_NAMES[$code] ?? $code;
    }
}
