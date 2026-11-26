const CANVAS_W = 1280;
const CANVAS_H = 720;
const LAB_BASE = new URL(".", import.meta.url);
const COHOST_ASSET_ROOT = new URL("cover/", LAB_BASE).href;
const PREVIEW_PATH = new URL("cover/", LAB_BASE).href;
const HOSTS_JSON_URL = new URL("hosts.json", LAB_BASE).href;

const DEFAULT_WORKER_ORIGIN = "https://wppt-cover-generator.reachme.workers.dev";

function resolveWorkerOrigin() {
  const override = new URLSearchParams(window.location.search).get("api");
  if (override && /^https?:\/\//i.test(override)) return override.replace(/\/+$/, "");
  const host = window.location.hostname;
  if (host === "localhost" || host === "127.0.0.1" || host.endsWith(".workers.dev")) {
    return window.location.origin;
  }
  return DEFAULT_WORKER_ORIGIN;
}

const WORKER_ORIGIN = resolveWorkerOrigin();

const BACKGROUND_GRADIENTS = [
  {
    id: "signature",
    label: "Signature",
    css: `linear-gradient(118deg, #1a1640 0%, #38307f 22%, #5e53c0 48%, #7c3fb8 72%, #a81de9 88%, #c45ce0 100%)`,
  },
  {
    id: "purple",
    label: "Royal purple",
    css: `linear-gradient(120deg, #12102c 0%, #2a2460 34%, #5e53c0 66%, #7068cc 86%, #847cd8 100%)`,
  },
  {
    id: "gold",
    label: "Show gold",
    css: `linear-gradient(122deg, #18142e 0%, #3a3250 28%, #6a5838 52%, #fed000 76%, #ffe566 100%)`,
  },
  {
    id: "orchid",
    label: "Orchid",
    css: `linear-gradient(118deg, #140c24 0%, #381858 32%, #782098 58%, #a81de9 80%, #c060f0 100%)`,
  },
  {
    id: "magenta",
    label: "Magenta",
    css: `linear-gradient(120deg, #14081c 0%, #401040 30%, #882868 58%, #c751c0 82%, #dc78cc 100%)`,
  },
  {
    id: "blue",
    label: "Sapphire",
    css: `linear-gradient(118deg, #0c1020 0%, #1c2860 32%, #304890 58%, #4158d0 80%, #5870e8 100%)`,
  },
];

const PATTERN_PREVIEW_ROOT = new URL("cover/assets/patterns", LAB_BASE).href;

const OVERLAY_PATTERNS = [
  { id: "bokeh", label: "Bokeh", preview: `${PATTERN_PREVIEW_ROOT}/bokeh-overlay.png` },
  { id: "code", label: "Code", preview: `${PATTERN_PREVIEW_ROOT}/code-kit.png` },
  { id: "stars", label: "Stars", preview: `${PATTERN_PREVIEW_ROOT}/stars-kit.png` },
  { id: "milky-way", label: "Milky Way", preview: `${PATTERN_PREVIEW_ROOT}/milky-way.png` },
  { id: "nebula", label: "Nebula", preview: `${PATTERN_PREVIEW_ROOT}/mily-way-2.png` },
  { id: "none", label: "None", preview: null },
];

const fields = {
  episode: document.getElementById("episode"),
  title: document.getElementById("title"),
  guest: document.getElementById("guestName"),
  date: document.getElementById("date"),
};

const statusEl = document.getElementById("status");
const framesEl = document.getElementById("frames");
const fileInput = document.getElementById("guestPhoto");
const dropzoneEl = document.getElementById("guestDropzone");
const guestFileNameEl = document.getElementById("guestFileName");
const btnCutoutLocal = document.getElementById("btnCutoutLocal");
const btnToggleOriginal = document.getElementById("btnToggleOriginal");
const btnAutoFit = document.getElementById("btnAutoFit");
const btnResetPlacement = document.getElementById("btnResetPlacement");
const toggleSafeZone = document.getElementById("toggleSafeZone");
const btnGeneratePng = document.getElementById("btnGeneratePng");
const btnCopyShareLink = document.getElementById("btnCopyShareLink");
const gradientPicker = document.getElementById("gradientPicker");
const patternPicker = document.getElementById("patternPicker");
const cohostPicker = document.getElementById("cohostPicker");
const guestX = document.getElementById("guestX");
const guestY = document.getElementById("guestY");
const guestScale = document.getElementById("guestScale");
const guestXVal = document.getElementById("guestXVal");
const guestYVal = document.getElementById("guestYVal");
const guestScaleVal = document.getElementById("guestScaleVal");

let selectedGradientId = BACKGROUND_GRADIENTS[0].id;
let selectedPatternId = OVERLAY_PATTERNS[0].id;
let hostsCatalog = [];
let previewIframe = null;
let safeGuideEl = null;

// Guest photo state
let guestFile = null;
let originalObjectUrl = null;
let cutoutUrl = null;
let cutoutKey = null;
let showingOriginal = false;
let suggestedOffset = { x: 0, y: 0, scale: 1 };
let guestOffset = { x: 0, y: 0, scale: 1 };

function setStatus(msg, isError = false) {
  if (!statusEl) return;
  statusEl.textContent = msg;
  statusEl.classList.toggle("is-error", Boolean(isError));
}

function activeGuestSrc() {
  if (showingOriginal) return originalObjectUrl || cutoutUrl || null;
  return cutoutUrl || originalObjectUrl || null;
}

function gradientCss() {
  return (
    BACKGROUND_GRADIENTS.find((g) => g.id === selectedGradientId)?.css ||
    BACKGROUND_GRADIENTS[0].css
  );
}

function selectedCohosts() {
  if (!cohostPicker) return [];
  const chosen = [];
  for (const btn of cohostPicker.querySelectorAll("[data-cohost-id].is-selected")) {
    const host = hostsCatalog.find((h) => h.id === btn.dataset.cohostId);
    if (host) {
      chosen.push({
        id: host.id,
        name: host.name,
        photo: `${COHOST_ASSET_ROOT}${host.photo}`,
        focus: host.focus,
      });
    }
  }
  return chosen;
}

function buildFieldPayload() {
  const epRaw = (fields.episode?.value || "").trim();
  const eyebrow = epRaw
    ? /^episode\s+/i.test(epRaw)
      ? epRaw
      : `Episode ${epRaw}`
    : "WP Product Talk";
  const guestRaw = (fields.guest?.value || "").trim();
  const isPlural = /\b(&|and)\b|,/i.test(guestRaw);
  return {
    eyebrow,
    title: (fields.title?.value || "").trim(),
    guestPrefix: isPlural ? "with special guests:" : "with special guest:",
    guestName: guestRaw,
    date: (fields.date?.value || "").trim(),
  };
}

function clamp(val, min, max, fallback) {
  const n = Number(val);
  return Number.isFinite(n) ? Math.min(max, Math.max(min, n)) : fallback;
}

function syncNudgeInputs() {
  if (guestX) guestX.value = String(Math.round(guestOffset.x));
  if (guestY) guestY.value = String(Math.round(guestOffset.y));
  if (guestScale) guestScale.value = String(Math.round(guestOffset.scale * 100));
  if (guestXVal) guestXVal.textContent = String(Math.round(guestOffset.x));
  if (guestYVal) guestYVal.textContent = String(Math.round(guestOffset.y));
  if (guestScaleVal) guestScaleVal.textContent = `${Math.round(guestOffset.scale * 100)}%`;
}

function updateGuestActionUI() {
  if (btnCutoutLocal) {
    btnCutoutLocal.disabled = !guestFile;
  }
  if (btnToggleOriginal) {
    const canToggle = Boolean(originalObjectUrl && cutoutUrl);
    btnToggleOriginal.hidden = !canToggle;
    btnToggleOriginal.textContent = showingOriginal ? "Show cutout" : "Show original";
    btnToggleOriginal.setAttribute("aria-pressed", showingOriginal ? "true" : "false");
  }
}

function broadcast() {
  if (!previewIframe?.contentWindow) return;
  previewIframe.contentWindow.postMessage(
    {
      type: "wppt-lab-update",
      fields: buildFieldPayload(),
      guestSrc: activeGuestSrc(),
      guestOffset,
      cohosts: selectedCohosts(),
      backgroundGradient: gradientCss(),
      overlayPattern: selectedPatternId,
    },
    window.location.origin
  );
}

function broadcastCutoutProcessing(processing) {
  if (!previewIframe?.contentWindow) return;
  previewIframe.contentWindow.postMessage(
    { type: "wppt-lab-cutout", processing: Boolean(processing) },
    window.location.origin
  );
}

function exportFilename() {
  const ep = (fields.episode?.value || "")
    .trim()
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "");
  return ep ? `wppt-episode-${ep}-2560x1440.png` : "wppt-episode-cover-2560x1440.png";
}

