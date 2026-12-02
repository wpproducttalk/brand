/**
 * Static Gutenberg block markup, Core preset collision, and CSS specificity
 * checks ported from WP Rig 3.5 (without WP Rig's supports.className bug).
 */
import { existsSync, readdirSync, readFileSync } from "node:fs";
import { basename, join, relative } from "node:path";

/**
 * Core default preset slugs that silently collide if a theme leaves default
 * presets enabled or accidentally reuses a Core default name.
 */
const CORE_DEFAULT_COLOR_SLUGS = new Set([
  "black",
  "cyan-bluish-gray",
  "white",
  "pale-pink",
  "vivid-red",
  "luminous-vivid-orange",
  "luminous-vivid-amber",
  "light-green-cyan",
  "vivid-green-cyan",
  "pale-cyan-blue",
  "vivid-cyan-blue",
  "vivid-purple",
]);

const CORE_DEFAULT_FONT_SIZE_SLUGS = new Set([
  "small",
  "medium",
  "large",
  "x-large",
  "xx-large",
]);

/**
 * Attributes WordPress Core injects globally across blocks even when not listed
 * in an individual block's `block.json` `attributes` map.
 */
const GLOBAL_BLOCK_ATTRIBUTES = new Set([
  "align",
  "anchor",
  "ariaLabel",
  "backgroundColor",
  "borderColor",
  "className",
  "fontFamily",
  "fontSize",
  "gradient",
  "layout",
  "lock",
  "metadata",
  "style",
  "tagName",
  "textColor",
]);

/**
 * Core block schema table (WordPress 7.1 wp-includes/blocks block.json files)
 * so verify-wordpress.mjs runs fast and deterministically even outside a WP
 * checkout. Note: core/paragraph and core/list-item set supports.className
 * to false (which suppresses .wp-block-paragraph), NOT customClassName: false.
 */
