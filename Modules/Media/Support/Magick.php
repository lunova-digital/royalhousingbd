<?php

namespace Modules\Media\Support;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;

/**
 * Runs ImageMagick without ever throwing. Shared hosting often has no `magick` binary and
 * switches off `proc_open` (so starting a process raises an error, not a failed result):
 * both mean "not available" here and the callers use GD or keep the original.
 */
final class Magick
{
    private static ?bool $available = null;

    /** @param list<string> $args the command including `magick` */
    public static function run(array $args, array $env = []): ?ProcessResult
    {
        if (! self::available()) {
            return null;
        }
        try {
            return ($env ? Process::env($env) : Process::timeout(60))->run($args);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function available(): bool
    {
        if (self::$available === null) {
            try {
                self::$available = Process::run(['magick', '-version'])->successful();
            } catch (\Throwable) {
                self::$available = false;
            }
        }

        return self::$available;
    }

    /** For tests: forget (or force) what was found. */
    public static function reset(?bool $available = null): void
    {
        self::$available = $available;
    }
}
