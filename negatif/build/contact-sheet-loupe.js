// negatif/src/contact-sheet-loupe/barrel-sample.ts
function barrelWarp(rim, strength) {
  return 1 + strength * rim * rim;
}
function barrelSample(dx, dy, radius, base, strength) {
  const rim = (dx * dx + dy * dy) / (radius * radius);
  if (rim > 1) {
    return null;
  }
  const step = base * barrelWarp(rim, strength);
  return { x: dx * step, y: dy * step };
}

// negatif/src/contact-sheet-loupe/cover-crop.ts
function coverCrop(srcW, srcH, dstW, dstH) {
  if (!(srcW > 0 && srcH > 0 && dstW > 0 && dstH > 0)) {
    return { x: 0, y: 0, w: Math.max(0, srcW), h: Math.max(0, srcH) };
  }
  const photoRatio = srcW / srcH;
  const frameRatio = dstW / dstH;
  if (photoRatio > frameRatio) {
    const w = srcH * frameRatio;
    return { x: (srcW - w) / 2, y: 0, w, h: srcH };
  }
  const h = srcW / frameRatio;
  return { x: 0, y: (srcH - h) / 2, w: srcW, h };
}

// negatif/src/contact-sheet-loupe/glass-size.ts
function glassSize(diameter, pixelRatio) {
  return Math.max(1, Math.round(diameter * pixelRatio));
}

// negatif/src/contact-sheet-loupe/parse-sheet-box.ts
function parseNumber(value) {
  if (value === void 0 || value.trim() === "") {
    return null;
  }
  const number = Number(value);
  return Number.isFinite(number) ? number : null;
}
function parseSheetBox(values) {
  const x = parseNumber(values.x);
  const y = parseNumber(values.y);
  const w = parseNumber(values.w);
  const h = parseNumber(values.h);
  if (x === null || y === null || w === null || h === null) {
    return null;
  }
  return { x, y, w, h };
}

// negatif/src/contact-sheet-loupe/ring-sources.ts
function ringSources(radius, base, strength, rings) {
  const result = [];
  for (let index = 0; index < rings; index++) {
    const inner = radius * index / rings;
    const outer = radius * (index + 1) / rings;
    const middle = (inner + outer) / 2;
    const rim = middle * middle / (radius * radius);
    result.push({
      inner,
      outer,
      scale: base * barrelWarp(rim, strength)
    });
  }
  return result;
}

