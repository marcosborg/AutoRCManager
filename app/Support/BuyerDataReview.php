<?php

namespace App\Support;

class BuyerDataReview
{
    public const FIELDS = [
        'name' => 'Nome', 'vat' => 'NIF', 'address' => 'Morada',
        'zip' => 'Código postal', 'location' => 'Localidade', 'country_id' => 'País',
    ];

    public static function incomplete(\Illuminate\Database\Eloquent\Builder $query, ?string $field = null): void
    {
        if ($field !== null && !array_key_exists($field, self::FIELDS)) {
            throw new \InvalidArgumentException('Campo de conferência inválido.');
        }
        $fields = $field === null ? array_keys(self::FIELDS) : [$field];
        $query->where(function ($missing) use ($fields) {
            foreach ($fields as $field) {
                $missing->orWhereNull($field);
                if ($field !== 'country_id') {
                    $missing->orWhereRaw('TRIM(`'.$field.'`) = ?', ['']);
                }
            }
        });
    }

    /** Informational only; this is not a legal or fiscal validation. */
    public static function missing(array $data): array
    {
        return array_values(array_filter(self::FIELDS, function ($label, $key) use ($data) {
            return trim((string) ($data[$key] ?? '')) === '';
        }, ARRAY_FILTER_USE_BOTH));
    }
}
