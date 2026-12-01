<?php

namespace Tests\Unit;

use App\Support\DecimalInput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DecimalInputTest extends TestCase
{
    #[DataProvider('valid')]
    public function test_parses_numbers_written_in_spanish_format(string $input, string $expected): void
    {
        $this->assertSame($expected, DecimalInput::parse($input));
    }

    public static function valid(): array
    {
        return [
            'punto de miles' => ['4.866', '4866'],
            'miles y decimales' => ['4.866,5', '4866.5'],
            'varios miles' => ['1.234.567', '1234567'],
            'decimal con punto' => ['4885.5', '4885.5'],
            'decimal con coma' => ['12,75', '12.75'],
            'entero' => ['4820', '4820'],
            'con espacios' => [' 4 820 ', '4820'],
        ];
    }

    #[DataProvider('invalid')]
    public function test_rejects_text_that_is_not_a_number(mixed $input): void
    {
        $this->assertNull(DecimalInput::parse($input));
    }

    public static function invalid(): array
    {
        return [['abc'], [''], ['4.8.6'], ['-5'], ['1e5'], [null], [[]]];
    }
}
