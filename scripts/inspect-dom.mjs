#!/usr/bin/env node
/**
 * Fast semantic DOM, bounding-box, computed-style, and overlap inspector for
 * agentic CSS iteration (ported from WP Rig .ai/tools/inspect.js).
 *
 * Usage:
 *   node scripts/inspect-dom.mjs --url / --selector ".wppt-home-hero, .cds-listen"
 *   node scripts/inspect-dom.mjs --url /episodes/ --selector ".wppt-ep-lead" --viewport "mobile,desktop"
 *   node scripts/inspect-dom.mjs --url /articles/ --selector ".wppt-card--lead" --screenshot
 */

import { execSync } from "node:child_process";
import { existsSync, mkdirSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath, pathToFileURL } from "node:url";

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = join(__dirname, "..");

async function loadChromium() {
  for (const mod of ["@playwright/test", "playwright"]) {
    try {
      const m = await import(mod);
      if (m.chromium) return m.chromium;
    } catch {
      // Try next or global fallback
    }
  }
  try {
    const globalRoot = execSync("npm root -g", { encoding: "utf8" }).trim();
    const cliPlaywright = join(
      globalRoot,
      "@playwright",
      "cli",
      "node_modules",
      "playwright",
      "index.mjs",
    );
    if (existsSync(cliPlaywright)) {
      const m = await import(pathToFileURL(cliPlaywright).href);
      if (m.chromium) return m.chromium;
    }
  } catch {
    // Ignore
  }
  throw new Error("Could not resolve Playwright chromium (checked local node_modules and global @playwright/cli).");
}

const VIEWPORT_PRESETS = {
  mobile: { width: 375, height: 667 },
  tablet: { width: 782, height: 1024 },
  desktop: { width: 1280, height: 800 },
};

function getArg(args, flag, fallback = "") {
  const eq = args.find((a) => a.startsWith(`${flag}=`));
  if (eq) return eq.slice(flag.length + 1);
  const idx = args.indexOf(flag);
  if (idx !== -1 && args[idx + 1] && !args[idx + 1].startsWith("--")) {
    return args[idx + 1];
  }
  return fallback;
}

