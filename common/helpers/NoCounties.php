<?php

namespace common\helpers;

/** Norwegian counties (fylker), using Statistics Norway's two-digit county numbers. */
final class NoCounties
{
    public static function all(): array
    {
        return [
            '42' => 'Agder',
            '32' => 'Akershus',
            '33' => 'Buskerud',
            '56' => 'Finnmark',
            '34' => 'Innlandet',
            '15' => 'Møre og Romsdal',
            '18' => 'Nordland',
            '03' => 'Oslo',
            '11' => 'Rogaland',
            '40' => 'Telemark',
            '55' => 'Troms',
            '50' => 'Trøndelag',
            '39' => 'Vestfold',
            '46' => 'Vestland',
            '31' => 'Østfold',
        ];
    }
}
