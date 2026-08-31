/**
 * TrainLink theme toggle + scroll-reveal.
 * Vanilla JS, no dependency on jQuery/Bootstrap. Two small, independent
 * pieces of UI polish:
 *   1. Light/dark theme, persisted in localStorage, falling back to the
 *      visitor's OS preference (prefers-color-scheme) on first visit.
 *   2. Fade-up reveal for elements marked `.reveal` as they scroll into
 *      view, skipped entirely when the visitor prefers reduced motion.
 */
(function () {
    "use strict";

    var STORAGE_KEY = "theme";
    var root = document.documentElement;

    function getPreferredTheme() {
        var stored = null;
        try {
            stored = localStorage.getItem(STORAGE_KEY);
        } catch (e) {
            /* localStorage unavailable (private mode, etc.) — fall back below */
        }
        if (stored === "light" || stored === "dark") {
            return stored;
        }
        return window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches
            ? "dark"
            : "light";
    }

    function applyTheme(theme) {
        root.setAttribute("data-theme", theme);
        document.querySelectorAll(".theme-toggle").forEach(function (btn) {
            btn.setAttribute("aria-label", theme === "dark" ? "Switch to light mode" : "Switch to dark mode");
            btn.setAttribute("aria-pressed", theme === "dark" ? "true" : "false");
        });
    }

    applyTheme(getPreferredTheme());

    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll(".theme-toggle").forEach(function (btn) {
            btn.addEventListener("click", function () {
                var next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
                applyTheme(next);
                try {
                    localStorage.setItem(STORAGE_KEY, next);
                } catch (e) {
                    /* ignore — theme still applies for this page view */
                }
            });
        });

        var reveals = document.querySelectorAll(".reveal");
        if (!reveals.length) {
            return;
        }

        var prefersReducedMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        if (prefersReducedMotion || typeof IntersectionObserver === "undefined") {
            reveals.forEach(function (el) {
                el.classList.add("is-visible");
            });
            return;
        }

        var observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("is-visible");
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12, rootMargin: "0px 0px -40px 0px" }
        );

        reveals.forEach(function (el) {
            observer.observe(el);
        });
    });
})();
