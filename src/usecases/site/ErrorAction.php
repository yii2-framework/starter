<?php

declare(strict_types=1);

namespace app\usecases\site;

use app\usecases\shared\view\ViewRendererInterface;
use Throwable;
use Yii;
use yii\base\{Exception, UserException};
use yii\web\{Action, HttpException, NotFoundHttpException, Response};

/**
 * Renders captured exceptions through the configured {@see ViewRendererInterface}.
 *
 * Replaces {@see \yii\web\ErrorAction}, which requires a hosting controller and is therefore not standalone-compatible.
 *
 * Synthesizes a {@see NotFoundHttpException} when the error handler captured nothing, sets the HTTP status code from
 * the exception, and exposes only {@see UserException} messages to the user (other throwables fall back to a generic
 * message to avoid leaking internals).
 *
 * Hands every request, `AJAX` included, to the bound renderer, which decides how to answer it; the default
 * {@see \app\usecases\shared\view\PhpViewRenderer} answers an `AJAX` request with a plain-text summary.
 */
final class ErrorAction extends Action
{
    /**
     * Creates a new instance with the configured renderer.
     *
     * @param ViewRendererInterface $view Renderer used to produce the error page.
     */
    public function __construct(private readonly ViewRendererInterface $view)
    {
        parent::__construct();
    }

    /**
     * Renders the captured exception and applies the matching `HTTP` status code.
     *
     * @return Response|string Body or `HTTP` response the bound renderer produces for the `site/error` view.
     */
    public function run(): Response|string
    {
        $exception = Yii::$app->errorHandler->exception ?? new NotFoundHttpException(
            Yii::t('yii', 'Page not found.'),
        );

        Yii::$app->response->setStatusCodeByException($exception);

        $name = $this->resolveName($exception);
        $message = $this->resolveMessage($exception);

        $result = $this->view->render(
            'site/error',
            [
                'exception' => $exception,
                'message' => $message,
                'name' => $name,
            ],
        );

        if ($result instanceof Response) {
            // the error handler sends a returned response in place of the application one, which holds the status.
            $result->setStatusCodeByException($exception);
        }

        return $result;
    }

    /**
     * Returns the user-facing message for the exception.
     *
     * Exposes the message verbatim only for {@see UserException}; any other throwable yields a generic message so
     * internal details never reach the client.
     *
     * @param Throwable $exception Exception captured by the error handler.
     *
     * @return string Message safe to display to the user.
     */
    private function resolveMessage(Throwable $exception): string
    {
        return $exception instanceof UserException
            ? $exception->getMessage()
            : Yii::t('yii', 'An internal server error occurred.');
    }

    /**
     * Returns the exception name, suffixed with its code when non-zero.
     *
     * Uses {@see Exception::getName()} for framework exceptions and a generic label otherwise; appends the `HTTP`
     * status code for {@see HttpException}, or the exception code for any other throwable.
     *
     * @param Throwable $exception Exception captured by the error handler.
     *
     * @return string Display name with the code appended when present.
     */
    private function resolveName(Throwable $exception): string
    {
        $name = $exception instanceof Exception ? $exception->getName() : Yii::t('yii', 'Error');
        $code = $exception instanceof HttpException ? $exception->statusCode : $exception->getCode();

        return $code !== 0
            ? "{$name} (#{$code})"
            : $name;
    }
}
