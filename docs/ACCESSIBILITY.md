# Accessibility

- The monthly grid has table, row, column-header and cell roles, full date labels, weekday abbreviations with long titles, and a current-day marker.
- Week and agenda views use ordered lists and headings. Event links and all navigation controls are native keyboard-focusable HTML.
- Controls and filter fields have 44px minimum dimensions. Focus-visible outlines use the Design System focus token.
- Labels are visible or named; the calendar frame and its navigation regions have accessible labels. The current range heading is polite live text for Frame updates.
- At 760px and below the month grid is replaced by a date-and-event agenda, avoiding a compressed seven-column layout. Week mode becomes a vertical list.
- Busy days end with a "+N mais"/"+N more" link whose accessible name repeats the visible text and adds the full date. Only linked event titles are underlined.
- Filter control ids are scoped to the frame id, so labels stay associated when several calendars share a page.
- The P2 audit verified keyboard order, Enter activation through UI Live with focus preserved, keyboard filtering, contrast of the Design System token pairs in light and dark themes, and absence of overflow at 390, 768 and 1024px in a real Chrome viewport. No screen-reader or physical-device test was performed, and no WCAG conformance is claimed.
- Color comes from semantic Design System tokens; event titles remain text and links remain underlined.

Automated DOM, layout, target-size and no-JavaScript checks run through `composer browser`. They do not constitute physical-device or assistive-technology testing.
