/* =========================================================
   ui.js
   Gestion complète de l'interface Taxonomy
========================================================= */


/* =========================================================
 BLOC 1 de 4 : Imports + constantes + variables globales
========================================================= */

import { renderTable } from "./table.js";
import { paginate } from "./pager.js";
import {
  applyFilters,
  setGlobalQuery,
  setStatusFilter
} from "./filters.js";
import { exportCSV } from "./export.js";

import { speciesLink } from "./links.js";

const t = window.VECTOBOL_I18N?.t || (k => k);


/* =========================================================
   HIERARCHIE TAXONOMIQUE
========================================================= */

const TAXONOMIC_LEVELS = [

  "phylum",
  "class",
  "order",

  "family",
  "subfamily",
  "tribe",

  "genus",
  "subgenus",
  "species"

];


/* =========================================================
   ETAT DE L'INTERFACE
========================================================= */

let baseRows = [];

let filteredRows = [];

let page = 1;

let pageSize = 10;

let totalPages = 1;

// Tri du tableau : aucune colonne triée par défaut.
let sortState = {
  key: null,
  direction: "asc"
};


/* =========================================================
   REFERENCES DOM
========================================================= */

let tbody;

let pageInfo;

let counter;

let pageSizeSelect;

let searchInput;

let statusFilter;

let resetButton;
let exportButton;

let selects = [];

let topSelects = [];

let tableSelects = [];


/* =========================================================
 BLOC 2 de 4 : Normalisation + lecture des filtres + état propre
========================================================= */


/* =========================================================
   NORMALISATION
========================================================= */

function norm(v) {

  if (v === null || v === undefined) return "";

  return String(v)
    .toLowerCase()
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .trim();

}


/* =========================================================
   LECTURE DES FILTRES UI
========================================================= */

function getUIFilters() {

  const f = {};

  [...topSelects, ...tableSelects].forEach(sel => {

    const k = sel.dataset.k;
    if (!k) return;

    f[k] = sel.value || "";

  });

  return f;
}


function getEffectiveFilters() {

  // Les filtres actifs sont portés directement par les menus de l'interface.
  return getUIFilters();

}


/* =========================================================
   RESET LOGIQUE (INTERNE)
========================================================= */

function resetState() {

  topSelects.forEach(sel => sel.value = "");

  tableSelects.forEach(sel => sel.value = "");

  updateClearStates();

  if (searchInput) {
    searchInput.value = "";
  }

  setGlobalQuery("");

  if (statusFilter) {

    statusFilter.value = "";
    setStatusFilter("");

    updateStatusFilterDot();

  }

  page = 1;

}


/* =========================================================
 BLOC 3 de 4 : Cascade des listes déroulantes + reconstruction dynamique
========================================================= */


/* =========================================================
   CASCADE DES FILTRES TAXONOMIQUES
========================================================= */

function updateCascadeOptions(lockedFilters = null) {

  const allSelects = [...topSelects, ...tableSelects];

  if (!allSelects.length) return;

  // filtres actuels (UI ou forcés)
  const currentFilters =
    lockedFilters || getEffectiveFilters();


  TAXONOMIC_LEVELS.forEach(level => {

    const selects =
      allSelects.filter(s => s.dataset.k === level);

    if (!selects.length) return;


    // base de travail
    let base = baseRows.filter(r => {

      return Object.entries(currentFilters).every(([k, v]) => {

        if (!v) return true;

        return norm(r?.[k]) === norm(v);

      });

    });


    const levelIndex =
      TAXONOMIC_LEVELS.indexOf(level);


    // filtrage hiérarchique (cascade)
    for (let i = 0; i < levelIndex; i++) {

      const upperKey =
        TAXONOMIC_LEVELS[i];

      const upperVal =
        currentFilters[upperKey];

      if (upperVal) {

        base = base.filter(r =>
          norm(r?.[upperKey]) === norm(upperVal)
        );

      }

    }


    // valeurs uniques du niveau
    const values = [...new Set(

      base
        .map(r => r?.[level])
        .filter(
          v =>
            v !== null &&
            v !== undefined &&
            v !== ""
        )

    )].sort((a, b) =>
      a.localeCompare(b)
    );


    selects.forEach(select => {

      const previousValue =
        select.value;


      // reset
      select.innerHTML = "";


      // placeholder
      const placeholder =
        document.createElement("option");

      placeholder.value = "";


      const label =
        window.VECTOBOL_I18N?.t?.(level);


      placeholder.textContent =
        label ?? level;


      select.appendChild(
        placeholder
      );


      // options
      values.forEach(v => {

        const opt =
          document.createElement("option");

        opt.value = v;

        opt.textContent = v;

        select.appendChild(opt);

      });


      // restauration éventuelle
      if (values.includes(previousValue)) {

        select.value =
          previousValue;

      } else {

        select.value = "";

      }

    });

  });


  updateClearStates();

}


