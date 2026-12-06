<?php

declare(strict_types=1);

namespace app\tests\support\spies;

use yii\web\Session;

/**
 * Session component that answers from a given state instead of the PHP session, and counts how often a flash is
 * looked up.
 */
final class SessionSpy extends Session
{
    /**
     * Number of times a flash was looked up.
     */
    public int $reads = 0;

    /**
     * @param bool $active Whether the session reports itself as started.
     * @param bool $hasId Whether the request carries a session ID.
     * @param array<string, mixed> $flashes Pending flash values keyed by name.
     */
    public function __construct(
        private readonly bool $active,
        private readonly bool $hasId,
        private readonly array $flashes,
    ) {
        parent::__construct();
    }

    public function getFlash($key, $defaultValue = null, $delete = false): mixed
    {
        $this->reads++;

        return $this->flashes[$key] ?? $defaultValue;
    }

    public function getHasSessionId(): bool
    {
        return $this->hasId;
    }

    public function getIsActive(): bool
    {
        return $this->active;
    }

    public function hasFlash($key): bool
    {
        $this->reads++;

        return isset($this->flashes[$key]);
    }
}
