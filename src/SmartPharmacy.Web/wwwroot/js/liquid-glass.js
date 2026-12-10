/* ==========================================================================
   Smart Pharmacy — Liquid Glass interactions
   Theme, sidebar/drawer, toasts, confirmations, busy states, quick add-to-cart,
   geolocation fill, and theme-aware charts. No inline handlers (CSP-friendly).
   ========================================================================== */
(function () {
  "use strict";

  const root = document.documentElement;
  const store = {
    get(k) { try { return localStorage.getItem(k); } catch { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch { /* storage unavailable */ } }
  };

  /* ---------------------------------------------------------------- theme */
  function setTheme(theme) {
    root.classList.add("no-transitions");
    root.setAttribute("data-theme", theme);
    store.set("sp-theme", theme);
    document.cookie = "sp-theme=" + theme + ";path=/;max-age=31536000;samesite=lax";
    // Let the new colours apply, then re-enable transitions.
    requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove("no-transitions")));
    document.querySelectorAll(".theme-toggle").forEach(b => b.setAttribute("aria-pressed", String(theme === "dark")));
    document.dispatchEvent(new CustomEvent("sp:themechange", { detail: theme }));
  }
  document.addEventListener("click", e => {
    const btn = e.target.closest(".theme-toggle");
    if (!btn) return;
    setTheme(root.getAttribute("data-theme") === "dark" ? "light" : "dark");
  });
  document.querySelectorAll(".theme-toggle").forEach(b => b.setAttribute("aria-pressed", String(root.getAttribute("data-theme") === "dark")));

  /* ------------------------------------------------------ sidebar & drawer */
  const app = document.querySelector(".app");
  if (app) {
    if (store.get("sp-sidebar") === "collapsed") app.classList.add("is-collapsed");
    const openDrawer = open => {
      app.classList.toggle("is-drawer-open", open);
      document.querySelectorAll(".sidebar-toggle-mobile").forEach(b => b.setAttribute("aria-expanded", String(open)));
      if (open) app.querySelector(".sidebar a, .sidebar button")?.focus();
    };
    document.addEventListener("click", e => {
      if (e.target.closest(".sidebar-toggle-desktop")) {
        const collapsed = app.classList.toggle("is-collapsed");
        store.set("sp-sidebar", collapsed ? "collapsed" : "expanded");
        e.target.closest(".sidebar-toggle-desktop").setAttribute("aria-expanded", String(!collapsed));
      }
      if (e.target.closest(".sidebar-toggle-mobile")) openDrawer(!app.classList.contains("is-drawer-open"));
      if (e.target.closest(".scrim")) openDrawer(false);
    });
    document.addEventListener("keydown", e => {
      if (e.key === "Escape" && app.classList.contains("is-drawer-open")) openDrawer(false);
    });
  }

  /* ---------------------------------------------------------------- toasts */
  function stack() {
    let s = document.querySelector(".toast-stack");
    if (!s) {
      s = document.createElement("div");
      s.className = "toast-stack";
      s.setAttribute("aria-live", "polite");
      s.setAttribute("role", "status");
      document.body.appendChild(s);
    }
    return s;
  }
  function toast(type, message, timeout) {
    if (!message) return;
    const el = document.createElement("div");
    el.className = "sp-toast " + (type === "error" ? "error" : "success");
    const icon = document.createElement("i");
    icon.className = "bi " + (type === "error" ? "bi-exclamation-circle-fill" : "bi-check-circle-fill");
    icon.setAttribute("aria-hidden", "true");
    const msg = document.createElement("div");
    msg.className = "msg";
    msg.textContent = message;
    const close = document.createElement("button");
    close.type = "button";
    close.setAttribute("aria-label", "Dismiss");
    close.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
    el.append(icon, msg, close);
    if (type === "error") el.setAttribute("role", "alert");
    stack().appendChild(el);
    const remove = () => { el.classList.add("is-leaving"); setTimeout(() => el.remove(), 260); };
    close.addEventListener("click", remove);
    setTimeout(remove, timeout || (type === "error" ? 9000 : 4500));
  }
  window.spToast = toast;
  const flash = document.getElementById("sp-flash");
  if (flash) {
    toast("success", flash.dataset.success);
    toast("error", flash.dataset.error);
  }

  /* --------------------------------------------------- confirmation dialog */
  const modalEl = document.getElementById("sp-confirm");
  let pendingForm = null;
  if (modalEl && window.bootstrap) {
    const modal = new bootstrap.Modal(modalEl);
    document.addEventListener("submit", e => {
      const form = e.target;
      if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === "1") return;
      e.preventDefault();
      pendingForm = form;
      modalEl.querySelector("[data-confirm-title]").textContent = form.dataset.confirmTitle || "Are you sure?";
      modalEl.querySelector("[data-confirm-text]").textContent = form.dataset.confirm;
      const ok = modalEl.querySelector("[data-confirm-ok]");
      ok.textContent = form.dataset.confirmOk || "Confirm";
      ok.className = "btn " + (form.dataset.confirmTone === "primary" ? "btn-primary" : "btn-danger");
      modal.show();
    }, true);
    modalEl.querySelector("[data-confirm-ok]").addEventListener("click", () => {
      if (!pendingForm) return;
      pendingForm.dataset.confirmed = "1";
      modal.hide();
      pendingForm.requestSubmit ? pendingForm.requestSubmit() : pendingForm.submit();
      pendingForm = null;
    });
  }

  /* ------------------------------------------------- busy & loading states */
  document.addEventListener("submit", e => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
    if (window.jQuery && jQuery(form).valid && !jQuery(form).valid()) return;
    const btn = e.submitter || form.querySelector("[type=submit]");
    if (btn && !btn.hasAttribute("data-no-busy")) {
      // Defer so the button's name/value is still submitted.
      setTimeout(() => { btn.classList.add("is-busy"); btn.setAttribute("aria-busy", "true"); }, 0);
    }
    if (form.method.toLowerCase() === "get" && form.dataset.table) {
      document.getElementById(form.dataset.table)?.classList.add("is-loading");
    }
  });
  window.addEventListener("pageshow", () => {
    document.querySelectorAll(".is-busy").forEach(b => { b.classList.remove("is-busy"); b.removeAttribute("aria-busy"); });
    document.querySelectorAll(".is-loading").forEach(t => t.classList.remove("is-loading"));
  });
  document.addEventListener("change", e => {
    const el = e.target.closest("[data-autosubmit]");
    if (el && el.form) el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit();
  });

  /* ------------------------------------------------------ quick add-to-cart */
  document.addEventListener("submit", async e => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute("data-ajax-cart") || !window.fetch) return;
    e.preventDefault();
    const btn = form.querySelector("[type=submit]");
    try {
      const res = await fetch(form.action, {
        method: "POST",
        body: new FormData(form),
        headers: { "X-Requested-With": "XMLHttpRequest" },
        credentials: "same-origin"
      });
      if (!res.ok) throw new Error("Request failed");
      const data = await res.json();
      toast(data.ok ? "success" : "error", data.message);
      document.querySelectorAll("[data-cart-count]").forEach(el => {
        el.textContent = data.count;
        el.hidden = !data.count;
      });
      if (data.ok && btn) {
        const label = btn.querySelector("[data-label]");
        if (label) label.textContent = "Add another";
      }
    } catch {
      form.removeAttribute("data-ajax-cart");
      form.submit();
    } finally {
      btn?.classList.remove("is-busy");
    }
  });

  /* ---------------------------------------------------- geolocation filler */
  document.addEventListener("click", e => {
    const btn = e.target.closest("[data-geo-fill]");
    if (!btn) return;
    if (!navigator.geolocation) { toast("error", "Location is not supported in this browser."); return; }
    btn.classList.add("is-busy");
    navigator.geolocation.getCurrentPosition(pos => {
      const lat = pos.coords.latitude.toFixed(8), lng = pos.coords.longitude.toFixed(8);
      const set = (sel, v) => { const el = document.querySelector(sel); if (el) el.value = v; };
      set(btn.dataset.lat, lat);
      set(btn.dataset.lng, lng);
      set(btn.dataset.url, "https://www.google.com/maps?q=" + lat + "," + lng);
      btn.classList.remove("is-busy");
      toast("success", "Location filled in. Save to keep it.");
    }, () => {
      btn.classList.remove("is-busy");
      toast("error", "Could not read your location. Allow location access and try again.");
    }, { enableHighAccuracy: true, timeout: 10000 });
  });

  /* ---------------------------------------------------------------- charts */
  const charts = [];
  function css(name) { return getComputedStyle(root).getPropertyValue(name).trim(); }
  function renderCharts() {
    if (!window.Chart) return;
    charts.splice(0).forEach(c => c.destroy());
    const text = css("--sp-text-muted"), grid = css("--sp-hairline"), teal = css("--sp-teal"), cyan = css("--sp-cyan");
    const palette = [teal, cyan, css("--sp-info"), css("--sp-warning"), css("--sp-success"), css("--sp-danger"), css("--sp-silver"), css("--sp-navy")];
    Chart.defaults.font.family = css("--sp-font");
    Chart.defaults.color = text;
    document.querySelectorAll("canvas[data-chart]").forEach(canvas => {
      let cfg;
      try { cfg = JSON.parse(canvas.dataset.chart); } catch { return; }
      const type = cfg.type || "line";
      const ctx = canvas.getContext("2d");
      let fill = teal;
      if (type === "line") {
        const g = ctx.createLinearGradient(0, 0, 0, canvas.clientHeight || 240);
        g.addColorStop(0, teal + "55");
        g.addColorStop(1, teal + "00");
        fill = g;
      }
      const money = !!cfg.money;
      const currency = canvas.dataset.currency || "";
      const fmt = v => (money ? currency + " " : "") + Number(v).toLocaleString(undefined, { maximumFractionDigits: money ? 2 : 0 });
      charts.push(new Chart(canvas, {
        type,
        data: {
          labels: cfg.labels,
          datasets: [{
            label: cfg.label || "",
            data: cfg.values,
            borderColor: type === "doughnut" ? css("--sp-bg") : teal,
            backgroundColor: type === "doughnut" ? palette : type === "bar" ? teal + "cc" : fill,
            borderWidth: type === "doughnut" ? 3 : 2,
            borderRadius: type === "bar" ? 8 : 0,
            fill: type === "line",
            tension: 0.25,
            pointRadius: 0,
            pointHoverRadius: 4,
            maxBarThickness: 34
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? false : { duration: 500 },
          interaction: { mode: "index", intersect: false },
          plugins: {
            legend: { display: type === "doughnut", position: "bottom", labels: { boxWidth: 10, usePointStyle: true } },
            tooltip: { callbacks: { label: c => " " + fmt(c.parsed.y ?? c.parsed) } }
          },
          cutout: type === "doughnut" ? "68%" : undefined,
          scales: type === "doughnut" ? {} : {
            x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 14 } },
            y: { beginAtZero: true, grid: { color: grid }, border: { display: false }, ticks: { callback: v => fmt(v) } }
          }
        }
      }));
    });
  }
  // Chart.js is loaded by the page after this file, so draw once everything has loaded.
  if (document.readyState === "complete") renderCharts();
  else window.addEventListener("load", renderCharts);
  document.addEventListener("sp:themechange", renderCharts);
})();
