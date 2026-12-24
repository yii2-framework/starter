<?php

declare(strict_types=1);

namespace app\usecases\shared\view;

use Stringable;
use yii\web\Session;

use function is_array;
use function is_scalar;

/**
 * Collects the flash messages a layout has to show, so the layout only has to draw them.
 *
 * Every presentation layer reads the messages from here without knowing how the actions store them.
 */
final class FlashMessages
{
    /**
     * Returns the pending messages, grouped by level. Reading does not remove them: Yii drops a flash at the start of
     * the next request, so a second call in the same request returns the same messages.
     *
     * A session that was never started is left alone: reading it would start one for every visitor.
     *
     * @param Session $session Session component of the current request.
     *
     * @return list<array{level: 'error'|'errors'|'success', messages: list<string>}> One group for `success`, one for
     * `error` and one, `errors`, for the validation messages of a form; a level without messages is left out.
     */
    public static function collect(Session $session): array
    {
        if (!$session->getIsActive() && !$session->getHasSessionId()) {
            return [];
        }

        $groups = [];

        foreach (['success', 'error'] as $level) {
            if ($session->hasFlash($level)) {
                $groups[] = [
                    'level' => $level,
                    'messages' => [self::text($session->getFlash($level))],
                ];
            }
        }

        $errorBag = $session->getFlash('errors');

        if (is_array($errorBag) && $errorBag !== []) {
            $messages = [];

            foreach ($errorBag as $fieldMessages) {
                foreach ((array) $fieldMessages as $message) {
                    $messages[] = self::text($message);
                }
            }

            $groups[] = [
                'level' => 'errors',
                'messages' => $messages,
            ];
        }

        return $groups;
    }

    /**
     * Returns a flash value as text.
     *
     * @param mixed $value Value an action stored in the session.
     *
     * @return string The value as a string, or an empty string for a value that has no text form.
     */
    private static function text(mixed $value): string
    {
        return is_scalar($value) || $value instanceof Stringable
            ? (string) $value
            : '';
    }
}
