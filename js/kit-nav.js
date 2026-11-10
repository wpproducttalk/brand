/**
 * Catalog sidebar. Each parent with children toggles only itself.
 * Below 60rem, injects a mobile menu toggle and popout drawer for the catalog.
 */
(function () {
  document.querySelectorAll(".kit-nav__group").forEach(function (group) {
    var button = group.querySelector(":scope > .kit-nav__toggle");
    var sub = group.querySelector(":scope > .kit-nav__sub");
    if (!button || !sub) return;

    function sync(open) {
      group.classList.toggle("is-open", open);
      button.setAttribute("aria-expanded", open ? "true" : "false");
      if (open) sub.removeAttribute("inert");
      else sub.setAttribute("inert", "");
    }

    sync(group.classList.contains("is-open"));

    button.addEventListener("click", function () {
      sync(!group.classList.contains("is-open"));
    });
  });

  var sidebar = document.querySelector(".kit-sidebar");
  var nav = sidebar && sidebar.querySelector(".kit-nav");
  if (!sidebar || !nav) return;

  if (!nav.id) nav.id = "kit-catalog-nav";

  var menuBtn = document.createElement("button");
  menuBtn.type = "button";
  menuBtn.className = "kit-mobile-toggle";
  menuBtn.setAttribute("aria-expanded", "false");
  menuBtn.setAttribute("aria-controls", nav.id);
  menuBtn.setAttribute("aria-label", "Toggle navigation menu");
  menuBtn.innerHTML =
    '<svg class="kit-mobile-toggle__icon kit-mobile-toggle__icon--open" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">' +
    '<path d="M4 7h16M4 12h16M4 17h16"/>' +
    "</svg>" +
    '<svg class="kit-mobile-toggle__icon kit-mobile-toggle__icon--close" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">' +
    '<path d="M6 6l12 12M18 6L6 18"/>' +
    "</svg>" +
    '<span class="kit-mobile-toggle__label">Menu</span>';

  var brand = sidebar.querySelector(".kit-sidebar__brand");
  if (brand && brand.nextSibling) {
    sidebar.insertBefore(menuBtn, brand.nextSibling);
  } else {
    sidebar.insertBefore(menuBtn, nav);
  }

  var backdrop = document.createElement("div");
  backdrop.className = "kit-mobile-backdrop";
  backdrop.setAttribute("aria-hidden", "true");
  document.body.appendChild(backdrop);

  function setMenuOpen(open) {
    sidebar.classList.toggle("is-menu-open", open);
    backdrop.classList.toggle("is-visible", open);
    menuBtn.setAttribute("aria-expanded", open ? "true" : "false");
    var label = menuBtn.querySelector(".kit-mobile-toggle__label");
    if (label) label.textContent = open ? "Close" : "Menu";
  }

  menuBtn.addEventListener("click", function () {
    setMenuOpen(!sidebar.classList.contains("is-menu-open"));
  });

  backdrop.addEventListener("click", function () {
    setMenuOpen(false);
  });

  sidebar.addEventListener("click", function (e) {
    var link = e.target.closest("a");
    if (link && sidebar.classList.contains("is-menu-open")) {
      setMenuOpen(false);
    }
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && sidebar.classList.contains("is-menu-open")) {
      setMenuOpen(false);
      menuBtn.focus();
    }
  });

  var mq = window.matchMedia("(min-width: 60.01rem)");
  function handleViewport(e) {
    if (e.matches) setMenuOpen(false);
  }
  if (mq.addEventListener) mq.addEventListener("change", handleViewport);
})();
