<?php

declare(strict_types=1);

use yii\base\Event;
use yii\db\Connection;

/**
 * Database connection shared by the web and console applications: a SQLite file under `runtime/`, prepared for
 * several PHP processes (PHP-FPM children, worker runtimes) that read and write it at the same time.
 */
return [
    'class' => Connection::class,
    'dsn' => 'sqlite:' . dirname(__DIR__) . '/runtime/db.sqlite',
    'attributes' => [
        // busy timeout in seconds: wait for a lock held by another process instead of failing with "database is
        // locked".
        PDO::ATTR_TIMEOUT => 10,
    ],
    'on afterOpen' => static function (Event $event): void {
        $db = $event->sender;

        // the statements below are SQLite-specific; skip them when the DSN points to another database.
        if (!$db instanceof Connection || $db->pdo === null || $db->getDriverName() !== 'sqlite') {
            return;
        }

        // write-ahead logging lets readers continue while one process writes; the mode is stored in the database
        // file and needs write access to `runtime/` for the `-wal` and `-shm` files. `NORMAL` is the durability level
        // recommended with WAL and applies to this connection only.
        $db->pdo->exec('PRAGMA journal_mode = WAL');
        $db->pdo->exec('PRAGMA synchronous = NORMAL');

        // SQLite ignores foreign keys unless each connection turns them on.
        $db->pdo->exec('PRAGMA foreign_keys = ON');
    },
];
