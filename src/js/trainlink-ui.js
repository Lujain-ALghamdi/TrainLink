/* ============================================================================
   TrainLink UI — interactions (vanilla JS, no dependencies)
   Safe to load on every page. All features are opt-in via data-attributes
   or degrade silently if their target elements are absent.
   ========================================================================= */
(function () {
  "use strict";

  var reduceMotion = window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ---------------------------------------------------------------------- */
  /* 1. Scroll reveal                                                       */
  /* ---------------------------------------------------------------------- */
  function initReveal() {
    var els = document.querySelectorAll("[data-tl-reveal]");
    if (!els.length) return;
    if (reduceMotion || !("IntersectionObserver" in window)) {
      els.forEach(function (el) { el.classList.add("is-visible"); });
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) {
          e.target.classList.add("is-visible");
          io.unobserve(e.target);
        }
      });
    }, { threshold: 0.12, rootMargin: "0px 0px -8% 0px" });
    els.forEach(function (el) { io.observe(el); });
  }

  /* ---------------------------------------------------------------------- */
  /* 2. Count-up  ( <span data-tl-count="1245" data-tl-suffix="+"> )        */
  /* ---------------------------------------------------------------------- */
  function animateCount(el) {
    var target = parseFloat(el.getAttribute("data-tl-count")) || 0;
    var suffix = el.getAttribute("data-tl-suffix") || "";
    var prefix = el.getAttribute("data-tl-prefix") || "";
    var dur = 1400;
    if (reduceMotion) { el.textContent = prefix + target.toLocaleString() + suffix; return; }
    var start = null;
    function frame(ts) {
      if (!start) start = ts;
      var p = Math.min((ts - start) / dur, 1);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = prefix + Math.round(target * eased).toLocaleString() + suffix;
      if (p < 1) requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
  }
  function initCount() {
    var els = document.querySelectorAll("[data-tl-count]");
    if (!els.length) return;
    if (!("IntersectionObserver" in window)) { els.forEach(animateCount); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { animateCount(e.target); io.unobserve(e.target); }
      });
    }, { threshold: 0.5 });
    els.forEach(function (el) { io.observe(el); });
  }

  /* ---------------------------------------------------------------------- */
  /* 3. Sticky navbar state                                                 */
  /* ---------------------------------------------------------------------- */
  function initNav() {
    var nav = document.querySelector(".tl-nav");
    if (!nav) return;
    var onScroll = function () {
      nav.classList.toggle("is-stuck", window.scrollY > 8);
    };
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
  }

  /* ---------------------------------------------------------------------- */
  /* 4. Back to top                                                         */
  /* ---------------------------------------------------------------------- */
  function initToTop() {
    var btn = document.createElement("button");
    btn.className = "tl-totop";
    btn.type = "button";
    btn.setAttribute("aria-label", "Back to top");
    btn.innerHTML = '<i class="fa fa-arrow-up" aria-hidden="true"></i>';
    document.body.appendChild(btn);
    var onScroll = function () {
      btn.classList.toggle("is-visible", window.scrollY > 400);
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    btn.addEventListener("click", function () {
      window.scrollTo({ top: 0, behavior: reduceMotion ? "auto" : "smooth" });
    });
    onScroll();
  }

  /* ---------------------------------------------------------------------- */
  /* 5. Toasts —  window.tlToast({title, message, type, timeout})           */
  /* ---------------------------------------------------------------------- */
  var toastWrap;
  function ensureWrap() {
    if (!toastWrap) {
      toastWrap = document.createElement("div");
      toastWrap.className = "tl-toast-wrap";
      toastWrap.setAttribute("aria-live", "polite");
      toastWrap.setAttribute("role", "status");
      document.body.appendChild(toastWrap);
    }
    return toastWrap;
  }
  var TOAST_ICONS = {
    success: "fa-check-circle", danger: "fa-exclamation-circle",
    warning: "fa-exclamation-triangle", info: "fa-info-circle"
  };
  window.tlToast = function (opts) {
    opts = opts || {};
    var type = opts.type || "info";
    var wrap = ensureWrap();
    var t = document.createElement("div");
    t.className = "tl-toast tl-toast--" + type;
    t.innerHTML =
      '<span class="tl-toast__icon"><i class="fa ' + (TOAST_ICONS[type] || TOAST_ICONS.info) + '"></i></span>' +
      '<div class="tl-toast__body">' +
        (opts.title ? "<strong>" + escapeHtml(opts.title) + "</strong>" : "") +
        escapeHtml(opts.message || "") +
      "</div>" +
      '<button class="tl-toast__close" aria-label="Dismiss">&times;</button>';
    wrap.appendChild(t);
    requestAnimationFrame(function () { t.classList.add("is-in"); });
    var close = function () {
      t.classList.add("is-out");
      setTimeout(function () { t.remove(); }, 400);
    };
    t.querySelector(".tl-toast__close").addEventListener("click", close);
    if (opts.timeout !== 0) setTimeout(close, opts.timeout || 5000);
    return close;
  };

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  /* Auto-emit toast from a server-rendered element:
     <div data-tl-toast data-type="success" data-title="Done">Message</div>   */
  function initServerToasts() {
    document.querySelectorAll("[data-tl-toast]").forEach(function (el) {
      window.tlToast({
        type: el.getAttribute("data-type") || "info",
        title: el.getAttribute("data-title") || "",
        message: el.getAttribute("data-message") || el.textContent.trim(),
        timeout: parseInt(el.getAttribute("data-timeout"), 10) || 6000
      });
      el.remove();
    });
  }

  /* ---------------------------------------------------------------------- */
  /* 6. Subtle pointer tilt  ( <div data-tl-tilt> )                         */
  /* ---------------------------------------------------------------------- */
  function initTilt() {
    if (reduceMotion || window.matchMedia("(pointer: coarse)").matches) return;
    document.querySelectorAll("[data-tl-tilt]").forEach(function (el) {
      var max = 6;
      el.style.transition = "transform .3s cubic-bezier(.22,.61,.36,1)";
      el.addEventListener("mousemove", function (e) {
        var r = el.getBoundingClientRect();
        var px = (e.clientX - r.left) / r.width - 0.5;
        var py = (e.clientY - r.top) / r.height - 0.5;
        el.style.transform = "perspective(900px) rotateY(" + (px * max) + "deg) rotateX(" + (-py * max) + "deg)";
      });
      el.addEventListener("mouseleave", function () {
        el.style.transform = "perspective(900px) rotateY(0) rotateX(0)";
      });
    });
  }

  /* ---------------------------------------------------------------------- */
  /* 7. Confirm dialogs kept accessible (progressive)                       */
  /*    <form data-tl-confirm="Log out of TrainLink?"> …                    */
  /* ---------------------------------------------------------------------- */
  function initConfirm() {
    document.querySelectorAll("[data-tl-confirm]").forEach(function (form) {
      form.addEventListener("submit", function (e) {
        if (!window.confirm(form.getAttribute("data-tl-confirm"))) e.preventDefault();
      });
    });
  }

  /* ---------------------------------------------------------------------- */
  /* 8. Dashboard sidebar drawer (mobile)                                   */
  /* ---------------------------------------------------------------------- */
  function initSidebar() {
    var sidebar = document.querySelector(".tl-sidebar");
    var toggle = document.querySelector("[data-tl-sidebar-toggle]");
    if (!sidebar || !toggle) return;

    var scrim = document.querySelector(".tl-scrim");
    if (!scrim) {
      scrim = document.createElement("div");
      scrim.className = "tl-scrim";
      document.body.appendChild(scrim);
    }
    var open = function () { sidebar.classList.add("is-open"); scrim.classList.add("is-open"); toggle.setAttribute("aria-expanded", "true"); };
    var close = function () { sidebar.classList.remove("is-open"); scrim.classList.remove("is-open"); toggle.setAttribute("aria-expanded", "false"); };
    var toggleFn = function () { sidebar.classList.contains("is-open") ? close() : open(); };

    toggle.addEventListener("click", toggleFn);
    scrim.addEventListener("click", close);
    document.addEventListener("keydown", function (e) { if (e.key === "Escape") close(); });
    sidebar.querySelectorAll("a").forEach(function (a) {
      a.addEventListener("click", function () { if (window.innerWidth < 992) close(); });
    });
    window.addEventListener("resize", function () { if (window.innerWidth >= 992) close(); });
  }

  /* ---------------------------------------------------------------------- */
  /* 9. Notification dropdown                                               */
  /*    <button data-tl-notif-toggle> … <div class="tl-notif"> …            */
  /* ---------------------------------------------------------------------- */
  function initNotif() {
    var toggle = document.querySelector("[data-tl-notif-toggle]");
    var panel = document.querySelector(".tl-notif");
    if (!toggle || !panel) return;

    var close = function () { panel.classList.remove("is-open"); toggle.setAttribute("aria-expanded", "false"); };
    toggle.addEventListener("click", function (e) {
      e.stopPropagation();
      var isOpen = panel.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
    });
    document.addEventListener("click", function (e) {
      if (!panel.contains(e.target) && !toggle.contains(e.target)) close();
    });
    document.addEventListener("keydown", function (e) { if (e.key === "Escape") close(); });
  }

  /* ---------------------------------------------------------------------- */
  /* 10. Boot                                                              */
  /* ---------------------------------------------------------------------- */
  function boot() {
    window.__tlUILoaded = true;
    initReveal();
    initCount();
    initNav();
    initToTop();
    initServerToasts();
    initTilt();
    initConfirm();
    initSidebar();
    initNotif();
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
