<?php

namespace App\Utils;

class DecimalUtil
{
    /**
     * Suma una lista de números decimales con precisión.
     *
     * @param array $lista Lista de números (int, float o string).
     * @param int   $precision Cantidad de decimales (default: 2).
     * @return string Resultado como string decimal.
     */
    public static function sumarLista(array $lista, int $precision = 2): string
    {
        $total = '0.00';
        foreach ($lista as $valor) {
            $total = bcadd($total, (string)$valor, $precision);
        }
        return $total;
    }

    /**
     * Suma dos números decimales con precisión.
     *
     * @param string|float|int $a
     * @param string|float|int $b
     * @param int              $precision
     * @return string
     */
    public static function sumar($a, $b, int $precision = 2): string
    {
        return bcadd((string)$a, (string)$b, $precision);
    }

    /**
     * Compara dos números decimales con precisión.
     *
     * @param string|float|int $a
     * @param string|float|int $b
     * @param int              $precision
     * @return bool True si son iguales.
     */
    public static function iguales($a, $b, int $precision = 2): bool
    {
        return bccomp((string)$a, (string)$b, $precision) === 0;
    }
}