// negatif/src/contact-sheet-loupe/sheet-fonts.ts
function isRecord(value) {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}
function readFontList(data) {
  if (!isRecord(data) || !Array.isArray(data.fonts)) {
    return [];
  }
  const fonts = [];
  for (const entry of data.fonts) {
    if (!isRecord(entry)) {
      continue;
    }
    const { family, weight, range, url, use } = entry;
    if (typeof family === "string" && typeof weight === "string" && typeof range === "string" && typeof url === "string" && family !== "" && weight !== "" && url !== "" && (use === "print" || use === "hand")) {
      fonts.push({ family, weight, range, url, use });
    }
  }
  return fonts;
}
function plain(value) {
  return value.replace(/[{};<>"\\]/g, "");
}
function plainUrl(value) {
  return value.replace(/[(){}<>"'\\\s]/g, "");
}
function fontFaceCss(faces) {
  return faces.map((face) => {
    const range = face.range === "" ? "" : `unicode-range:${plain(face.range)};`;
    return `@font-face{font-family:"${face.family.replace(
      /["\\]/g,
      ""
    )}";font-weight:${plain(
      face.weight
    )};src:url(${plainUrl(face.data)}) format("woff2");${range}}`;
  }).join("");
}
function withStyle(svg, css) {
  if (css === "") {
    return svg;
  }
  const open = /<svg\b[^>]*>/.exec(svg);
  if (open === null) {
    return svg;
  }
  const end = open.index + open[0].length;
  return `${svg.slice(0, end)}<style>${css}</style>${svg.slice(end)}`;
}

// negatif/src/contact-sheet-loupe/snapshot-scale.ts
var MAX_WIDTH = 3200;
var SHEET_WIDTH = 1230;
function snapshotScale(renderedWidth, zoom, pixelRatio) {
  return Math.min(
    MAX_WIDTH / SHEET_WIDTH,
    renderedWidth * zoom * pixelRatio / SHEET_WIDTH
  );
}

// negatif/src/contact-sheet-loupe.ts
var DIAMETER = 90;
var ZOOM = 2.6;
var STRENGTH = 1.9;
var RIM_WIDTH = 5;
var RINGS = 96;
var SHEET_WIDTH2 = 1230;
var SHEET_HEIGHT = 1538;
var FIELD = { x: 20, y: 18, w: 1183, h: 1466 };
var DATA_ID = "wp-script-module-data-negatif-contact-sheet-loupe";
var PIXEL_RATIO = Math.min(2, window.devicePixelRatio || 1);
var GLASS_SIZE = glassSize(DIAMETER, PIXEL_RATIO);
var GLASS_RATIO = GLASS_SIZE / DIAMETER;
function loadImage(url) {
  return new Promise((resolve) => {
    try {
      if (new URL(url, window.location.href).origin !== window.location.origin) {
        resolve(null);
        return;
      }
    } catch {
      resolve(null);
      return;
    }
    const image = new Image();
    image.onload = () => resolve(image);
    image.onerror = () => resolve(null);
    image.src = url;
  });
}
async function decoded(image) {
  try {
    await image.decode();
    return image;
  } catch {
    return null;
  }
}
async function photographOf(frame) {
  const onPage = frame.querySelector("img");
  const url = frame.dataset.loupeSrc ?? onPage?.currentSrc ?? "";
  if (url !== "") {
    const loaded = await loadImage(url);
    if (loaded !== null) {
      return loaded;
    }
  }
  return onPage === null ? null : await decoded(onPage);
}
function listedFonts() {
  let data = {};
  try {
    data = JSON.parse(
      document.getElementById(DATA_ID)?.textContent ?? "{}"
    );
  } catch {
    data = {};
  }
  return readFontList(data);
}
async function fontData(url) {
  try {
    const response = await fetch(url);
    if (!response.ok) {
      return null;
    }
    const blob = await response.blob();
    const data = await new Promise((resolve) => {
      const reader = new FileReader();
      reader.onload = () => resolve(
        typeof reader.result === "string" ? reader.result : null
      );
      reader.onerror = () => resolve(null);
      reader.readAsDataURL(blob);
    });
    return data === null ? null : data.replace(/^data:[^;,]*/, "data:font/woff2");
  } catch {
    return null;
  }
}
var styles = null;
function sheetStyles() {
  styles ??= (async () => {
    const fonts = listedFonts();
    const files = await Promise.all(
      fonts.map((font) => fontData(font.url))
    );
    const faces = { print: [], hand: [] };
    fonts.forEach((font, index) => {
      const data = files[index] ?? null;
      if (data !== null) {
        faces[font.use].push({
          family: font.family,
          weight: font.weight,
          range: font.range,
          data
        });
      }
    });
    return {
      print: fontFaceCss(faces.print),
      hand: fontFaceCss(faces.hand)
    };
  })();
  return styles;
}
async function svgImage(svg, css) {
  if (svg === null) {
    return null;
  }
  const copy = svg.cloneNode(true);
  copy.setAttribute("width", String(SHEET_WIDTH2));
  copy.setAttribute("height", String(SHEET_HEIGHT));
  let text = new XMLSerializer().serializeToString(copy);
  if (!text.includes("xmlns=")) {
    text = text.replace(
      "<svg",
      '<svg xmlns="http://www.w3.org/2000/svg"'
    );
  }
  text = withStyle(text, css);
  const image = new Image();
  const loaded = new Promise((resolve) => {
    image.onload = () => resolve(image);
    image.onerror = () => resolve(null);
  });
  image.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(text)}`;
  return await loaded;
}
async function paintSheet(front, width) {
  const scale = snapshotScale(width, ZOOM, PIXEL_RATIO);
  const canvas = document.createElement("canvas");
  canvas.width = Math.round(SHEET_WIDTH2 * scale);
  canvas.height = Math.round(SHEET_HEIGHT * scale);
  const context = canvas.getContext("2d");
  if (context === null) {
    return null;
  }
  const rows = Array.from(
    front.querySelectorAll(".negatif-sheet-row")
  );
  const frames = rows.map(
    (row) => Array.from(
      row.querySelectorAll(".negatif-sheet-frame")
    )
  );
  const css = await sheetStyles();
  const [photographs, print, edge, marks] = await Promise.all([
    Promise.all(frames.flat().map(photographOf)),
    svgImage(
      front.querySelector("svg.negatif-sheet-print"),
      css.print
    ),
    svgImage(
      front.querySelector("svg.negatif-sheet-edge"),
      css.print
    ),
    svgImage(
      front.querySelector("svg.negatif-sheet-marks"),
      css.hand
    )
  ]);
  context.scale(scale, scale);
  if (print !== null) {
    context.drawImage(print, 0, 0, SHEET_WIDTH2, SHEET_HEIGHT);
  } else {
    context.fillStyle = "#e7e4da";
    context.fillRect(0, 0, SHEET_WIDTH2, SHEET_HEIGHT);
    context.fillStyle = "#0b0705";
    context.fillRect(FIELD.x, FIELD.y, FIELD.w, FIELD.h);
  }
  let next = 0;
  rows.forEach((row, rowIndex) => {
    const x = parseNumber(row.dataset.x);
    const y = parseNumber(row.dataset.y);
    const tilt = parseNumber(row.dataset.tilt);
    const strip = row.querySelector(
      ".negatif-sheet-strip"
    );
    const box = strip === null ? null : parseSheetBox(strip.dataset);
    const inRow = frames[rowIndex] ?? [];
    if (x === null || y === null || tilt === null) {
      next += inRow.length;
      return;
    }
    context.save();
    context.translate(x, y);
    context.rotate(tilt);
    context.translate(-x, -y);
    const path = row.querySelector(".negatif-sheet-film path");
    context.fillStyle = path?.getAttribute("fill") ?? "#22120b";
    const outline = path?.getAttribute("d") ?? "";
    if (outline.trim() !== "") {
      context.fill(new Path2D(outline), "evenodd");
    } else if (box !== null) {
      context.fillRect(box.x, box.y, box.w, box.h);
    }
    for (const frame of inRow) {
      const place = parseSheetBox(frame.dataset);
      const photograph = photographs[next++] ?? null;
      if (place === null) {
        continue;
      }
      context.fillStyle = "#1c100b";
      context.fillRect(place.x, place.y, place.w, place.h);
      if (photograph !== null && photograph.naturalWidth > 0) {
        const crop = coverCrop(
          photograph.naturalWidth,
          photograph.naturalHeight,
          place.w,
          place.h
        );
        const image = frame.querySelector("img");
        if (image !== null) {
          context.filter = getComputedStyle(image).filter;
        }
        context.drawImage(
          photograph,
          crop.x,
          crop.y,
          crop.w,
          crop.h,
          place.x,
          place.y,
          place.w,
          place.h
        );
        context.filter = "none";
      }
    }
    context.restore();
  });
  if (edge !== null) {
    context.drawImage(edge, 0, 0, SHEET_WIDTH2, SHEET_HEIGHT);
  }
  if (marks !== null) {
    context.drawImage(marks, 0, 0, SHEET_WIDTH2, SHEET_HEIGHT);
  }
  return { canvas, width };
}
function drawGlass(context, snapshot, pixels, centre, base) {
  const size = GLASS_SIZE;
  const radius = size / 2;
  context.clearRect(0, 0, size, size);
  if (pixels === null) {
    drawRings(context, snapshot, centre, base, radius);
  } else {
    const out = context.createImageData(size, size);
    for (let y = 0; y < size; y++) {
      for (let x = 0; x < size; x++) {
        const offset = barrelSample(
          x - radius,
          y - radius,
          radius,
          base,
          STRENGTH
        );
        if (offset === null) {
          continue;
        }
        const o = (y * size + x) * 4;
        const u = centre.x + offset.x;
        const v = centre.y + offset.y;
        out.data[o + 3] = 255;
        if (u < 0 || v < 0 || u >= pixels.width || v >= pixels.height) {
          continue;
        }
        const s = (Math.floor(v) * pixels.width + Math.floor(u)) * 4;
        out.data[o] = pixels.data[s] ?? 0;
        out.data[o + 1] = pixels.data[s + 1] ?? 0;
        out.data[o + 2] = pixels.data[s + 2] ?? 0;
      }
    }
    context.putImageData(out, 0, 0);
  }
  context.save();
  context.beginPath();
  context.arc(radius, radius, radius - 1, 0, Math.PI * 2);
  context.clip();
  const vignette = context.createRadialGradient(
    radius,
    radius,
    radius * 0.55,
    radius,
    radius,
    radius
  );
  vignette.addColorStop(0, "rgba(0,0,0,0)");
  vignette.addColorStop(0.85, "rgba(0,0,0,.18)");
  vignette.addColorStop(1, "rgba(0,0,0,.55)");
  context.fillStyle = vignette;
  context.fillRect(0, 0, size, size);
  context.restore();
  context.strokeStyle = "rgb(220,220,214)";
  context.lineWidth = RIM_WIDTH * GLASS_RATIO;
  context.beginPath();
  context.arc(
    radius,
    radius,
    radius - RIM_WIDTH * GLASS_RATIO / 2,
    0,
    Math.PI * 2
  );
  context.stroke();
}
function drawRings(context, snapshot, centre, base, radius) {
  context.fillStyle = "#000";
  context.beginPath();
  context.arc(radius, radius, radius, 0, Math.PI * 2);
  context.fill();
  for (const ring of ringSources(
    radius,
    base,
    STRENGTH,
    RINGS
  ).reverse()) {
    const reach = radius * ring.scale;
    context.save();
    context.beginPath();
    context.arc(radius, radius, ring.outer, 0, Math.PI * 2);
    context.clip();
    context.drawImage(
      snapshot,
      centre.x - reach,
      centre.y - reach,
      reach * 2,
      reach * 2,
      0,
      0,
      radius * 2,
      radius * 2
    );
    context.restore();
  }
}
function init() {
  const cards = Array.from(
    document.querySelectorAll(".negatif-sheet-card")
  );
  if (cards.length === 0) {
    return;
  }
  const glass = document.createElement("canvas");
  glass.id = "negatif-loupe";
  glass.setAttribute("aria-hidden", "true");
  glass.width = GLASS_SIZE;
  glass.height = GLASS_SIZE;
  document.body.append(glass);
  const context = glass.getContext("2d");
  if (context === null) {
    return;
  }
  const snapshots = /* @__PURE__ */ new WeakMap();
  const widths = /* @__PURE__ */ new WeakMap();
  let pixelsOf = null;
  let target = null;
  let pointer = { x: 0, y: 0 };
  let frame = 0;
  const snapshotOf = (front, width) => {
    const known = snapshots.get(front);
    const wasWidth = widths.get(front);
    if (known !== void 0 && wasWidth !== void 0 && Math.abs(wasWidth - width) < 1) {
      return known;
    }
    const painting = paintSheet(front, width);
    snapshots.set(front, painting);
    widths.set(front, width);
    return painting;
  };
  const hide = () => {
    cancelAnimationFrame(frame);
    glass.style.display = "none";
    target?.card.classList.remove("has-loupe");
    target = null;
  };
  const draw = async () => {
    const current = target;
    if (current === null) {
      return;
    }
    const rect = current.front.getBoundingClientRect();
    const snapshot = await snapshotOf(current.front, rect.width);
    if (snapshot === null || target !== current) {
      return;
    }
    if (pixelsOf?.snapshot !== snapshot) {
      let pixels = null;
      try {
        pixels = snapshot.canvas.getContext("2d")?.getImageData(
          0,
          0,
          snapshot.canvas.width,
          snapshot.canvas.height
        ) ?? null;
      } catch {
        pixels = null;
      }
      pixelsOf = { snapshot, pixels };
    }
    const across = snapshot.canvas.width / rect.width;
    drawGlass(
      context,
      snapshot.canvas,
      pixelsOf.pixels,
      {
        x: (pointer.x - rect.left) * across,
        y: (pointer.y - rect.top) * (snapshot.canvas.height / rect.height)
      },
      across / (ZOOM * GLASS_RATIO)
    );
  };
  for (const card of cards) {
    const front = card.querySelector(
      ".negatif-sheet-front"
    );
    if (front === null) {
      continue;
    }
    card.addEventListener("mousemove", (event) => {
      if (window.matchMedia("(pointer: coarse)").matches) {
        return;
      }
      const rect = front.getBoundingClientRect();
      if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
        hide();
        return;
      }
      if (target?.front !== front) {
        pixelsOf = null;
        target = { card, front };
      }
      pointer = { x: event.clientX, y: event.clientY };
      glass.style.display = "block";
      glass.style.left = `${event.clientX - DIAMETER / 2}px`;
      glass.style.top = `${event.clientY - DIAMETER / 2}px`;
      card.classList.add("has-loupe");
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        void draw();
      });
    });
    card.addEventListener("mouseleave", hide);
  }
}
init();
