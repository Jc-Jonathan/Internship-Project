// sidebar.js
document.addEventListener("DOMContentLoaded", () => {

  // Smooth scrolling for anchor links (in-page)
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener("click", function (e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute("href"));
      if (target) target.scrollIntoView({ behavior: "smooth", block: "start" });
    });
  });

  // Helper to initialize a collapsible area with smooth height animation
  function initCollapse(toggleId, contentId, storageKey) {
    const toggle = document.getElementById(toggleId);
    const content = document.getElementById(contentId);
    if (!toggle || !content) return;

    // style for smooth transition (fallback in case Tailwind isn't precompiled for transitions)
    content.style.transition = "max-height 300ms ease";

    // find chevron inside toggle (assumes the last <i> in the toggle)
    const chevron = toggle.querySelector("i.fas.fa-chevron-down");

    // open/close functions
    const open = () => {
      // set to full height
      content.style.maxHeight = content.scrollHeight + "px";
      toggle.setAttribute("aria-expanded", "true");
      if (chevron) chevron.style.transform = "rotate(180deg)";
    };
    const close = () => {
      content.style.maxHeight = "0px";
      toggle.setAttribute("aria-expanded", "false");
      if (chevron) chevron.style.transform = "";
    };

    // restore previous state from localStorage (optional)
    try {
      const saved = localStorage.getItem(storageKey);
      if (saved === "open") {
        open();
      } else {
        close();
      }
    } catch (e) {
      // ignore storage errors
      close();
    }

    // toggle on click
    toggle.addEventListener("click", () => {
      const isOpen = toggle.getAttribute("aria-expanded") === "true";
      if (isOpen) {
        close();
        try { localStorage.setItem(storageKey, "closed"); } catch {}
      } else {
        open();
        try { localStorage.setItem(storageKey, "open"); } catch {}
      }
    });

    // adjust maxHeight on window resize (keeps container height correct if contents wrap)
    window.addEventListener("resize", () => {
      if (toggle.getAttribute("aria-expanded") === "true") {
        // re-calc height
        content.style.maxHeight = content.scrollHeight + "px";
      }
    });
  }

  // initialize our two sections
  initCollapse("adminToggle", "adminFiles", "sidebar_admin");
  initCollapse("masterToggle", "masterFiles", "sidebar_master");

  // Highlight active nav link (simple heuristic)
  const currentPath = location.pathname.split("/").pop();
  document.querySelectorAll("nav a").forEach(a => {
    const href = a.getAttribute("href");
    if (!href) return;
    const target = href.split("/").pop();
    if (target === currentPath) {
      a.classList.add("bg-gray-100", "font-semibold");
      // If the active item is inside a collapsed section, open its parent
      const parent = a.closest("ul");
      if (parent && parent.id === "adminFiles") {
        document.getElementById("adminToggle")?.click();
      } else if (parent && parent.id === "masterFiles") {
        document.getElementById("masterToggle")?.click();
      }
    }
  });
});
