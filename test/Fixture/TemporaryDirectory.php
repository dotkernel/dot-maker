<?php

declare(strict_types=1);

namespace DotTest\Maker\Fixture;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

use function file_put_contents;
use function is_array;
use function is_dir;
use function mkdir;
use function register_shutdown_function;
use function rmdir;
use function sprintf;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Creates and removes a directory on the real file system for one test.
 */
final class TemporaryDirectory
{
    /** @var list<string> */
    private static array $paths = [];

    private static bool $registered = false;

    /**
     * Create a temporary directory and fill it with the given structure.
     *
     * A string value becomes a file. An array value becomes a directory.
     *
     * @param array<string, mixed> $structure
     * @throws RuntimeException
     */
    public static function create(array $structure = []): string
    {
        $path = sprintf('%s/%s', sys_get_temp_dir(), uniqid('dot-maker-test-', true));
        if (! mkdir($path, 0o777, true)) {
            throw new RuntimeException(sprintf('Cannot create "%s".', $path));
        }

        self::$paths[] = $path;
        if (! self::$registered) {
            self::$registered = true;
            register_shutdown_function(static function (): void {
                self::removeAll();
            });
        }

        self::fill($path, $structure);

        return $path;
    }

    public static function remove(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        /** @var SplFileInfo $item */
        foreach ($items as $item) {
            if ($item->isDir() && ! $item->isLink()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($path);
    }

    public static function removeAll(): void
    {
        foreach (self::$paths as $path) {
            self::remove($path);
        }

        self::$paths = [];
    }

    /**
     * @param array<string, mixed> $structure
     * @throws RuntimeException
     */
    private static function fill(string $path, array $structure): void
    {
        foreach ($structure as $name => $value) {
            $target = sprintf('%s/%s', $path, $name);
            if (is_array($value)) {
                if (! is_dir($target) && ! mkdir($target, 0o777, true)) {
                    throw new RuntimeException(sprintf('Cannot create "%s".', $target));
                }
                self::fill($target, $value);
                continue;
            }

            if (file_put_contents($target, (string) $value) === false) {
                throw new RuntimeException(sprintf('Cannot write "%s".', $target));
            }
        }
    }
}