/**
 * Downscale oversized uploads (>2048px on longest edge) client-side before
 * sending to POST /api/lab/cutout to reduce upload latency and Worker memory.
 */
async function downscaleImageIfNeeded(file, maxEdge = 2048) {
  const url = URL.createObjectURL(file);
  try {
    const img = await new Promise((resolve, reject) => {
      const el = new Image();
      el.onload = () => resolve(el);
      el.onerror = () => reject(new Error("Could not decode image file."));
      el.src = url;
    });
    const w = img.naturalWidth || img.width;
    const h = img.naturalHeight || img.height;
    if (Math.max(w, h) <= maxEdge) return file;

    const ratio = maxEdge / Math.max(w, h);
    const canvas = document.createElement("canvas");
    canvas.width = Math.round(w * ratio);
    canvas.height = Math.round(h * ratio);
    const ctx = canvas.getContext("2d");
    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    const outType = file.type === "image/png" ? "image/png" : "image/jpeg";
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, outType, 0.92));
    return new File([blob], file.name, { type: outType });
  } finally {
    URL.revokeObjectURL(url);
  }
}

async function fileToBase64(file) {
  const buf = await file.arrayBuffer();
  const bytes = new Uint8Array(buf);
  let binary = "";
  const chunk = 0x8000;
  for (let i = 0; i < bytes.length; i += chunk) {
    binary += String.fromCharCode(...bytes.subarray(i, i + chunk));
  }
  return btoa(binary);
}

