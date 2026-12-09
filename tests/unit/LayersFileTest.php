<?php

declare(strict_types=1);

namespace app\tests\unit;

use Codeception\Test\Unit;

/**
 * Unit tests for `layers.json`: the list of packages that offer layers for this application, which an installer reads
 * from the installed package.
 */
final class LayersFileTest extends Unit
{
    public function testFileIsShippedInThePackageArchive(): void
    {
        $attributes = file_get_contents(dirname(__DIR__, 2) . '/.gitattributes');

        self::assertIsString(
            $attributes,
            "The '.gitattributes' file should be readable.",
        );
        self::assertStringNotContainsString(
            'layers.json',
            $attributes,
            "The 'layers.json' file should not be excluded from the archive Composer installs.",
        );
    }

    public function testFileListsPackageNamesWithoutVersions(): void
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/layers.json');

        self::assertIsString(
            $content,
            "The 'layers.json' file should be readable.",
        );

        $document = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        self::assertIsArray(
            $document,
            "The 'layers.json' file should hold a JSON object.",
        );
        self::assertSame(
            ['packages'],
            array_keys($document),
            "The 'layers.json' file should hold only the 'packages' key.",
        );

        $packages = $document['packages'] ?? null;

        self::assertIsArray(
            $packages,
            "The 'packages' key should be a list.",
        );
        self::assertTrue(
            array_is_list($packages),
            "The 'packages' key should be a list, in the order the packages are offered.",
        );
        self::assertNotSame(
            [],
            $packages,
            "The 'packages' list should name at least one package.",
        );

        foreach ($packages as $package) {
            self::assertIsString(
                $package,
                'Each package should be a Composer package name.',
            );
            self::assertMatchesRegularExpression(
                '~^[a-z0-9]([_.-]?[a-z0-9]+)*/[a-z0-9]([_.-]?[a-z0-9]+)*$~',
                $package,
                "A package should be named 'vendor/name', without a version constraint.",
            );
        }
    }
}
