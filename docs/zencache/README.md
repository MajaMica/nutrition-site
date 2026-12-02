# ZenCache

### Native PHP Full-Page Caching Engine

**Version:** 0.1.0  
**Author:** Marija Dogandzic — ZenCode  
**First production deployment:** December 2, 2026  
**Production integration:** nemanjachef.com

## Overview

ZenCache is a custom file-based full-page caching engine designed to reduce WordPress bootstrap overhead while preserving application behavior, response integrity and conservative request eligibility.

The engine was developed independently using native PHP, without external caching libraries, Redis or third-party caching plugins.

It integrates with WordPress through the advanced-cache drop-in and uses a dedicated application adapter for cache invalidation.

## Engineering Objectives

- Reduce server response latency.
- Avoid unnecessary WordPress and application initialization.
- Preserve the existing frontend architecture.
- Prevent caching of authenticated and personalized requests.
- Maintain predictable cache lifecycle behavior.
- Provide safe fallback to the original application.
- Keep infrastructure requirements minimal.

## Production Results

| Metric | Baseline | ZenCache HIT |
|---|---:|---:|
| Average TTFB | 1,211 ms | 388 ms |
| TTFB reduction | — | 68.0% |
| Relative improvement | — | 3.12x |

Measurements were collected against the production website using equivalent cookie-bearing HTTPS requests.

The baseline consists of five uncached requests. The cached measurement consists of four confirmed cache HIT responses.

These results describe the measured request sample rather than guaranteed performance across all traffic.

## Core Capabilities

- Strict request eligibility validation
- Response validation and header filtering
- Atomic file-based storage
- Bounded striped locking
- Generation-based invalidation
- Coordinated cache lifecycle management
- Persistent circuit breaker
- Emergency cache revocation
- Expiration and maintenance utilities
- HTTP cache status diagnostics

## Validation

The component test suite contains 378 passing assertions.

Additional validation covers HTTP lifecycle behavior, cache integrity, lock coordination, invalidation and recovery scenarios.

## Current Scope

Version 0.1.0 deliberately limits caching to eligible anonymous requests targeting the configured English homepage.

Requests without the expected language cookie bypass the engine.

The default repository configuration is disabled.

## Documentation

- [Architecture](ARCHITECTURE.md)
- [Security](SECURITY.md)
- [Testing](TESTING.md)
- [Benchmarks](BENCHMARKS.md)
- [Deployment](DEPLOYMENT.md)

## Development Philosophy

Performance optimization should never compromise application correctness.

ZenCache prioritizes explicit eligibility rules, predictable behavior and conservative failure handling over maximum cache coverage.
