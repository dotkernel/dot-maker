<?php

declare(strict_types=1);

namespace DotTest\Maker;

use Dot\Maker\Config;
use DotTest\Maker\Fixture\TemporaryDirectory;
use PHPUnit\Framework\TestCase;

use function sprintf;

class ConfigTest extends TestCase
{
    public function testWillInstantiateWithoutConfigFile(): void
    {
        $config = new Config('/invalid/path');
        $this->assertContainsOnlyInstancesOf(Config::class, [$config]);
    }

    public function testConfigFileWithoutMakerKeyWillThrowError(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'config' => [
                'autoload' => [
                    'maker.local.php' => <<<CFG
<?php

declare(strict_types=1);

return [];
CFG,
                ],
            ],
        ]);

        $this->expectExceptionMessage(
            sprintf('%s/%s: key "Maker::class" not found', $fileSystem, Config::CONFIG_FILE)
        );
        $config = new Config($fileSystem);
        $this->assertContainsOnlyInstancesOf(Config::class, [$config]);
    }
}
