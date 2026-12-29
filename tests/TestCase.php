<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Log;

abstract class TestCase extends BaseTestCase
{
    /**
     * Siapkan channel log untuk dibaca test dan kosongkan isinya.
     */
    protected function captureLog(string $channel): string
    {
        Log::forgetChannel($channel);

        $path = storage_path("logs/{$channel}-".now()->format('Y-m-d').'.log');

        if (file_exists($path)) {
            file_put_contents($path, '');
        }

        return $path;
    }

    /**
     * Ambil baris log yang tidak kosong dari sebuah file log.
     */
    protected function logLines(string $path): array
    {
        if (! file_exists($path)) {
            return [];
        }

        $lines = preg_split('/\R/', (string) file_get_contents($path)) ?: [];

        return array_values(array_filter($lines, fn ($line) => trim($line) !== ''));
    }
}
