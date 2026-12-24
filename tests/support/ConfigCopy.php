<?php

declare(strict_types=1);

namespace app\tests\support;

use yii\helpers\FileHelper;

/**
 * Loads the configuration files of the application from a temporary copy that sits next to parameters with a cookie
 * key: `config/web.php` requires the key, and `config/params.php` of this repository leaves it empty for the Yii
 * installer to fill.
 */
trait ConfigCopy
{
    /**
     * Absolute path of the temporary directory that holds the copy; empty until {@see self::copyConfig()} runs.
     */
    private string $configDirectory = '';

    /**
     * Copies the configuration files and writes the parameters next to them.
     */
    private function copyConfig(): void
    {
        // the resolved path, as `__DIR__` gives it in the copied files: Windows has a short name for it.
        $this->configDirectory = realpath(sys_get_temp_dir()) . '/starter-config-' . bin2hex(random_bytes(6));

        mkdir($this->configDirectory);

        $source = dirname(__DIR__, 2) . '/config';

        $files = [
            'console.php',
            'db.php',
            'web.php',
        ];

        foreach ($files as $file) {
            copy("{$source}/{$file}", "{$this->configDirectory}/{$file}");
        }

        file_put_contents(
            "{$this->configDirectory}/params.php",
            "<?php\n\nreturn ['cookieValidationKey' => 'test-key'];\n",
        );
    }

    /**
     * Returns the array a copied configuration file returns.
     *
     * @return array<string, mixed>
     */
    private function loadConfig(string $file): array
    {
        /** @var array<string, mixed> $config */
        $config = require "{$this->configDirectory}/{$file}";

        return $config;
    }

    /**
     * Removes the copy.
     */
    private function removeConfig(): void
    {
        FileHelper::removeDirectory($this->configDirectory);
    }

    /**
     * Writes a file into the copy, creating its directory; `$file` is relative to the copy, such as
     * `extensions/api.php`.
     */
    private function writeConfig(string $file, string $content): void
    {
        $directory = dirname("{$this->configDirectory}/{$file}");

        if (!is_dir($directory)) {
            mkdir($directory, recursive: true);
        }

        file_put_contents("{$this->configDirectory}/{$file}", $content);
    }
}
