# WP Product Talk design system

The brand kit for [WP Product Talk](https://wpproducttalk.com): tokens, type,
components, a browsable reference site, and a WordPress theme projection.

Rebased onto the current [Roots & Fruit Design System Template](https://github.com/Roots-and-Fruit/design-system-template) on 2026-10-15. This repo is the WP Product Talk identity, not a template for a different brand.

**Live reference:** [brand.wpproducttalk.com](https://brand.wpproducttalk.com/)

**Cover Generator (local):** [`lab/`](lab/) — left nav → Cover Generator. See [`lab/README.md`](lab/README.md).

## Use it

```html
<link rel="stylesheet" href="https://brand.wpproducttalk.com/css/cds.css">
```

Already have styles for headings and links? Import `tokens.css`, `layouts.css`, and `components.css`, and skip `base.css`.

Local preview:

```bash
npx --yes serve .
```

## For agents

Point your agent at [`AGENTS.md`](AGENTS.md). Job A is building UI. The contract is [`DESIGN.md`](DESIGN.md). WordPress is a projection: [`WORDPRESS.md`](WORDPRESS.md). After `brand.json` edits, run `npm run customize`.

You do not need a build step to view the site.

## Marks

Logos and the icon in `assets/` are WP Product Talk marks. They are **not** MIT-licensed. Use them to identify the show, following the [Media Kit](media-kit.html). Do not recolour, stretch, or invent a missing lockup.

There is still no light-background wordmark (`wordmark.svg`) and no mono lockup (`wordmark-mono.svg`). Use the icon on light paper, and `wordmark-white.svg` on dark bands.

The CSS, HTML, and compiler remain MIT (see [`LICENSE`](LICENSE)).

## License

MIT for the kit code, with the Roots & Fruit template copyright retained. WP Product Talk names and marks are reserved.
