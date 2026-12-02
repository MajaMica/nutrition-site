<?php

declare(strict_types=1);

namespace ZenCache;

final class Request
{
    public function __construct(
        private readonly array $config,
        private readonly array $server,
        private readonly array $cookies
    ) {
    }

    public function isCacheable(): bool
    {
        if (!$this->config['enabled']) {
            return false;
        }

        if (!$this->isHttps()) {
            return false;
        }

        if (!in_array($this->method(), $this->config['allowed_methods'], true)) {
            return false;
        }

        if (!in_array($this->host(), $this->config['allowed_hosts'], true)) {
            return false;
        }

        if (!in_array($this->uri(), $this->config['allowed_paths'], true)) {
            return false;
        }

        if (
            ($this->server['HTTP_AUTHORIZATION'] ?? '') !== '' ||
            isset($this->server['REDIRECT_HTTP_AUTHORIZATION']) ||
            isset($this->server['PHP_AUTH_USER']) ||
            isset($this->server['PHP_AUTH_PW']) ||
            isset($this->server['HTTP_RANGE']) ||
            isset($this->server['HTTP_IF_RANGE']) ||
            isset($this->server['HTTP_IF_NONE_MATCH']) ||
            isset($this->server['HTTP_IF_MODIFIED_SINCE']) ||
            isset($this->server['HTTP_IF_MATCH']) ||
            isset($this->server['HTTP_IF_UNMODIFIED_SINCE'])
        ) {
            return false;
        }

        if (
            !empty($this->server['QUERY_STRING']) ||
            !empty($this->server['HTTP_X_REQUESTED_WITH'])
        ) {
            return false;
        }

        if (!$this->hasValidRawCookies()) {
            return false;
        }

        if (
            !isset($this->cookies['pll_language']) ||
            $this->cookies['pll_language'] !== 'en'
        ) {
            return false;
        }

        foreach ($this->cookies as $name => $value) {
            if (!isset($this->config['allowed_cookies'][$name])) {
                return false;
            }

            if (!in_array(
                $value,
                $this->config['allowed_cookies'][$name],
                true
            )) {
                return false;
            }
        }

        return true;
    }

    public function method(): string
    {
        return $this->server['REQUEST_METHOD'] ?? '';
    }

    public function host(): string
    {
        return strtolower($this->server['HTTP_HOST'] ?? '');
    }

    public function uri(): string
    {
        return $this->server['REQUEST_URI'] ?? '';
    }

    public function isHttps(): bool
    {
        return in_array(
            strtolower((string) ($this->server['HTTPS'] ?? '')),
            ['on', '1'],
            true
        );
    }

    private function hasValidRawCookies(): bool
    {
        $raw = $this->server['HTTP_COOKIE'] ?? '';

        return is_string($raw) &&
            trim($raw) === 'pll_language=en';
    }
}