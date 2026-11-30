/**
 * VECTOBOL — Carte de localisation du LEMUMSS
 * Initialisation de la carte Leaflet sur les pages Contact.
 */
(() => {
  function initContactMap() {
    const element = document.getElementById("map");

    if (!element || !window.L) {
      return;
    }

    // Évite toute double initialisation.
    if (element._leaflet_id) {
      return;
    }

    const map = window.L.map(element).setView(
      [-17.39379, -66.14485],
      15
    );

    window.L.tileLayer(
      "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
      {
        attribution: "&copy; OpenStreetMap contributors"
      }
    ).addTo(map);

    window.L.marker([-17.39379, -66.14485])
      .addTo(map)
      .bindPopup("LEMUMSS-VECTOBOL")
      .openPopup();

    // Recalcule les dimensions après l'affichage du conteneur.
    requestAnimationFrame(() => map.invalidateSize());

    window.addEventListener(
      "load",
      () => window.setTimeout(() => map.invalidateSize(), 250),
      { once: true }
    );
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initContactMap, { once: true });
  } else {
    initContactMap();
  }
})();
