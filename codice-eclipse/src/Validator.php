<?php
/**
 * Validación del lado del servidor. Devuelve [datos_limpios, errores].
 * Los errores tienen la forma: campo => [clave_de_traducción, parámetros].
 */
declare(strict_types=1);

final class Validator
{
    /** Valida los 11 campos editables de una criatura. */
    public static function creature(array $in, CreatureRepository $repo, ?int $excludeId = null): array
    {
        $err = [];
        $c = [];
        $c['numero_bestiario']      = self::int($in['numero_bestiario'] ?? null, 1, 9999, $err, 'numero_bestiario');
        $c['nombre']                = self::str($in['nombre'] ?? null, 80, $err, 'nombre');
        $c['zona_castillo']         = self::choice($in['zona_castillo'] ?? null, castle_zones(), $err, 'zona_castillo');
        $c['puntos_vida']           = self::int($in['puntos_vida'] ?? null, 0, 1000000, $err, 'puntos_vida');
        $c['experiencia']           = self::int($in['experiencia'] ?? null, 0, 1000000, $err, 'experiencia');
        $c['debilidad_elemental']   = self::str($in['debilidad_elemental'] ?? null, 50, $err, 'debilidad_elemental');
        $c['resistencia_elemental'] = self::str($in['resistencia_elemental'] ?? null, 50, $err, 'resistencia_elemental');
        $c['nombre_alma']           = self::str($in['nombre_alma'] ?? null, 80, $err, 'nombre_alma');
        $c['tipo_alma']             = self::choice($in['tipo_alma'] ?? null, SOUL_TYPES, $err, 'tipo_alma');
        $c['es_jefe']               = self::choice($in['es_jefe'] ?? null, ['0', '1'], $err, 'es_jefe') === '1' ? 1 : 0;
        $c['descripcion']           = self::str($in['descripcion'] ?? null, 2000, $err, 'descripcion');

        if (!isset($err['numero_bestiario']) && $repo->numberExists($c['numero_bestiario'], $excludeId)) {
            $err['numero_bestiario'] = ['err.duplicate_number', []];
        }
        return [$c, $err];
    }

    /** Valida un botín. La rareza se deriva de numero_botin (1 = Común, 2 = Raro). */
    public static function loot(array $in, ?int $forcedNumber = null): array
    {
        $err = [];
        $l = [];
        $l['numero_botin'] = $forcedNumber ?? self::int($in['numero_botin'] ?? null, 1, 2, $err, 'numero_botin');
        $l['nombre_objeto'] = self::str($in['nombre_objeto'] ?? null, 80, $err, 'nombre_objeto');
        $l['tipo_objeto'] = self::choice($in['tipo_objeto'] ?? null, ['Arma', 'Armadura', 'Accesorio', 'Consumible'], $err, 'tipo_objeto');
        $l['probabilidad_estrellas'] = self::int($in['probabilidad_estrellas'] ?? null, 1, 5, $err, 'probabilidad_estrellas');
        $l['descripcion_efecto'] = self::str($in['descripcion_efecto'] ?? null, 200, $err, 'descripcion_efecto');
        $l['rareza'] = $l['numero_botin'] === 2 ? 'Raro' : 'Común';
        return [$l, $err];
    }

    private static function int(mixed $v, int $min, int $max, array &$err, string $field): int
    {
        $v = is_string($v) ? trim($v) : $v;
        if (!is_string($v) && !is_int($v) || !preg_match('/^\d{1,10}$/', (string) $v)) {
            $err[$field] = ['err.int_range', ['min' => $min, 'max' => $max]];
            return 0;
        }
        $n = (int) $v;
        if ($n < $min || $n > $max) {
            $err[$field] = ['err.int_range', ['min' => $min, 'max' => $max]];
        }
        return $n;
    }

    private static function str(mixed $v, int $max, array &$err, string $field): string
    {
        $v = is_string($v) ? trim($v) : '';
        if ($v === '') {
            $err[$field] = ['err.required', []];
        } elseif (mb_strlen($v) > $max) {
            $err[$field] = ['err.max_len', ['max' => $max]];
        }
        return $v;
    }

    private static function choice(mixed $v, array $allowed, array &$err, string $field): string
    {
        $v = is_string($v) ? $v : '';
        if (!in_array($v, $allowed, true)) {
            $err[$field] = ['err.invalid_option', []];
            return $allowed[0];
        }
        return $v;
    }
}