/* =========================================================
   APPLICATION DES FILTRES INITIAUX
========================================================= */

function applyInitialFilters(initialFilters = {}) {

  const allSelects = [...topSelects, ...tableSelects];

  TAXONOMIC_LEVELS.forEach(level => {

    // Reconstruire les options avec les niveaux supérieurs déjà sélectionnés.
    updateCascadeOptions();

    const value = initialFilters?.[level];

    if (value === undefined || value === null || value === "") {
      return;
    }

    allSelects
      .filter(select => select.dataset.k === level)
      .forEach(select => {

        const matchingOption = [...select.options].find(
          option => norm(option.value) === norm(value)
        );

        if (matchingOption) {
          select.value = matchingOption.value;
        }

      });

  });

  // Synchroniser les options avec l'ensemble des valeurs initiales.
  updateCascadeOptions();

}


/* =========================================================
 BLOC 4 de 4 : Events + orchestration + synchronisation
 UI ↔ filtres ↔ table
========================================================= */


/* =========================================================
   APPLICATION DES FILTRES + RENDER GLOBAL
========================================================= */
/* ==========================================================
   TRI ALPHABÉTIQUE DU TABLEAU
========================================================== */

function sortRows(rows) {

  if (!sortState.key) return [...rows];

  const key = sortState.key;
  const direction = sortState.direction === "desc" ? -1 : 1;

  return rows
    .map((row, index) => ({ row, index }))
    .sort((a, b) => {

      const valueA = String(a.row?.[key] ?? "").trim();
      const valueB = String(b.row?.[key] ?? "").trim();

      // Les valeurs vides restent en fin de tableau, quel que soit le sens.
      if (!valueA && valueB) return 1;
      if (valueA && !valueB) return -1;
      if (!valueA && !valueB) return a.index - b.index;

      const comparison = valueA.localeCompare(valueB, undefined, {
        sensitivity: "base",
        numeric: true
      });

      return comparison === 0
        ? a.index - b.index
        : comparison * direction;
    })
    .map(item => item.row);
}

function updateTaxonHeaderCounts() {

  const headerRow = document.querySelector("#taxo-headers");
  if (!headerRow) return;

  const levels = [
    "family",
    "subfamily",
    "tribe",
    "genus",
    "subgenus",
    "species"
  ];

  const counts = {};

  levels.forEach(level => {

    const uniqueValues = new Set();

    filteredRows.forEach(row => {

      const value = norm(row?.[level]);
      if (!value) return;

      // Une épithète spécifique n'est pas nécessairement unique :
      // on distingue les espèces par la combinaison genre + épithète.
      const uniqueKey = level === "species"
        ? `${norm(row?.genus)}|${value}`
        : value;

      uniqueValues.add(uniqueKey);

    });

    counts[level] = uniqueValues.size;

  });

  headerRow.querySelectorAll("button[data-sort-key]").forEach(button => {
    const level = button.dataset.sortKey;
    button.dataset.count = String(counts[level] ?? 0);
  });

  updateSortHeaders();

}


