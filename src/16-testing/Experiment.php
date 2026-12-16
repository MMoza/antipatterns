<?php

declare(strict_types=1);

namespace AntiPatterns\Testing;

use RuntimeException;

/** Cambia una pieza dentro de un test y lo ejecuta otra vez en otro proceso. */
class Experiment
{
    /** El mismo resultado para el cliente, con otro codigo por dentro. */
    public const REWRITTEN_CHECKOUT = [
        'new Checkout(' => 'new \AntiPatterns\Testing\RewrittenCheckout(',
    ];

    /** El cupon con el fallo, en lugar del corregido. */
    public const BROKEN_COUPON = [
        'use AntiPatterns\Testing\solution\CouponDiscounts;' => 'use AntiPatterns\Testing\antipattern\CouponDiscounts;',
    ];

    private const ROOT = __DIR__ . '/../..';

    /**
     * @param 'antipattern'|'solution' $side
     * @param array<string, string> $changes texto del test => texto nuevo
     * @return bool si los tests pasan despues del cambio
     */
    public static function passes(string $side, array $changes = []): bool
    {
        $code = file_get_contents(self::ROOT . "/tests/16-testing/$side/CheckoutTest.php");
        foreach ($changes as $old => $new) {
            if (!str_contains($code, $old)) {
                throw new RuntimeException("El test no contiene: $old");
            }
            $code = str_replace($old, $new, $code);
        }

        // La otra version de Checkout no hereda de ella
        $code = str_replace('private Checkout $', 'private object $', $code);

        $folder = sys_get_temp_dir() . '/experiment-' . bin2hex(random_bytes(6));
        mkdir($folder);
        file_put_contents("$folder/CheckoutTest.php", $code);

        $command = [
            PHP_BINARY, self::ROOT . '/vendor/bin/phpunit', '--no-configuration', '--do-not-cache-result',
            '--bootstrap', self::ROOT . '/vendor/autoload.php', "$folder/CheckoutTest.php",
        ];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
        $output = stream_get_contents($pipes[1]);
        $exitCode = proc_close($process);

        unlink("$folder/CheckoutTest.php");
        rmdir($folder);

        // 0: todo bien. 1: hay tests en rojo. Otra cosa: no se han podido ejecutar
        return match ($exitCode) {
            0 => true,
            1 => false,
            default => throw new RuntimeException($output),
        };
    }
}
