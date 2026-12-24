<?php

declare(strict_types=1);

namespace app\usecases\shared\view;

use InvalidArgumentException;
use Yii;

use function is_string;

/**
 * Default {@see ViewRendererInterface} implementation that resolves PHP view templates under the view path of the
 * application, `resources/views` in a project, and wraps them in the shared `layouts/main.php` layout.
 *
 * Answers the `site/error` view of an `AJAX` request with the plain-text summary `<name>: <message>`, without template
 * or layout, and throws {@see InvalidArgumentException} when that request lacks a `string` `name` or `message`.
 *
 * `starter` ships no templates: a frontend layer provides them. A layer that uses another presentation strategy binds a
 * different implementation in the DI container.
 */
final class PhpViewRenderer implements ViewRendererInterface
{
    /**
     * View that an `AJAX` request receives as a plain-text summary.
     */
    private const string ERROR_VIEW = 'site/error';

    public function render(string $view, array $params = []): string
    {
        if ($view === self::ERROR_VIEW && Yii::$app->request->getIsAjax()) {
            return $this->renderErrorSummary($params);
        }

        $appView = Yii::$app->view;
        $viewPath = Yii::$app->getViewPath();

        $content = $appView->renderFile("{$viewPath}/{$view}.php", $params);

        return $appView->renderFile(
            "{$viewPath}/layouts/main.php",
            ['content' => $content],
        );
    }

    /**
     * Returns the plain-text summary of the error view.
     *
     * @param array<string, mixed> $params Parameters of the `site/error` view.
     *
     * @throws InvalidArgumentException if `name` or `message` is missing or not a `string`.
     *
     * @return string Error name and message joined by `: `, for example `Not Found (#404): Page not found.`.
     */
    private function renderErrorSummary(array $params): string
    {
        $name = $params['name'] ?? null;
        $message = $params['message'] ?? null;

        if (!is_string($name) || !is_string($message)) {
            throw new InvalidArgumentException(
                "The 'site/error' view requires string 'name' and 'message' parameters.",
            );
        }

        return "{$name}: {$message}";
    }
}
