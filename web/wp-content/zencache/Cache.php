<?php

declare(strict_types=1);

namespace ZenCache;

final class Cache
{
    public function __construct(
        private readonly array $config,
        private readonly Request $request,
        private readonly Storage $storage,
        private readonly Invalidation $invalidation
    ) {
    }

    public function run(): void
    {
        if (
            headers_sent() ||
            !$this->request->isCacheable() ||
            !$this->storage->isAvailable()
        ) {
            $this->status('BYPASS');

            return;
        }

        $generation = $this->invalidation->generation();

        if ($generation === null) {
            $this->status('BYPASS');

            return;
        }

        $key = $this->storage->key(
            $this->identity($generation)
        );

        $entry = $this->readEntry($key);

        if ($entry !== null) {
            $this->serve($entry);
        }

        $lock = $this->storage->acquireLock($key);

        if ($lock === null) {
            $this->status('BYPASS');

            return;
        }

        $entry = $this->readEntry($key);

        if ($entry !== null) {
            $this->storage->releaseLock($lock);
            $this->serve($entry);
        }

        $this->status('MISS');

        $interrupted = false;

        $started = ob_start(
            function (string $html, int $phase) use (
                $key,
                $lock,
                &$interrupted
            ): string {
                $final = ($phase & PHP_OUTPUT_HANDLER_FINAL) !== 0;
                $clean = ($phase & PHP_OUTPUT_HANDLER_CLEAN) !== 0;
                $flush = ($phase & PHP_OUTPUT_HANDLER_FLUSH) !== 0;

                if (!$final || $clean || $flush) {
                    $interrupted = true;
                }

                try {
                    if (
                        $final &&
                        !$interrupted &&
                        ($phase & PHP_OUTPUT_HANDLER_START) !== 0
                    ) {
                        $this->writeEntry($key, $html);
                    }
                } catch (\Throwable $exception) {
                    error_log(
                        'ZenCache: ' . $exception->getMessage()
                    );
                } finally {
                    if ($final) {
                        $this->storage->releaseLock($lock);
                    }
                }

                return $html;
            }
        );

        if (!$started) {
            $this->storage->releaseLock($lock);
            $this->status('BYPASS');
        }
    }

    private function identity(string $generation): string
    {
        return implode('|', [
            $this->config['version'],
            $generation,
            'https',
            $this->request->host(),
            $this->request->uri(),
            'en',
        ]);
    }

    private function readEntry(string $key): ?Entry
    {
        $content = $this->storage->read($key);

        if ($content === null) {
            return null;
        }

        $entry = Entry::decode($content);

        if ($entry === null) {
            return null;
        }

        $response = new Response(
            $this->config,
            $entry->statusCode,
            $entry->headers,
            $entry->html
        );

        if (!$response->isCacheable()) {
            return null;
        }

        $policy = new HeaderPolicy();

        if ($policy->filter($entry->headers) !== $entry->headers) {
            return null;
        }

        return $entry;
    }

    private function writeEntry(string $key, string $html): bool
    {
        if (!$this->isResponseCacheable($html)) {
            return false;
        }

        $policy = new HeaderPolicy();

        $headers = $policy->filter(headers_list());

        if ($headers === null) {
            return false;
        }

        $entry = new Entry(
            (int) http_response_code(),
            $headers,
            $html
        );

        return $this->storage->write(
            $key,
            $entry->encode()
        );
    }

    private function isResponseCacheable(string $html): bool
    {
        if (headers_sent()) {
            return false;
        }

        $error = error_get_last();

        if (
            $error !== null &&
            in_array($error['type'], [
                E_ERROR,
                E_PARSE,
                E_CORE_ERROR,
                E_COMPILE_ERROR,
                E_USER_ERROR,
                E_RECOVERABLE_ERROR,
            ], true)
        ) {
            return false;
        }

        $response = new Response(
            $this->config,
            (int) http_response_code(),
            headers_list(),
            $html
        );

        return $response->isCacheable();
    }

    private function serve(Entry $entry): never
    {
        http_response_code($entry->statusCode);

        $seen = [];

        foreach ($entry->headers as $header) {
            $name = strtolower(explode(':', $header, 2)[0]);

            header($header, !isset($seen[$name]));

            $seen[$name] = true;
        }

        header('Cache-Control: private, no-store', true);

        $this->status('HIT');

        echo $entry->html;

        exit;
    }

    private function status(string $status): void
    {
        if (!headers_sent()) {
            header('X-ZenCache: ' . $status);
        }
    }
}