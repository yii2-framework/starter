<?php

declare(strict_types=1);

namespace app\tests\unit\config;

use app\tests\support\ConfigCopy;
use app\usecases\shared\view\{PhpViewRenderer, ViewRendererInterface};
use Codeception\Test\Unit;
use InvalidArgumentException;
use yii\mail\MailerInterface;

/**
 * Unit tests for the extension points of `config/web.php`: the files under `config/bootstrap/`, `config/components/`,
 * `config/container/` and `config/modules/` that a layer ships join the configuration, so no layer has to replace the
 * file itself.
 */
final class FragmentConfigTest extends Unit
{
    use ConfigCopy;

    public function testBootstrapFragmentsAreAppendedInFileNameOrderAfterTheComponentsOfTheConfiguration(): void
    {
        $this->writeConfig(
            'bootstrap/b.php',
            "<?php\n\nreturn ['app\\\\B', 'log'];\n",
        );
        $this->writeConfig(
            'bootstrap/a.php',
            "<?php\n\nreturn ['first' => 'app\\\\A'];\n",
        );

        self::assertSame(
            [
                'log',
                'app\\A',
                'app\\B',
                'log',
            ],
            $this->loadConfig('web.php')['bootstrap'] ?? null,
            'Every item of a fragment should follow the ones of the file, whatever its key, and none should be dropped.',
        );
    }

    public function testComponentFragmentsAreMergedInFileNameOrderOverTheConfiguration(): void
    {
        $this->writeConfig(
            'components/b.php',
            <<<'PHP'
            <?php

            return ['user' => ['loginUrl' => ['/b/login']], 'queue' => ['class' => 'app\Queue']];
            PHP,
        );
        $this->writeConfig(
            'components/a.php',
            <<<'PHP'
            <?php

            return ['user' => ['identityClass' => 'app\Identity', 'loginUrl' => ['/a/login']]];
            PHP,
        );

        $components = $this->loadConfig('web.php')['components'] ?? null;

        self::assertIsArray(
            $components,
            'The configuration should keep its components section.',
        );
        self::assertSame(
            [
                [
                    'enableAutoLogin' => true,
                    'identityClass' => 'app\Identity',
                    'loginUrl' => ['/b/login'],
                ],
                ['class' => 'app\Queue'],
                ['errorAction' => 'site/error'],
            ],
            [
                $components['user'] ?? null,
                $components['queue'] ?? null,
                $components['errorHandler'] ?? null,
            ],
            'Fragments should change and add entries, the later file name winning, and keep the others.',
        );
    }

    public function testConfigurationWithoutFragmentsKeepsItsOwnContainerAndDeclaresNoModule(): void
    {
        $config = $this->loadConfig('web.php');

        self::assertSame(
            ['log'],
            $config['bootstrap'] ?? null,
            'The bootstrap list should be the one of the file when no fragment exists.',
        );

        $container = $config['container'] ?? null;

        self::assertIsArray(
            $container,
            'The configuration should declare a container section.',
        );
        self::assertSame(
            [ViewRendererInterface::class => PhpViewRenderer::class],
            $container['definitions'] ?? null,
            'The container definitions should be the ones of the file when no fragment exists.',
        );
        self::assertArrayNotHasKey(
            'modules',
            $config,
            "The configuration should declare no module outside the 'dev' environment when no fragment exists.",
        );
    }

    public function testContainerFragmentsAreMergedInFileNameOrderOverTheConfiguration(): void
    {
        $this->writeConfig(
            'container/b.php',
            <<<'PHP'
            <?php

            return [
                'definitions' => ['fragment.order' => 'b', 'fragment.b' => 'b'],
                'singletons' => [\yii\mail\MailerInterface::class => ['useFileTransport' => false]],
            ];
            PHP,
        );
        $this->writeConfig(
            'container/a.php',
            <<<'PHP'
            <?php

            return ['definitions' => ['fragment.order' => 'a', 'fragment.a' => 'a']];
            PHP,
        );

        $container = $this->loadConfig('web.php')['container'] ?? null;

        self::assertIsArray(
            $container,
            'The configuration should keep its container section.',
        );
        self::assertSame(
            [
                ViewRendererInterface::class => PhpViewRenderer::class,
                'fragment.order' => 'b',
                'fragment.a' => 'a',
                'fragment.b' => 'b',
            ],
            $container['definitions'] ?? null,
            'The definitions of every fragment should follow the ones of the file, the later file name winning.',
        );

        $singletons = $container['singletons'] ?? null;

        self::assertIsArray(
            $singletons,
            'The configuration should keep its singletons.',
        );

        $mailer = $singletons[MailerInterface::class] ?? null;

        self::assertIsArray(
            $mailer,
            'The mailer definition should stay an array.',
        );
        self::assertSame(
            [false, '@app/resources/mail'],
            [$mailer['useFileTransport'] ?? null, $mailer['viewPath'] ?? null],
            'A fragment should change one key of a definition and keep the others.',
        );
    }

    public function testFragmentThatDoesNotReturnAnArrayIsRejected(): void
    {
        $this->writeConfig('modules/broken.php', "<?php\n\nreturn 'api';\n");

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "/modules/broken.php' file must return an array.",
        );

        $this->loadConfig('web.php');
    }

    public function testModuleFragmentsAreMergedAndTheDebuggerStaysOutOfOtherEnvironments(): void
    {
        $this->writeConfig(
            'modules/api.php',
            <<<'PHP'
            <?php

            return ['api' => ['class' => 'app\modules\api\Module']];
            PHP,
        );
        $this->writeConfig(
            'modules/debug.php',
            <<<'PHP'
            <?php

            return ['debug' => ['class' => 'app\runtime\WorkerDebugModule']];
            PHP,
        );

        self::assertSame(
            ['api' => ['class' => 'app\modules\api\Module']],
            $this->loadConfig('web.php')['modules'] ?? null,
            "The module of a fragment should be declared, and the debugger only in the 'dev' environment.",
        );
    }

    protected function _after(): void
    {
        $this->removeConfig();
    }

    protected function _before(): void
    {
        $this->copyConfig();
    }
}
