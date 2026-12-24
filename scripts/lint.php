<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$directories = [$root . '/src', $root . '/tests', $root . '/examples', $root . '/scripts'];
$files = [];
foreach ($directories as $directory) {
    if (!is_dir($directory)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file instanceof SplFileInfo && $file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
sort($files, SORT_STRING);
if ($files === []) {
    fwrite(STDERR, "No PHP files found.\n");
    exit(1);
}

$failures = [];
foreach ($files as $file) {
    passthru(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file), $status);
    if ($status !== 0) {
        $failures[] = $file;
    }
}
if ($failures !== []) {
    fwrite(STDERR, "Lint failed for " . count($failures) . " file(s).\n");
    exit(1);
}
fwrite(STDOUT, 'PHP lint valid: ' . count($files) . " files\n");
