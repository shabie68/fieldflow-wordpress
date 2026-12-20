(function () {
    "use strict";

    function initialiseMobileNavigation() {
        const header = document.querySelector(".ff-site-header");
        if (!header) return;

        const toggle = header.querySelector(".ff-mobile-menu-toggle");
        const navigation = header.querySelector("#ff-mobile-navigation");

        if (!toggle || !navigation) return;

        function closeMenu(returnFocus) {
            navigation.hidden = true;
            toggle.setAttribute("aria-expanded", "false");
            toggle.setAttribute("aria-label", "Open navigation menu");

            if (returnFocus) {
                toggle.focus();
            }
        }

        function openMenu() {
            navigation.hidden = false;
            toggle.setAttribute("aria-expanded", "true");
            toggle.setAttribute("aria-label", "Close navigation menu");
        }

        toggle.addEventListener("click", function () {
            if (toggle.getAttribute("aria-expanded") === "true") {
                closeMenu(false);
            } else {
                openMenu();
            }
        });

        navigation.addEventListener("click", function (event) {
            if (event.target.closest("a")) {
                closeMenu(false);
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && !navigation.hidden) {
                closeMenu(true);
            }
        });

        document.addEventListener("click", function (event) {
            if (!header.contains(event.target) && !navigation.hidden) {
                closeMenu(false);
            }
        });

        const desktopBreakpoint = window.matchMedia("(min-width: 768px)");

        function handleBreakpointChange(event) {
            if (event.matches) {
                closeMenu(false);
            }
        }

        if (desktopBreakpoint.addEventListener) {
            desktopBreakpoint.addEventListener("change", handleBreakpointChange);
        } else {
            desktopBreakpoint.addListener(handleBreakpointChange);
        }
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initialiseMobileNavigation);
    } else {
        initialiseMobileNavigation();
    }
})();
