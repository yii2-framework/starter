<?php

declare(strict_types=1);

namespace app\tests\unit\usecases\site;

use app\tests\support\spies\ViewRendererSpy;
use app\usecases\site\AboutAction;
use Codeception\Test\Unit;

/**
 * Unit tests for {@see AboutAction} handing the about page to the view renderer.
 */
final class AboutActionTest extends Unit
{
    public function testActionAbout(): void
    {
        $renderer = new ViewRendererSpy('about');

        self::assertSame(
            'about',
            (new AboutAction($renderer))->run(),
            'Body must be the one the renderer returns.',
        );
        self::assertSame(
            [
                [
                    'view' => 'site/about',
                    'params' => [],
                ],
            ],
            $renderer->calls,
            'Renderer must receive the about view once, without parameters.',
        );
    }
}
