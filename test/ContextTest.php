<?php

declare(strict_types=1);

namespace DotTest\Maker;

use Dot\Maker\Context;
use DotTest\Maker\Fixture\TemporaryDirectory;
use PHPUnit\Framework\TestCase;

use function sprintf;

class ContextTest extends TestCase
{
    public function testWillNotInstantiateWithoutComposerJson(): void
    {
        $projectPath = '/invalid/path';
        $this->expectExceptionMessage(sprintf('%s/composer.json: not found', $projectPath));

        new Context($projectPath);
    }

    public function testWillNotInstantiateWithInvalidComposerJson(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'composer.json' => '',
        ]);
        $this->expectExceptionMessage(sprintf('%s/composer.json: invalid JSON', $fileSystem));

        new Context($fileSystem);
    }

    public function testWillNotInstantiateWithoutComposerJsonAutoload(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'composer.json' => '{}',
        ]);
        $this->expectExceptionMessage(sprintf('%s/composer.json: key "autoload" not found', $fileSystem));

        new Context($fileSystem);
    }

    public function testWillNotInstantiateWithoutComposerJsonAutoloadPSR4(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'composer.json' => '{"autoload":[]}',
        ]);
        $this->expectExceptionMessage(
            sprintf('%s/composer.json: key "autoload"."psr-4" not found', $fileSystem)
        );

        new Context($fileSystem);
    }

    public function testWillDetectCoreArchitectureWhenUsed(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'composer.json' => '{
                "autoload": {
                    "psr-4": {
                        "Api\\\\App\\\\": "src/App/src/",
                        "Core\\\\App\\\\": "src/Core/src/App/src/"
                    }
                }
            }',
        ]);

        $context = new Context($fileSystem);
        $this->assertTrue($context->hasCore());
    }

    public function testWillDetectCoreArchitectureWhenNotUsed(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'composer.json' => '{
                "autoload": {
                    "psr-4": {
                        "Api\\\\App\\\\": "src/App/src/",
                        "Other\\\\App\\\\": "src/Other/src/"
                    }
                }
            }',
        ]);

        $context = new Context($fileSystem);
        $this->assertFalse($context->hasCore());
    }

    public function testWillDetectProjectTypeAdmin(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'composer.json' => '{
                "autoload": {
                    "psr-4": {
                        "Admin\\\\App\\\\": "src/Admin/src/",
                        "Other\\\\App\\\\": "src/Other/src/"
                    }
                }
            }',
        ]);

        $context = new Context($fileSystem);
        $this->assertTrue($context->isAdmin());
        $this->assertFalse($context->isApi());
        $this->assertFalse($context->isFrontend());
        $this->assertFalse($context->isLight());
        $this->assertFalse($context->isQueue());
        $this->assertSame(Context::NAMESPACE_ADMIN, $context->getProjectType());
    }

    public function testWillDetectProjectTypeApi(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'composer.json' => '{
                "autoload": {
                    "psr-4": {
                        "Api\\\\App\\\\": "src/App/src/",
                        "Other\\\\App\\\\": "src/Other/src/"
                    }
                }
            }',
        ]);

        $context = new Context($fileSystem);
        $this->assertFalse($context->isAdmin());
        $this->assertTrue($context->isApi());
        $this->assertFalse($context->isFrontend());
        $this->assertFalse($context->isLight());
        $this->assertFalse($context->isQueue());
        $this->assertSame(Context::NAMESPACE_API, $context->getProjectType());
    }

    public function testWillDetectProjectTypeFrontend(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'composer.json' => '{
                "autoload": {
                    "psr-4": {
                        "Frontend\\\\App\\\\": "src/Frontend/src/",
                        "Other\\\\App\\\\": "src/Other/src/"
                    }
                }
            }',
        ]);

        $context = new Context($fileSystem);
        $this->assertFalse($context->isAdmin());
        $this->assertFalse($context->isApi());
        $this->assertTrue($context->isFrontend());
        $this->assertFalse($context->isLight());
        $this->assertFalse($context->isQueue());
        $this->assertSame(Context::NAMESPACE_FRONTEND, $context->getProjectType());
    }

    public function testWillDetectProjectTypeLight(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'composer.json' => '{
                "autoload": {
                    "psr-4": {
                        "Light\\\\App\\\\": "src/Light/src/",
                        "Other\\\\App\\\\": "src/Other/src/"
                    }
                }
            }',
        ]);

        $context = new Context($fileSystem);
        $this->assertFalse($context->isAdmin());
        $this->assertFalse($context->isApi());
        $this->assertFalse($context->isFrontend());
        $this->assertTrue($context->isLight());
        $this->assertFalse($context->isQueue());
        $this->assertSame(Context::NAMESPACE_LIGHT, $context->getProjectType());
    }

    public function testWillDetectProjectTypeQueue(): void
    {
        $fileSystem = TemporaryDirectory::create([
            'composer.json' => '{
                "autoload": {
                    "psr-4": {
                        "Queue\\\\App\\\\": "src/Queue/src/",
                        "Other\\\\App\\\\": "src/Other/src/"
                    }
                }
            }',
        ]);

        $context = new Context($fileSystem);
        $this->assertFalse($context->isAdmin());
        $this->assertFalse($context->isApi());
        $this->assertFalse($context->isFrontend());
        $this->assertFalse($context->isLight());
        $this->assertTrue($context->isQueue());
        $this->assertSame(Context::NAMESPACE_QUEUE, $context->getProjectType());
    }
}
