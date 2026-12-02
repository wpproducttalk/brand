/**
 * WP Product Talk — Content Image Lightbox Modal
 *
 * Enhances editorial images inside `.wp-block-post-content` so they are
 * clickable/keyboard-activatable by default and open in a branded `<dialog>`
 * modal with full-resolution progressive upgrade, zoom/pan inspection,
 * multi-image keyboard/arrow navigation, and rich caption display.
 */
(function () {
  "use strict";

  var EXCLUDE_ANCESTOR_SELECTOR = [
    ".is-kit-specimen",
    ".is-style-cds-original",
    ".cds-logo-row",
    ".cds-cover",
    ".cds-gallery",
    ".cds-host-bio",
    ".wp-block-avatar",
    ".wppt-page-people-list",
    ".wppt-page-platforms-list",
    ".cds-episode-card__media",
    ".cds-post__media",
    ".cds-product__photo",
    ".cds-episode__thumb",
    ".gform_wrapper",
    ".wp-block-social-links",
    ".wppt-production",
    "[data-wppt-no-lightbox]",
    ".no-lightbox",
    "figcaption",
  ].join(", ");

  var IMAGE_URL_RE = /\.(?:png|jpe?g|webp|avif|gif|svg)(?:[?#].*)?$/i;
  var WP_SIZED_RE = /(-\d+x\d+)(\.(?:png|jpe?g|webp|avif|gif))([?#].*)?$/i;
  var SAFE_TAGS = {
    A: true,
    STRONG: true,
    B: true,
    EM: true,
    I: true,
    CODE: true,
    MARK: true,
    SPAN: true,
    BR: true,
    KBD: true,
    SUB: true,
    SUP: true,
    CITE: true,
  };

  function parseInlinePx(styleVal) {
    if (!styleVal) return 0;
    var m = String(styleVal).match(/^(\d+(?:\.\d+)?)px$/i);
    return m ? parseFloat(m[1]) : 0;
  }

  function isTinyDecorative(img) {
    var inImageBlock = Boolean(img.closest("figure.wp-block-image"));
    var attrW = Number(img.getAttribute("width") || 0);
    var styleW = parseInlinePx(img.style && img.style.width);
    if (styleW > 0 && styleW <= 96) return true;
    if (!inImageBlock && attrW > 0 && attrW <= 140) return true;
    return false;
  }

  function getDirectFigcaption(figureEl) {
    if (!figureEl || !figureEl.children) return null;
    for (var i = 0; i < figureEl.children.length; i++) {
      if (figureEl.children[i].tagName === "FIGCAPTION") {
        return figureEl.children[i];
      }
    }
    return null;
  }

  function findCaptionElement(img) {
    var itemFig = img.closest("figure.wp-block-image, figure:not(.wp-block-gallery)");
    var cap = getDirectFigcaption(itemFig);
    if (cap && (cap.textContent || "").trim() !== "") {
      return cap;
    }
    var galleryFig = img.closest("figure.wp-block-gallery");
    var galleryCap = getDirectFigcaption(galleryFig);
    if (galleryCap && (galleryCap.textContent || "").trim() !== "") {
      return galleryCap;
    }
    return null;
  }

  function isSafeHref(href) {
    if (!href) return false;
    var trimmed = href.trim();
    if (
      trimmed.charAt(0) === "/" ||
      trimmed.charAt(0) === "#" ||
      trimmed.indexOf("https://") === 0 ||
      trimmed.indexOf("http://") === 0 ||
      trimmed.indexOf("mailto:") === 0
    ) {
      return true;
    }
    return false;
  }

  function sanitizeCaptionNode(node, doc) {
    if (node.nodeType === 3) {
      return doc.createTextNode(node.nodeValue || "");
    }
    if (node.nodeType !== 1) {
      return null;
    }
    var tag = node.tagName.toUpperCase();
    if (!SAFE_TAGS[tag]) {
      var frag = doc.createDocumentFragment();
      for (var i = 0; i < node.childNodes.length; i++) {
        var childClean = sanitizeCaptionNode(node.childNodes[i], doc);
        if (childClean) frag.appendChild(childClean);
      }
      return frag;
    }
    var cleanEl = doc.createElement(tag.toLowerCase());
    if (tag === "A") {
      var rawHref = node.getAttribute("href") || "";
      if (isSafeHref(rawHref)) {
        cleanEl.setAttribute("href", rawHref);
        if (/^https?:\/\//i.test(rawHref) && rawHref.indexOf(window.location.origin) !== 0) {
          cleanEl.setAttribute("target", "_blank");
          cleanEl.setAttribute("rel", "noopener");
        }
      }
    }
    for (var j = 0; j < node.childNodes.length; j++) {
      var c = sanitizeCaptionNode(node.childNodes[j], doc);
      if (c) cleanEl.appendChild(c);
    }
    return cleanEl;
  }

  function buildCaptionFragment(captionEl) {
    if (!captionEl) return null;
    var text = (captionEl.textContent || "").trim();
    if (!text) return null;
    var frag = document.createDocumentFragment();
    for (var i = 0; i < captionEl.childNodes.length; i++) {
      var clean = sanitizeCaptionNode(captionEl.childNodes[i], document);
      if (clean) frag.appendChild(clean);
    }
    return frag;
  }

  function largestSrcsetUrl(srcset) {
    if (!srcset) return "";
    var bestUrl = "";
    var bestW = 0;
    srcset.split(",").forEach(function (part) {
      var tokens = part.trim().split(/\s+/);
      if (!tokens[0]) return;
      var w = 0;
      if (tokens[1] && /^\d+w$/i.test(tokens[1])) {
        w = parseInt(tokens[1], 10);
      } else if (tokens[1] && /^\d+(?:\.\d+)?x$/i.test(tokens[1])) {
        w = Math.round(parseFloat(tokens[1]) * 1000);
      }
      if (w >= bestW) {
        bestW = w;
        bestUrl = tokens[0];
      }
    });
    return bestUrl;
  }

  function collectFullCandidates(img, linkedImageHref) {
    var list = [];
    function pushUnique(u) {
      if (u && list.indexOf(u) === -1) list.push(u);
    }
    pushUnique(linkedImageHref);
    pushUnique(img.getAttribute("data-wppt-full-src"));
    pushUnique(largestSrcsetUrl(img.getAttribute("srcset") || ""));

    var rawSrc = img.getAttribute("src") || img.currentSrc || "";
    if (rawSrc.indexOf("/wp-content/uploads/") !== -1 && WP_SIZED_RE.test(rawSrc)) {
      pushUnique(rawSrc.replace(WP_SIZED_RE, "$2$3"));
    }
    return list;
  }

  function init() {
    if (!document.body || document.body.classList.contains("home")) return;

    var rawImages = Array.prototype.slice.call(
      document.querySelectorAll(".wp-block-post-content img")
    );
    if (!rawImages.length) return;

    var items = [];

    rawImages.forEach(function (img) {
      if (img.matches && img.matches(".emoji, .wp-smiley")) return;
      if (img.closest(EXCLUDE_ANCESTOR_SELECTOR)) return;
      if (img.closest(".wppt-zoom-trigger")) return;
      var src = img.getAttribute("src") || img.currentSrc || "";
      if (!src) return;
      if (isTinyDecorative(img)) return;

      var link = img.closest("a[href]");
      var linkedMediaHref = "";
      if (link) {
        var href = link.getAttribute("href") || "";
        if (!IMAGE_URL_RE.test(href)) {
          return;
        }
        linkedMediaHref = href;
      }

      var captionEl = findCaptionElement(img);
      var captionPlain = captionEl ? (captionEl.textContent || "").replace(/\s+/g, " ").trim() : "";
      var altText = (img.getAttribute("alt") || "").replace(/\s+/g, " ").trim();
      var labelDetail = captionPlain || altText;
      if (labelDetail.length > 90) {
        labelDetail = labelDetail.slice(0, 87).trim() + "...";
      }

      var trigger = document.createElement("button");
      trigger.type = "button";
      trigger.className = "wppt-zoom-trigger";
      trigger.setAttribute("aria-haspopup", "dialog");
      trigger.setAttribute(
        "aria-label",
        labelDetail ? "Expand image: " + labelDetail : "Expand image in modal"
      );

      var chip = document.createElement("span");
      chip.className = "wppt-zoom-chip";
      chip.setAttribute("aria-hidden", "true");
      chip.innerHTML =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><polyline points="15 3 21 3 21 9"></polyline><polyline points="9 21 3 21 3 15"></polyline><line x1="21" y1="3" x2="14" y2="10"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg><span>Expand</span>';

      if (link && link.parentNode) {
        link.parentNode.insertBefore(trigger, link);
        trigger.appendChild(img);
        trigger.appendChild(chip);
        link.remove();
      } else if (img.parentNode) {
        img.parentNode.insertBefore(trigger, img);
        trigger.appendChild(img);
        trigger.appendChild(chip);
      } else {
        return;
      }

      var parentFig = trigger.closest("figure");
      if (parentFig) {
        parentFig.classList.add("has-wppt-zoom");
      }

      var itemIndex = items.length;
      items.push({
        img: img,
        trigger: trigger,
        captionEl: captionEl,
        alt: altText,
        fullCandidates: collectFullCandidates(img, linkedMediaHref),
        resolvedFullSrc: "",
      });

      trigger.addEventListener("click", function (event) {
        event.preventDefault();
        openAt(itemIndex);
      });
    });

    if (!items.length) return;

    var dialog = null;
    var cardEl = null;
    var counterEl = null;
    var zoomBtn = null;
    var zoomBtnLabel = null;
    var closeBtn = null;
    var prevBtn = null;
    var nextBtn = null;
    var viewportEl = null;
    var modalImg = null;
    var captionWrap = null;
    var captionBox = null;

    var activeIndex = 0;
    var isZoomed = false;
    var loadToken = 0;
    var dragState = null;
    var touchStartX = 0;
    var touchStartY = 0;

    function ensureDialog() {
      if (dialog) return;

      dialog = document.createElement("dialog");
      dialog.className = "wppt-lightbox";
      dialog.setAttribute("aria-label", "Expanded article image");

      dialog.innerHTML =
        '<div class="wppt-lightbox__card">' +
          '<div class="wppt-lightbox__bar">' +
            '<div class="wppt-lightbox__meta">' +
              '<span class="wppt-lightbox__badge-dot" aria-hidden="true"></span>' +
              '<span class="wppt-lightbox__counter">Figure</span>' +
            "</div>" +
            '<div class="wppt-lightbox__actions">' +
              '<button type="button" class="wppt-lightbox__btn wppt-lightbox__zoom-btn" aria-pressed="false" aria-label="Zoom in on image">' +
                '<svg class="wppt-lightbox__icon wppt-lightbox__icon--zoom-in" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>' +
                '<svg class="wppt-lightbox__icon wppt-lightbox__icon--zoom-out" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>' +
                '<span class="wppt-lightbox__zoom-label">Zoom</span>' +
              "</button>" +
              '<button type="button" class="wppt-lightbox__btn wppt-lightbox__close-btn" aria-label="Close image modal">' +
                "<span>Close</span>" +
                '<kbd class="wppt-lightbox__kbd" aria-hidden="true">Esc</kbd>' +
                '<svg class="wppt-lightbox__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>' +
              "</button>" +
            "</div>" +
          "</div>" +
          '<div class="wppt-lightbox__stage">' +
            '<button type="button" class="wppt-lightbox__nav wppt-lightbox__nav--prev" aria-label="Previous image in article">' +
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>' +
            "</button>" +
            '<div class="wppt-lightbox__viewport" tabindex="-1">' +
              '<img class="wppt-lightbox__img" alt="" decoding="async" />' +
            "</div>" +
            '<button type="button" class="wppt-lightbox__nav wppt-lightbox__nav--next" aria-label="Next image in article">' +
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>' +
            "</button>" +
          "</div>" +
          '<div class="wppt-lightbox__caption-wrap" hidden>' +
            '<p class="wppt-lightbox__caption"></p>' +
          "</div>" +
        "</div>";

      cardEl = dialog.querySelector(".wppt-lightbox__card");
      counterEl = dialog.querySelector(".wppt-lightbox__counter");
      zoomBtn = dialog.querySelector(".wppt-lightbox__zoom-btn");
      zoomBtnLabel = dialog.querySelector(".wppt-lightbox__zoom-label");
      closeBtn = dialog.querySelector(".wppt-lightbox__close-btn");
      prevBtn = dialog.querySelector(".wppt-lightbox__nav--prev");
      nextBtn = dialog.querySelector(".wppt-lightbox__nav--next");
      viewportEl = dialog.querySelector(".wppt-lightbox__viewport");
      modalImg = dialog.querySelector(".wppt-lightbox__img");
      captionWrap = dialog.querySelector(".wppt-lightbox__caption-wrap");
      captionBox = dialog.querySelector(".wppt-lightbox__caption");

      closeBtn.addEventListener("click", function () {
        closeDialog();
      });

      zoomBtn.addEventListener("click", function () {
        setZoom(!isZoomed);
      });

      prevBtn.addEventListener("click", function () {
        renderSlide(activeIndex - 1);
      });

      nextBtn.addEventListener("click", function () {
        renderSlide(activeIndex + 1);
      });

      dialog.addEventListener("click", function (event) {
        if (event.target === dialog) {
          closeDialog();
        }
      });

      dialog.addEventListener("close", function () {
        document.documentElement.classList.remove("has-wppt-lightbox-open");
        setZoom(false);
        var current = items[activeIndex];
        if (current && current.trigger && typeof current.trigger.focus === "function") {
          current.trigger.focus({ preventScroll: true });
        }
      });

      dialog.addEventListener("keydown", function (event) {
        if (event.key === "ArrowLeft" && items.length > 1 && !isZoomed) {
          event.preventDefault();
          renderSlide(activeIndex - 1);
        } else if (event.key === "ArrowRight" && items.length > 1 && !isZoomed) {
          event.preventDefault();
          renderSlide(activeIndex + 1);
        } else if (event.key === "+" || event.key === "=") {
          event.preventDefault();
          setZoom(true);
        } else if (event.key === "-") {
          event.preventDefault();
          setZoom(false);
        }
      });

      viewportEl.addEventListener("pointerdown", function (event) {
        if (event.button !== 0) return;
        dragState = {
          startX: event.clientX,
          startY: event.clientY,
          scrollLeft: viewportEl.scrollLeft,
          scrollTop: viewportEl.scrollTop,
          moved: false,
          pointerId: event.pointerId,
        };
        if (isZoomed) {
          viewportEl.classList.add("is-dragging");
        }
      });

      viewportEl.addEventListener("pointermove", function (event) {
        if (!dragState) return;
        var dx = event.clientX - dragState.startX;
        var dy = event.clientY - dragState.startY;
        if (Math.abs(dx) > 5 || Math.abs(dy) > 5) {
          dragState.moved = true;
        }
        if (isZoomed && dragState.moved) {
          viewportEl.scrollLeft = dragState.scrollLeft - dx;
          viewportEl.scrollTop = dragState.scrollTop - dy;
        }
      });

      viewportEl.addEventListener("pointerup", function (event) {
        var wasMoved = dragState && dragState.moved;
        dragState = null;
        viewportEl.classList.remove("is-dragging");
        if (!wasMoved && event.target === modalImg) {
          setZoom(!isZoomed);
        }
      });

      viewportEl.addEventListener("pointercancel", function () {
        dragState = null;
        viewportEl.classList.remove("is-dragging");
      });

      viewportEl.addEventListener(
        "touchstart",
        function (event) {
          if (isZoomed || !event.touches || event.touches.length !== 1) return;
          touchStartX = event.touches[0].clientX;
          touchStartY = event.touches[0].clientY;
        },
        { passive: true }
      );

      viewportEl.addEventListener(
        "touchend",
        function (event) {
          if (
            isZoomed ||
            items.length <= 1 ||
            !touchStartX ||
            !event.changedTouches ||
            !event.changedTouches.length
          ) {
            return;
          }
          var dx = event.changedTouches[0].clientX - touchStartX;
          var dy = event.changedTouches[0].clientY - touchStartY;
          touchStartX = 0;
          touchStartY = 0;
          if (Math.abs(dx) > 52 && Math.abs(dx) > Math.abs(dy) * 1.4) {
            renderSlide(dx < 0 ? activeIndex + 1 : activeIndex - 1);
          }
        },
        { passive: true }
      );

      document.body.appendChild(dialog);
    }

    function setZoom(nextZoom) {
      isZoomed = Boolean(nextZoom);
      if (!dialog) return;
      dialog.classList.toggle("is-zoomed", isZoomed);
      zoomBtn.setAttribute("aria-pressed", isZoomed ? "true" : "false");
      zoomBtn.setAttribute(
        "aria-label",
        isZoomed ? "Fit image to modal" : "Zoom in on image"
      );
      zoomBtnLabel.textContent = isZoomed ? "Fit" : "Zoom";

      if (isZoomed) {
        var stageW = viewportEl.clientWidth || 720;
        var natW = modalImg.naturalWidth || stageW;
        var targetW = Math.max(Math.round(stageW * 1.65), natW);
        modalImg.style.width = targetW + "px";
        modalImg.style.maxWidth = "none";
        modalImg.style.maxHeight = "none";
        requestAnimationFrame(function () {
          viewportEl.scrollLeft = Math.max(0, (viewportEl.scrollWidth - viewportEl.clientWidth) / 2);
          viewportEl.scrollTop = 0;
        });
      } else {
        modalImg.style.width = "";
        modalImg.style.maxWidth = "";
        modalImg.style.maxHeight = "";
        viewportEl.scrollLeft = 0;
        viewportEl.scrollTop = 0;
      }
    }

    function upgradeToFullRes(item, token) {
      if (item.resolvedFullSrc) {
        if (modalImg.src !== item.resolvedFullSrc) {
          modalImg.src = item.resolvedFullSrc;
        }
        return;
      }
      var candidates = item.fullCandidates;
      if (!candidates || !candidates.length) return;

      function tryCandidate(idx) {
        if (idx >= candidates.length || token !== loadToken) return;
        var url = candidates[idx];
        if (!url || url === modalImg.src) {
          tryCandidate(idx + 1);
          return;
        }
        var probe = new Image();
        probe.decoding = "async";
        probe.onload = function () {
          if (token !== loadToken) return;
          if (probe.naturalWidth > 0 && probe.naturalWidth >= (modalImg.naturalWidth || 0)) {
            item.resolvedFullSrc = url;
            modalImg.src = url;
          } else {
            tryCandidate(idx + 1);
          }
        };
        probe.onerror = function () {
          tryCandidate(idx + 1);
        };
        probe.src = url;
      }

      tryCandidate(0);
    }

    function renderSlide(nextIdx) {
      ensureDialog();
      activeIndex = ((nextIdx % items.length) + items.length) % items.length;
      var item = items[activeIndex];
      var token = ++loadToken;

      setZoom(false);

      var initialSrc =
        item.resolvedFullSrc ||
        item.img.currentSrc ||
        item.img.getAttribute("src") ||
        "";
      modalImg.src = initialSrc;
      modalImg.alt = item.alt || "";

      if (items.length > 1) {
        counterEl.textContent = "Figure " + (activeIndex + 1) + " of " + items.length;
        prevBtn.hidden = false;
        nextBtn.hidden = false;
      } else {
        counterEl.textContent = "Figure View";
        prevBtn.hidden = true;
        nextBtn.hidden = true;
      }

      captionBox.textContent = "";
      var captionFrag = buildCaptionFragment(item.captionEl);
      if (captionFrag) {
        captionBox.appendChild(captionFrag);
        captionWrap.hidden = false;
        dialog.classList.remove("is-captionless");
      } else {
        captionWrap.hidden = true;
        dialog.classList.add("is-captionless");
      }

      upgradeToFullRes(item, token);
    }

    function openAt(index) {
      ensureDialog();
      renderSlide(index);
      document.documentElement.classList.add("has-wppt-lightbox-open");
      if (typeof dialog.showModal === "function") {
        if (!dialog.open) {
          dialog.showModal();
        }
      } else {
        dialog.setAttribute("open", "");
      }
      closeBtn.focus({ preventScroll: true });
    }

    function closeDialog() {
      if (!dialog) return;
      if (dialog.open && typeof dialog.close === "function") {
        dialog.close();
      } else {
        dialog.removeAttribute("open");
        document.documentElement.classList.remove("has-wppt-lightbox-open");
      }
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
