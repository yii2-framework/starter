<?php

declare(strict_types=1);

namespace app\tests\unit\usecases\shared\view;

use app\tests\support\spies\SessionSpy;
use app\usecases\shared\view\FlashMessages;
use Codeception\Test\Unit;

/**
 * Unit tests for {@see FlashMessages} collecting the messages a layout has to show.
 *
 * @since 0.1
 */
final class FlashMessagesTest extends Unit
{
    public function testCollectsEveryLevelInOrderAndFlattensTheValidationMessages(): void
    {
        $session = new SessionSpy(
            true,
            false,
            [
                'errors' => ['email' => ['Email is invalid.', 'Email is taken.'], 'name' => 'Name is blank.'],
                'error' => 'Could not send the message.',
                'success' => 'Saved.',
                'info' => 'Not a level the layout shows.',
            ],
        );

        self::assertSame(
            [
                ['level' => 'success', 'messages' => ['Saved.']],
                ['level' => 'error', 'messages' => ['Could not send the message.']],
                ['level' => 'errors', 'messages' => ['Email is invalid.', 'Email is taken.', 'Name is blank.']],
            ],
            FlashMessages::collect($session),
            'The groups should come as success, error and errors, with one flat list of validation messages.',
        );
    }

    public function testLevelsWithoutMessagesAreLeftOut(): void
    {
        self::assertSame(
            [[], [['level' => 'success', 'messages' => ['Saved.']]]],
            [
                FlashMessages::collect(new SessionSpy(false, true, ['errors' => []])),
                FlashMessages::collect(new SessionSpy(false, true, ['success' => 'Saved.'])),
            ],
            'An empty validation bag and a missing level should produce no group.',
        );
    }

    public function testSessionThatWasNeverStartedIsNotRead(): void
    {
        $session = new SessionSpy(false, false, ['success' => 'Saved.']);

        self::assertSame(
            [[], 0],
            [FlashMessages::collect($session), $session->reads],
            'A visitor without a session should get no message and no session read.',
        );
    }
}