const CORE_BLOCK_SCHEMAS = {
  "core/avatar": {
    anchor: true,
    customClassName: true,
    attributes: ["size", "isLink", "linkTarget", "userId"],
  },
  "core/button": {
    anchor: true,
    customClassName: true,
    tagName: "div",
    attributes: [
      "tagName",
      "type",
      "textAlign",
      "url",
      "title",
      "text",
      "linkTarget",
      "rel",
      "placeholder",
      "backgroundColor",
      "textColor",
      "gradient",
      "width",
    ],
  },
  "core/buttons": {
    anchor: true,
    customClassName: true,
    tagName: "div",
    attributes: [],
  },
  "core/code": {
    anchor: true,
    customClassName: true,
    tagName: "pre",
    attributes: ["content"],
  },
  "core/column": {
    anchor: true,
    customClassName: true,
    tagName: "div",
    attributes: ["verticalAlignment", "width", "allowedBlocks", "templateLock"],
  },
  "core/comment-author-name": {
    anchor: true,
    customClassName: true,
    attributes: ["isLink", "linkTarget"],
  },
  "core/comment-content": {
    anchor: true,
    customClassName: true,
    attributes: [],
  },
  "core/comment-date": {
    anchor: true,
    customClassName: true,
    attributes: ["format", "isLink"],
  },
  "core/comment-reply-link": {
    anchor: true,
    customClassName: true,
    attributes: [],
  },
  "core/comment-template": {
    anchor: true,
    customClassName: true,
    attributes: [],
  },
  "core/comments": {
    anchor: true,
    customClassName: true,
    tagName: "div",
    attributes: ["tagName", "legacy"],
  },
  "core/comments-pagination": {
    anchor: true,
    customClassName: true,
    attributes: ["paginationArrow"],
  },
  "core/comments-pagination-next": {
    anchor: true,
    customClassName: true,
    attributes: ["label"],
  },
  "core/comments-pagination-numbers": {
    anchor: true,
    customClassName: true,
    attributes: [],
  },
  "core/comments-pagination-previous": {
    anchor: true,
    customClassName: true,
    attributes: ["label"],
  },
  "core/comments-title": {
    anchor: true,
    customClassName: true,
    attributes: ["showPostTitle", "showCommentsCount", "level", "levelOptions"],
  },
  "core/post-comments-form": {
    anchor: true,
    customClassName: true,
    attributes: [],
  },
  "core/columns": {
    anchor: true,
    customClassName: true,
    tagName: "div",
    attributes: ["verticalAlignment", "isStackedOnMobile", "templateLock"],
  },
  "core/details": {
    anchor: true,
    customClassName: true,
    tagName: "details",
    attributes: ["showContent", "summary", "name", "placeholder"],
  },
  "core/group": {
    anchor: true,
    customClassName: true,
    attributes: ["tagName", "templateLock", "allowedBlocks"],
  },
  "core/heading": {
    anchor: true,
    customClassName: true,
    attributes: ["content", "level", "levelOptions", "placeholder", "direction"],
    deprecatedAttributes: {
      textAlign: 'Use "style":{"typography":{"textAlign":"..."}} instead of top-level "textAlign" on core/heading.',
    },
  },
  "core/html": {
    anchor: false,
    customClassName: false,
    attributes: ["content"],
  },
  "core/image": {
    anchor: true,
    customClassName: true,
    tagName: "figure",
    attributes: [
      "blob",
      "url",
      "alt",
      "caption",
      "lightbox",
      "title",
      "href",
      "rel",
      "linkClass",
      "id",
      "width",
      "height",
      "aspectRatio",
      "scale",
      "sizeSlug",
      "linkDestination",
      "linkTarget",
    ],
  },
  "core/list": {
    anchor: true,
    customClassName: true,
    attributes: ["ordered", "values", "type", "start", "reversed", "placeholder"],
  },
  "core/list-item": {
    anchor: true,
    customClassName: true,
    tagName: "li",
    attributes: ["placeholder", "content"],
  },
  "core/navigation": {
    anchor: false,
    customClassName: true,
    attributes: [
      "ref",
      "textColor",
      "customTextColor",
      "rgbTextColor",
      "backgroundColor",
      "customBackgroundColor",
      "rgbBackgroundColor",
      "showSubmenuIcon",
      "openSubmenusOnClick",
      "overlayMenu",
      "icon",
      "hasIcon",
      " __unstableLocation",
      "overlayBackgroundColor",
      "customOverlayBackgroundColor",
      "overlayTextColor",
      "customOverlayTextColor",
      "maxNestingLevel",
      "templateLock",
    ],
  },
  "core/navigation-link": {
    anchor: false,
    customClassName: true,
    attributes: [
      "label",
      "type",
      "description",
      "rel",
      "id",
      "opensInNewTab",
      "url",
      "title",
      "kind",
      "isTopLevelLink",
    ],
  },
  "core/navigation-submenu": {
    anchor: false,
    customClassName: true,
    attributes: [
      "label",
      "type",
      "description",
      "rel",
      "id",
      "opensInNewTab",
      "url",
      "title",
      "kind",
      "isTopLevelItem",
    ],
  },
  "core/paragraph": {
    anchor: true,
    customClassName: true,
    tagName: "p",
    attributes: ["align", "content", "dropCap", "placeholder", "direction"],
  },
  "core/pattern": {
    anchor: false,
    customClassName: false,
    attributes: ["slug"],
  },
  "core/post-author-name": {
    anchor: false,
    customClassName: true,
    attributes: ["textAlign", "isLink", "linkTarget"],
  },
  "core/post-content": {
    anchor: false,
    customClassName: true,
    attributes: ["tagName"],
  },
  "core/post-date": {
    anchor: false,
    customClassName: true,
    attributes: ["textAlign", "format", "isLink", "displayType"],
  },
  "core/post-excerpt": {
    anchor: false,
    customClassName: true,
    attributes: ["textAlign", "moreText", "showMoreOnNewLine", "excerptLength"],
  },
  "core/post-featured-image": {
    anchor: false,
    customClassName: true,
    attributes: [
      "isLink",
      "aspectRatio",
      "width",
      "height",
      "scale",
      "sizeSlug",
      "rel",
      "linkTarget",
      "overlayColor",
      "customOverlayColor",
      "dimRatio",
      "gradient",
      "customGradient",
      "useFirstImageFromPost",
    ],
  },
  "core/post-template": {
    anchor: true,
    customClassName: true,
    attributes: [],
  },
  "core/post-terms": {
    anchor: false,
    customClassName: true,
    attributes: ["term", "textAlign", "separator", "prefix", "suffix"],
  },
  "core/post-title": {
    anchor: false,
    customClassName: true,
    attributes: ["textAlign", "level", "levelOptions", "isLink", "rel", "linkTarget"],
  },
  "core/preformatted": {
    anchor: true,
    customClassName: true,
    tagName: "pre",
    attributes: ["content"],
  },
  "core/query": {
    anchor: false,
    customClassName: true,
    attributes: [
      "queryId",
      "query",
      "tagName",
      "displayLayout",
      "namespace",
      "enhancedPagination",
    ],
  },
  "core/query-no-results": {
    anchor: false,
    customClassName: true,
    attributes: [],
  },
  "core/query-pagination": {
    anchor: false,
    customClassName: true,
    attributes: ["paginationArrow", "showLabel"],
  },
  "core/query-pagination-next": {
    anchor: false,
    customClassName: true,
    attributes: ["label"],
  },
  "core/query-pagination-numbers": {
    anchor: false,
    customClassName: true,
    attributes: ["midSize"],
  },
  "core/query-pagination-previous": {
    anchor: false,
    customClassName: true,
    attributes: ["label"],
  },
  "core/query-title": {
    anchor: false,
    customClassName: true,
    attributes: ["type", "textAlign", "level", "levelOptions", "showPrefix"],
  },
  "core/quote": {
    anchor: true,
    customClassName: true,
    tagName: "blockquote",
    attributes: ["value", "citation", "textAlign"],
  },
  "core/read-more": {
    anchor: false,
    customClassName: true,
    attributes: ["content", "linkTarget"],
  },
  "core/separator": {
    anchor: true,
    customClassName: true,
    tagName: "hr",
    attributes: ["opacity", "tagName"],
  },
  "core/site-logo": {
    anchor: false,
    customClassName: true,
    attributes: ["width", "isLink", "linkTarget", "shouldSyncIcon"],
  },
  "core/site-tagline": {
    anchor: true,
    customClassName: true,
    attributes: ["textAlign", "level", "levelOptions"],
  },
  "core/site-title": {
    anchor: true,
    customClassName: true,
    attributes: ["level", "levelOptions", "textAlign", "isLink", "linkTarget"],
  },
  "core/social-link": {
    anchor: false,
    customClassName: true,
    attributes: ["url", "service", "label", "rel"],
  },
  "core/social-links": {
    anchor: true,
    customClassName: true,
    attributes: [
      "iconColor",
      "customIconColor",
      "iconColorValue",
      "iconBackgroundColor",
      "customIconBackgroundColor",
      "iconBackgroundColorValue",
      "openInNewTab",
      "showLabels",
      "size",
    ],
  },
  "core/spacer": {
    anchor: true,
    customClassName: true,
    attributes: ["height", "width"],
  },
  "core/table": {
    anchor: true,
    customClassName: true,
    tagName: "figure",
    attributes: ["hasFixedLayout", "caption", "head", "body", "foot"],
  },
  "core/template-part": {
    anchor: false,
    customClassName: true,
    attributes: ["slug", "theme", "tagName", "area"],
  },
  "core/term-description": {
    anchor: false,
    customClassName: true,
    attributes: ["textAlign"],
  },
};