function updateSortHeaders() {

  const headerRow = document.querySelector("#taxo-headers");
  if (!headerRow) return;

  headerRow.querySelectorAll("th").forEach(th => {
    const button = th.querySelector("button[data-sort-key]");
    if (!button) return;

    const key = button.dataset.sortKey;
    const active = sortState.key === key;
    const label = button.dataset.label || button.textContent.trim();
    const count = button.dataset.count ?? "0";
    const labelWithCount = `${label} (${count})`;

    button.textContent = active
      ? `${labelWithCount} ${sortState.direction === "asc" ? "↑" : "↓"}`
      : labelWithCount;

    button.setAttribute(
      "aria-label",
      active
        ? `${labelWithCount}, ${sortState.direction === "asc" ? "ascending" : "descending"}`
        : `Sort by ${labelWithCount}`
    );

    th.setAttribute(
      "aria-sort",
      active
        ? (sortState.direction === "asc" ? "ascending" : "descending")
        : "none"
    );
  });
}


function applyAndRender() {

  setGlobalQuery(
    searchInput?.value || ""
  );

  setStatusFilter(
    statusFilter?.value || ""
  );

  updateStatusFilterDot();

  updateCascadeOptions(
    getEffectiveFilters()
  );

  filteredRows = sortRows(applyFilters(baseRows));

  page = 1;

  updateClearStates();

  render();

}

/* =========================================================
   FILTRES TAXONOMIQUES
========================================================= */

function bindSelectEvents() {

  selects.forEach(sel => {

    sel.addEventListener(
      "change",
      () => {

        page = 1;

        updateClearStates();

        applyAndRender();

      }
    );

  });

}


/* =========================================================
   RECHERCHE GLOBALE
========================================================= */

function bindSearch() {

  if (!searchInput) return;

  searchInput.addEventListener(
    "input",
    (e) => {

      setGlobalQuery(
        e.target.value
      );

      applyAndRender();

    }
  );

}


/* =========================================================
   FILTRE STATUT
========================================================= */

function bindStatusFilter() {

  if (!statusFilter) return;

  statusFilter.addEventListener("change", () => {

    page = 1;

    applyAndRender();

  });

}

/* =========================================================
   RESET
========================================================= */

function bindReset() {

  if (!resetButton) return;

  resetButton.addEventListener(
    "click",
    () => {

      resetState();

      filteredRows = sortRows([...baseRows]);

      updateCascadeOptions();

      render();

    }
  );

}


/* =========================================================
   EXPORT CSV
========================================================= */

function getExportFilters() {

  const filters = {};

  [...topSelects, ...tableSelects].forEach(select => {
    const key = select.dataset.k;
    if (key && select.value) filters[key] = select.value;
  });

  const query = searchInput?.value.trim() || "";
  const status = statusFilter?.value || "";

  if (query) filters.search = query;
  if (status) filters.status = status;

  return filters;
}

function bindExportButton() {

  const app = document.querySelector("#taxo-app");
  const tools = app?.querySelector(".right-tools");

  if (!tools) return;

  exportButton = tools.querySelector("#taxoExportCsv");

  if (exportButton) return;

  exportButton = document.createElement("button");
  exportButton.type = "button";
  exportButton.id = "taxoExportCsv";
  exportButton.className = "taxo-export-button";

  const lang = (document.documentElement.lang || "fr").toLowerCase().split("-")[0];
  exportButton.textContent = lang === "en"
    ? "Export CSV"
    : lang === "es"
      ? "Exportar CSV"
      : "Exporter CSV";

  exportButton.addEventListener("click", () => {
    if (!filteredRows.length) return;
    exportCSV(filteredRows, getExportFilters());
  });

  tools.appendChild(exportButton);
}


/* =========================================================
   PAGINATION
========================================================= */