function handleSelectedFile(file) {
  if (!file || !file.type.startsWith("image/")) {
    setStatus("Please select a valid PNG, JPG, or WebP image.", true);
    return;
  }
  if (originalObjectUrl) URL.revokeObjectURL(originalObjectUrl);
  guestFile = file;
  originalObjectUrl = URL.createObjectURL(file);
  cutoutUrl = null;
  cutoutKey = null;
  showingOriginal = false;
  if (guestFileNameEl) guestFileNameEl.textContent = file.name || "Pasted image";
  updateGuestActionUI();
  broadcast();
  setStatus(`Previewing ${file.name || "image"}. Click Remove background to cut out.`);
}

async function runServerCutout() {
  if (!guestFile) return;
  btnCutoutLocal.disabled = true;
  broadcastCutoutProcessing(true);
  setStatus("Removing background with BiRefNet v2…");
  try {
    const uploadFile = await downscaleImageIfNeeded(guestFile, 2048);
    const form = new FormData();
    form.append("file", uploadFile, uploadFile.name || "guest.png");

    const res = await fetch(`${WORKER_ORIGIN}/api/lab/cutout`, {
      method: "POST",
      body: form,
    });
    const data = await res.json().catch(() => ({ ok: false, error: `HTTP ${res.status}` }));
    if (!res.ok || !data.ok) {
      throw new Error(data.error || `Background removal failed (HTTP ${res.status}).`);
    }

    cutoutKey = data.cutoutKey;
    cutoutUrl = data.cutoutUrl;
    showingOriginal = false;
    if (data.suggestedOffset) {
      suggestedOffset = {
        x: clamp(data.suggestedOffset.x, -220, 220, 0),
        y: clamp(data.suggestedOffset.y, -160, 160, 0),
        scale: clamp(data.suggestedOffset.scale, 0.5, 1.8, 1),
      };
      guestOffset = { ...suggestedOffset };
      syncNudgeInputs();
    }
    updateGuestActionUI();
    broadcast();
    setStatus(
      `Cutout ready (${data.width}×${data.height}, ${data.mattingProvider}${data.cutoutCached ? " · cached" : ""}).`
    );
  } catch (err) {
    setStatus(err.message || String(err), true);
  } finally {
    broadcastCutoutProcessing(false);
    btnCutoutLocal.disabled = !guestFile;
  }
}

