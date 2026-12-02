# ZenCache Deployment

## Requirements

- Compatible PHP runtime
- WordPress installation
- Writable private filesystem storage
- Filesystem locking support
- Atomic file replacement support
- Access to application configuration
- Application-specific eligibility validation

## Deployment Procedure

1. Back up the existing WordPress configuration.
2. Verify that no conflicting advanced-cache drop-in is active.
3. Create private cache and control storage directories.
4. Deploy the engine and WordPress integration files.
5. Configure environment-specific paths and allowed hosts.
6. Keep the engine disabled during initial verification.
7. Protect the engine directory against direct HTTP access.
8. Validate PHP syntax.
9. Initialize the cache generation and circuit state.
10. Verify filesystem access through the web PHP runtime.
11. Enable WP_CACHE in the WordPress configuration.
12. Activate ZenCache.
13. Validate cache MISS and HIT behavior.
14. Verify request exclusions and response integrity.

## Runtime Configuration

Production configuration must be adapted to the deployment environment.

The repository configuration is intentionally disabled by default.

Production-specific paths, temporary diagnostics and generated cache records should not be committed.

## Diagnostics

The engine exposes the X-ZenCache response header.

| Status | Meaning |
|---|---|
| HIT | A validated cached response was served |
| MISS | An eligible request entered the application rendering lifecycle |
| BYPASS | The cache was skipped |

A MISS does not guarantee that the generated response was persisted.

## Rollback

Disable the engine in config.php.

Verify that subsequent requests are handled by the original application.

Account for PHP opcode caching and verify the effective runtime configuration.

Do not remove cache files or lock files while active processes may still be using them.

## Maintenance

The cleanup utility is located at:

scripts/zencache/cleanup.php

Maintenance execution must use the correct environment configuration.

Expired cache records can be removed through the maintenance utility.

Production maintenance scheduling remains an operational task.

## Application Updates

Theme deployments, changes to application configuration, language routing and authentication behavior require cache invalidation and regression testing.

Cache coverage should only be expanded after reviewing request eligibility and response integrity.

## Release Status

Version 0.1.0 has demonstrated successful production cache HIT behavior.

Final production security regression, response integrity verification and operational maintenance configuration remain pending.
