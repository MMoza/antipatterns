<?php

declare(strict_types=1);

namespace AntiPatterns\Performance;

/** Mide la memoria de un trabajo y lo ejecuta con un limite de verdad. */
class Memory
{
    /** Memoria maxima, en megas, que necesita el trabajo mientras se ejecuta. */
    public static function peak(callable $work): float
    {
        gc_collect_cycles();
        memory_reset_peak_usage();
        $before = memory_get_usage();
        $work();

        return (memory_get_peak_usage() - $before) / 1024 / 1024;
    }

    /**
     * Crea las facturas en otro proceso de PHP con un limite de memoria.
     * Quedarse sin memoria no se puede capturar: el proceso muere.
     *
     * @param class-string $job
     * @return string lo que escribe el proceso: las facturas creadas o el error
     */
    public static function createInvoicesWithLimit(string $job, string $databasePath, string $limit): string
    {
        $code = 'require $argv[1];'
            . '$db = new PDO("sqlite:" . $argv[2], null, null, ['
            . 'PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,'
            . 'PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);'
            . 'echo (new $argv[3]($db))->createInvoices();';
        $command = [
            PHP_BINARY, '-d', "memory_limit=$limit", '-d', 'display_errors=1', '-d', 'log_errors=0', '-r', $code,
            '--', dirname(__DIR__, 2) . '/vendor/autoload.php', $databasePath, $job,
        ];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
        $output = stream_get_contents($pipes[1]);
        proc_close($process);

        return trim($output);
    }
}
