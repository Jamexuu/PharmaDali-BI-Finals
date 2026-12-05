<?php

namespace App\Traits;

trait HasEnumValues
{
    /**
     * Return all backed string/int values defined by the enum.
     *
     * @return list<string|int>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
