<?php

namespace App\Modules\Settings\Services;

use Illuminate\Support\Carbon;

/**
 * Reads the newest entries of the application's log files (storage/logs/*.log) for the "Sistem jurnalı"
 * page. Only the tail of a file is read, so a large log never loads into memory.
 */
class LogReader
{
    /** Bytes read from the end of a file. */
    public const TAIL_BYTES = 2 * 1024 * 1024;

    /** Entries returned at most. */
    public const LIMIT = 200;

    public const LEVELS = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    private const HEADER = '/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:[+-]\d{2}:?\d{2})?)\] ([\w-]+)\.(\w+): (.*)$/';

    public function __construct(private readonly ?string $directory = null) {}

    public function directory(): string
    {
        return $this->directory ?? storage_path('logs');
    }

    /**
     * Log files, newest first.
     *
     * @return list<string>
     */
    public function files(): array
    {
        $files = glob($this->directory().DIRECTORY_SEPARATOR.'*.log') ?: [];
        usort($files, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        return array_map('basename', $files);
    }

    /**
     * Newest entries first. $file must be one of files(): anything else (e.g. "../.env") reads nothing.
     *
     * @return list<array{time: ?Carbon, env: string, level: string, message: string, context: string, sms: ?array{to: string, text: string}}>
     */
    public function entries(string $file, string $level = '', string $search = '', bool $smsOnly = false, int $limit = self::LIMIT): array
    {
        if (! in_array($file, $this->files(), true)) {
            return [];
        }

        $entries = [];
        $current = null;

        foreach (preg_split('/\R/', $this->tail($this->directory().DIRECTORY_SEPARATOR.$file)) as $line) {
            if (preg_match(self::HEADER, $line, $m)) {
                if ($current) {
                    $entries[] = $current;
                }
                $current = ['time' => $m[1], 'env' => $m[2], 'level' => strtolower($m[3]), 'body' => $m[4]];
            } elseif ($current) {
                $current['body'] .= "\n".$line;
            }
        }
        if ($current) {
            $entries[] = $current;
        }

        $result = [];
        foreach (array_reverse($entries) as $entry) {
            $parsed = $this->parse($entry);

            if ($level !== '' && $parsed['level'] !== $level) {
                continue;
            }
            if ($smsOnly && ! $parsed['sms']) {
                continue;
            }
            if ($search !== '' && ! str_contains(mb_strtolower($parsed['message'].' '.$parsed['context']), mb_strtolower($search))) {
                continue;
            }

            $result[] = $parsed;
            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }

    /** @param array{time: string, env: string, level: string, body: string} $entry */
    private function parse(array $entry): array
    {
        $body = rtrim($entry['body']);
        $message = $body;
        $context = '';

        // Laravel writes "message {json context}" on the first line; stack traces follow on later lines.
        $firstLine = strtok($body, "\n");
        // An exception's context runs over many lines (its stack trace), so split at the first ' {"' rather than parse it.
        if (preg_match('/^(.*?) (\{".*)$/s', $body, $m)) {
            $message = $m[1];
            $context = $m[2];
        } elseif (str_contains($body, "\n")) {
            $message = $firstLine;
            $context = substr($body, strlen($firstLine) + 1);
        }

        $sms = null;
        if ($message === 'SMS') {
            $data = json_decode(strtok($context, "\n"), true);
            if (is_array($data) && isset($data['message'])) {
                $sms = ['to' => (string) ($data['to'] ?? ''), 'text' => (string) $data['message']];
            }
        }

        try {
            $time = Carbon::parse($entry['time']);
        } catch (\Throwable) {
            $time = null;
        }

        return [
            'time' => $time,
            'env' => $entry['env'],
            'level' => $entry['level'],
            'message' => $message,
            'context' => trim($context),
            'sms' => $sms,
        ];
    }

    private function tail(string $path): string
    {
        $size = @filesize($path);
        if (! $size || ! is_readable($path)) {
            return '';
        }

        $handle = fopen($path, 'rb');
        $offset = max(0, $size - self::TAIL_BYTES);
        fseek($handle, $offset);
        $data = (string) stream_get_contents($handle);
        fclose($handle);

        // Started mid-file: drop the partial first line.
        if ($offset > 0 && ($newline = strpos($data, "\n")) !== false) {
            $data = substr($data, $newline + 1);
        }

        return $data;
    }
}
