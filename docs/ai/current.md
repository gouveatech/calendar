# Calendar contract summary

- Namespace: `GouveaTech\Calendar`.
- Public rendering API: `CalendarView::render(list<CalendarEvent>, DateTimeImmutable, CalendarMode, action, frameId, list<CalendarFilter>, today, CalendarLocale): TrustedHtml`.
- Views: `month`, `week`, `agenda`; locales: `pt-BR`, `en-US`.
- Filters are single-select, server-applied GET values. Calendar does not perform database queries or authorization.
- Runtime dependencies: `gouveatech/ui`, `gouveatech/assets`; optional UI Live Frame integration through `gouveatech/ui-live`; PHP `>=8.1 <8.6`.
- `CalendarEvent::endsAt` is exclusive. Same-origin links only. Limits: 1,000 events, eight filters, 50 options per filter.
- The default is useful without JavaScript. UI Live Frames are progressive enhancement.
