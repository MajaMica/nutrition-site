# ZenCache Security Model

## Security Philosophy

Cache eligibility is explicitly restricted.

Unknown or unsupported requests continue through the original application rather than receive a potentially inappropriate cached response.

## Request Eligibility

The implementation validates:

- HTTPS transport
- Allowed HTTP methods, hosts and paths
- Authorization-related server variables
- Range and conditional request headers
- Query strings and AJAX indicators
- Raw cookie representation
- Parsed cookie names and values

Authenticated requests and unsupported cookies are excluded.

## Response Eligibility

Cache persistence requires an eligible HTTP 200 HTML response.

Response validation and header filtering reject unsupported characteristics, including Set-Cookie headers, redirects, incompatible cache directives and unsupported variation headers.

Interrupted output-buffer lifecycles and incomplete HTML are excluded from persistence.

## Storage Protection

- Private storage outside the public document root
- Restrictive directory and file permissions
- Atomic file replacement
- Bounded filesystem locking
- Restricted HTTP access to engine files

## Production Compatibility

During the initial production deployment, anonymous requests were rejected because the hosting environment populated HTTP_AUTHORIZATION with an empty string.

The original validation used isset(), which considers an empty string present.

The compatibility correction distinguishes absent or empty authorization values from non-empty values.

Non-empty authorization values remain excluded, including the string "0".

Five additional regression assertions validate the corrected behavior.

## Failure Handling

ZenCache implements conservative fallback behavior, persistent circuit state, coordinated invalidation and emergency generation revocation.

These mechanisms reduce the risk of serving outdated or inappropriate responses.

## Known Limitations

- Cache coverage is restricted to the configured homepage.
- First visits without the required language cookie bypass the cache.
- Application changes introducing personalized HTML require an eligibility review.
- Cache invalidation does not provide transactional database consistency.
- In-flight requests may complete using an earlier application state.
- Simultaneous storage failures may prevent persistent revocation.
- No independent security audit has been performed.

## Operational Requirements

Changes to language routing, authentication, personalization or cookie handling require regression testing before cache coverage is expanded.
