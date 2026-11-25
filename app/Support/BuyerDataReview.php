<?php

namespace App\Support;

class BuyerDataReview
{
    /** Informational only; this is not a legal or fiscal validation. */
    public static function missing(array $data): array
    {
        $fields = [
            'name' => 'Nome', 'vat' => 'NIF', 'address' => 'Morada',
            'zip' => 'Código postal', 'location' => 'Localidade', 'country_id' => 'País',
        ];
        return array_values(array_filter($fields, function ($label, $key) use ($data) {
            return trim((string) ($data[$key] ?? '')) === '';
        }, ARRAY_FILTER_USE_BOTH));
    }
}
