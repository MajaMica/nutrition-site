# ZenCache Testing

## Validation Strategy

ZenCache is validated through component tests, HTTP integration tests, concurrency checks and production measurements.

Tests use native PHP and shell-based execution without an external testing framework.

## Component Test Results

| Component | Passing Assertions |
|---|---:|
| Storage | 28 |
| Invalidation | 18 |
| Request | 60 |
| Response | 45 |
| Entry | 33 |
| Header Policy | 48 |
| Cleanup | 19 |
| Circuit Breaker | 51 |
| Invalidation Coordinator | 50 |
| Revocation | 26 |
| Total | 378 |

## Running Component Tests

From the project root:

```bash
ddev exec bash -s <<'BASH'
set -e

for test in storage invalidation request response entry headers cleanup circuit-breaker invalidation-coordinator revocation; do
    php "tests/zencache/$test.php"
done
BASH
```

## HTTP Lifecycle Validation

The isolated HTTP integration harness validates:

- Successful cache persistence
- Rejection of outdated generation writes
- Early output-buffer termination
- Explicit buffer flushing
- Buffer cleaning
- Responses containing Set-Cookie
- Incomplete HTML responses
- Subsequent cache HIT behavior

The harness uses controlled HTTP scenarios and simulated application lifecycle state.

It complements testing against the actual WordPress and Acorn application.

## Concurrency Validation

Locking tests cover exclusive access, shared control locks, lock contention, independent lock slots and lock release.

Generation management is tested against invalidation and recovery scenarios.

These checks do not constitute exhaustive production load testing.

## Production Compatibility Regression

Five additional request assertions were introduced following the initial production deployment.

They validate acceptance of an empty server authorization value and rejection of non-empty authorization values.

## Production Validation Status

Confirmed:

- Successful engine initialization
- HTTP 200 responses
- Cache MISS followed by repeated cache HIT responses
- Measured TTFB improvement

Pending final release verification:

- Production response integrity comparison
- Production request exclusion regression
- Operational maintenance scheduling
- Final release review
