/**
 * Catalog behaviors for specimens: stepper, toggle label, slider readout,
 * folder tabs, dialog, toast, gallery, and the code-window copy control.
 * No-ops when the matching markup is absent.
 */
(function () {
  document.querySelectorAll("[data-cds-step]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var wrap = btn.closest(".cds-number");
      var input = wrap && wrap.querySelector("input");
      if (!input) return;
      var step = Number(btn.getAttribute("data-cds-step")) || 0;
      var next = Number(input.value || 0) + step;
      var min = input.min === "" ? -Infinity : Number(input.min);
      var max = input.max === "" ? Infinity : Number(input.max);
      input.value = String(Math.min(max, Math.max(min, next)));
    });
  });

  document.querySelectorAll(".cds-toggle__input").forEach(function (input) {
    var state = input.parentElement.querySelector(".cds-toggle__state");
    function sync() {
      if (!state) return;
      state.textContent = input.checked
        ? state.getAttribute("data-enabled") || "On"
        : state.getAttribute("data-disabled") || "Off";
    }
    input.addEventListener("change", sync);
    sync();
  });

  document.querySelectorAll(".cds-slider").forEach(function (input) {
    var output = input.parentElement.querySelector(".cds-slider__value");
    if (!output) return;
    input.addEventListener("input", function () {
      output.textContent = input.value;
    });
  });

  document.querySelectorAll(".cds-tabs").forEach(function (root) {
    var tabs = Array.prototype.slice.call(root.querySelectorAll("[data-cds-tab]"));
    var panels = Array.prototype.slice.call(root.querySelectorAll("[data-cds-panel]"));
    tabs.forEach(function (tab) {
      tab.addEventListener("click", function () {
        var id = tab.getAttribute("data-cds-tab");
        tabs.forEach(function (item) {
          var on = item === tab;
          item.classList.toggle("is-current", on);
          item.setAttribute("aria-selected", on ? "true" : "false");
          item.tabIndex = on ? 0 : -1;
        });
        panels.forEach(function (panel) {
          panel.hidden = panel.getAttribute("data-cds-panel") !== id;
        });
      });
    });
  });

  document.querySelectorAll("[data-cds-dialog-open]").forEach(function (btn) {
    btn.addEventListener("click", function (event) {
      var dialog = document.getElementById(btn.getAttribute("data-cds-dialog-open"));
      if (!dialog || !dialog.showModal) return;
      event.preventDefault();
      dialog.showModal();
    });
  });

  document.querySelectorAll("form.cds-form").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      var action = form.getAttribute("action") || "";
      if (action === "" || action === "#") event.preventDefault();
    });
  });

  document.querySelectorAll("[data-cds-toast]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var stage = btn.closest(".cds-toast-stage");
      var toast = stage && stage.querySelector(".cds-toast");
      if (!toast) return;
      var text = toast.querySelector("p");
      if (text) text.textContent = btn.getAttribute("data-cds-toast") || "";
      toast.hidden = false;
      clearTimeout(toast._cdsTimer);
      toast._cdsTimer = setTimeout(function () {
        toast.hidden = true;
      }, 4000);
    });
  });

  document.querySelectorAll(".cds-toast__close").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var toast = btn.closest(".cds-toast");
      if (toast) toast.hidden = true;
    });
  });

  document.querySelectorAll("[data-cds-copy]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var root = btn.closest(".cds-code-window");
      var code = root && root.querySelector("code");
      if (!code || !navigator.clipboard) return;
      navigator.clipboard.writeText(code.textContent || "").then(function () {
        btn.setAttribute("data-copied", "true");
        setTimeout(function () {
          btn.removeAttribute("data-copied");
        }, 1500);
      });
    });
  });

  document.querySelectorAll(".cds-gallery").forEach(function (root) {
    var thumbs = Array.prototype.slice.call(root.querySelectorAll(".cds-gallery__thumb"));
    var stage = root.querySelector(".cds-gallery__img");
    var caption = root.querySelector(".cds-gallery__caption");
    var count = root.querySelector(".cds-gallery__count");
    var dialog = root.querySelector("dialog");
    var dialogImg = dialog && dialog.querySelector("img");
    var dialogCaption = dialog && dialog.querySelector(".cds-gallery__dialog-caption");
    var index = 0;

    function show(next) {
      if (!thumbs.length) return;
      index = (next + thumbs.length) % thumbs.length;
      var img = thumbs[index].querySelector("img");
      if (!img) return;
      var src = img.getAttribute("src");
      var alt = img.getAttribute("alt") || "";
      if (stage) {
        stage.src = src;
        stage.alt = alt;
      }
      if (caption) caption.textContent = alt;
      if (count) count.textContent = index + 1 + " of " + thumbs.length;
      if (dialogImg) {
        dialogImg.src = src;
        dialogImg.alt = alt;
      }
      if (dialogCaption) dialogCaption.textContent = alt;
      thumbs.forEach(function (thumb, i) {
        thumb.setAttribute("aria-current", i === index ? "true" : "false");
      });
    }

    thumbs.forEach(function (thumb, i) {
      thumb.addEventListener("click", function () {
        show(i);
      });
    });

    root.querySelectorAll("[data-cds-gallery='prev']").forEach(function (btn) {
      btn.addEventListener("click", function () { show(index - 1); });
    });
    root.querySelectorAll("[data-cds-gallery='next']").forEach(function (btn) {
      btn.addEventListener("click", function () { show(index + 1); });
    });
    if (dialog && dialog.showModal) {
      root.querySelectorAll("[data-cds-gallery='open']").forEach(function (btn) {
        btn.addEventListener("click", function () { dialog.showModal(); });
      });
    }
    show(0);
  });

  document.querySelectorAll("[data-host-row]").forEach(function (row) {
    var current = null;

    function syncSlot(slot, on) {
      slot.classList.toggle("is-open", on);
      var btn = slot.querySelector(".cds-host__toggle");
      if (btn) btn.setAttribute("aria-expanded", on ? "true" : "false");
      var swap = slot.querySelector(".cds-host__swap");
      if (!swap) return;
      swap.setAttribute("aria-hidden", on ? "false" : "true");
      if ("inert" in swap) swap.inert = !on;
      if (on) swap.removeAttribute("inert");
      else swap.setAttribute("inert", "");
      swap.querySelectorAll("a, button").forEach(function (el) {
        if (on) el.removeAttribute("tabindex");
        else el.setAttribute("tabindex", "-1");
      });
    }

    function show(id) {
      if (!id || id === current) return;
      row.querySelectorAll(".cds-host-slot").forEach(function (slot) {
        syncSlot(slot, slot.getAttribute("data-host") === id);
      });
      current = id;
    }

    function clear() {
      row.querySelectorAll(".cds-host-slot").forEach(function (slot) {
        syncSlot(slot, false);
      });
      current = null;
    }

    clear();

    row.addEventListener("pointerover", function (event) {
      if (event.pointerType === "touch") return;
      var slot = event.target.closest(".cds-host-slot");
      if (!slot) return;
      show(slot.getAttribute("data-host"));
    });

    row.addEventListener("pointerleave", function (event) {
      if (event.pointerType === "touch") return;
      clear();
    });

    row.addEventListener("focusin", function (event) {
      var slot = event.target.closest(".cds-host-slot");
      if (!slot) return;
      show(slot.getAttribute("data-host"));
    });

    row.addEventListener("focusout", function (event) {
      if (event.relatedTarget && row.contains(event.relatedTarget)) return;
      clear();
    });

    row.addEventListener("keydown", function (event) {
      if (event.key !== "Escape" || !current) return;
      var activeSlot = row.querySelector('.cds-host-slot[data-host="' + current + '"]');
      var swap = activeSlot && activeSlot.querySelector(".cds-host__swap");
      var toggle = activeSlot && activeSlot.querySelector(".cds-host__toggle");
      var focusInSwap = swap && document.activeElement && swap.contains(document.activeElement);
      if (focusInSwap && toggle) toggle.focus();
      clear();
    });

    row.querySelectorAll(".cds-host__toggle").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var slot = btn.closest(".cds-host-slot");
        if (!slot) return;
        var id = slot.getAttribute("data-host");
        if (current === id) {
          clear();
        } else {
          show(id);
        }
      });
    });
  });
})();

