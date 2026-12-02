<?php

declare(strict_types=1);

final class T
{
    private static int $pass = 0;
    private static int $fail = 0;

    public static function test(string $name, callable $fn): void
    {
        try {
            $fn();
            self::$pass++;
            echo "  [OK] {$name}\n";
        } catch (Throwable $e) {
            self::$fail++;
            echo "  [KO] {$name} — {$e->getMessage()}\n";
        }
    }

    public static function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(sprintf(
                '%sattendu %s, obtenu %s',
                $msg === '' ? '' : $msg . ' : ',
                var_export($expected, true),
                var_export($actual, true)
            ));
        }
    }

    public static function assertTrue(bool $condition, string $msg = 'condition fausse'): void
    {
        if (!$condition) {
            throw new RuntimeException($msg);
        }
    }

    public static function assertContains(string $needle, string $haystack, string $msg = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException(($msg === '' ? '' : $msg . ' : ') . "« {$needle} » introuvable");
        }
    }

    public static function finish(): never
    {
        echo sprintf("\n%d réussi(s), %d échec(s)\n", self::$pass, self::$fail);
        exit(self::$fail > 0 ? 1 : 0);
    }
}
