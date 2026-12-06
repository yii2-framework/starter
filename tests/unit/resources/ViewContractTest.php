<?php

declare(strict_types=1);

namespace app\tests\unit\resources;

use Codeception\Test\Unit;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Unit tests for the view contract: the names a presentation layer overrides by path. A rename, an added file or a
 * removed one is a change every layer has to follow, so it has to be made here on purpose.
 *
 * @since 0.1
 */
final class ViewContractTest extends Unit
{
    /**
     * View and mail templates of the contract, relative to `resources/`.
     */
    private const array TEMPLATES = [
        'mail/emailVerify-html.php',
        'mail/emailVerify-text.php',
        'mail/layouts/html.php',
        'mail/layouts/text.php',
        'mail/passwordResetToken-html.php',
        'mail/passwordResetToken-text.php',
        'views/layouts/component/alerts.php',
        'views/layouts/component/menu.php',
        'views/layouts/head.php',
        'views/layouts/main.php',
        'views/site/about.php',
        'views/site/contact.php',
        'views/site/error.php',
        'views/site/home.php',
        'views/user/index.php',
        'views/user/login.php',
        'views/user/request-password-reset.php',
        'views/user/resend-verification-email.php',
        'views/user/reset-password.php',
        'views/user/signup.php',
        'views/user/verify-email.php',
    ];

    public function testEveryActionRendersAViewOfTheContract(): void
    {
        $source = dirname(__DIR__, 3) . '/src/usecases';

        $rendered = [];

        /** @var SplFileInfo $file */
        foreach (
            new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
            ) as $file
        ) {
            if (
                preg_match_all(
                    "/->render\(\s*'([a-z-]+\/[a-z-]+)'/",
                    (string) file_get_contents($file->getPathname()),
                    $matches
                ) > 0
                ) {
                $rendered = [
                    ...$rendered,
                    ...$matches[1],
                ];
            }
        }

        sort($rendered);

        self::assertSame(
            [
                'site/about',
                'site/contact',
                'site/error',
                'site/home',
                'user/index',
                'user/login',
                'user/request-password-reset',
                'user/resend-verification-email',
                'user/reset-password',
                'user/signup',
                'user/verify-email',
            ],
            $rendered,
            'The view names the actions render should be the ones of the contract.',
        );
    }

    public function testResourcesHoldExactlyTheTemplatesOfTheContract(): void
    {
        $root = dirname(__DIR__, 3) . '/resources';

        $found = [];

        /** @var SplFileInfo $file */
        foreach (
            new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS | FilesystemIterator::UNIX_PATHS),
            ) as $file
        ) {
            $found[] = substr($file->getPathname(), strlen($root) + 1);
        }

        sort($found);

        self::assertSame(
            self::TEMPLATES,
            $found,
            'A template was added, removed or renamed: update the contract, the guide and the changelog as breaking.',
        );
    }
}
