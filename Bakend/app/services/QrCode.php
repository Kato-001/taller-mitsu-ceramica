<?php
/**
 * Generador minimalista de códigos QR en SVG (ISO/IEC 18004, modo Byte, ECC M).
 * Sin dependencias externas ni llamadas a terceros: funciona offline y se imprime
 * con nitidez vectorial en los certificados PDF (CU27).
 */

declare(strict_types=1);

final class QrCode
{
    /**
     * Parámetros por versión (1..10) para nivel de corrección de errores M:
     * [maxBytes, eccPerBlock, [[numBlocks, dataCodewords], ...], alignmentCenters]
     */
    private const VERSIONES = [
        1  => [14,  10, [[1, 16]],          []],
        2  => [26,  16, [[1, 28]],          [6, 18]],
        3  => [42,  26, [[1, 44]],          [6, 22]],
        4  => [62,  18, [[2, 32]],          [6, 26]],
        5  => [84,  24, [[2, 43]],          [6, 30]],
        6  => [106, 16, [[4, 27]],          [6, 34]],
        7  => [122, 18, [[4, 31]],          [6, 22, 38]],
        8  => [152, 22, [[2, 38], [2, 39]], [6, 24, 42]],
        9  => [180, 22, [[3, 36], [2, 37]], [6, 26, 46]],
        10 => [213, 26, [[4, 43], [1, 44]], [6, 28, 50]],
    ];

