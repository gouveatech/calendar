# Threat model

## Assets and boundaries

- Calendar event text and links are untrusted application data at the renderer boundary.
- Tenant ownership, visibility, authorization and CSRF for state-changing routes remain application responsibilities.
- The renderer and stylesheet must not introduce executable inline content or unsafe navigation targets.

## Threats and controls

| Threat | Control | Boundary |
|---|---|---|
| HTML injection through titles or filter labels | Contextual text and attribute escaping from `gouveatech/ui` | Applications should still avoid exposing secrets in labels |
| Script or protocol URL in event/action links | UI `UrlPolicy` plus same-origin path requirement | Application route authorization remains required |
| Resource amplification | Maximum event/filter/option counts and text byte limits | Applications should paginate large event sources before rendering |
| Tenant data exposure | No repository or tenant lookup exists in this package | Caller must provide an authorized tenant-scoped event list |
| Accidental state change from navigation | Navigation and filter controls use GET and do not mutate state | Event-edit forms belong to the application or Form Builder |
| JavaScript or CSS injection | External CSS only; no runtime script or inline handlers | Consumer CSP and asset host policy still apply |

## Residual constraints

Calendar does not detect overlapping events, perform recurrence expansion, infer application timezones, authorize links, persist filters or supply drag-and-drop. Those features are outside this P1 contract. No browser compatibility claim beyond the configured Chrome/Edge smoke should be inferred until the CI run reports its actual matrix.