async function main() {
  const args = process.argv.slice(2);
  const urlArg = getArg(args, "--url", "/");
  const selectorArg = getArg(args, "--selector", "");
  const viewportArg = getArg(args, "--viewport", getArg(args, "--viewports", ""));
  const hoverArg = getArg(args, "--hover", "");
  const screenshot = args.includes("--screenshot");

  if (!selectorArg) {
    console.error(
      JSON.stringify({
        error:
          'Missing --selector argument. Example: node scripts/inspect-dom.mjs --url / --selector ".wppt-home-hero"',
      }),
    );
    process.exit(1);
  }

  const baseUrl = (
    process.env.CDS_WP_BASE_URL || "https://wppt.wp.local"
  ).replace(/\/+$/, "");
  const targetUrl =
    urlArg.startsWith("http://") || urlArg.startsWith("https://")
      ? urlArg
      : `${baseUrl}${urlArg.startsWith("/") ? urlArg : `/${urlArg}`}`;

  const selectors = selectorArg
    .split(",")
    .map((s) => s.trim())
    .filter(Boolean);
  const viewports = viewportArg
    ? viewportArg
        .split(",")
        .map((v) => v.trim().toLowerCase())
        .filter(Boolean)
    : ["desktop"];

  const chromium = await loadChromium();
  const browser = await chromium.launch();
  const context = await browser.newContext({ ignoreHTTPSErrors: true });
  const page = await context.newPage();
  page.setDefaultTimeout(6000);

  try {
    await page.goto(targetUrl, { waitUntil: "domcontentloaded" });
    const results = {};

    for (const vpName of viewports) {
      let width = 1280;
      let height = 800;
      if (VIEWPORT_PRESETS[vpName]) {
        width = VIEWPORT_PRESETS[vpName].width;
        height = VIEWPORT_PRESETS[vpName].height;
      } else if (vpName.includes("x")) {
        const [w, h] = vpName.split("x").map(Number);
        if (w) width = w;
        if (h) height = h;
      } else if (!Number.isNaN(Number(vpName))) {
        width = Number(vpName);
      }

      await page.setViewportSize({ width, height });
      await page.waitForTimeout(200);

      if (hoverArg) {
        for (const hSel of hoverArg
          .split(",")
          .map((s) => s.trim())
          .filter(Boolean)) {
          const hoverEl = page.locator(hSel).first();
          if ((await hoverEl.count()) > 0) {
            await hoverEl.hover();
            await page.waitForTimeout(200);
          }
        }
      }

      results[vpName] = {};

      for (const sel of selectors) {
        const element = page.locator(sel).first();
        if ((await element.count()) === 0) {
          results[vpName][sel] = { error: `Element not found: ${sel}` };
          continue;
        }

        const layoutData = await element.evaluate((el) => {
          const rect = el.getBoundingClientRect();
          const style = window.getComputedStyle(el);
          const prev = el.previousElementSibling;
          const next = el.nextElementSibling;
          const prevRect = prev ? prev.getBoundingClientRect() : null;
          const nextRect = next ? next.getBoundingClientRect() : null;
          const observations = [];

          const parent = el.parentElement;
          if (parent) {
            const parentRect = parent.getBoundingClientRect();
            if (rect.left < parentRect.left - 1 || rect.right > parentRect.right + 1) {
              observations.push(
                `Horizontal boundary overflow relative to parent <${parent.tagName.toLowerCase()}>`,
              );
            }
            if (rect.top < parentRect.top - 1 || rect.bottom > parentRect.bottom + 1) {
              observations.push(
                `Vertical boundary overflow relative to parent <${parent.tagName.toLowerCase()}>`,
              );
            }
          }

          if (prev && prevRect) {
            const overlapsPrev = !(
              rect.right <= prevRect.left ||
              rect.left >= prevRect.right ||
              rect.bottom <= prevRect.top ||
              rect.top >= prevRect.bottom
            );
            if (overlapsPrev) {
              observations.push(
                `Overlaps preceding sibling <${prev.tagName.toLowerCase()}>`,
              );
            }
          }

          if (next && nextRect) {
            const overlapsNext = !(
              rect.right <= nextRect.left ||
              rect.left >= nextRect.right ||
              rect.bottom <= nextRect.top ||
              rect.top >= nextRect.bottom
            );
            if (overlapsNext) {
              observations.push(
                `Overlaps succeeding sibling <${next.tagName.toLowerCase()}>`,
              );
            }
          }

          return {
            tagName: el.tagName.toLowerCase(),
            id: el.id || undefined,
            classList: Array.from(el.classList),
            rect: {
              width: Math.round(rect.width * 100) / 100,
              height: Math.round(rect.height * 100) / 100,
              top: Math.round(rect.top * 100) / 100,
              left: Math.round(rect.left * 100) / 100,
              bottom: Math.round(rect.bottom * 100) / 100,
              right: Math.round(rect.right * 100) / 100,
            },
            typography: {
              fontFamily: style.fontFamily,
              fontSize: style.fontSize,
              fontWeight: style.fontWeight,
              lineHeight: style.lineHeight,
              color: style.color,
            },
            surface: {
              backgroundColor: style.backgroundColor,
              borderRadius: style.borderRadius,
              display: style.display,
              position: style.position,
            },
            spacing: {
              margin: style.margin,
              padding: style.padding,
              gap: style.gap,
            },
            siblingProximity: {
              distanceToPrevSibling: prevRect
                ? Math.round((rect.top - prevRect.bottom) * 100) / 100
                : null,
              distanceToNextSibling: nextRect
                ? Math.round((nextRect.top - rect.bottom) * 100) / 100
                : null,
            },
            layoutObservations: observations,
          };
        });

        if (screenshot) {
          const outDir = join(root, "wordpress", "inspect");
          if (!existsSync(outDir)) mkdirSync(outDir, { recursive: true });
          const safe = sel.replace(/[^a-z0-9]+/gi, "_").replace(/^_+|_+$/g, "");
          const shotPath = join(outDir, `inspect_${safe}_${vpName}.png`);
          await element.screenshot({ path: shotPath });
          layoutData.screenshotPath = shotPath;
        }

        results[vpName][sel] = layoutData;
      }
    }

    if (!viewportArg && selectors.length === 1) {
      console.log(JSON.stringify(results.desktop[selectors[0]], null, 2));
    } else if (!viewportArg) {
      console.log(JSON.stringify(results.desktop, null, 2));
    } else {
      console.log(JSON.stringify(results, null, 2));
    }
  } finally {
    await browser.close();
  }
}

main().catch((err) => {
  console.error(JSON.stringify({ error: err.message || String(err) }));
  process.exit(1);
});
