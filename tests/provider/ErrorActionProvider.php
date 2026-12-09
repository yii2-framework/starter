<?php

declare(strict_types=1);

namespace app\tests\provider;

use RuntimeException;
use Throwable;
use yii\base\{InvalidConfigException, UserException};
use yii\web\{ForbiddenHttpException, HttpException};

/**
 * Data provider for {@see \app\tests\unit\usecases\site\ErrorActionTest} test cases.
 *
 * Provides captured exceptions with the name, user-facing message and `HTTP` status code the error page reports.
 */
final class ErrorActionProvider
{
    /**
     * @return iterable<string, array{Throwable|null, string, string, int}>
     */
    public static function errors(): iterable
    {
        yield 'framework exception hides its message' => [
            new InvalidConfigException('Missing DSN.'),
            'Invalid Configuration',
            'An internal server error occurred.',
            500,
        ];
        yield 'HTTP exception' => [
            new HttpException(404, 'Page not found'),
            'Not Found (#404)',
            'Page not found',
            404,
        ];
        yield 'HTTP exception with markup' => [
            new HttpException(404, 'Page <strong>not found</strong>'),
            'Not Found (#404)',
            'Page <strong>not found</strong>',
            404,
        ];
        yield 'HTTP exception subclass' => [
            new ForbiddenHttpException('Access denied.'),
            'Forbidden (#403)',
            'Access denied.',
            403,
        ];
        yield 'no captured exception' => [
            null,
            'Not Found (#404)',
            'Page not found.',
            404,
        ];
        yield 'throwable hides its message' => [
            new RuntimeException('Database connection lost'),
            'Error',
            'An internal server error occurred.',
            500,
        ];
        yield 'throwable with code' => [
            new RuntimeException('Disk full', 28),
            'Error (#28)',
            'An internal server error occurred.',
            500,
        ];
        yield 'user exception with code' => [
            new UserException('Quota exceeded.', 7),
            'Exception (#7)',
            'Quota exceeded.',
            500,
        ];
    }
}
