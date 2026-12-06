<?php

declare(strict_types=1);

namespace app\tests\unit\config;

use app\tests\support\ConfigCopy;
use Codeception\Test\Unit;

/**
 * Unit tests for the `beforeRequest` handler of `config/web.php`: the peak memory counter starts again with every
 * request, so it describes the request and not the whole life of the process.
 */
final class PeakMemoryConfigTest extends Unit
{
    use ConfigCopy;

    public function testBeforeRequestResetsThePeakMemoryCounter(): void
    {
        $handler = $this->loadConfig('web.php')['on beforeRequest'] ?? null;

        self::assertIsCallable(
            $handler,
            "The configuration should register a 'beforeRequest' handler.",
        );

        // raise the peak well above what stays in use, as an earlier request of the same process would.
        self::assertSame(
            32 * 1024 * 1024,
            strlen(str_repeat('x', 32 * 1024 * 1024)),
            'The block that raises the peak should be allocated.',
        );

        $before = memory_get_peak_usage();

        $handler();

        self::assertLessThan(
            $before - 16 * 1024 * 1024,
            memory_get_peak_usage(),
            'The peak should fall back to the memory in use once the handler has run.',
        );
    }

    protected function _after(): void
    {
        $this->removeConfig();
    }

    protected function _before(): void
    {
        $this->copyConfig();
    }
}
