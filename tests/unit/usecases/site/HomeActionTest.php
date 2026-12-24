<?php

declare(strict_types=1);

namespace app\tests\unit\usecases\site;

use app\tests\support\spies\ViewRendererSpy;
use app\usecases\site\HomeAction;
use Codeception\Test\Unit;

/**
 * Unit tests for {@see HomeAction} handing the home page to the view renderer.
 */
final class HomeActionTest extends Unit
{
    public function testActionHome(): void
    {
        $renderer = new ViewRendererSpy('home');

        self::assertSame(
            'home',
            (new HomeAction($renderer))->run(),
            'Body must be the one the renderer returns.',
        );
        self::assertSame(
            [
                [
                    'view' => 'site/home',
                    'params' => [],
                ],
            ],
            $renderer->calls,
            'Renderer must receive the home view once, without parameters.',
        );
    }
}