async function generatePng() {
  btnGeneratePng.disabled = true;
  setStatus("Rendering 2560×1440 PNG on server…");
  try {
    const payload = {
      episode: (fields.episode?.value || "").trim() || undefined,
      title: (fields.title?.value || "").trim() || "WP Product Talk",
      guestName: (fields.guest?.value || "").trim() || "Special Guest",
      date: (fields.date?.value || "").trim() || "Live",
      cohosts: selectedCohosts().map((c) => c.id),
      gradient: selectedGradientId,
      pattern: selectedPatternId,
      guestOffset,
    };

    if (cutoutKey && !showingOriginal) {
      payload.cutoutKey = cutoutKey;
    } else if (guestFile) {
      const uploadFile = await downscaleImageIfNeeded(guestFile, 2048);
      payload.guestPhotoBase64 = await fileToBase64(uploadFile);
      payload.guestPhotoMimeType = uploadFile.type || "image/png";
      payload.removeBackground = false;
    }

    const res = await fetch(`${WORKER_ORIGIN}/api/lab/render`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });
    const data = await res.json().catch(() => ({ ok: false, error: `HTTP ${res.status}` }));
    if (!res.ok || !data.ok || !data.imageUrl) {
      throw new Error(data.error || `Render failed (HTTP ${res.status}).`);
    }

    const imgRes = await fetch(data.imageUrl);
    if (!imgRes.ok) throw new Error(`Could not download rendered PNG (HTTP ${imgRes.status}).`);
    const blob = await imgRes.blob();
    const name = data.filename || exportFilename();
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = name;
    a.click();
    URL.revokeObjectURL(a.href);
    setStatus(`Downloaded ${name} (${data.width}×${data.height}).`);
  } catch (err) {
    setStatus(err.message || String(err), true);
  } finally {
    btnGeneratePng.disabled = false;
  }
}

function buildShareLink() {
  const url = new URL(window.location.href);
  url.search = "";
  const p = url.searchParams;
  if (fields.episode?.value.trim()) p.set("ep", fields.episode.value.trim());
  if (fields.title?.value.trim()) p.set("title", fields.title.value.trim());
  if (fields.guest?.value.trim()) p.set("guest", fields.guest.value.trim());
  if (fields.date?.value.trim()) p.set("date", fields.date.value.trim());
  p.set("gradient", selectedGradientId);
  p.set("pattern", selectedPatternId);
  p.set("cohosts", selectedCohosts().map((c) => c.id).join(","));
  if (guestOffset.x) p.set("guestX", String(Math.round(guestOffset.x)));
  if (guestOffset.y) p.set("guestY", String(Math.round(guestOffset.y)));
  if (guestOffset.scale !== 1) p.set("guestScale", String(Math.round(guestOffset.scale * 100)));
  if (cutoutUrl) p.set("cutout", cutoutUrl);
  return url.toString();
}

function mountFrames() {
  if (!framesEl) return;
  framesEl.innerHTML = "";

  const wrap = document.createElement("div");
  wrap.className = "wppt-lab__preview";

  const viewport = document.createElement("div");
  viewport.className = "wppt-lab__viewport";

  const iframe = document.createElement("iframe");
  iframe.src = PREVIEW_PATH;
  iframe.title = "Episode cover preview";
  iframe.addEventListener("load", () => {
    broadcast();
    setStatus(activeGuestSrc() ? "Preview ready." : "Preview ready.");
  });

  safeGuideEl = document.createElement("div");
  safeGuideEl.className = "wppt-lab__safe-guide";
  safeGuideEl.hidden = !toggleSafeZone?.checked;

  const dragLayer = document.createElement("div");
  dragLayer.className = "wppt-lab__drag-layer";
  dragLayer.title = "Drag to reposition guest · Scroll to zoom";

  let dragStart = null;
  const getScaleFactor = () => {
    const rect = viewport.getBoundingClientRect();
    return rect.width > 0 ? CANVAS_W / rect.width : 1;
  };

  dragLayer.addEventListener("pointerdown", (e) => {
    dragLayer.setPointerCapture(e.pointerId);
    dragLayer.classList.add("is-dragging");
    dragStart = {
      x: e.clientX,
      y: e.clientY,
      origX: guestOffset.x,
      origY: guestOffset.y,
    };
  });

  dragLayer.addEventListener("pointermove", (e) => {
    if (!dragStart) return;
    const scale = getScaleFactor();
    guestOffset.x = clamp(dragStart.origX + (e.clientX - dragStart.x) * scale, -220, 220, 0);
    guestOffset.y = clamp(dragStart.origY + (e.clientY - dragStart.y) * scale, -160, 160, 0);
    syncNudgeInputs();
    broadcast();
  });

  const endDrag = () => {
    dragStart = null;
    dragLayer.classList.remove("is-dragging");
  };
  dragLayer.addEventListener("pointerup", endDrag);
  dragLayer.addEventListener("pointercancel", endDrag);

  dragLayer.addEventListener(
    "wheel",
    (e) => {
      e.preventDefault();
      const delta = e.deltaY < 0 ? 0.04 : -0.04;
      guestOffset.scale = clamp(Math.round((guestOffset.scale + delta) * 100) / 100, 0.5, 1.8, 1);
      syncNudgeInputs();
      broadcast();
    },
    { passive: false }
  );

  viewport.append(iframe, safeGuideEl, dragLayer);
  wrap.append(viewport);
  framesEl.append(wrap);
  previewIframe = iframe;

  const resize = () => {
    const w = viewport.clientWidth;
    if (!w) return;
    const scale = w / CANVAS_W;
    viewport.style.height = `${Math.round(CANVAS_H * scale)}px`;
    iframe.style.transform = `scale(${scale})`;
  };
  new ResizeObserver(resize).observe(viewport);
  resize();
}

