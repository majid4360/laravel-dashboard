<?php

namespace App\Support;

/**
 * Shared country list (code => name) used by the checkout address form and the
 * shipping-zones picker, so a zone's countries always line up with checkout input.
 */
class Countries
{
    public const ALL = [
        'US' => 'United States',
        'CA' => 'Canada',
        'GB' => 'United Kingdom',
        'DE' => 'Germany',
        'FR' => 'France',
        'NL' => 'Netherlands',
        'BE' => 'Belgium',
        'IT' => 'Italy',
        'ES' => 'Spain',
        'PT' => 'Portugal',
        'IR' => 'Iran',
        'AE' => 'United Arab Emirates',
        'SA' => 'Saudi Arabia',
        'QA' => 'Qatar',
        'KW' => 'Kuwait',
        'BH' => 'Bahrain',
        'OM' => 'Oman',
        'JO' => 'Jordan',
        'LB' => 'Lebanon',
        'IQ' => 'Iraq',
        'TR' => 'Turkey',
        'EG' => 'Egypt',
        'IN' => 'India',
        'PK' => 'Pakistan',
        'BD' => 'Bangladesh',
        'CN' => 'China',
        'JP' => 'Japan',
        'KR' => 'South Korea',
        'SG' => 'Singapore',
        'MY' => 'Malaysia',
        'AU' => 'Australia',
        'NZ' => 'New Zealand',
    ];

    public static function all(): array
    {
        return self::ALL;
    }
}