#!/usr/bin/env node
/**
 * Copy wordpress/cds into a WordPress themes directory.
 *
 *   node scripts/sync-theme.mjs --dest "C:/path/to/wp-content/themes/<slug>"
 *
 * <slug> comes from brand-defaults.json (Example Brand → example-brand).
 * A dest folder named cds is retargeted to that slug, so a resync updates
 * the brand theme instead of writing a second CDS copy.
 * Passing the themes directory (…/wp-content/themes) appends the slug.
 *
 * Destination is required. Do not hardcode a local Studio path in this file.
 *
 * When WordPress at CDS_WP_BASE_URL (default http://localhost:8893) is up,
 * runs `npm run test:wp` after the copy, one worker at a time.
 * Pass --skip-test to copy only.
 */

import { cpSync, existsSync, readFileSync } from "node:fs";
import { spawnSync } from "node:child_process";
import { basename, dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = join(__dirname, "..");
const source = join(root, "wordpress", "cds");
const argv = process.argv.slice(2);

function destFromArgs(list) {
  const flag = list.indexOf("--dest");
  if (flag !== -1 && list[flag + 1]) return list[flag + 1];
  if (process.env.CDS_WP_THEME_DEST) return process.env.CDS_WP_THEME_DEST;
  return "";
}

function skipTest(list) {
  return list.includes("--skip-test");
}

function installSlug() {
  const path = join(source, "brand-defaults.json");
  if (!existsSync(path)) {
    console.error("Missing brand-defaults.json. Run npm run compile:wordpress first.");
    process.exit(1);
  }
  let data;
  try {
    data = JSON.parse(readFileSync(path, "utf8"));
  } catch (error) {
    console.error(`brand-defaults.json is not valid JSON: ${error.message}`);
    process.exit(1);
  }
  if (!data.slug || !/^[a-z][a-z0-9-]*$/.test(data.slug)) {
    console.error("brand-defaults.json has no install slug. Recompile.");
    process.exit(1);
  }
  return data.slug;
}

function resolveDest(dest, slug) {
  const trimmed = dest.replace(/[\\/]+$/, "");
  const base = basename(trimmed);
  if (base.toLowerCase() === "themes") {
    const next = join(trimmed, slug);
    console.log(`Themes directory given. Installing as ${next}`);
    return next;
  }
  if (base === "cds" && slug !== "cds") {
    const next = join(dirname(trimmed), slug);
    console.log(`Brand slug is ${slug}. Updating ${next} instead of a cds folder.`);
    return next;
  }
  if (base !== slug) {
    console.log(
      `Destination folder is ${base}. Theme Name still comes from brand.json (slug ${slug}).`,
    );
  }
  return trimmed;
}

async function wpIsUp(base) {
  try {
    const res = await fetch(base, { signal: AbortSignal.timeout(2500) });
    return res.status < 500;
  } catch {
    return false;
  }
}

function findWpRoot(themeDest) {
  let cur = resolve(themeDest);
  for (let i = 0; i < 6; i++) {
    if (existsSync(join(cur, "wp-settings.php")) || existsSync(join(cur, "wp-config.php"))) {
      return cur;
    }
    const next = dirname(cur);
    if (next === cur) break;
    cur = next;
  }
  return "";
}

/**
 * Warn when Site Editor database posts (wp_template, wp_template_part, or
 * non-empty wp_global_styles) shadow the synced theme files on disk.
 * Pass --clean-db-overrides to remove DB overrides for the target theme slug.
 */
function checkSiteEditorDatabaseShadows(themeDest, slug, cleanOverrides) {
  const wpRoot = findWpRoot(themeDest);
  if (!wpRoot) return;
  const phar = join(wpRoot, "wp-cli.phar");

  const phpCode = `<?php
$slug = ${JSON.stringify(slug)};
$clean = ${cleanOverrides ? "true" : "false"};
$posts = get_posts(array(
  "post_type" => array("wp_template", "wp_template_part", "wp_global_styles"),
  "post_status" => array("publish", "draft"),
  "numberposts" => -1,
));
$shadows = array();
foreach ($posts as $p) {
  $terms = wp_get_post_terms($p->ID, "wp_theme", array("fields" => "slugs"));
  if (!is_array($terms) || !in_array($slug, $terms, true)) continue;
  if ($p->post_type === "wp_global_styles") {
    $decoded = json_decode((string)$p->post_content, true);
    $has_styles = !empty($decoded["styles"]) || !empty($decoded["settings"]);
    if (!$has_styles) continue;
  }
  if ($clean) {
    if ($p->post_type === "wp_global_styles") {
      wp_update_post(array("ID" => $p->ID, "post_content" => "{\\"version\\": 3, \\"isGlobalStylesUserThemeJSON\\": true }"));
    } else {
      wp_delete_post($p->ID, true);
    }
  }
  $shadows[] = array("ID" => $p->ID, "type" => $p->post_type, "slug" => $p->post_name);
}
echo json_encode(array("cleaned" => $clean, "shadows" => $shadows));
`;

  const res = existsSync(phar)
    ? spawnSync("php", [phar, "eval-file", "-"], {
        cwd: wpRoot,
        input: phpCode,
        encoding: "utf8",
        timeout: 8000,
      })
    : spawnSync("studio", ["wp", "--path", wpRoot, "eval-file", "-"], {
        cwd: wpRoot,
        input: phpCode,
        encoding: "utf8",
        shell: true,
        timeout: 12000,
      });
  if (res.status !== 0 || !res.stdout) return;
  try {
    const cleanOut = res.stdout.replace(/╭─[\s\S]*?─╯\r?\n?/g, "").trim();
    const jsonLine = cleanOut.split(/\r?\n/).find((l) => l.trim().startsWith("{"));
    if (!jsonLine) return;
    const out = JSON.parse(jsonLine.trim());
    if (Array.isArray(out.shadows) && out.shadows.length > 0) {
      const list = out.shadows.map((s) => `${s.type}:${s.slug} (#${s.ID})`).join(", ");
      if (out.cleaned) {
        console.log(`Cleaned ${out.shadows.length} Site Editor DB override(s) for ${slug}: ${list}`);
      } else {
        console.warn(
          `Warning: ${out.shadows.length} Site Editor DB override(s) in WordPress are shadowing ${slug} disk files: ${list}.\n` +
            `  Re-run sync-theme with --clean-db-overrides to reset them to theme files.`,
        );
      }
    } else {
      console.log(`Verified 0 Site Editor DB overrides shadowing ${slug}.`);
    }
  } catch {
    // Non-fatal if WP-CLI output had extra notices
  }
}

const requested = destFromArgs(argv);
if (!requested) {
  console.error("Pass --dest <wp-content/themes/<slug>> or set CDS_WP_THEME_DEST.");
  process.exit(1);
}
if (!existsSync(source)) {
  console.error("Missing wordpress/cds. Run npm run compile:wordpress first.");
  process.exit(1);
}

const slug = installSlug();
const dest = resolveDest(requested, slug);
cpSync(source, dest, { recursive: true });
console.log(`Copied wordpress/cds → ${dest}`);
checkSiteEditorDatabaseShadows(dest, slug, argv.includes("--clean-db-overrides"));

if (skipTest(argv)) {
  process.exit(0);
}

const base = process.env.CDS_WP_BASE_URL || "http://localhost:8893";
const up = await wpIsUp(base);
if (!up) {
  console.log(`Skipped test:wp (${base} not reachable).`);
  process.exit(0);
}

const result = spawnSync("npm", ["run", "test:wp", "--", "--workers=1"], {
  cwd: root,
  stdio: "inherit",
  shell: true,
  env: { ...process.env, CDS_WP_BASE_URL: base },
});
process.exit(result.status === null ? 1 : result.status);
