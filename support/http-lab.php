<?php
declare(strict_types=1);

/** Start a local PHP server with an isolated session directory for one exercise. */
function withHttpServer(callable $exercise): void
{
    $listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if ($listener === false) {
        throw new RuntimeException("Cannot reserve a local port: $error");
    }
    $address = stream_socket_get_name($listener, false);
    fclose($listener);
    if ($address === false) {
        throw new RuntimeException('Cannot read the local port');
    }

    $directory = sys_get_temp_dir() . '/php-notes-' . bin2hex(random_bytes(8));
    if (!mkdir($directory, 0700)) {
        throw new RuntimeException('Cannot create the session directory');
    }

    $log = $directory . '/server.log';
    $command = [PHP_BINARY];
    $ini = php_ini_loaded_file();
    if ($ini !== false) {
        array_push($command, '-c', $ini);
    }
    array_push($command, '-d', 'session.save_handler=files', '-d', "session.save_path=$directory",
        '-S', $address, '-t', dirname(__DIR__) . '/public');

    $process = null;
    try {
        $process = proc_open($command, [
            0 => ['pipe', 'r'],
            1 => ['file', $log, 'a'],
            2 => ['file', $log, 'a'],
        ], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Cannot start PHP development server');
        }
        fclose($pipes[0]);
        $deadline = microtime(true) + 8;
        while (proc_get_status($process)['running'] && microtime(true) < $deadline) {
            $probe = @stream_socket_client("tcp://$address", $errno, $error, 0.2);
            if ($probe !== false) {
                fclose($probe);
                $exercise("http://$address");
                return;
            }
            usleep(50_000);
        }
        throw new RuntimeException('PHP server did not start. ' . file_get_contents($log));
    } finally {
        if (is_resource($process)) {
            proc_terminate($process);
            proc_close($process);
        }
        foreach (glob($directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($directory);
    }
}

/** Return a real HTTP response as status, lowercase header names, and decoded JSON. */
function requestJson(string $url, string $method = 'GET', array $headers = [], string $body = ''): array
{
    $context = stream_context_create(['http' => [
        'method' => $method,
        'header' => $headers,
        'content' => $body,
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 5,
    ]]);
    $stream = fopen($url, 'rb', false, $context);
    if ($stream === false) {
        throw new RuntimeException("Could not connect to $url");
    }
    try {
        $lines = stream_get_meta_data($stream)['wrapper_data'];
        $content = stream_get_contents($stream);
    } finally {
        fclose($stream);
    }

    if (!preg_match('~^HTTP/\S+ (\d{3})~', array_shift($lines), $match) || $content === false) {
        throw new RuntimeException('Invalid HTTP response');
    }
    $responseHeaders = [];
    foreach ($lines as $line) {
        [$name, $value] = explode(':', $line, 2);
        $responseHeaders[strtolower($name)] = trim($value);
    }
    return [(int) $match[1], $responseHeaders, json_decode($content, true, flags: JSON_THROW_ON_ERROR)];
}
