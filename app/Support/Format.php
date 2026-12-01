<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Formatos del prototipo: punto de miles y coma decimal (4.820 m³, $249.700 MXN, −4,8 %). */
class Format
{
    /** Convierte un instante (UTC en BD) a la zona de presentación. */
    public static function local(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()->timezone(config('hydromap.timezone'));
    }

    /** Interpreta una fecha capturada en la zona de presentación y la devuelve en UTC. */
    public static function toUtc(string $localDateTime): ?CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($localDateTime, config('hydromap.timezone'))->utc();
        } catch (\Throwable) {
            return null;
        }
    }

    public static function volume(float|string $value, int $decimals = 0): string
    {
        return number_format((float) $value, $decimals, ',', '.').' m³';
    }

    /**
     * Interpreta un número escrito a la mexicana: "4.866" son 4866 (punto de miles),
     * "4.866,5" son 4866.5 y "4885.5" son 4885.5. Devuelve null si no es un número válido.
     */
    public static function parseNumber(?string $input): ?string
    {
        $text = str_replace([' ', "\u{00A0}"], '', trim((string) $input));

        if ($text === '') {
            return null;
        }

        if (str_contains($text, ',')) {
            $text = str_replace(',', '.', str_replace('.', '', $text));
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $text)) {
            $text = str_replace('.', '', $text);
        }

        return preg_match('/^\d+(\.\d+)?$/', $text) ? $text : null;
    }

    public static function money(float $value): string
    {
        return '$'.number_format($value, 0, ',', '.').' MXN';
    }

    /** Null significa "no disponible" (sin periodo anterior comparable), nunca 0. */
    public static function percent(?float $value, int $decimals = 0, bool $signed = false): string
    {
        if ($value === null) {
            return 'No disponible';
        }

        $text = number_format(abs($value), $decimals, ',', '.').' %';

        if ($value < 0) {
            return '−'.$text;
        }

        return $signed && $value > 0 ? '+'.$text : $text;
    }
}
