<?php

declare(strict_types=1);

namespace app\tests\unit\config;

use Codeception\Test\Unit;
use PDO;
use yii\base\Event;
use yii\db\Connection;

/**
 * Unit tests for the `config/db.php` connection: the busy timeout and the write-ahead log that let several processes
 * share one SQLite file, and the foreign keys SQLite leaves off.
 */
final class DbConfigTest extends Unit
{
    /**
     * Connection opened on the temporary database file, closed after the test.
     */
    private Connection|null $db = null;
    /**
     * Absolute path of the temporary database file of the test.
     */
    private string $file = '';

    public function testConnectionEnforcesForeignKeysAfterEveryOpen(): void
    {
        $db = $this->db = $this->connection("sqlite:{$this->file}");

        $db->open();

        $first = (int) $db->createCommand('PRAGMA foreign_keys')->queryScalar();

        $db->close();
        $db->open();

        self::assertSame(
            [1, 1],
            [$first, (int) $db->createCommand('PRAGMA foreign_keys')->queryScalar()],
            'Foreign keys should be on for the first connection and for a reopened one.',
        );
    }

    public function testConnectionWaitsForLocksAndUsesTheWriteAheadLog(): void
    {
        $db = $this->db = $this->connection("sqlite:{$this->file}");

        $db->open();

        self::assertSame(
            ['wal', 10000, 1],
            [
                $db->createCommand('PRAGMA journal_mode')->queryScalar(),
                (int) $db->createCommand('PRAGMA busy_timeout')->queryScalar(),
                (int) $db->createCommand('PRAGMA synchronous')->queryScalar(),
            ],
            "The connection should use the 'wal' journal, wait '10' seconds for a lock and sync at level 'NORMAL'.",
        );
    }

    public function testOpenHookLeavesOtherConnectionsAlone(): void
    {
        $handler = $this->config()['on afterOpen'] ?? null;

        self::assertIsCallable(
            $handler,
            "The configuration should register an 'afterOpen' handler.",
        );

        $pdo = new class ('sqlite::memory:') extends PDO {
            public int $statements = 0;

            public function exec(string $statement): int|false
            {
                $this->statements++;

                return parent::exec($statement);
            }
        };

        // a connection of another driver: the SQLite statements must not run on it.
        $mysql = new Connection(['dsn' => 'mysql:host=localhost']);

        $mysql->pdo = $pdo;

        // a sender that is not a connection, and a connection that is not open, are left alone too.
        $handler(new Event(['sender' => new \stdClass()]));
        $handler(new Event(['sender' => new Connection(['dsn' => 'sqlite::memory:'])]));
        $handler(new Event(['sender' => $mysql]));

        self::assertSame(
            0,
            $pdo->statements,
            'No SQLite statement should run on a connection of another driver.',
        );

        $sqlite = new Connection(['dsn' => 'sqlite::memory:']);

        $sqlite->pdo = $pdo;

        $handler(new Event(['sender' => $sqlite]));

        self::assertSame(
            3,
            $pdo->statements,
            'Every statement should run on an open SQLite connection.',
        );
    }

    protected function _after(): void
    {
        // Windows keeps a database file locked until its last handle is released, so the connection is closed and
        // every reference to its PDO instance is collected before the files are removed.
        $this->db?->close();

        $this->db = null;

        gc_collect_cycles();

        foreach ([$this->file, "{$this->file}-wal", "{$this->file}-shm"] as $file) {
            // a file the system still holds is left in the temporary directory; it is not what the test checks.
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    protected function _before(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'starter-db-');
    }

    /**
     * Returns the configuration array of `config/db.php`.
     *
     * @return array<string, mixed>
     */
    private function config(): array
    {
        /** @var array<string, mixed> $config */
        $config = require dirname(__DIR__, 3) . '/config/db.php';

        return $config;
    }

    /**
     * Returns the connection `config/db.php` describes, pointed at `$dsn`.
     */
    private function connection(string $dsn): Connection
    {
        $config = $this->config();

        // the class is named here, so only the properties and the event handler of the file are applied.
        unset($config['class']);

        return new Connection([...$config, 'dsn' => $dsn]);
    }
}
