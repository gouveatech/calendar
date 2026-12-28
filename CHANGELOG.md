# Changelog

## 0.2.0 — 2026-12-28

- The license is now source-available under MIT + Commons Clause 1.0 + GouveaTech Commercial Integration and
  Attribution Addendum 1.0. Earlier releases (`v0.1.0`) remain under their original MIT terms.
- Composer requirements now accept the source-available releases of: `gouveatech/assets` ^0.1.0 || ^0.2.1, `gouveatech/ui` ^0.1.1 || ^0.2.0.
- PHP code, APIs and behavior are unchanged.

## 0.1.0 — 2026-12-24

First stable release. See [the release notes](docs/RELEASE-NOTES-v0.1.0.md).

- Add immutable event and filter contracts with bounded input validation.
- Render accessible month, week and day-agenda views with same-origin navigation and server-side GET filters.
- Add a responsive stylesheet and stable Assets catalog integration.
- Add optional UI Live Frame enhancement with an accessible plain-HTML fallback and no runtime UI Live dependency.
- Add PHP 8.1–8.5 Ubuntu/Windows quality matrix and real-browser smoke coverage.
- Verify the production-only dependency set in a minimal runtime CI job.

### Independent audit fixes (GT-FRAMEWORK-061)

- Cap events per day in month (3) and week (10) mode with a "+N" link to the day agenda, bounding markup amplification.
- End each day at the next calendar midnight, so DST transitions at midnight no longer duplicate events.
- Keep all-day events on their calendar dates regardless of the range timezone.
- Scope filter control ids to the frame id.
- Use 12-hour time labels for en-US.
- Reject C1 control characters in visible text.
- Emit navigation links only for years 0001–9999.
- Underline only linked event titles.
