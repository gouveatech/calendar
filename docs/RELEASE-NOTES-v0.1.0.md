# gouveatech/calendar v0.1.0

First stable release of the GouveaTech Calendar library for PHP 8.1–8.5 (MIT). It renders accessible month, week and one-day agenda views on the server and returns them as `gouveatech/ui` `TrustedHtml`. Navigation and filters are ordinary same-origin links and GET forms, so the calendar works without JavaScript; `gouveatech/ui-live` is an optional progressive enhancement.

## Highlights

- Immutable, validated `CalendarEvent` and `CalendarFilter` contracts; `CalendarMode` (`month`, `week`, `agenda`) and `CalendarLocale` (`pt-BR`, `en-US`).
- `CalendarView::render()` groups events in the caller-selected timezone, with exclusive end times, multi-day continuations and all-day events kept on their calendar dates.
- Busy days list at most `MONTH_EVENTS_PER_DAY` (3) events in month mode and `WEEK_EVENTS_PER_DAY` (10) in week mode, followed by an accessible "+N" link to that day's agenda that keeps the active filters.
- Responsive stylesheet registered through `gouveatech/assets`; the month grid becomes a date agenda at 760px and below.
- With `gouveatech/ui-live` installed the region is an official UI Live Frame; without it the same region, links and GET form work as plain HTTP.

## Guarantees and limits

- Titles, labels and facet values are validated UTF-8 without control characters, must contain a visible character and are escaped. Links and form actions must be same-origin paths accepted by the UI URL policy.
- At most 1,000 events and eight filters per render; each filter has 1–50 options. With 1,000 maximum-length events the month view stays near 2.4 MB and the week view near 0.9 MB; the uncapped day agenda grows linearly up to about 13 MB.
- Day boundaries are calendar midnights, including days whose midnight is skipped by daylight saving time. Navigation links are emitted only for years 0001–9999.
- Output contains no script, inline style or event-handler attribute and works under a strict CSP.
- Weeks start on Sunday. Bidirectional override characters inside a title are accepted (escaped) and can reorder that title visually.
- Accessibility was checked with automated tests and keyboard, focus, contrast and layout measurements in Chrome; no screen-reader or physical-device testing was done and no WCAG conformance is claimed.
- Calendar has no persistence, recurrence, drag-and-drop, authorization or event queries; applications supply already-authorized events.

## Verification

- Independent audit GT-FRAMEWORK-061 approved functional commit `c74af10f20f1afa0063bbfd3e2bcb5de9366f146` after fixing eight findings (unbounded markup amplification, DST midnight day boundaries, all-day events across timezones, duplicate filter ids, en-US clock format, C1 control characters, out-of-range navigation dates, underlined plain titles), each with a regression test.
- CI: PHP 8.1–8.5 on Ubuntu and Windows (20 tests, 88 assertions), minimal runtime without UI Live, real Chrome responsive, CSP and no-JavaScript checks, PHPStan max, Composer strict and audit, the example, Code Audit and Git metadata.

## Requirements

`php >=8.1 <8.6`, `gouveatech/ui ^0.1.1` and `gouveatech/assets ^0.1.0`. `gouveatech/ui-live ^0.1.0` is suggested.
