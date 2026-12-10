/* Shows the distance saved by the pharmacy finder on a pharmacy store page (pharmacy_store.php). */
(function () {
  "use strict";
  const el = document.querySelector("[data-store-distance]");
  if (!el) return;
  try {
    const all = JSON.parse(localStorage.getItem("smart_pharmacy_distances") || "{}");
    const item = all[el.dataset.storeDistance];
    if (!item || typeof item.distance !== "number") return;
    el.textContent = item.distance.toFixed(1) + " km away" + (item.nearest ? ", the nearest to you" : "");
    el.hidden = false;
  } catch { /* ignore */ }
})();
