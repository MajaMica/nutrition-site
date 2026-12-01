<?php

declare(strict_types=1);

namespace ZenCache;

final class InvalidationCoordinator
{
    public function __construct(
        private readonly CircuitBreaker $breaker,
        private readonly Invalidation $invalidation
    ) {
    }

    public function invalidate(): bool
    {
        $lock = $this->breaker->acquireLock(true);

        if ($lock === null) {
            error_log('ZenCache: Cannot acquire invalidation lock');

            return false;
        }

        try {
            if (!$this->breaker->suspend()) {
                $this->revokeGeneration();

                return false;
            }

            if (!$this->invalidation->invalidate()) {
                $this->revokeGeneration();

                return false;
            }

            if (!$this->breaker->resume()) {
                $this->revokeGeneration();

                return false;
            }

            return true;
        } catch (\Throwable $exception) {
            $this->revokeGeneration();

            error_log(
                'ZenCache invalidation failed: ' .
                $exception->getMessage()
            );

            return false;
        } finally {
            $this->breaker->releaseLock($lock);
        }
    }

    private function revokeGeneration(): void
    {
        if (!$this->invalidation->revoke()) {
            error_log(
                'ZenCache: Generation revocation failed'
            );
        }
    }
}