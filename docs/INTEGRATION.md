# Integration contract

## Data and dates

Build `CalendarEvent` values from records already authorized for the current company or tenant. Supply `DateTimeImmutable` values and choose the visible-range timezone explicitly. The end timestamp is exclusive for multi-day events. An event with no end is displayed only on its start date in the range timezone. Mark date-only events with `allDay: true`: they are calendar dates in the timezone of their own `DateTimeImmutable` values (create them at local midnight), and an end at midnight is exclusive. Busy days are capped in month and week mode with a "+N" link to `view=agenda` for that day, so the application must accept `view=agenda` with the same filters. Filter control ids are `<frameId>-filter-<name>`; use distinct frame ids when a page shows more than one calendar.

Filters are `CalendarFilter` values. The application parses and validates query parameters, creates a filter with an allowed selected option, loads the corresponding authorized event list, and passes both to `CalendarView`. Filter names are constrained and cannot be `date` or `view`. Filter facets are exact string matches.

## HTML and UI Live

Render the returned `TrustedHtml` within the full HTML document. Include the stable Design System stylesheet before `CalendarAssets::definitions()` is built and published by the Assets pipeline. Use a unique Frame ID per page.

The calendar emits same-origin `date` and `view` links and a GET filter form. A full page request must render a document containing the same Frame ID. UI Live can progressively replace that region; normal links and form submission remain the no-JavaScript behavior. Calendar does not register controllers or send event data to the browser runtime.

## Persistence and authorization

This component has no DataLayer dependency. Applications own query construction, tenant predicates, access checks, pagination, event edit actions and CSRF validation. Do not treat a Calendar filter as an access-control decision.
