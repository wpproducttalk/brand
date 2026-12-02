# Episode Cover Generator (brand kit lab)

Local section of the WP Product Talk brand kit. Lives at `/lab/` under the
kit shell (left nav → **Cover Generator**).

## Decision: Cover Generator as a kit section

Date: 2026-11-10  
Context: The generator shipped as its own Spacefast Space; brand kit is the
canonical public host we want (`brand.wpproducttalk.com/lab/`).  
Options considered: redirect stub; separate subdomain; mount under kit chrome.  
Choice: Mount under kit chrome as its own catalog section, because the tool
should read as part of the brand site, not a second product.  
Reversibility: Two-way door while still local.  
Revisit trigger: Spacefast host cutover for `brand.wpproducttalk.com`.

## Preview locally

From the brand kit root:

```bash
npx --yes serve .
```

Open `/lab/`.

## Sync from asset-lab

Working copy during build still lives in
`company-docs/03-Marketing/asset-lab/lab/wppt/`. When that SoR changes, copy
`cover/`, `lab.js`, `hosts.json`, and merge any `lab.css` chrome changes into
this folder. Do not vendor a second `css/` tree here — use `../css/cds.css`.

Studio backdrop flood-fill and edge color decontamination live in
`cover/assets/cutout-despill.js`, shared between `lab.js` in the browser and
`tools/wppt-cover-generator/` on Cloudflare Browser Rendering. Opening `/lab/`
with query parameters (`?ep=215&title=...&guest=...&date=...&gradient=orchid&pattern=bokeh&cohosts=matt,katie&cutout=https://...`)
hydrates all form controls and guest placement sliders directly from Slack or MCP previews.

## Decision: Shared Cover Generator Worker with Service Binding and MCP

Date: 2026-11-12
Context: Episode covers live in `/lab/` as browser HTML and CSS plus client-side studio cutout, while episode operations run in Slack via `wppt-slack-agent` on Cloudflare Workers.
Options considered: Slack-only HTTP API; standalone MCP-only server; dual Worker exposing a Service Binding and HTTP API (`/api/render`) for Slack alongside Streamable HTTP `/mcp` for Cursor and Claude, backed by BiRefNet matting, shared `cutout-despill.js`, Cloudflare Browser Rendering, and R2 cutout caching.
Choice: Dual Worker (`/api/render` and `/mcp`) with BiRefNet matting, shared `cutout-despill.js`, and R2 cutout caching, because it preserves pixel-identical typography with `/lab/`, avoids nested MCP OAuth inside the Slack Durable Object, and renders iterative Slack tweaks in roughly two seconds.
Reversibility: Two-way door; `/lab/` remains intact as a static web UI and manual slider fallback.
Revisit trigger: Revisit if Browser Rendering latency exceeds 10 seconds p95 or monthly volume makes external matting cost noticeable.

