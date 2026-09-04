# Agent instructions

This repository is the WP Product Talk design system. Work out which job you
are doing first.

| Job | When | Open first |
| --- | --- | --- |
| **A — Build UI** | Implementing screens with this system | `DESIGN.md` |
| **B — Update this brand** | Palette, type, name, or Media Kit copy changed | `brand.json`, then this file |
| **C — Change the kit** | Editing components, docs chrome, Media Kit layout | this file, then the matching CSS/HTML |
| **D — WordPress projection** | Compiler, theme, recipes | [`WORDPRESS.md`](WORDPRESS.md), then [`wordpress/HANDOFF.md`](wordpress/HANDOFF.md) |

This is a finished brand pack, not a template to fork into a new identity. Do
not add a “Make it your own” path.

## Job A: building UI with this system

1. Read `DESIGN.md` before choosing colour, type, radius, spacing, or a
   component. It is normative, and its Agent directives section wins over
   personal taste.
2. Implement with the CSS custom properties in `css/tokens.css` (`--cds-*`) and
   the classes in `css/layouts.css` and `css/components.css`. Do not introduce
   parallel hex values, font stacks, or spacing. Tokens are primitive →
   semantic → component (see `DESIGN.md` → Token layers).
3. If a request conflicts with the Do's and Don'ts, follow the file and say so
   briefly.
4. Check text and background pairs against WCAG AA for body copy.
5. `brand.json` has `"placeholder": false`. This is WP Product Talk.

## Job B: updating this brand

Keep the `--cds-*` token *names*. Only values change. Accent must contrast with
primary; do not alias accent to warning or danger.

1. Edit `brand.json`.
2. Run `npm run customize` (or `node scripts/apply-brand.mjs`).
3. Rewrite `DESIGN.md` prose below the front matter if the feel changed. Do not
   hand-edit the colour / typography / rounded front-matter blocks the script
   owns.
4. Keep marks in `assets/` / `assets/logos/`. Do not invent a light wordmark.
5. Run customize again after prose edits. Confirm the sidebar name, Colors
   chips, and Typography families.

Source of truth map:

| Concern | Edit | Generated |
| --- | --- | --- |
| Name, colours, fonts, radii | `brand.json` | tokens `@@brand` region, fonts import, DESIGN.md front matter, HTML stamps |
| Rules and voice | `DESIGN.md` prose | `design-md.html` after sync |
| Size / space / shadows | `css/tokens.css` below `@@brand` | — |
| WordPress projection | [`WORDPRESS.md`](WORDPRESS.md) + `DESIGN.md` + `css/tokens.css` | `wordpress/cds/` |
| Colour chip labels | — | `js/kit-swatches.js` from computed CSS |

Viewing the reference site never requires a build. Customize is maintainer
tooling for this brand, not a public fork interview.

## Job C: changing the kit itself

Edit in this order so the pieces stay in sync:

1. If the value is a brand token, put it in `brand.json` and run `npm run customize`.
2. Otherwise edit `css/tokens.css` (below `@@brand`), `layouts.css`, or
   `components.css`.
3. Update the matching reference page when a specimen is wrong. The Site
   column / wash contract lives in `css/kit-site.css`.
4. Update `DESIGN.md` prose / component front-matter entries the script does not
   own (`spacing`, `components`).
5. Run `npm run customize` or `npm run sync:design-md`. After token or contract
   changes that WordPress should see, run `npm run compile:wordpress` (customize
   already does this). The thin theme lives in `wordpress/cds/`. Copy it with
   `node scripts/sync-theme.mjs --dest <wp-content/themes/cds>`. After a visual
   change, run `npm run test:wp` against a live site (`CDS_WP_BASE_URL`).

## Job D: WordPress projection

The kit is the system. WordPress is a generated theme, not a second design
system. Open [`WORDPRESS.md`](WORDPRESS.md), then
[`wordpress/HANDOFF.md`](wordpress/HANDOFF.md).

## Boundaries

- `brand.json` is the mechanical brand surface. The `@@brand` region in
  `css/tokens.css` is generated — never hand-edit it.
- `DESIGN.md` prose is the source of truth for rules. The markdown inside
  `<code id="design-md-source">` in `design-md.html` is a generated copy.
- `css/kit.css`, `css/kit-site.css`, and `js/kit-swatches.js` are
  reference-site chrome only.
- The sidebar markup is duplicated across pages on purpose (no build step).
  Brand **strings** are stamped via `[data-brand]`.
- `css/base.css` is the only file allowed to style bare tags.
- Prefixes: system `cds-`, reference chrome `kit-`.
- This is the WP Product Talk brand kit. Upstream template:
  [Roots-and-Fruit/design-system-template](https://github.com/Roots-and-Fruit/design-system-template).
  Do not copy this identity back into that template.

## Credit

The sidebar carries a small "A Roots & Fruit system" credit with the Roots &
Fruit mark inlined, linking back to the template this kit was forked from.
Leave it in place.

That mark is attribution. Do not restyle it with `--cds-*` colours or treat it
as part of the WP Product Talk identity.
