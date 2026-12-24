# Architecture

`CalendarEvent` and `CalendarFilter` are immutable input contracts. `CalendarView` validates bounded lists, applies filters in memory, groups events by the caller-selected timezone, and emits escaped `TrustedHtml` through the stable `gouveatech/ui` contract. It owns no persistence, tenant lookup, authorization decision or mutation.

Month mode uses a Sunday-first CSS Grid table with a fluid cell height and an agenda list exposed at the mobile breakpoint. Week mode renders seven semantic day sections; agenda mode renders one day. All view and period changes are ordinary same-origin links. Filters are an ordinary GET form, and selected values remain in navigation query strings. `gouveatech/ui-live` can enhance those links and forms as an HTML Frame; it is not required to render or navigate.

`CalendarAssets` declares the external stylesheet through `gouveatech/assets`. If `gouveatech/ui-live` is installed, the renderer delegates Frame construction and localized loading/error messages to its stable contract. If absent, Calendar emits a compatible accessible region with ordinary HTTP behavior and no live-runtime dependency. The minimal-runtime CI job installs production dependencies only and verifies this fallback on Ubuntu and Windows. The package has no JavaScript bundle and no inline style or event handler. The caller includes the framework Design System stylesheet before the Calendar stylesheet to supply semantic `--gt-*` tokens.

Limits are explicit: at most 1,000 event values and eight filters per render; each filter has 1–50 options; identifiers, labels and facet values are length-bounded. Event end times are exclusive. The caller supplies already-authorized event data and the timezone in which the range should be interpreted.