function bindPager() {

  const prev =
    document.querySelector("#prev");

  const next =
    document.querySelector("#next");

  pageSizeSelect =
    document.querySelector("#pageSize");


  if (prev) {

    prev.addEventListener(
      "click",
      () => {

        page =
          Math.max(
            1,
            page - 1
          );

        render();

      }
    );

  }


  if (next) {

    next.addEventListener(
      "click",
      () => {

        page =
          page + 1;

        render();

      }
    );

  }


  if (pageSizeSelect) {

    pageSizeSelect.addEventListener(
      "change",
      (e) => {

        pageSize =
          e.target.value === "all"
            ? "all"
            : Number(
                e.target.value
              );

        page = 1;

        render();

      }
    );

  }

}


/* =========================================================
   BOUTONS CLEAR
========================================================= */

function bindClearButtons() {

  const app =
    document.querySelector("#taxo-app");

  if (!app) return;

  app.addEventListener(
    "click",
    (e) => {

      const btn =
        e.target.closest(".clear");

      if (!btn) return;

      e.preventDefault();

      e.stopPropagation();


      const box =
        btn.closest(
          ".filter-box, .filter-box-small"
        );

      if (!box) return;


      const select =
        box.querySelector("select.f");

      if (!select) return;


      // reset valeur
      select.value = "";


      // déclenche pipeline normal
      select.dispatchEvent(
        new Event(
          "change",
          {
            bubbles: true
          }
        )
      );


      // UI
      page = 1;

      updateClearStates();

    }
  );

}


/* =========================================================
   ETAT DES BOUTONS CLEAR
========================================================= */

function updateClearStates() {

  const boxes =
    document.querySelectorAll(
      ".filter-box, .filter-box-small"
    );


  boxes.forEach(box => {

    const select =
      box.querySelector("select.f");

    const clear =
      box.querySelector(".clear");

    if (!select) return;


    const hasValue =
      select.value &&
      select.value !== "";


    box.classList.toggle(
      "has-value",
      hasValue
    );


    if (clear) {

      clear.style.display =
        hasValue
          ? "flex"
          : "none";

    }

  });

}

function updateStatusFilterDot() {

  const filter = document.querySelector("#statusFilter");
  const dot = document.querySelector("#statusFilterDot");

  if (!filter || !dot) return;

  // supprimer les anciens états
  dot.classList.remove(
    "status-ready",
    "status-progress",
    "status-draft",
    "status-none"
  );

  switch (filter.value) {

    case "ready":
      dot.classList.add("status-ready");
      break;

    case "in_progress":
      dot.classList.add("status-progress");
      break;

    case "draft":
      dot.classList.add("status-draft");
      break;

    case "none":
      dot.classList.add("status-none");
      break;

    default:
      // Tous les statuts → pas de pastille
      break;
  }

}



/* =========================================================
   HEADERS DU TABLEAU
========================================================= */

function renderHeaders() {

  const tr =
    document.querySelector(
      "#taxo-headers"
    );


  if (!tr) {

    console.warn(
      "[TAXO] header row not found"
    );

    return;

  }


  const levels = [

    "family",
    "subfamily",
    "tribe",
    "genus",
    "subgenus",
    "species"

  ];


  tr.replaceChildren();

  levels.forEach(level => {

    const th = document.createElement("th");
    const label = window.VECTOBOL_I18N?.t?.(level) ?? level;
    const button = document.createElement("button");

    button.type = "button";
    button.className = "taxo-sort-button";
    button.dataset.sortKey = level;
    button.dataset.label = label;
    button.textContent = label;

    button.addEventListener("click", () => {
      if (sortState.key === level) {
        sortState.direction =
          sortState.direction === "asc" ? "desc" : "asc";
      } else {
        sortState.key = level;
        sortState.direction = "asc";
      }

      filteredRows = sortRows(applyFilters(baseRows));
      page = 1;
      render();
    });

    th.appendChild(button);
    tr.appendChild(th);
  });

  updateTaxonHeaderCounts();

}


/* =========================================================
   LABELS
========================================================= */

