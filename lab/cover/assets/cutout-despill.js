/**
 * Lean WP Product Talk cutout post-processing + alpha-bounds auto-trimming.
 * Preserves BiRefNet's refined RGB channels, removes faint edge haze, and crops
 * empty transparent margins (2px safety pad on top/left/right, 0px on bottom).
 */

export async function loadImageElement(source) {
  if (typeof source === "string") {
    return await new Promise((resolve, reject) => {
      const img = new Image();
      img.crossOrigin = "anonymous";
      img.onload = () => resolve(img);
      img.onerror = () => reject(new Error("Could not decode image source"));
      img.src = source;
    });
  }

  const url = URL.createObjectURL(source);
  try {
    return await new Promise((resolve, reject) => {
      const img = new Image();
      img.onload = () => resolve(img);
      img.onerror = () => reject(new Error("Could not decode image blob"));
      img.src = url;
    });
  } finally {
    URL.revokeObjectURL(url);
  }
}

/**
 * Compatibility passthrough for callers that previously used buildShadowBoostedInput.
 */
export async function buildShadowBoostedInput(fileOrUrl) {
  const img = await loadImageElement(fileOrUrl);
  const w = img.naturalWidth || img.width;
  const h = img.naturalHeight || img.height;
  const canvas = document.createElement("canvas");
  canvas.width = w;
  canvas.height = h;
  const ctx = canvas.getContext("2d", { willReadFrequently: true });
  ctx.drawImage(img, 0, 0, w, h);
  const origImageData = ctx.getImageData(0, 0, w, h);
  const detectBlob =
    fileOrUrl instanceof Blob
      ? fileOrUrl
      : await new Promise((resolve) => canvas.toBlob(resolve, "image/png"));
  return {
    detectBlob,
    origImageData,
    w,
    h,
    isDarkBackdrop: false,
    isPureBlackBackdrop: false,
    bgRgb: [0, 0, 0],
    bgMask: null,
    telemetry: { dimensions: `${w}x${h}`, mode: "passthrough" },
  };
}

/**
 * Gentle edge cleanup + alpha-bounds auto-trimming on a matted RGBA cutout.
 * Preserves the matting model's refined RGB channels instead of overwriting them.
 */
export async function postProcessCutoutCanvas(maskSource) {
  const img = await loadImageElement(maskSource);
  const w = img.naturalWidth || img.width;
  const h = img.naturalHeight || img.height;
  const canvas = document.createElement("canvas");
  canvas.width = w;
  canvas.height = h;
  const ctx = canvas.getContext("2d", { willReadFrequently: true });
  ctx.drawImage(img, 0, 0, w, h);

  const imgData = ctx.getImageData(0, 0, w, h);
  const d = imgData.data;

  let minX = w;
  let minY = h;
  let maxX = -1;
  let maxY = -1;

  for (let y = 0; y < h; y++) {
    for (let x = 0; x < w; x++) {
      const i = (y * w + x) * 4;
      const a = d[i + 3];
      if (a <= 12) {
        d[i] = 0;
        d[i + 1] = 0;
        d[i + 2] = 0;
        d[i + 3] = 0;
      } else {
        if (a < 40) {
          d[i + 3] = Math.round(((a - 12) / 28) * a);
        }
        if (x < minX) minX = x;
        if (x > maxX) maxX = x;
        if (y < minY) minY = y;
        if (y > maxY) maxY = y;
      }
    }
  }

  ctx.putImageData(imgData, 0, 0);

  if (maxX < minX || maxY < minY) {
    return {
      cleanDataUrl: canvas.toDataURL("image/png"),
      trimmedWidth: w,
      trimmedHeight: h,
      bottomCoverageRatio: 0,
      suggestedOffset: { x: 0, y: 0, scale: 1 },
    };
  }

  const cropLeft = Math.max(0, minX - 2);
  const cropTop = Math.max(0, minY - 2);
  const cropRight = Math.min(w - 1, maxX + 2);
  const cropBottom = maxY;
  const trimmedWidth = cropRight - cropLeft + 1;
  const trimmedHeight = cropBottom - cropTop + 1;

  const outCanvas = document.createElement("canvas");
  outCanvas.width = trimmedWidth;
  outCanvas.height = trimmedHeight;
  const outCtx = outCanvas.getContext("2d");
  outCtx.drawImage(
    canvas,
    cropLeft,
    cropTop,
    trimmedWidth,
    trimmedHeight,
    0,
    0,
    trimmedWidth,
    trimmedHeight
  );

  let bottomFg = 0;
  for (let x = cropLeft; x <= cropRight; x++) {
    if (d[(cropBottom * w + x) * 4 + 3] > 12) bottomFg++;
  }
  const bottomCoverageRatio =
    trimmedWidth > 0 ? Math.round((bottomFg / trimmedWidth) * 1000) / 1000 : 0;

  return {
    cleanDataUrl: outCanvas.toDataURL("image/png"),
    trimmedWidth,
    trimmedHeight,
    bottomCoverageRatio,
    suggestedOffset: { x: 0, y: 0, scale: 1 },
  };
}

/**
 * Legacy export name kept for compatibility with existing callers.
 */
export async function applyWpptStudioDespillFromMask(_originalSource, maskSource) {
  return await postProcessCutoutCanvas(maskSource);
}
