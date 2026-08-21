<?php
/**
 * Lectora serial para balanzas Systel Nexa.
 *
 * Responde a ENQ (0x05) con trama STX + 6 dígitos + ETX.
 * El peso se interpreta con divisor 10 (ej: 000123 -> 12.3 kg).
 */

require_once __DIR__ . '/BalanzaSystelChroma.php';

class BalanzaSystelNexa extends BalanzaSystelChroma
{
    private const STX_ASCII_DIVISOR_NEXA = 10.0;

    public function __construct(string $puerto = 'COM6', bool $debug = false, int $baudrate = 0)
    {
        if ($baudrate <= 0) {
            $baudrate = 9600;
        }
        parent::__construct($puerto, $debug, $baudrate, self::STX_ASCII_DIVISOR_NEXA);
    }
}
