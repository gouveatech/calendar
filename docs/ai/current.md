# Calendar contract summary

- Namespace: `GouveaTech\Calendar`.
- Public rendering API: `CalendarView::render(list<CalendarEvent>, DateTimeImmutable, CalendarMode, action, frameId, list<CalendarFilter>, today, CalendarLocale): TrustedHtml`.
- Views: `month`, `week`, `agenda`; locales: `pt-BR`, `en-US`.
- Filters are single-select, server-applied GET values. Calendar does not perform database queries or authorization.
- Runtime dependencies: `gouveatech/ui`, `gouveatech/assets`; optional UI Live Frame integration through `gouveatech/ui-live`; PHP `>=8.1 <8.6`.
- `CalendarEvent::endsAt` is exclusive. Same-origin links only. Limits: 1,000 events, eight filters, 50 options per filter.
- Per-day caps: `MONTH_EVENTS_PER_DAY` = 3 (month grid and mobile month agenda), `WEEK_EVENTS_PER_DAY` = 10; the remainder links to the day agenda, which is uncapped.
- `allDay` events are calendar dates in their own timezone; timed events are grouped by calendar midnights of the range timezone (DST-safe).
- Time labels: `H:i` for pt-BR, `g:i A` for en-US. Filter ids: `<frameId>-filter-<name>`. Links only for years 0001–9999.
- The default is useful without JavaScript. UI Live Frames are progressive enhancement.
