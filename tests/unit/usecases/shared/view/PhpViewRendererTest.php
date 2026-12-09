<?php

declare(strict_types=1);

namespace app\tests\unit\usecases\shared\view;

use app\tests\provider\PhpViewRendererProvider;
use app\usecases\shared\view\PhpViewRenderer;
use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use InvalidArgumentException;
use yii\web\NotFoundHttpException;

/**
 * Unit tests for {@see PhpViewRenderer} wrapping templates in the layout and summarizing the error view for `AJAX`.
 *
 * {@see PhpViewRendererProvider} for test case data providers.
 */
final class PhpViewRendererTest extends Unit
{
    public function testRenderReturnsErrorSummaryForAjaxRequest(): void
    {
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

        $response = (new PhpViewRenderer())->render(
            'site/error',
            [
                'exception' => new NotFoundHttpException('Page not found.'),
                'message' => 'Page <em>not</em> found.',
                'name' => 'Not Found (#404)',
            ],
        );

        self::assertSame(
            'Not Found (#404): Page <em>not</em> found.',
            $response,
            'Body must be the name and message, verbatim and without the layout.',
        );
    }

    public function testRenderWrapsErrorViewInLayoutForRegularRequest(): void
    {
        $_SERVER['REQUEST_URI'] = '/site/error';
        $_SERVER['SERVER_NAME'] = 'localhost';

        $response = (new PhpViewRenderer())->render(
            'site/error',
            [
                'exception' => new NotFoundHttpException('Page not found.'),
                'message' => 'Page not found.',
                'name' => 'Not Found (#404)',
            ],
        );

        self::assertStringContainsString(
            '<!DOCTYPE html>',
            $response,
            'Page must be wrapped in the layout.',
        );
        self::assertStringContainsString(
            'Error 404',
            $response,
            "Heading must show '404'.",
        );
        self::assertStringNotContainsString(
            'Not Found (#404): Page not found.',
            $response,
            'Plain-text summary must not replace the page.',
        );
    }

    public function testRenderWrapsOtherViewInLayoutForAjaxRequest(): void
    {
        $_SERVER['REQUEST_URI'] = '/site/about';
        $_SERVER['SERVER_NAME'] = 'localhost';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

        $response = (new PhpViewRenderer())->render('site/about');

        self::assertStringContainsString(
            '<!DOCTYPE html>',
            $response,
            'Page must be wrapped in the layout.',
        );
        self::assertStringContainsString(
            'About page.',
            $response,
            'Template content must be rendered.',
        );
    }

    /**
     * @param array<string, mixed> $params Parameters of the `site/error` view.
     */
    #[DataProvider(PhpViewRendererProvider::class . '::invalidErrorSummaryParams')]
    public function testThrowInvalidArgumentExceptionForAjaxErrorViewWithoutStringNameAndMessage(array $params): void
    {
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains(
            "The 'site/error' view requires string 'name' and 'message' parameters.",
        );

        (new PhpViewRenderer())->render('site/error', $params);
    }

    protected function tearDown(): void
    {
        unset($_SERVER['REQUEST_URI'], $_SERVER['SERVER_NAME'], $_SERVER['HTTP_X_REQUESTED_WITH']);

        parent::tearDown();
    }
}
