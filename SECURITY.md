# Security policy

Calendar renders presentation data only. Applications must authorize the current tenant and user before supplying events, links or filter options. A filter is not an authorization boundary and does not query or scope a database. Applications must also apply their normal CSRF and request validation policy to any later event-editing endpoint; this package does not mutate events.

Event titles, filter labels and dates are escaped. Event links and form actions must be same-origin paths accepted by the UI URL policy. Input counts and text lengths are bounded. The renderer emits no script, inline style or event-handler attribute. UI Live enhancement uses its existing same-origin Frame contract; full-page links and GET forms remain the fallback.

## Supported versions

| Version | Supported |
|---|---|
| 0.1.x | Yes |

Rendering cost is bounded: at most 1,000 events per render, and month and week cells list a capped number of events per day with a link to the day agenda, so a large number of long events cannot multiply the markup.

Report a confirmed security issue through the repository's GitHub Security Advisories page. Do not include real customer data in a report or test fixture.
