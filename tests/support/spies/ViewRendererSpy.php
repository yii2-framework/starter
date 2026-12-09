<?php

declare(strict_types=1);

namespace app\tests\support\spies;

use app\usecases\shared\view\ViewRendererInterface;
use yii\web\Response;

/**
 * View renderer that records every call and answers with a given result instead of rendering a template, standing in
 * for a renderer a presentation layer binds in the container.
 */
final class ViewRendererSpy implements ViewRendererInterface
{
    /**
     * Views rendered, in call order, with the parameters each one received.
     *
     * @var list<array{view: string, params: array<string, mixed>}>
     */
    public array $calls = [];

    /**
     * @param Response|string $result Value every call returns.
     */
    public function __construct(private readonly Response|string $result) {}

    public function render(string $view, array $params = []): Response|string
    {
        $this->calls[] = [
            'view' => $view,
            'params' => $params,
        ];

        return $this->result;
    }
}
