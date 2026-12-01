# Security Policy

## Supported versions

| Version | Supported |
|---|---|
| 1.x | Yes |

## Reporting a vulnerability

Please do not open a public issue for security problems.

Report them through [GitHub's private vulnerability reporting](https://github.com/lucassdoro/filament-flowpilot/security/advisories/new). Include the affected version, the field configuration and the steps to reproduce.

You will get a reply within a week. Once the issue is confirmed, a fix is released as soon as possible and the advisory is published with credit to the reporter, unless you prefer to stay anonymous.

## Scope

FlowPilot stores SVG files drawn by your users and shows them back. Previews are rendered through `<img>` tags, so scripts inside an SVG never run. If you print the stored SVG yourself, escape it or render it the same way.

Problems in the draw.io editor itself belong to [jgraph/drawio](https://github.com/jgraph/drawio/security).
