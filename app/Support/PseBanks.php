<?php

namespace App\Support;

class PseBanks
{
    /**
     * Return standard Colombian PSE participating financial institutions.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            '1007' => 'Bancolombia',
            '1051' => 'Banco Davivienda',
            '1001' => 'Banco de Bogotá',
            '1013' => 'BBVA Colombia',
            '1023' => 'Banco de Occidente',
            '1002' => 'Banco Popular',
            '1032' => 'Banco Caja Social',
            '1019' => 'Scotiabank Colpatria',
            '1052' => 'Banco AV Villas',
            '1507' => 'Nequi',
            '1551' => 'Daviplata',
            '1040' => 'Banco Agrario',
            '1062' => 'Banco Falabella',
            '1059' => 'Bancamía',
            '1066' => 'Banco Cooperativo Coopcentral',
            '1006' => 'Itaú',
            '1012' => 'Banco GNB Sudameris',
            '1801' => 'Movii',
        ];
    }

    /**
     * Resolve a bank name from its ACH code.
     */
    public static function nameFor(string $code): ?string
    {
        return self::all()[$code] ?? null;
    }

    /**
     * Return supported PSE person types.
     *
     * @return array<string, string>
     */
    public static function personTypes(): array
    {
        return [
            'natural' => 'Persona Natural',
            'juridica' => 'Persona Jurídica',
        ];
    }

    /**
     * Return supported Colombian document types for PSE.
     *
     * @return array<string, string>
     */
    public static function documentTypes(): array
    {
        return [
            'CC' => 'Cédula de Ciudadanía (CC)',
            'CE' => 'Cédula de Extranjería (CE)',
            'NIT' => 'NIT',
            'PP' => 'Pasaporte (PP)',
        ];
    }
}