    /** Genera un elemento <svg> escaneable para el texto dado. */
    public static function svg(string $texto, int $tamPx = 112, string $color = '#2b211c', string $fondo = '#fffdfa'): string
    {
        $matriz = self::codificar($texto);
        $n = count($matriz);
        $quiet = 3;
        $total = $n + $quiet * 2;

        $rutas = [];
        for ($y = 0; $y < $n; $y++) {
            $x = 0;
            while ($x < $n) {
                if (!$matriz[$y][$x]) {
                    $x++;
                    continue;
                }
                $inicio = $x;
                while ($x < $n && $matriz[$y][$x]) {
                    $x++;
                }
                $ancho = $x - $inicio;
                $rutas[] = 'M' . ($inicio + $quiet) . ',' . ($y + $quiet) . 'h' . $ancho . 'v1h-' . $ancho . 'z';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $tamPx . '" height="' . $tamPx
            . '" viewBox="0 0 ' . $total . ' ' . $total . '" shape-rendering="crispEdges" role="img" aria-label="Código QR de verificación">'
            . '<rect width="' . $total . '" height="' . $total . '" fill="' . e($fondo) . '"/>'
            . '<path d="' . implode('', $rutas) . '" fill="' . e($color) . '"/>'
            . '</svg>';
    }

    /** @return list<list<int>> Matriz NxN de 0 y 1 */
    private static function codificar(string $texto): array
    {
        $bytes = array_values(unpack('C*', $texto) ?: []);
        $len = count($bytes);
        $ver = self::elegirVersion($len);
        [$maxBytes, $eccLen, $grupos, $alineacion] = self::VERSIONES[$ver];

        $totalData = 0;
        foreach ($grupos as [$numBloques, $datosBloque]) {
            $totalData += $numBloques * $datosBloque;
        }

        // 1. Flujo de bits: modo Byte (0100), longitud (8 o 16 bits), datos, terminador y relleno
        $bits = [];
        self::agregarBits($bits, 0b0100, 4);
        self::agregarBits($bits, $len, $ver >= 10 ? 16 : 8);
        foreach ($bytes as $b) {
            self::agregarBits($bits, $b, 8);
        }
        $capBits = $totalData * 8;
        self::agregarBits($bits, 0, min(4, $capBits - count($bits)));
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $codewords[] = $val;
        }
        $pad = [0xEC, 0x11];
        $pi = 0;
        while (count($codewords) < $totalData) {
            $codewords[] = $pad[$pi++ & 1];
        }

        // 2. División en bloques y cálculo Reed-Solomon sobre GF(256)
        $gen = self::rsGenerador($eccLen);
        $bloquesDatos = [];
        $bloquesEcc = [];
        $offset = 0;
        foreach ($grupos as [$numBloques, $datosBloque]) {
            for ($b = 0; $b < $numBloques; $b++) {
                $slice = array_slice($codewords, $offset, $datosBloque);
                $offset += $datosBloque;
                $bloquesDatos[] = $slice;
                $bloquesEcc[] = self::rsResto($slice, $gen);
            }
        }

        // 3. Intercalado de datos y ECC
        $final = [];
        $maxDataLen = max(array_map('count', $bloquesDatos));
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($bloquesDatos as $bl) {
                if ($i < count($bl)) {
                    $final[] = $bl[$i];
                }
            }
        }
        for ($i = 0; $i < $eccLen; $i++) {
            foreach ($bloquesEcc as $ec) {
                $final[] = $ec[$i];
            }
        }

        // 4. Construcción de la matriz con patrones fijos
        $n = $ver * 4 + 17;
        $mod = array_fill(0, $n, array_fill(0, $n, 0));
        $func = array_fill(0, $n, array_fill(0, $n, false));

        self::dibujarFinder($mod, $func, 0, 0);
        self::dibujarFinder($mod, $func, $n - 7, 0);
        self::dibujarFinder($mod, $func, 0, $n - 7);

        // Separadores y patrones de sincronización (timing)
        for ($i = 0; $i < $n; $i++) {
            if (!$func[6][$i]) {
                $mod[6][$i] = ($i % 2 === 0) ? 1 : 0;
                $func[6][$i] = true;
            }
            if (!$func[$i][6]) {
                $mod[$i][6] = ($i % 2 === 0) ? 1 : 0;
                $func[$i][6] = true;
            }
        }

        // Patrones de alineación
        $ac = count($alineacion);
        for ($i = 0; $i < $ac; $i++) {
            for ($j = 0; $j < $ac; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $ac - 1) || ($i === $ac - 1 && $j === 0)) {
                    continue;
                }
                self::dibujarAlineacion($mod, $func, $alineacion[$i], $alineacion[$j]);
            }
        }

        // Reservar áreas de formato y módulo oscuro fijo
        self::dibujarFormato($mod, $func, 0);
        if ($ver >= 7) {
            self::dibujarVersion($mod, $func, $ver);
        }

        // 5. Colocación de bits en zigzag
        $dataBits = [];
        foreach ($final as $cw) {
            for ($b = 7; $b >= 0; $b--) {
                $dataBits[] = ($cw >> $b) & 1;
            }
        }
        $idx = 0;
        $subiendo = true;
        for ($x = $n - 1; $x >= 1; $x -= 2) {
            if ($x === 6) {
                $x--;
            }
            for ($k = 0; $k < $n; $k++) {
                $y = $subiendo ? ($n - 1 - $k) : $k;
                for ($dx = 0; $dx < 2; $dx++) {
                    $xx = $x - $dx;
                    if (!$func[$y][$xx]) {
                        $mod[$y][$xx] = $dataBits[$idx++] ?? 0;
                    }
                }
            }
            $subiendo = !$subiendo;
        }

        // 6. Evaluar las 8 máscaras estándar y elegir la de menor penalización
        $mejorMascara = 0;
        $mejorPuntaje = PHP_INT_MAX;
        $mejorMatriz = $mod;
        for ($m = 0; $m < 8; $m++) {
            $cand = self::aplicarMascara($mod, $func, $m);
            self::dibujarFormato($cand, $func, $m);
            $puntaje = self::penalizacion($cand);
            if ($puntaje < $mejorPuntaje) {
                $mejorPuntaje = $puntaje;
                $mejorMascara = $m;
                $mejorMatriz = $cand;
            }
        }
        unset($mejorMascara);

        return $mejorMatriz;
    }

    private static function elegirVersion(int $bytes): int
    {
        foreach (self::VERSIONES as $v => $cfg) {
            if ($bytes <= $cfg[0]) {
                return $v;
            }
        }
        throw new InvalidArgumentException('Texto demasiado largo para el código QR.');
    }

    private static function agregarBits(array &$bits, int $valor, int $n): void
    {
        for ($i = $n - 1; $i >= 0; $i--) {
            $bits[] = ($valor >> $i) & 1;
        }
    }

    private static function gfMul(int $a, int $b): int
    {
        $r = 0;
        for ($i = 0; $i < 8; $i++) {
            if ($b & 1) {
                $r ^= $a;
            }
            $carry = $a & 0x80;
            $a = ($a << 1) & 0xFF;
            if ($carry) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }
        return $r;
    }

    /** @return list<int> Coeficientes del polinomio generador (grado eccLen) */
    private static function rsGenerador(int $grado): array
    {
        $poly = [1];
        $raiz = 1;
        for ($i = 0; $i < $grado; $i++) {
            $nuevo = array_fill(0, count($poly) + 1, 0);
            foreach ($poly as $j => $coef) {
                $nuevo[$j] ^= $coef;
                $nuevo[$j + 1] ^= self::gfMul($coef, $raiz);
            }
            $poly = $nuevo;
            $raiz = self::gfMul($raiz, 2);
        }
        return $poly;
    }

    /** @return list<int> Bytes de corrección de errores */
    private static function rsResto(array $datos, array $gen): array
    {
        $eccLen = count($gen) - 1;
        $res = array_fill(0, $eccLen, 0);
        foreach ($datos as $b) {
            $factor = $b ^ array_shift($res);
            $res[] = 0;
            for ($i = 0; $i < $eccLen; $i++) {
                $res[$i] ^= self::gfMul($gen[$i + 1], $factor);
            }
        }
        return $res;
    }

    private static function dibujarFinder(array &$mod, array &$func, int $ox, int $oy): void
    {
        $n = count($mod);
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $ox + $dx;
                $y = $oy + $dy;
                if ($x < 0 || $y < 0 || $x >= $n || $y >= $n) {
                    continue;
                }
                $enBorde = ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6) && $dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6;
                $enCentro = $dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4;
                $mod[$y][$x] = ($enBorde || $enCentro) ? 1 : 0;
                $func[$y][$x] = true;
            }
        }
    }

    private static function dibujarAlineacion(array &$mod, array &$func, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $d = max(abs($dx), abs($dy));
                $mod[$cy + $dy][$cx + $dx] = ($d === 0 || $d === 2) ? 1 : 0;
                $func[$cy + $dy][$cx + $dx] = true;
            }
        }
    }

    private static function dibujarFormato(array &$mod, array &$func, int $mascara): void
    {
        $n = count($mod);
        // Nivel M = 00 -> 5 bits: (00 << 3) | mascara
        $data = $mascara & 0b111;
        $rem = $data << 10;
        for ($i = 14; $i >= 10; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= (0x537 << ($i - 10));
            }
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        // Primera copia alrededor del finder superior izquierdo (bit 14 -> bit 0)
        $coords1 = [
            [0, 8], [1, 8], [2, 8], [3, 8], [4, 8], [5, 8], [7, 8], [8, 8],
            [8, 7], [8, 5], [8, 4], [8, 3], [8, 2], [8, 1], [8, 0],
        ];
        // Segunda copia (inferior izquierdo y superior derecho, bit 14 -> bit 0)
        $coords2 = [
            [8, $n - 1], [8, $n - 2], [8, $n - 3], [8, $n - 4], [8, $n - 5], [8, $n - 6], [8, $n - 7],
            [$n - 8, 8], [$n - 7, 8], [$n - 6, 8], [$n - 5, 8], [$n - 4, 8], [$n - 3, 8], [$n - 2, 8], [$n - 1, 8],
        ];
        for ($i = 0; $i < 15; $i++) {
            $bit = ($bits >> (14 - $i)) & 1;
            [$x1, $y1] = $coords1[$i];
            [$x2, $y2] = $coords2[$i];
            $mod[$y1][$x1] = $bit;
            $func[$y1][$x1] = true;
            $mod[$y2][$x2] = $bit;
            $func[$y2][$x2] = true;
        }
        // Módulo oscuro obligatorio en (8, 4*V + 9) = (8, n - 8)
        $mod[$n - 8][8] = 1;
        $func[$n - 8][8] = true;
    }

    private static function dibujarVersion(array &$mod, array &$func, int $ver): void
    {
        $n = count($mod);
        $rem = $ver << 12;
        for ($i = 17; $i >= 12; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= (0x1F25 << ($i - 12));
            }
        }
        $bits = ($ver << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $bit = ($bits >> $i) & 1;
            $a = intdiv($i, 3);
            $b = $n - 11 + ($i % 3);
            $mod[$a][$b] = $bit;
            $func[$a][$b] = true;
            $mod[$b][$a] = $bit;
            $func[$b][$a] = true;
        }
    }

    private static function aplicarMascara(array $mod, array $func, int $m): array
    {
        $n = count($mod);
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($func[$y][$x]) {
                    continue;
                }
                $inv = match ($m) {
                    0 => ($y + $x) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($y + $x) % 3 === 0,
                    4 => (intdiv($y, 2) + intdiv($x, 3)) % 2 === 0,
                    5 => (($y * $x) % 2 + ($y * $x) % 3) === 0,
                    6 => ((($y * $x) % 2 + ($y * $x) % 3) % 2) === 0,
                    7 => ((($y + $x) % 2 + ($y * $x) % 3) % 2) === 0,
                    default => false,
                };
                if ($inv) {
                    $mod[$y][$x] ^= 1;
                }
            }
        }
        return $mod;
    }

    private static function penalizacion(array $mod): int
    {
        $n = count($mod);
        $p = 0;
        // Regla 1: rachas horizontales y verticales de >= 5
        for ($y = 0; $y < $n; $y++) {
            $runH = 1;
            $runV = 1;
            for ($x = 1; $x < $n; $x++) {
                if ($mod[$y][$x] === $mod[$y][$x - 1]) {
                    $runH++;
                } else {
                    if ($runH >= 5) {
                        $p += $runH - 2;
                    }
                    $runH = 1;
                }
                if ($mod[$x][$y] === $mod[$x - 1][$y]) {
                    $runV++;
                } else {
                    if ($runV >= 5) {
                        $p += $runV - 2;
                    }
                    $runV = 1;
                }
            }
            if ($runH >= 5) {
                $p += $runH - 2;
            }
            if ($runV >= 5) {
                $p += $runV - 2;
            }
        }
        // Regla 2: bloques 2x2 del mismo color
        for ($y = 0; $y < $n - 1; $y++) {
            for ($x = 0; $x < $n - 1; $x++) {
                $c = $mod[$y][$x];
                if ($c === $mod[$y][$x + 1] && $c === $mod[$y + 1][$x] && $c === $mod[$y + 1][$x + 1]) {
                    $p += 3;
                }
            }
        }
        return $p;
    }
}