const BLOCK_OPEN_REGEX =
  /<!--\s*wp:([a-z0-9-]+\/?[a-z0-9-]+)(?:\s+(\{[\s\S]*?\}))?\s*(\/)?-->/g;

/**
 * Neutralize safe inline PHP expressions inside pattern block comments or HTML
 * class attributes so JSON/class parsing works on dynamic PHP pattern files.
 */
function neutralizePhp(str) {
  return String(str).replace(/<\?php[\s\S]*?\?>/g, "__CDS_PHP__");
}

/**
 * Inspect the first HTML opening tag immediately following a non-void block
 * opening comment and return its tag name and static class tokens.
 */
function parseImmediateOpeningTag(content, fromIndex) {
  const slice = content.slice(fromIndex, fromIndex + 600);
  const cleaned = slice.replace(/^\s*(?:<\?php[\s\S]*?\?>\s*)*/, "");
  if (cleaned.startsWith("<!--")) return null;
  const tagMatch = cleaned.match(/^<\s*([a-zA-Z0-9:-]+)([\s\S]*?)>/);
  if (!tagMatch) return null;
  const tagName = tagMatch[1].toLowerCase();
  const rawAttrs = neutralizePhp(tagMatch[2]);
  const classMatch = rawAttrs.match(/\bclass\s*=\s*(["'])([\s\S]*?)\1/i);
  const classes = classMatch
    ? classMatch[2]
        .split(/\s+/)
        .map((token) => token.trim())
        .filter((token) => token && !token.includes("__CDS_PHP__"))
    : [];
  const idMatch = rawAttrs.match(/\bid\s*=\s*(["'])([\s\S]*?)\1/i);
  const id = idMatch ? idMatch[2].trim() : "";
  const hasAriaHidden = /\baria-hidden\s*=/i.test(rawAttrs);
  return { tagName, classes, id, hasAriaHidden };
}

/**
 * Validate a single template, part, or pattern file's block comments and
 * immediate HTML tags against Core block schemas.
 */
export function validateThemeBlockFile(content, relPath) {
  const errors = [];
  BLOCK_OPEN_REGEX.lastIndex = 0;
  let match;

  while ((match = BLOCK_OPEN_REGEX.exec(content)) !== null) {
    const rawName = match[1];
    const blockName = rawName.includes("/") ? rawName : `core/${rawName}`;
    const attrStr = match[2];
    const isSelfClosing = Boolean(match[3]);
    const line = content.slice(0, match.index).split("\n").length;
    const loc = `${relPath}:${line}`;

    const schema = CORE_BLOCK_SCHEMAS[blockName];
    if (!schema) {
      errors.push(`${loc} uses unknown or unregistered block "${blockName}"`);
      continue;
    }

    let attrs = {};
    if (attrStr) {
      const neutralized = neutralizePhp(attrStr);
      try {
        attrs = JSON.parse(neutralized);
      } catch (err) {
        errors.push(
          `${loc} invalid JSON in ${blockName} block comment: ${err.message}`,
        );
        continue;
      }
    }

    if (attrs.className && schema.customClassName === false) {
      errors.push(
        `${loc} ${blockName} sets className="${attrs.className}" but customClassName is false`,
      );
    }
    if (attrs.anchor && schema.anchor === false) {
      errors.push(
        `${loc} ${blockName} sets anchor="${attrs.anchor}" but anchor support is false`,
      );
    }

    if (schema.deprecatedAttributes) {
      for (const [depKey, hint] of Object.entries(schema.deprecatedAttributes)) {
        if (Object.prototype.hasOwnProperty.call(attrs, depKey)) {
          errors.push(`${loc} ${blockName} uses deprecated "${depKey}". ${hint}`);
        }
      }
    }

    const declared = new Set(schema.attributes || []);
    for (const key of Object.keys(attrs)) {
      if (GLOBAL_BLOCK_ATTRIBUTES.has(key) || declared.has(key)) continue;
      errors.push(
        `${loc} ${blockName} defines unlisted attribute "${key}"`,
      );
    }

    if (isSelfClosing || blockName === "core/html") continue;

    const afterIndex = match.index + match[0].length;
    const tagInfo = parseImmediateOpeningTag(content, afterIndex);
    if (!tagInfo) continue;

    if (blockName === "core/heading") {
      const level = Number(attrs.level ?? 2);
      const expectedTag = `h${level}`;
      if (tagInfo.tagName !== expectedTag) {
        errors.push(
          `${loc} core/heading has level=${level} but HTML tag is <${tagInfo.tagName}>`,
        );
      }
    } else if (blockName === "core/list") {
      const expectedTag = attrs.ordered ? "ol" : "ul";
      if (tagInfo.tagName !== expectedTag) {
        errors.push(
          `${loc} core/list ordered=${Boolean(attrs.ordered)} but HTML tag is <${tagInfo.tagName}>`,
        );
      }
    } else if (schema.tagName && tagInfo.tagName !== schema.tagName) {
      errors.push(
        `${loc} ${blockName} expected <${schema.tagName}> but found <${tagInfo.tagName}>`,
      );
    }

    const attrClasses = String(attrs.className || "")
      .split(/\s+/)
      .map((c) => neutralizePhp(c).trim())
      .filter((c) => c && !c.includes("__CDS_PHP__"));

    const tagClassSet = new Set(tagInfo.classes);
    for (const c of attrClasses) {
      if (!tagClassSet.has(c)) {
        errors.push(
          `${loc} ${blockName} comment className "${c}" is missing on <${tagInfo.tagName}> class attribute`,
        );
      }
    }

    const attrClassSet = new Set(attrClasses);
    for (const c of tagInfo.classes) {
      if (/^(wp-block-|wp-element-|has-|align|is-layout-|size-)/.test(c)) {
        continue;
      }
      if (!attrClassSet.has(c)) {
        errors.push(
          `${loc} ${blockName} HTML tag <${tagInfo.tagName}> has custom class "${c}" missing from block comment className`,
        );
      }
    }

    const expectedAnchor = String(attrs.anchor || "").trim();
    if (tagInfo.id && !tagInfo.id.includes("__CDS_PHP__") && tagInfo.id !== expectedAnchor) {
      errors.push(
        `${loc} ${blockName} HTML tag <${tagInfo.tagName}> has id="${tagInfo.id}" but block comment anchor is "${expectedAnchor}"`,
      );
    } else if (expectedAnchor && !expectedAnchor.includes("__CDS_PHP__") && tagInfo.id !== expectedAnchor) {
      errors.push(
        `${loc} ${blockName} comment sets anchor="${expectedAnchor}" but <${tagInfo.tagName}> id is "${tagInfo.id}"`,
      );
    }

    if (tagInfo.hasAriaHidden && blockName !== "core/spacer") {
      errors.push(
        `${loc} ${blockName} HTML tag <${tagInfo.tagName}> sets aria-hidden, which ${blockName} save() does not serialize (causes invalid block in Site Editor)`,
      );
    }

    if (blockName === "core/list") {
      const closeIdx = content.indexOf("<!-- /wp:list -->", afterIndex);
      if (closeIdx !== -1) {
        const listBody = content.slice(afterIndex, closeIdx);
        if (/<li[\s>]/.test(listBody) && !listBody.includes("<!-- wp:list-item")) {
          errors.push(
            `${loc} core/list contains <li> without <!-- wp:list-item --> inner blocks (causes invalid block in Site Editor)`,
          );
        }
      }
    }
  }

  return errors;
}

/**
 * Validate all templates, parts, and patterns in the compiled theme directory.
 */
export function verifyAllThemeBlocks(root) {
  const errors = [];
  const themeDir = join(root, "wordpress/cds");
  const targets = [
    ["templates", ".html"],
    ["parts", ".html"],
    ["patterns", ".php"],
  ];

  for (const [sub, ext] of targets) {
    const dir = join(themeDir, sub);
    if (!existsSync(dir)) continue;
    for (const name of readdirSync(dir)) {
      if (!name.endsWith(ext)) continue;
      const abs = join(dir, name);
      const rel = relative(root, abs).replace(/\\/g, "/");
      let raw = readFileSync(abs, "utf8");
      if (ext === ".php") {
        const idx = raw.indexOf("<!--");
        raw = idx !== -1 ? raw.slice(idx) : "";
      }
      errors.push(...validateThemeBlockFile(raw, rel));
    }
  }

  return errors;
}

/**
 * Check `theme.json` preset slugs for kebab-case compliance and Core default
 * preset slug collisions (WP Rig `theme-json` check).
 */
export function verifyThemeJsonPresets(themeJson) {
  const errors = [];
  if (!themeJson) return errors;

  const KEBAB_SLUG = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
  const palette = themeJson.settings?.color?.palette || [];
  for (const item of palette) {
    if (!KEBAB_SLUG.test(item.slug || "")) {
      errors.push(
        `theme.json color preset slug "${item.slug}" must be lowercase kebab-case`,
      );
    }
    if (CORE_DEFAULT_COLOR_SLUGS.has(item.slug)) {
      errors.push(
        `theme.json color preset slug "${item.slug}" collides with a WordPress Core default slug`,
      );
    }
  }

  const fontSizes = themeJson.settings?.typography?.fontSizes || [];
  for (const item of fontSizes) {
    if (!KEBAB_SLUG.test(item.slug || "")) {
      errors.push(
        `theme.json fontSize preset slug "${item.slug}" must be lowercase kebab-case`,
      );
    }
    if (CORE_DEFAULT_FONT_SIZE_SLUGS.has(item.slug)) {
      errors.push(
        `theme.json fontSize preset slug "${item.slug}" collides with a WordPress Core default slug`,
      );
    }
  }

  return errors;
}

/**
 * Enforce CSS hygiene on kit and theme stylesheets:
 * - Zero `!important` in shared kit CSS (`css/tokens.css`, `css/layouts.css`, `css/components.css`).
 * - Zero ID selectors (`#foo`) in kit or theme stylesheets.
 * - Track `!important` ceilings in theme-only `block-styles.css` and `site-chrome.css`
 *   so specificity debt cannot grow silently.
 */
export function verifyCssSpecificity(root) {
  const errors = [];

  const kitFiles = ["css/tokens.css", "css/layouts.css", "css/components.css"];
  for (const rel of kitFiles) {
    const abs = join(root, rel);
    if (!existsSync(abs)) continue;
    const raw = readFileSync(abs, "utf8").replace(/\/\*[\s\S]*?\*\//g, "");
    const importantCount = (raw.match(/!important/g) || []).length;
    if (importantCount > 0) {
      errors.push(
        `${rel} contains ${importantCount} !important declaration(s); shared kit CSS must have 0`,
      );
    }
    const idSel = findIdSelectors(raw);
    if (idSel.length > 0) {
      errors.push(
        `${rel} uses ID selector(s) (${idSel.join(", ")}); use classes instead`,
      );
    }
  }

  const themeCaps = [
    ["wordpress/cds/assets/css/block-styles.css", 200],
    ["wordpress/cds/assets/css/site-chrome.css", 148],
  ];
  for (const [rel, maxImportant] of themeCaps) {
    const abs = join(root, rel);
    if (!existsSync(abs)) continue;
    const raw = readFileSync(abs, "utf8").replace(/\/\*[\s\S]*?\*\//g, "");
    const importantCount = (raw.match(/!important/g) || []).length;
    if (importantCount > maxImportant) {
      errors.push(
        `${basename(rel)} !important count grew to ${importantCount} (ceiling is ${maxImportant}); use :where() or theme.json instead of adding !important`,
      );
    }
    const idSel = findIdSelectors(raw);
    if (idSel.length > 0) {
      errors.push(
        `${rel} uses ID selector(s) (${idSel.join(", ")}); keep specificity under (0,4,1) with classes`,
      );
    }
  }

  return errors;
}

function findIdSelectors(cssWithoutComments) {
  const found = [];
  const rules = cssWithoutComments.split("}");
  for (const chunk of rules) {
    const braceIdx = chunk.indexOf("{");
    if (braceIdx === -1) continue;
    const selector = chunk.slice(0, braceIdx).trim();
    if (!selector || selector.startsWith("@")) continue;
    for (const m of selector.matchAll(/(?:^|[\s,>+~(])(#[a-zA-Z_-][a-zA-Z0-9_-]*)/g)) {
      found.push(m[1]);
    }
  }
  return [...new Set(found)];
}
