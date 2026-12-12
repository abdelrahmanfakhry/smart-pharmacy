/* Pharmacy finder map (port of the Leaflet code in find_pharmacies.php).
   Data comes from <script type="application/json" id="pharmacy-data">. */
(function () {
  "use strict";
  const dataEl = document.getElementById("pharmacy-data");
  const mapEl = document.getElementById("pharmacy-map");
  if (!dataEl || !mapEl || !window.L) return;

  const pharmacies = JSON.parse(dataEl.textContent || "[]");
  const map = L.map(mapEl, { scrollWheelZoom: false }).setView([30.0444, 31.2357], 6);
  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: "&copy; OpenStreetMap contributors",
    maxZoom: 19
  }).addTo(map);
  L.Icon.Default.imagePath = "/lib/leaflet/images/";

  const markers = {};
  let userMarker = null;

  function popup(p) {
    const box = document.createElement("div");
    const title = document.createElement("strong");
    title.textContent = p.name;
    const addr = document.createElement("div");
    addr.textContent = [p.address, p.city].filter(Boolean).join(", ");
    addr.style.opacity = "0.75";
    box.append(title, addr);
    if (p.phone) { const ph = document.createElement("div"); ph.textContent = "Phone: " + p.phone; box.append(ph); }
    const store = document.createElement("a");
    store.href = p.storeUrl;
    store.textContent = "Open store";
    box.append(document.createElement("br"), store);
    return box;
  }

  function focus(code) {
    const p = pharmacies.find(x => x.code === code);
    if (!p || p.lat == null) return;
    map.setView([p.lat, p.lng], 15);
    markers[code]?.openPopup();
    document.querySelectorAll(".pharmacy-item").forEach(el => el.classList.toggle("is-active", el.dataset.code === code));
    document.querySelector('.pharmacy-item[data-code="' + CSS.escape(code) + '"]')?.scrollIntoView({ behavior: "smooth", block: "nearest" });
  }

  const bounds = [];
  pharmacies.forEach(p => {
    if (p.lat == null || p.lng == null) return;
    const m = L.marker([p.lat, p.lng]).addTo(map).bindPopup(popup(p));
    m.on("click", () => focus(p.code));
    markers[p.code] = m;
    bounds.push([p.lat, p.lng]);
  });
  if (bounds.length) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });

  function distanceKm(lat1, lon1, lat2, lon2) {
    const r = d => d * Math.PI / 180, R = 6371;
    const dLat = r(lat2 - lat1), dLon = r(lon2 - lon1);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(r(lat1)) * Math.cos(r(lat2)) * Math.sin(dLon / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  function saveDistances(sorted) {
    const out = {};
    sorted.forEach((p, i) => { out[p.code] = { distance: p.distance, nearest: i === 0 }; });
    try { localStorage.setItem("smart_pharmacy_distances", JSON.stringify(out)); } catch { /* ignore */ }
  }

  function findNearest() {
    if (!navigator.geolocation) { window.spToast?.("error", "Location is not supported in this browser."); return; }
    const btn = document.getElementById("find-nearest");
    btn?.classList.add("is-busy");
    navigator.geolocation.getCurrentPosition(pos => {
      btn?.classList.remove("is-busy");
      const lat = pos.coords.latitude, lng = pos.coords.longitude;
      if (userMarker) map.removeLayer(userMarker);
      userMarker = L.circleMarker([lat, lng], { radius: 8, color: "#fff", weight: 3, fillColor: "#3ab0cc", fillOpacity: 1 })
        .addTo(map).bindPopup("Your location");

      const located = pharmacies.filter(p => p.lat != null);
      located.forEach(p => { p.distance = distanceKm(lat, lng, p.lat, p.lng); });
      located.sort((a, b) => a.distance - b.distance);

      const list = document.getElementById("pharmacy-list");
      document.querySelectorAll(".nearest-badge").forEach(b => b.remove());
      located.forEach((p, i) => {
        const card = document.querySelector('.pharmacy-item[data-code="' + CSS.escape(p.code) + '"]');
        if (!card) return;
        const d = card.querySelector("[data-distance]");
        if (d) { d.textContent = p.distance.toFixed(1) + " km away"; d.hidden = false; }
        if (i === 0) {
          const b = document.createElement("span");
          b.className = "badge-tone tone-accent nearest-badge";
          b.innerHTML = '<i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Nearest';
          card.querySelector("[data-badges]")?.prepend(b);
        }
        list?.appendChild(card);
      });
      saveDistances(located);
      if (located.length) focus(located[0].code);
      else window.spToast?.("error", "None of these pharmacies has a map location yet.");
    }, () => {
      btn?.classList.remove("is-busy");
      window.spToast?.("error", "Could not access your location. Allow location access and try again.");
    }, { enableHighAccuracy: true, timeout: 10000 });
  }

  document.getElementById("find-nearest")?.addEventListener("click", findNearest);
  document.querySelectorAll("[data-focus]").forEach(b => b.addEventListener("click", () => focus(b.dataset.focus)));
})();
