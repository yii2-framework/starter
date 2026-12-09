<?php

declare(strict_types=1);

namespace app\tests\provider;

/**
 * Data provider for {@see \app\tests\unit\usecases\shared\view\PhpViewRendererTest} test cases.
 *
 * Provides `site/error` parameters that cannot form the plain-text summary of an `AJAX` request.
 */
final class PhpViewRendererProvider
{
    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidErrorSummaryParams(): iterable
    {
        yield 'message missing' => [
            ['name' => 'Not Found (#404)'],
        ];
        yield 'message not a string' => [
            [
                'message' => 404,
                'name' => 'Not Found (#404)',
            ],
        ];
        yield 'name missing' => [
            ['message' => 'Page not found.'],
        ];
        yield 'name not a string' => [
            [
                'message' => 'Page not found.',
                'name' => null,
            ],
        ];
        yield 'no parameters' => [
            [],
        ];
    }
}
