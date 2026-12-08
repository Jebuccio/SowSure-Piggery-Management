(() => {
  // --- Dark / Light Mode Toggle (TC-DASH-009) ---
  const syncThemeUI = (theme) => {
    const isDark = theme === "dark";
    document.documentElement.setAttribute("data-theme", theme);
    document.querySelectorAll("[data-theme-toggle]").forEach((btn) => {
      btn.setAttribute("aria-pressed", String(isDark));
      const icon = btn.querySelector("[data-theme-icon]");
      const label = btn.querySelector("[data-theme-label]");
      if (icon) icon.textContent = isDark ? "☀️" : "🌙";
      if (label) {
        const isCompact = btn.classList.contains("mobile-theme-pill");
        label.textContent = isDark
          ? (isCompact ? "Light" : "Light mode")
          : (isCompact ? "Dark" : "Dark mode");
      }
    });
  };

  const currentTheme = document.documentElement.getAttribute("data-theme") || "light";
  syncThemeUI(currentTheme);

  document.querySelectorAll("[data-theme-toggle]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const active = document.documentElement.getAttribute("data-theme") === "dark" ? "dark" : "light";
      const next = active === "dark" ? "light" : "dark";
      try {
        localStorage.setItem("sowsure_theme", next);
      } catch (e) {}
      syncThemeUI(next);
    });
  });

  // --- Existing UI Helpers ---
  document.querySelectorAll("[data-dismiss]").forEach((button) => {
    button.addEventListener("click", () => button.closest(".flash")?.remove());
  });

  document.querySelectorAll("[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
      if (!window.confirm(form.dataset.confirm || "Continue?")) event.preventDefault();
    });
  });

  document.querySelectorAll("[data-toggle-password]").forEach((button) => {
    button.addEventListener("click", () => {
      const input = button.parentElement?.querySelector("input");
      if (!input) return;
      const visible = input.type === "text";
      input.type = visible ? "password" : "text";
      button.textContent = visible ? "Show" : "Hide";
    });
  });

  const breedingInput = document.querySelector("[data-breeding-date]");
  const farrowingPreview = document.querySelector("[data-farrowing-preview]");
  const updateFarrowing = () => {
    if (!breedingInput?.value || !farrowingPreview) return;
    const [year, month, day] = breedingInput.value.split("-").map(Number);
    const date = new Date(Date.UTC(year, month - 1, day));
    date.setUTCDate(date.getUTCDate() + 114);
    farrowingPreview.textContent = new Intl.DateTimeFormat("en-PH", {
      year: "numeric",
      month: "short",
      day: "numeric",
      timeZone: "UTC",
    }).format(date);
  };
  breedingInput?.addEventListener("change", updateFarrowing);

  // Skip AJAX / custom-handled forms (such as SowSure AI chat)
  document.querySelectorAll("form").forEach((form) => {
    if (form.hasAttribute("data-no-loading") || form.id === "aiComposerForm") return;
    form.addEventListener("submit", (event) => {
      if (event.defaultPrevented || !form.checkValidity()) return;
      const submit = form.querySelector('button[type="submit"]');
      if (submit) {
        submit.dataset.originalText = submit.textContent;
        submit.textContent = "Please wait…";
        submit.setAttribute("aria-busy", "true");
      }
    });
  });
})();