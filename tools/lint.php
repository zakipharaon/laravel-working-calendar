<?php

declare(strict_types=1);

$roots = [
    __DIR__.'/../src',
    __DIR__.'/../tests',
    __DIR__.'/../config',
];

$failed = false;
$files = [];

foreach ($roots as $root) {
    if (! is_dir($root)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}

sort($files);

foreach ($files as $file) {
    $command = escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1';
    exec($command, $output, $exitCode);

    if ($exitCode !== 0) {
        $failed = true;
        fwrite(STDERR, implode(PHP_EOL, $output).PHP_EOL);
    }

    $output = [];
}

if ($failed) {
    exit(1);
}

fwrite(STDOUT, sprintf("Linted %d PHP files successfully.%s", count($files), PHP_EOL));
