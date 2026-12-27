<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Çekirdeğin `vendor/bin/nsql key:generate` komutu bu paket kuruluyken anahtar üretir.
 */
final class CliKeyGenerateTest extends TestCase
{
    public function test_key_generate_prints_a_256_bit_key(): void
    {
        $bin = dirname(__DIR__, 2) . '/vendor/bin/nsql';
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($bin) . ' key:generate 2>&1', $lines, $code);
        $output = implode("\n", $lines);

        $this->assertSame(0, $code, $output);
        $this->assertSame(1, preg_match('/^ENCRYPTION_KEY=(\S+)$/m', $output, $m), $output);
        $this->assertSame(32, strlen((string) base64_decode($m[1], true)));
    }
}
