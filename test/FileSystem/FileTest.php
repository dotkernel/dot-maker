<?php

declare(strict_types=1);

namespace DotTest\Maker\FileSystem;

use Dot\Maker\Component;
use Dot\Maker\FileSystem\Directory;
use Dot\Maker\FileSystem\File;
use DotTest\Maker\Fixture\TemporaryDirectory;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

use function file_put_contents;
use function restore_error_handler;
use function set_error_handler;
use function sprintf;

use const E_WARNING;

class FileTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = TemporaryDirectory::create([
            'src' => [
                'App' => [
                    'src' => [
                        'Existing.php' => '...',
                    ],
                ],
            ],
        ]);
    }

    public function testWillInstantiate(): void
    {
        $file = new File(
            new Directory('Test', $this->root),
            'Test',
            'Test'
        );

        $this->assertContainsOnlyInstancesOf(File::class, [$file]);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testFailingToCreateWillThrowAnError(): void
    {
        $file = $this->getMockBuilder(File::class)
            ->onlyMethods(['write'])
            ->setConstructorArgs([
                new Directory('src', $this->root . '/src/App'),
                'Api\\App',
                'ConfigProvider',
            ])
            ->getMock();
        $file->method('write')->willReturn(false);

        $this->assertFileDoesNotExist($file->getPath());
        $this->assertFalse($file->exists());

        $this->expectExceptionMessage(sprintf('Could not create file "%s"', $file->getPath()));
        $file->create('...');
        $this->assertFileDoesNotExist($file->getPath());
        $this->assertFalse($file->exists());
    }

    public function testWillCreate(): void
    {
        $file = new File(
            new Directory('src', $this->root . '/src/App'),
            'Api\\App',
            'ConfigProvider'
        );
        $this->assertFileDoesNotExist($file->getPath());
        $this->assertFalse($file->exists());

        $file->create('...');
        $this->assertFileExists($file->getPath());
        $this->assertTrue($file->exists());
    }

    public function testWillThrowAnErrorIfCannotCreateParentDirectory(): void
    {
        $blocker = $this->root . '/blocker';
        file_put_contents($blocker, 'not a directory');

        $file = new File(
            new Directory('Nonexistent', $blocker),
            'Test',
            'Test'
        );

        $this->expectExceptionMessage(
            sprintf('Could not create parent directory "%s"', $file->getParentDirectory()->getPath())
        );

        // mkdir() reports the expected failure as a warning. Keep it out of the test output.
        set_error_handler(static fn (): bool => true, E_WARNING);
        try {
            $file->ensureParentDirectoryExists();
        } finally {
            restore_error_handler();
        }
    }

    public function testWillDetectExistingFile(): void
    {
        $file = new File(
            new Directory('src', $this->root . '/src/App'),
            'Api\\App',
            'Existing'
        );
        $this->assertTrue($file->exists());
    }

    public function testWillGetParentDirectory(): void
    {
        $file = new File(
            new Directory('src', $this->root),
            'Test',
            'Test'
        );
        $this->assertSame($this->root . '/src', $file->getParentDirectory()->getPath());
    }

    public function testWillGetComponent(): void
    {
        $file = new File(
            new Directory('src', $this->root),
            'Test',
            'Test'
        );
        $this->assertContainsOnlyInstancesOf(Component::class, [$file->getComponent()]);
    }

    public function testWillGetName(): void
    {
        $file = new File(
            new Directory('src', $this->root),
            'Namespace',
            'Test'
        );
        $this->assertSame('Test.php', $file->getName());
    }

    public function testWillGetPath(): void
    {
        $file = new File(
            new Directory('src', $this->root . '/src/App'),
            'Api\\App',
            'Existing'
        );
        $this->assertSame(
            $this->root . '/src/App/src/Existing.php',
            $file->getPath()
        );
    }
}