function syncGradientTiles() {
  if (!gradientPicker) return;
  for (const btn of gradientPicker.querySelectorAll("[data-gradient-id]")) {
    const on = btn.dataset.gradientId === selectedGradientId;
    btn.classList.toggle("is-selected", on);
    btn.setAttribute("aria-checked", on ? "true" : "false");
  }
}

function syncPatternTiles() {
  if (!patternPicker) return;
  for (const btn of patternPicker.querySelectorAll("[data-pattern-id]")) {
    const on = btn.dataset.patternId === selectedPatternId;
    btn.classList.toggle("is-selected", on);
    btn.setAttribute("aria-checked", on ? "true" : "false");
  }
}

function paintPatternSwatch(swatch, pat, gradBehind) {
  if (!swatch) return;
  swatch.style.background = gradBehind;
  swatch.style.backgroundSize = "cover";
  swatch.style.backgroundPosition = "center";
  swatch.style.backgroundBlendMode = "";
  swatch.style.filter = "";
  if (!pat.preview) {
    swatch.style.backgroundImage = gradBehind;
    return;
  }
  swatch.style.backgroundImage = `url("${pat.preview}"), ${gradBehind}`;
  if (pat.id === "bokeh") swatch.style.backgroundBlendMode = "normal, normal";
  else if (pat.id === "code") swatch.style.backgroundBlendMode = "screen, normal";
  else if (pat.id === "stars") {
    swatch.style.backgroundBlendMode = "screen, normal";
    swatch.style.filter = "saturate(0.45) contrast(1.25) brightness(1.18)";
  } else if (pat.id === "milky-way") swatch.style.backgroundBlendMode = "screen, normal";
  else if (pat.id === "nebula") swatch.style.backgroundBlendMode = "color-dodge, normal";
}

function buildPatternPicker() {
  if (!patternPicker) return;
  const gradBehind = gradientCss();
  for (const pat of OVERLAY_PATTERNS) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "wppt-lab__gradient-tile wppt-lab__pattern-tile";
    btn.dataset.patternId = pat.id;
    btn.setAttribute("role", "radio");
    btn.setAttribute("aria-checked", pat.id === selectedPatternId ? "true" : "false");
    btn.setAttribute("aria-label", pat.label);
    if (pat.id === selectedPatternId) btn.classList.add("is-selected");
    const swatchExtra = pat.id === "none" ? " wppt-lab__pattern-swatch--none" : "";
    btn.innerHTML = `
      <span class="wppt-lab__gradient-swatch wppt-lab__pattern-swatch${swatchExtra}"></span>
      <span class="wppt-lab__gradient-label">${pat.label}</span>
    `;
    paintPatternSwatch(btn.querySelector(".wppt-lab__pattern-swatch"), pat, gradBehind);
    btn.addEventListener("click", () => {
      selectedPatternId = pat.id;
      syncPatternTiles();
      broadcast();
    });
    patternPicker.append(btn);
  }
}

function rebuildPatternSwatchBackgrounds() {
  if (!patternPicker) return;
  const gradBehind = gradientCss();
  for (const pat of OVERLAY_PATTERNS) {
    const swatch = patternPicker.querySelector(
      `[data-pattern-id="${pat.id}"] .wppt-lab__pattern-swatch`
    );
    paintPatternSwatch(swatch, pat, gradBehind);
  }
}

