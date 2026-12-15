/* =========================================================
   export.js
   Export CSV de la liste taxonomique filtrée
========================================================= */

const TAXONOMIC_COLUMNS = [
  ["phylum", "Phylum"],
  ["class", "Class"],
  ["order", "Order"],
  ["family", "Family"],
  ["subfamily", "Subfamily"],
  ["tribe", "Tribe"],
  ["genus", "Genus"],
  ["subgenus", "Subgenus"],
  ["species", "Species"]
];

function csvCell(value) {
  let text = String(value ?? "");

  // Empêche l'interprétation de valeurs textuelles comme formules tableur.
  if (/^[=+\-@\t\r]/.test(text)) {
    text = "'" + text;
  }

  return '"' + text.replace(/"/g, '""') + '"';
}

function localDateISO() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");
  return year + "-" + month + "-" + day;
}

function getSourceUrl() {
  const canonical = document.querySelector('link[rel="canonical"]')?.href;

  try {
    return new URL(canonical || window.location.href).origin;
  } catch {
    return window.location.origin;
  }
}

function describeFilters(filters = {}) {
  const labels = {
    phylum: "Phylum",
    class: "Class",
    order: "Order",
    family: "Family",
    subfamily: "Subfamily",
    tribe: "Tribe",
    genus: "Genus",
    subgenus: "Subgenus",
    species: "Species",
    search: "Recherche",
    status: "Statut de la fiche"
  };

  const entries = Object.entries(filters).filter(([, value]) => value !== "");

  if (!entries.length) return "Aucun filtre — liste complète";

  return entries.map(([key, value]) => {
    const displayValue = key === "status"
      ? ({ ready: "Disponible", in_progress: "En cours", draft: "Brouillon", none: "Sans fiche" }[value] || value)
      : value;
    return (labels[key] || key) + ": " + displayValue;
  }).join(" ; ");
}

export function exportCSV(rows = [], filters = {}) {

  if (!Array.isArray(rows) || !rows.length) return;

  const date = localDateISO();
  const metadata = [
    ["Source", "VECTOBOL – Vecteurs de Bolivie"],
    ["URL", getSourceUrl()],
    ["Date d'extraction", date],
    ["Nombre d'espèces", rows.length],
    ["Filtres appliqués", describeFilters(filters)]
  ];

  const lines = [
    ...metadata.map(([key, value]) => [csvCell(key), csvCell(value)].join(";")),
    "",
    TAXONOMIC_COLUMNS.map(([, label]) => csvCell(label)).join(";"),
    ...rows.map(row => TAXONOMIC_COLUMNS
      .map(([key]) => csvCell(row?.[key]))
      .join(";"))
  ];

  const csv = "\uFEFF" + lines.join("\r\n");
  const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");

  link.href = url;
  link.download = "vectobol_liste_taxonomique_" + date + ".csv";
  document.body.appendChild(link);
  link.click();
  link.remove();

  window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}
