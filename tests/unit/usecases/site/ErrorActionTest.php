<?php

declare(strict_types=1);

namespace app\tests\unit\usecases\site;

use app\tests\provider\ErrorActionProvider;
use app\tests\support\spies\ViewRendererSpy;
use app\usecases\shared\view\{PhpViewRenderer, ViewRendererInterface};
use app\usecases\site\ErrorAction;
use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use RuntimeException;
use Throwable;
use Yii;
use yii\helpers\Html;
use yii\web\{HttpException, Response};

/**
 * Unit tests for {@see ErrorAction} exception rendering, status mapping, message filtering, and renderer hand-off.
 *
 * {@see ErrorActionProvider} for test case data providers.
 */
final class ErrorActionTest extends Unit
{
    public function testActionErrorHandsAjaxRequestToBoundRenderer(): void
    {
        $_SERVER['REQUEST_URI'] = '/site/error';
        $_SERVER['SERVER_NAME'] = 'localhost';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

        $exception = new HttpException(404, 'Page not found');
        $page = new Response(['format' => Response::FORMAT_JSON]);
        $renderer = new ViewRendererSpy($page);

        Yii::$app->errorHandler->exception = $exception;

        Yii::$container->set(
            ViewRendererInterface::class,
            $renderer,
        );

        $response = Yii::$app->runAction('site/error');

        self::assertSame(
            $page,
            $response,
            'Response must be the one the bound renderer returns.',
        );
        self::assertSame(
            [
                [
                    'view' => 'site/error',
                    'params' => [
                        'exception' => $exception,
                        'message' => 'Page not found',
                        'name' => 'Not Found (#404)',
                    ],
                ],
            ],
            $renderer->calls,
            'Renderer must receive the error view and its parameters once.',
        );
        self::assertSame(
            404,
            Yii::$app->response->statusCode,
            'Status must match the HttpException code.',
        );
        self::assertSame(
            404,
            $page->statusCode,
            'Response the renderer returns must carry the HttpException code, because the error handler sends it.',
        );
    }

    public function testActionErrorHidesNonUserExceptionMessage(): void
    {
        $_SERVER['REQUEST_URI'] = '/site/error';
        $_SERVER['SERVER_NAME'] = 'localhost';

        Yii::$app->errorHandler->exception = new RuntimeException(
            'Database connection lost',
        );

        $action = new ErrorAction(new PhpViewRenderer());

        $response = $action->run();

        self::assertIsString(
            $response,
            'Body must render as a string.',
        );
        self::assertStringContainsString(
            'Error 500',
            $response,
            "Heading must show '500'.",
        );
        self::assertStringContainsString(
            'An internal server error occurred.',
            $response,
            'Generic fallback message must be rendered.',
        );
        self::assertStringNotContainsString(
            'Database connection lost',
            $response,
            'Raw Throwable message must not leak to the client.',
        );
        self::assertSame(
            500,
            Yii::$app->response->statusCode,
            "Status must default to '500'."
        );
    }

    #[DataProvider(ErrorActionProvider::class . '::errors')]
    public function testActionErrorRendersPageForRegularRequest(
        Throwable|null $exception,
        string $name,
        string $message,
        int $status,
    ): void {
        $_SERVER['REQUEST_URI'] = '/site/error';
        $_SERVER['SERVER_NAME'] = 'localhost';

        Yii::$app->errorHandler->exception = $exception;

        $action = new ErrorAction(new PhpViewRenderer());

        $response = $action->run();

        self::assertIsString(
            $response,
            'Body must render as a string.',
        );
        self::assertStringContainsString(
            '<!DOCTYPE html>',
            $response,
            'Page must be wrapped in the layout.',
        );
        self::assertStringContainsString(
            "Error {$status}",
            $response,
            'Heading must show the status code.',
        );
        self::assertStringContainsString(
            Html::encode($message),
            $response,
            'Encoded message must be rendered.',
        );
        self::assertStringNotContainsString(
            "{$name}: {$message}",
            $response,
            'Plain-text summary must not replace the page.',
        );
        self::assertSame(
            $status,
            Yii::$app->response->statusCode,
            'Status must match the exception.',
        );
    }

    #[DataProvider(ErrorActionProvider::class . '::errors')]
    public function testActionErrorReturnsPlainTextForAjaxRequest(
        Throwable|null $exception,
        string $name,
        string $message,
        int $status,
    ): void {
        $_SERVER['REQUEST_URI'] = '/site/error';
        $_SERVER['SERVER_NAME'] = 'localhost';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

        Yii::$app->errorHandler->exception = $exception;

        $action = new ErrorAction(new PhpViewRenderer());

        $response = $action->run();

        self::assertSame(
            "{$name}: {$message}",
            $response,
            'AJAX body must be the name and message without the layout.',
        );
        self::assertSame(
            $status,
            Yii::$app->response->statusCode,
            'Status must match the exception.',
        );
    }

    public function testActionErrorShowsHttpExceptionMessage(): void
    {
        $_SERVER['REQUEST_URI'] = '/site/error';
        $_SERVER['SERVER_NAME'] = 'localhost';

        Yii::$app->errorHandler->exception = new HttpException(
            404,
            'Page <strong>not found</strong>',
        );

        $action = new ErrorAction(new PhpViewRenderer());

        $response = $action->run();

        self::assertIsString(
            $response,
            'Body must render as a string.',
        );
        self::assertStringContainsString(
            'Error 404',
            $response,
            "Heading must show '404'."
        );
        self::assertStringContainsString(
            'Page &lt;strong&gt;not found&lt;/strong&gt;',
            $response,
            'HttpException message must be escaped before rendering.'
        );
        self::assertStringNotContainsString(
            '<strong>not found</strong>',
            $response,
            'HttpException message must not cross the raw HTML boundary.'
        );
        self::assertStringNotContainsString(
            'An internal server error occurred.',
            $response,
            'Generic fallback must not appear when a user-safe message exists.',
        );
        self::assertSame(
            404,
            Yii::$app->response->statusCode,
            'Status must match the HttpException code.',
        );
    }

    public function testActionErrorSynthesizesNotFoundWhenExceptionIsNull(): void
    {
        $_SERVER['REQUEST_URI'] = '/site/error';
        $_SERVER['SERVER_NAME'] = 'localhost';

        Yii::$app->errorHandler->exception = null;

        $action = new ErrorAction(new PhpViewRenderer());

        $response = $action->run();

        self::assertIsString(
            $response,
            'Body must render as a string.',
        );
        self::assertStringContainsString(
            'Error 404',
            $response,
            "Synthesized status must be '404'.",
        );
        self::assertStringContainsString(
            'Page not found',
            $response,
            'Synthesized NotFoundHttpException message must render.',
        );
        self::assertSame(
            404,
            Yii::$app->response->statusCode,
            "Status must be '404'.",
        );
    }

    protected function tearDown(): void
    {
        Yii::$app->errorHandler->exception = null;
        Yii::$app->response->statusCode = 200;

        Yii::$container->set(
            ViewRendererInterface::class,
            PhpViewRenderer::class,
        );

        unset($_SERVER['REQUEST_URI'], $_SERVER['SERVER_NAME'], $_SERVER['HTTP_X_REQUESTED_WITH']);

        parent::tearDown();
    }
}