function buildGradientPicker() {
  if (!gradientPicker) return;
  for (const grad of BACKGROUND_GRADIENTS) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "wppt-lab__gradient-tile";
    btn.dataset.gradientId = grad.id;
    btn.setAttribute("role", "radio");
    btn.setAttribute("aria-checked", grad.id === selectedGradientId ? "true" : "false");
    btn.setAttribute("aria-label", grad.label);
    if (grad.id === selectedGradientId) btn.classList.add("is-selected");
    btn.innerHTML = `
      <span class="wppt-lab__gradient-swatch" style="background: ${grad.css}"></span>
      <span class="wppt-lab__gradient-label">${grad.label}</span>
    `;
    btn.addEventListener("click", () => {
      selectedGradientId = grad.id;
      syncGradientTiles();
      rebuildPatternSwatchBackgrounds();
      broadcast();
    });
    gradientPicker.append(btn);
  }
}

function buildCohostPicker() {
  if (!cohostPicker) return;
  for (const host of hostsCatalog) {
    const startOn = host.id === "matt" || host.id === "katie";
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = `wppt-lab__cohost-tile${startOn ? " is-selected" : ""}`;
    btn.dataset.cohostId = host.id;
    btn.setAttribute("aria-pressed", startOn ? "true" : "false");
    btn.innerHTML = `
      <span class="wppt-lab__cohost-ring wppt-lab__cohost-ring--${host.id}">
        <img src="${COHOST_ASSET_ROOT}${host.photo}" alt="" width="40" height="40" />
      </span>
      <span class="wppt-lab__cohost-name">${host.name}</span>
    `;
    btn.addEventListener("click", () => {
      const next = !btn.classList.contains("is-selected");
      btn.classList.toggle("is-selected", next);
      btn.setAttribute("aria-pressed", next ? "true" : "false");
      broadcast();
    });
    cohostPicker.append(btn);
  }
}

function initTabs() {
  const tablist = document.querySelector(".wppt-lab__tabs");
  if (!tablist) return;
  const tabs = [...tablist.querySelectorAll('[role="tab"]')];
  const panels = [...document.querySelectorAll(".wppt-lab__tab-panel")];

  function activate(tabId) {
    for (const tab of tabs) {
      const on = tab.dataset.tab === tabId;
      tab.classList.toggle("is-active", on);
      tab.setAttribute("aria-selected", on ? "true" : "false");
      tab.tabIndex = on ? 0 : -1;
    }
    for (const panel of panels) {
      const on = panel.id === `tab-panel-${tabId}`;
      panel.classList.toggle("is-active", on);
      panel.hidden = !on;
    }
  }

  for (const tab of tabs) {
    tab.addEventListener("click", () => activate(tab.dataset.tab));
    tab.addEventListener("keydown", (e) => {
      const i = tabs.indexOf(tab);
      if (e.key === "ArrowRight" || e.key === "ArrowDown") {
        e.preventDefault();
        const next = tabs[(i + 1) % tabs.length];
        next.focus();
        activate(next.dataset.tab);
      } else if (e.key === "ArrowLeft" || e.key === "ArrowUp") {
        e.preventDefault();
        const prev = tabs[(i - 1 + tabs.length) % tabs.length];
        prev.focus();
        activate(prev.dataset.tab);
      }
    });
  }
}