function renderLabels() {

  const pagerLabel =
    document.querySelector(
      ".pager-label"
    );


  if (pagerLabel) {

    pagerLabel.textContent =
      t("pager_label");

  }


  const optAll =
    document.querySelector(
      '#pageSize option[value="all"]'
    );


  if (optAll) {

    optAll.textContent =
      t("all");

  }

}


/* =========================================================
   RENDER
========================================================= */

function render() {

  if (!filteredRows) {

    console.warn(
      "[UI] filteredRows missing"
    );

    return;

  }


  if (!tbody) {

    tbody =
      document.querySelector(
        "#taxoTable tbody"
      );

  }


  if (!tbody) {

    console.error(
      "[UI] tbody missing"
    );

    return;

  }


  const result =
    paginate(
      filteredRows,
      page,
      pageSize
    );


  page =
    result.page;

  totalPages =
    result.totalPages;


  renderTable({

    rows: result.slice,

    tbody,

    speciesLink

  });


  // Pagination
  if (pageInfo) {

    pageInfo.textContent =
      `Page ${page} / ${totalPages}`;

  }


  // Compteur
  if (counter) {

    counter.textContent =
      `${t("filtered_count")} : ${filteredRows.length} / ${baseRows.length}`;

  }

  if (exportButton) {
    exportButton.disabled = filteredRows.length === 0;
  }

  // Mise à jour des libellés traduisibles, des effectifs taxonomiques et du tri.
  renderLabels();
  updateTaxonHeaderCounts();

}


/* =========================================================
   INIT PUBLIC
========================================================= */

export function initUI(rows) {

  const container =
    document.querySelector(
      "#taxo-app"
    );


  let initialFilters = {};


  try {

    initialFilters =
      JSON.parse(
        container?.dataset.initialFilter
        || "{}"
      );

  } catch (e) {

    console.warn(
      "[TAXO] invalid initial filter JSON"
    );

    initialFilters = {};

  }


  // Conserver toutes les données : les filtres initiaux seront
  // appliqués dans les menus, comme les filtres sélectionnés manuellement.
  baseRows = [...rows];

  filteredRows = [...baseRows];


  tbody =
    document.querySelector(
      "#taxoTable tbody"
    );

  pageInfo =
    document.querySelector(
      "#pageInfo"
    );

  counter =
    document.querySelector(
      ".taxo-count"
    );

  pageSizeSelect =
    document.querySelector(
      "#pageSize"
    );

  searchInput =
    document.querySelector(
      "#globalSearch"
    );

  statusFilter =
    document.querySelector(
      "#statusFilter"
    );

  /*
   * Initialisation du filtre de statut
   */
  setStatusFilter(
    statusFilter?.value || ""
  );

  resetButton =
    document.querySelector(
      "#resetAll"
    );


  topSelects =
    [
      ...document.querySelectorAll(
        ".top-row-2 .f"
      )
    ];

  tableSelects =
    [
      ...document.querySelectorAll(
        ".filter-row .f"
      )
    ];

  selects =
    [
      ...topSelects,
      ...tableSelects
    ];


  // 1. events d'abord

  bindSelectEvents();

  bindClearButtons();

  bindSearch();

  bindStatusFilter();

  bindExportButton();

  updateStatusFilterDot();

  bindReset();

  bindPager();


  // 2. Appliquer les filtres initiaux dans les menus déroulants.
  // Ils deviennent ainsi des filtres ordinaires, supprimables par Reset.
  applyInitialFilters(initialFilters);


  // 3. premier render
  requestAnimationFrame(
    () => {

      applyAndRender();


      // headers après render
      renderHeaders();


      // labels statiques
      const pagerLabel =
        document.querySelector(
          ".pager-label"
        );


      if (pagerLabel) {

        pagerLabel.textContent =
          t("pager_label");

      }


      const optAll =
        document.querySelector(
          '#pageSize option[value="all"]'
        );


      if (optAll) {

        optAll.textContent =
          t("all");

      }

    }
  );

}