/**
 * Studio acoustic waveform: slender harmonic bars that dip behind the host
 * stage and rise on the outer wings, with a calm breathing pulse in CSS.
 */
(function () {
  var shells = document.querySelectorAll(".cds-soundwave:empty");
  if (!shells.length) return;

  var NS = "http://www.w3.org/2000/svg";
  var WIDTH = 1600;
  var HALF = 155;
  var PAD = 35;
  var BARS = 108;
  var STEP = WIDTH / BARS;
  var BAR_W = 4.2;
  var RX = 2.1;

  function barHalf(i) {
    var t = i / (BARS - 1);
    var distFromCenter = Math.abs(t - 0.5) * 2;
    /* Quiet behind the 4 host cards in the center; fuller on the left/right wings */
    var wingBell = Math.sin(Math.PI * t);
    var centerDip = 0.22 + 0.78 * Math.pow(Math.min(1, distFromCenter * 1.35), 1.4);
    var harmonic =
      0.45 +
      0.55 *
        Math.abs(
          Math.sin(i * 0.52) * Math.cos(i * 0.89) + Math.sin(i * 1.73) * 0.35
        );
    return Math.max(8, HALF * wingBell * centerDip * harmonic);
  }

  function el(name, attrs) {
    var node = document.createElementNS(NS, name);
    if (attrs) {
      Object.keys(attrs).forEach(function (key) {
        node.setAttribute(key, attrs[key]);
      });
    }
    return node;
  }

  shells.forEach(function (shell, index) {
    if (shell.childNodes.length) return;

    var gradId = "cds-sw-grad-" + index;
    var svg = el("svg", {
      class: "cds-soundwave__track",
      viewBox: "0 " + (-HALF - PAD) + " " + WIDTH + " " + (HALF * 2 + PAD * 2),
      overflow: "visible",
      preserveAspectRatio: "xMidYMid slice",
      focusable: "false",
      "aria-hidden": "true",
    });

    var defs = el("defs");
    var grad = el("linearGradient", {
      id: gradId,
      gradientUnits: "userSpaceOnUse",
      x1: "0",
      y1: "0",
      x2: String(WIDTH),
      y2: "0",
    });
    [
      ["0%", "var(--cds-primary-2)"],
      ["24%", "var(--cds-primary)"],
      ["50%", "var(--cds-pink)"],
      ["76%", "var(--cds-accent)"],
      ["100%", "var(--cds-primary-2)"],
    ].forEach(function (stop) {
      grad.appendChild(
        el("stop", { offset: stop[0], "stop-color": stop[1] })
      );
    });
    defs.appendChild(grad);
    svg.appendChild(defs);

    var track = el("g", {
      class: "cds-soundwave__bars",
      fill: "url(#" + gradId + ")",
    });

    for (var i = 0; i < BARS; i++) {
      var x = i * STEP + (STEP - BAR_W) / 2;
      var up = barHalf(i);
      var down = up * 0.86;
      var bar = el("g", {
        class: "cds-soundwave__bar",
        style: "--sw-i:" + i,
      });
      bar.appendChild(
        el("rect", {
          class: "cds-soundwave__chip",
          x: x.toFixed(2),
          y: (-up - 3).toFixed(2),
          width: String(BAR_W),
          height: Math.max(4, up).toFixed(2),
          rx: String(RX),
        })
      );
      bar.appendChild(
        el("rect", {
          class: "cds-soundwave__chip",
          x: x.toFixed(2),
          y: "3",
          width: String(BAR_W),
          height: Math.max(4, down).toFixed(2),
          rx: String(RX),
        })
      );
      track.appendChild(bar);
    }

    svg.appendChild(track);

    svg.appendChild(
      el("line", {
        class: "cds-soundwave__axis",
        x1: "0",
        x2: String(WIDTH),
        y1: "0",
        y2: "0",
      })
    );

    shell.appendChild(svg);
  });
})();

/**
 * Click-to-play YouTube embed for episode artwork frames (`[data-wppt-youtube]`).
 */
(function () {
  document.querySelectorAll("[data-wppt-youtube]").forEach(function (trigger) {
    trigger.addEventListener("click", function (event) {
      var embedUrl = trigger.getAttribute("data-wppt-youtube");
      if (!embedUrl) return;
      event.preventDefault();
      var frame = trigger.closest(".wppt-episode__art") || trigger.parentElement;
      if (!frame) return;
      var iframe = document.createElement("iframe");
      iframe.className = "wppt-episode__iframe";
      iframe.src = embedUrl + "?autoplay=1&rel=0";
      iframe.title = trigger.getAttribute("aria-label") || "YouTube video player";
      iframe.setAttribute("frameborder", "0");
      iframe.setAttribute(
        "allow",
        "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
      );
      iframe.setAttribute("allowfullscreen", "true");
      trigger.replaceWith(iframe);
      frame.classList.add("is-playing");
    });
  });
})();

