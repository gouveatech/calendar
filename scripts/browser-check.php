<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$chrome = getenv('CHROME_BIN') ?: null;
if ($chrome === null || !is_file($chrome)) {
    $candidates = PHP_OS_FAMILY === 'Windows'
        ? ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe']
        : ['/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/microsoft-edge'];
    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            $chrome = $candidate;
            break;
        }
    }
}
if ($chrome === null) {
    fwrite(STDERR, "A supported real browser was not found. Set CHROME_BIN to Chrome or Edge.\n");
    exit(1);
}

$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!is_resource($socket)) {
    fwrite(STDERR, "Cannot reserve a local browser test port.\n");
    exit(1);
}
$profileRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gt-calendar-browser-' . bin2hex(random_bytes(8));
if (!mkdir($profileRoot, 0700) && !is_dir($profileRoot)) {
    fclose($socket);
    fwrite(STDERR, "Cannot create the isolated browser profile directory.\n");
    exit(1);
}
$address = stream_socket_get_name($socket, false);
fclose($socket);
$port = (int) substr((string) strrchr((string) $address, ':'), 1);
$nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $root],
    [0 => ['pipe', 'r'], 1 => ['file', $nullDevice, 'ab'], 2 => ['file', $nullDevice, 'ab']],
    $serverPipes,
    $root,
    null,
    ['bypass_shell' => true],
);
if (!is_resource($server)) {
    fwrite(STDERR, "Cannot start the isolated PHP fixture server.\n");
    exit(1);
}
fclose($serverPipes[0]);

$exitStatus = 0;
try {
    $ready = false;
    for ($attempt = 0; $attempt < 100; $attempt++) {
        $connection = @fsockopen('127.0.0.1', $port, $connectError, $connectMessage, 0.1);
        if (is_resource($connection)) {
            fclose($connection);
            $ready = true;
            break;
        }
        usleep(25_000);
    }
    if (!$ready) {
        throw new RuntimeException('The isolated PHP fixture server did not become ready.');
    }

    $url = 'http://127.0.0.1:' . $port . '/scripts/browser-fixture.php';
    foreach ([1920, 1440, 1366, 1280, 1024, 768, 390] as $width) {
        $output = runBrowser($chrome, $url, $width, $profileRoot);
        if (!str_contains($output, 'id="calendar-browser-result"')
            || !str_contains($output, 'data-browser-status="pass"')
        ) {
            throw new RuntimeException('Responsive browser assertions failed at viewport width ' . $width . 'px.');
        }
        fwrite(STDOUT, 'Browser viewport ' . $width . 'px: passed. ' . extractChecks($output) . "\n");
    }

    foreach (['week', 'agenda'] as $view) {
        $output = runBrowser($chrome, $url . '?view=' . $view, 390, $profileRoot);
        if (!str_contains($output, 'data-browser-status="pass"')) {
            throw new RuntimeException('The ' . $view . ' view failed the real browser smoke.');
        }
        fwrite(STDOUT, 'Browser ' . $view . ' view at 390px: passed. ' . extractChecks($output) . "\n");
    }

    $noScript = runBrowser($chrome, $url . '?nojs=1', 390, $profileRoot);
    foreach (['data-gt-frame="calendar"', 'method="get"', 'href="/calendar?', 'Synthetic review'] as $required) {
        if (!str_contains($noScript, $required)) {
            throw new RuntimeException('The no-JavaScript response is missing ' . $required . '.');
        }
    }
    if (str_contains($noScript, 'id="calendar-browser-result"')
        || str_contains($noScript, 'data-browser-status="')
    ) {
        throw new RuntimeException('The JavaScript probe unexpectedly ran in no-JavaScript mode.');
    }
    fwrite(STDOUT, "No-JavaScript frame, navigation, filter form and event content: passed.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    $exitStatus = 1;
} finally {
    proc_terminate($server);
    proc_close($server);
    removeTree($profileRoot);
}
exit($exitStatus);

function runBrowser(string $browser, string $url, int $width, string $profileRoot): string
{
    $arguments = [
        $browser,
        '--headless=new',
        '--no-sandbox',
        '--disable-gpu',
        '--disable-extensions',
        '--disable-crash-reporter',
        '--disable-breakpad',
        '--no-first-run',
        '--no-default-browser-check',
        '--user-data-dir=' . $profileRoot . DIRECTORY_SEPARATOR . 'profile-' . bin2hex(random_bytes(4)),
        '--window-size=' . $width . ',900',
        '--virtual-time-budget=1000',
        '--dump-dom',
    ];
    $arguments[] = $url;
    $process = proc_open($arguments, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__), null, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        throw new RuntimeException('Cannot start the real browser process.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);
    if ($status !== 0 || !is_string($stdout) || $stdout === '') {
        throw new RuntimeException('The real browser process failed: ' . trim((string) $stderr));
    }

    return $stdout;
}

function removeTree(string $path): void
{
    if (!file_exists($path) && !is_link($path)) {
        return;
    }
    if (is_link($path) || !is_dir($path)) {
        unlink($path);
        return;
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($items as $item) {
        if ($item->isLink() || !$item->isDir()) {
            unlink($item->getPathname());
        } else {
            rmdir($item->getPathname());
        }
    }
    rmdir($path);
}

function extractChecks(string $output): string
{
    if (preg_match('/<output[^>]*id="calendar-browser-result"[^>]*>(.*?)<\/output>/s', $output, $match) !== 1) {
        return 'check result unavailable';
    }

    return trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}