function hydrateFromQueryParams() {
  const params = new URLSearchParams(window.location.search);
  const ep = params.get("ep") ?? params.get("episode");
  if (ep !== null && fields.episode) fields.episode.value = ep;
  const title = params.get("title");
  if (title !== null && fields.title) fields.title.value = title;
  const guest = params.get("guest") ?? params.get("guestName");
  if (guest !== null && fields.guest) fields.guest.value = guest;
  const date = params.get("date");
  if (date !== null && fields.date) fields.date.value = date;

  const grad = params.get("gradient");
  if (grad && BACKGROUND_GRADIENTS.some((g) => g.id === grad)) {
    selectedGradientId = grad;
    syncGradientTiles();
    rebuildPatternSwatchBackgrounds();
  }

  const pat = params.get("pattern");
  if (pat && OVERLAY_PATTERNS.some((p) => p.id === pat)) {
    selectedPatternId = pat;
    syncPatternTiles();
  }

  if (params.has("cohosts") && cohostPicker) {
    const ids = new Set(
      (params.get("cohosts") || "")
        .split(",")
        .map((s) => s.trim().toLowerCase())
        .filter(Boolean)
    );
    for (const btn of cohostPicker.querySelectorAll("[data-cohost-id]")) {
      const on = ids.has(btn.dataset.cohostId);
      btn.classList.toggle("is-selected", on);
      btn.setAttribute("aria-pressed", on ? "true" : "false");
    }
  }

  const gx = params.get("guestX");
  if (gx !== null) guestOffset.x = clamp(gx, -220, 220, 0);
  const gy = params.get("guestY");
  if (gy !== null) guestOffset.y = clamp(gy, -160, 160, 0);
  const gs = params.get("guestScale");
  if (gs !== null && Number.isFinite(Number(gs))) {
    const num = Number(gs);
    guestOffset.scale = clamp(num <= 3 ? num : num / 100, 0.5, 1.8, 1);
  }
  syncNudgeInputs();

  const qCutout = params.get("cutout") ?? params.get("guestSrc");
  if (qCutout && /^https?:\/\//i.test(qCutout)) {
    cutoutUrl = qCutout;
    updateGuestActionUI();
  }
}

// Event bindings
for (const el of Object.values(fields)) {
  el?.addEventListener("input", broadcast);
}

function onNudge() {
  guestOffset.x = clamp(guestX?.value, -220, 220, 0);
  guestOffset.y = clamp(guestY?.value, -160, 160, 0);
  guestOffset.scale = clamp(Number(guestScale?.value) / 100, 0.5, 1.8, 1);
  syncNudgeInputs();
  broadcast();
}

guestX?.addEventListener("input", onNudge);
guestY?.addEventListener("input", onNudge);
guestScale?.addEventListener("input", onNudge);
syncNudgeInputs();

fileInput?.addEventListener("change", () => {
  const file = fileInput.files?.[0];
  if (file) handleSelectedFile(file);
});

dropzoneEl?.addEventListener("dragover", (e) => {
  e.preventDefault();
  dropzoneEl.classList.add("is-dragover");
});
dropzoneEl?.addEventListener("dragleave", () => {
  dropzoneEl.classList.remove("is-dragover");
});
dropzoneEl?.addEventListener("drop", (e) => {
  e.preventDefault();
  dropzoneEl.classList.remove("is-dragover");
  const file = e.dataTransfer?.files?.[0];
  if (file) handleSelectedFile(file);
});

window.addEventListener("paste", (e) => {
  const items = e.clipboardData?.items;
  if (!items) return;
  for (const item of items) {
    if (item.type.startsWith("image/")) {
      const file = item.getAsFile();
      if (file) handleSelectedFile(file);
      break;
    }
  }
});

btnCutoutLocal?.addEventListener("click", () => runServerCutout());
btnToggleOriginal?.addEventListener("click", () => {
  showingOriginal = !showingOriginal;
  updateGuestActionUI();
  broadcast();
});
btnAutoFit?.addEventListener("click", () => {
  guestOffset = { ...suggestedOffset };
  syncNudgeInputs();
  broadcast();
});
btnResetPlacement?.addEventListener("click", () => {
  guestOffset = { x: 0, y: 0, scale: 1 };
  syncNudgeInputs();
  broadcast();
});
toggleSafeZone?.addEventListener("change", () => {
  if (safeGuideEl) safeGuideEl.hidden = !toggleSafeZone.checked;
});
btnGeneratePng?.addEventListener("click", () => generatePng());
btnCopyShareLink?.addEventListener("click", async () => {
  const link = buildShareLink();
  try {
    await navigator.clipboard.writeText(link);
    setStatus("Share link copied to clipboard.");
  } catch {
    setStatus(`Share link: ${link}`);
  }
});

async function init() {
  initTabs();
  updateGuestActionUI();
  buildGradientPicker();
  buildPatternPicker();
  try {
    const res = await fetch(HOSTS_JSON_URL);
    hostsCatalog = await res.json();
    buildCohostPicker();
  } catch (err) {
    setStatus(`Could not load co-host list: ${err.message}`, true);
  }
  hydrateFromQueryParams();
  mountFrames();
  broadcast();
  setStatus(cutoutUrl ? "Loaded cover draft from link." : "Preview ready.");
}

init();
