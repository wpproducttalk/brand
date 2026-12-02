import assert from "node:assert/strict";
import test from "node:test";
import {
  validateThemeBlockFile,
  verifyThemeJsonPresets,
} from "./lib/validate-blocks.mjs";

test("core/paragraph with custom className passes (no WP Rig supports.className false positive)", () => {
  const html = `<!-- wp:paragraph {"className":"cds-lede"} -->\n<p class="cds-lede">Hello</p>\n<!-- /wp:paragraph -->`;
  assert.deepEqual(validateThemeBlockFile(html, "patterns/test.php"), []);
});

test("core/heading with deprecated top-level textAlign fails", () => {
  const html = `<!-- wp:heading {"textAlign":"center","level":2} -->\n<h2 class="wp-block-heading has-text-align-center">Title</h2>\n<!-- /wp:heading -->`;
  const errs = validateThemeBlockFile(html, "patterns/test.php");
  assert.equal(errs.length > 0, true);
  assert.match(errs[0], /deprecated "textAlign"/);
});

test("HTML custom class missing from block comment className fails", () => {
  const html = `<!-- wp:group {"className":"cds-box"} -->\n<div class="wp-block-group cds-box extra-class"></div>\n<!-- /wp:group -->`;
  const errs = validateThemeBlockFile(html, "patterns/test.php");
  assert.equal(errs.length, 1);
  assert.match(errs[0], /custom class "extra-class" missing from block comment className/);
});

test("Core preset collision fails verifyThemeJsonPresets", () => {
  const errs = verifyThemeJsonPresets({
    settings: {
      color: { palette: [{ slug: "vivid-red", color: "#f00" }] },
      typography: { fontSizes: [{ slug: "x-large", size: "2rem" }] },
    },
  });
  assert.equal(errs.length, 2);
});
