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
}