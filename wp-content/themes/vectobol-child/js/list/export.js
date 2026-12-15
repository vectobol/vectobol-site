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

const EXPORT_TRANSLATIONS = {
  fr: {
    source: "Source",
    sourceName: "VECTOBOL – Vecteurs de Bolivie",
    url: "Site web",
    date: "Date d'extraction",
    count: "Nombre d'espèces",
    filters: "Filtres appliqués",
    noFilters: "Aucun filtre — liste complète",
    filterLabels: {
      phylum: "Embranchement",
      class: "Classe",
      order: "Ordre",
      family: "Famille",
      subfamily: "Sous-famille",
      tribe: "Tribu",
      genus: "Genre",
      subgenus: "Sous-genre",
      species: "Espèce",
      search: "Recherche",
      status: "Statut de la fiche"
    },
    statuses: {
      ready: "Disponible",
      in_progress: "En cours",
      draft: "Brouillon",
      none: "Sans fiche"
    }
  },
  en: {
    source: "Source",
    sourceName: "VECTOBOL – Vectors of Bolivia",
    url: "Website",
    date: "Extraction date",
    count: "Number of species",
    filters: "Applied filters",
    noFilters: "No filters — complete list",
    filterLabels: {
      phylum: "Phylum",
      class: "Class",
      order: "Order",
      family: "Family",
      subfamily: "Subfamily",
      tribe: "Tribe",
      genus: "Genus",
      subgenus: "Subgenus",
      species: "Species",
      search: "Search",
      status: "Sheet status"
    },
    statuses: {
      ready: "Available",
      in_progress: "In progress",
      draft: "Draft",
      none: "No species sheet"
    }
  },
  es: {
    source: "Fuente",
    sourceName: "VECTOBOL – Vectores de Bolivia",
    url: "Sitio web",
    date: "Fecha de extracción",
    count: "Número de especies",
    filters: "Filtros aplicados",
    noFilters: "Sin filtros — lista completa",
    filterLabels: {
      phylum: "Filo",
      class: "Clase",
      order: "Orden",
      family: "Familia",
      subfamily: "Subfamilia",
      tribe: "Tribu",
      genus: "Género",
      subgenus: "Subgénero",
      species: "Especie",
      search: "Búsqueda",
      status: "Estado de la ficha"
    },
    statuses: {
      ready: "Disponible",
      in_progress: "En curso",
      draft: "Borrador",
      none: "Sin ficha"
    }
  }
};

function getLanguage() {
  const language =
    window.VECTOBOL_I18N?.getLang?.() ||
    document.documentElement.lang ||
    "fr";

  const code = String(language).toLowerCase().split(/[-_]/)[0];

  return EXPORT_TRANSLATIONS[code] ? code : "fr";
}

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

function describeFilters(filters = {}, translations) {
  const entries = Object.entries(filters).filter(([, value]) => value !== "");

  if (!entries.length) return translations.noFilters;

  return entries.map(([key, value]) => {
    const displayValue = key === "status"
      ? (translations.statuses[value] || value)
      : value;

    return (translations.filterLabels[key] || key) + ": " + displayValue;
  }).join(" ; ");
}

export function exportCSV(rows = [], filters = {}) {
  if (!Array.isArray(rows) || !rows.length) return;

  const lang = getLanguage();
  const translations = EXPORT_TRANSLATIONS[lang];
  const date = localDateISO();

  const metadata = [
    [translations.source, translations.sourceName],
    [translations.url, getSourceUrl()],
    [translations.date, date],
    [translations.count, rows.length],
    [translations.filters, describeFilters(filters, translations)]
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
