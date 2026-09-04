# WP Product Talk design system

The brand kit for [WP Product Talk](https://wpproducttalk.com): tokens, type,
components, a browsable reference site, and a WordPress theme projection.

The reference walk is Start, Color, Type, Layout, Pieces, Pages, then **The site**. Assets and Design.md sit under that walk.

**Live reference:** [brand.wpproducttalk.com](https://brand.wpproducttalk.com/)

Forked from the [Roots & Fruit Design System Template](https://github.com/Roots-and-Fruit/design-system-template). This repo is the WP Product Talk identity, not a template for a different brand.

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

Point your agent at [`AGENTS.md`](AGENTS.md). Job A is building UI. The contract is [`DESIGN.md`](DESIGN.md). WordPress is a projection: [`WORDPRESS.md`](WORDPRESS.md).

You do not need a build step to view the site.

## Marks

Logos and the square mark in `assets/` are WP Product Talk marks. They are **not** MIT-licensed. Use them to identify the show, following the [Media Kit](media-kit.html). Do not recolour, stretch, or invent a missing lockup. There is no light-background wordmark in this kit yet.

The CSS, HTML, and compiler remain MIT (see [`LICENSE`](LICENSE)).

## License

MIT for the kit code, with the Roots & Fruit template copyright retained. WP Product Talk names and marks are reserved.
