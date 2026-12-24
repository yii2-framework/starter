<?php

declare(strict_types=1);

namespace app\tests\provider;

/**
 * Data provider for {@see \app\tests\unit\config\ExtensionConfigTest} test cases.
 */
final class ExtensionConfigProvider
{
    /**
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function environments(): iterable
    {
        yield 'dev keeps the debugger' => ['dev', ['log', 'debug', 'api'], ['debug', 'api']];
        yield 'prod drops the debugger' => ['prod', ['log', 'api'], ['api']];
        yield 'staging drops the debugger' => ['staging', ['log', 'api'], ['api']];
        yield 'test drops the debugger' => ['test', ['log', 'api'], ['api']];
    }
}
