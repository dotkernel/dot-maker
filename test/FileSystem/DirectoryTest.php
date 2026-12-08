<?php

declare(strict_types=1);

namespace DotTest\Maker\FileSystem;

use Dot\Maker\Component;
use Dot\Maker\FileSystem\Directory;
use DotTest\Maker\Fixture\TemporaryDirectory;
use PHPUnit\Framework\TestCase;

class DirectoryTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = TemporaryDirectory::create([
            'Existing' => [],
        ]);
    }

    public function testWillInstantiate(): void
    {
        $directory = new Directory('any', $this->root);

        $this->assertContainsOnlyInstancesOf(Directory::class, [$directory]);
    }

    public function testWillCreate(): void
    {
        $this->assertDirectoryDoesNotExist($this->root . '/New');
        $directory = new Directory('New', $this->root);
        $directory->create();
        $this->assertDirectoryExists($this->root . '/New');
    }

    public function testWillDetectExistingDirectory(): void
    {
        $directory = new Directory('Existing', $this->root);
        $this->assertTrue($directory->exists());
    }

    public function testWillGetComponent(): void
    {
        $directory = new Directory('Existing', $this->root);
        $this->assertContainsOnlyInstancesOf(Component::class, [$directory->getComponent()]);
    }

    public function testWillGetName(): void
    {
        $directory = new Directory('Existing', $this->root);
        $this->assertSame('Existing', $directory->getName());
    }

    public function testWillGetPath(): void
    {
        $directory = new Directory('Existing', $this->root);
        $this->assertSame($this->root . '/Existing', $directory->getPath());
    }

    public function testWillGetParentDirectory(): void
    {
        $directory = new Directory('Existing', $this->root);
        $this->assertSame($this->root, $directory->getParentDirectory());
    }
}
