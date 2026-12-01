<?php

namespace App\Support;

/** Interpreta cantidades escritas a la mexicana, igual que el formulario de lecturas en el navegador. */
class DecimalInput
{
    /**
     * "4.866" son 4866 (punto de miles), "4.866,5" son 4866.5 y "4885.5" son 4885.5.
     * Devuelve null si el texto no es un número válido.
     */
    public static function parse(mixed $input): ?string
    {
        if (! is_string($input) && ! is_int($input) && ! is_float($input)) {
            return null;
        }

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
}
