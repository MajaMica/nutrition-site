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

        $content = $this->storage->read($key);

        if ($content !== null) {
            $this->serve($content);
        }

        $lock = $this->storage->acquireLock($key);

        if ($lock === null) {
            $this->status('BYPASS');

            return;
        }

        $content = $this->storage->read($key);

        if ($content !== null) {
            $this->storage->releaseLock($lock);
            $this->serve($content);
        }

        $this->status('MISS');

        ob_start(
    function (string $html, int $phase) use ($key, $lock): string {
        try {
            if (
                ($phase & PHP_OUTPUT_HANDLER_FINAL) !== 0 &&
                ($phase & PHP_OUTPUT_HANDLER_START) !== 0 &&
                ($phase & PHP_OUTPUT_HANDLER_CLEAN) === 0 &&
                $this->isResponseCacheable($html)
            ) {
                $this->storage->write($key, $html);
            }
        } catch (\Throwable $exception) {
            error_log(
                'ZenCache: ' . $exception->getMessage()
            );
        } finally {
            if (($phase & PHP_OUTPUT_HANDLER_FINAL) !== 0) {
                $this->storage->releaseLock($lock);
            }
        }

        return $html;
         }
             );

        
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

    private function serve(string $html): never
    {
        http_response_code(200);

        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: private, no-store');

        $this->status('HIT');

        echo $html;

        exit;
    }

    private function status(string $status): void
    {
        if (!headers_sent()) {
            header('X-ZenCache: ' . $status);
        }
    }
    private function isResponseCacheable(string $html): bool
{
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
}