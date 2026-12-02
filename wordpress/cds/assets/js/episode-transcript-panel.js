(function () {
  var panel = document.getElementById("transcript");
  if (!panel) return;

  document.body.appendChild(panel);

  var sheet = panel.querySelector(".wppt-transcript-panel__sheet");
  var closeButton = panel.querySelector("[data-wppt-transcript-close]");
  var lastFocus = null;

  function isOpen() {
    return panel.classList.contains("is-open");
  }

  function openPanel() {
    lastFocus = document.activeElement;
    panel.classList.add("is-open");
    panel.setAttribute("aria-hidden", "false");
    document.documentElement.classList.add("wppt-transcript-open");
    window.requestAnimationFrame(function () {
      if (closeButton) closeButton.focus();
    });
  }

  function closePanel() {
    panel.classList.remove("is-open");
    panel.setAttribute("aria-hidden", "true");
    document.documentElement.classList.remove("wppt-transcript-open");
    if (sheet) sheet.scrollTop = 0;
    if (lastFocus && typeof lastFocus.focus === "function") lastFocus.focus();
  }

  document.addEventListener("click", function (event) {
    var opener = event.target && event.target.closest ? event.target.closest("[data-wppt-transcript-open]") : null;
    if (!opener) return;
    event.preventDefault();
    openPanel();
  });

  if (closeButton) closeButton.addEventListener("click", closePanel);

  panel.addEventListener("click", function (event) {
    if (event.target === panel && isOpen()) closePanel();
  });

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape" && isOpen()) closePanel();
  });

  if (window.location.hash === "#transcript") openPanel();
})();
