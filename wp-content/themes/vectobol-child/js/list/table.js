/* ==========================================================
   table.js
   Affichage sécurisé de la table uniquement
========================================================== */

/**
 * Ajoute un nom taxonomique au DOM sans interpréter sa valeur comme du HTML.
 * La capitalisation reprend le comportement de pretty() dans format.js.
 */
function appendTaxonName(parent, value, type = "") {

  const name = String(value || "").trim();
  if (!name) return false;

  let formattedName = name;

  if (type === "species") {
    formattedName =
      name.charAt(0).toLowerCase() + name.slice(1);
  }
  else if (type === "genus" || type === "subgenus") {
    formattedName =
      name.charAt(0).toUpperCase() + name.slice(1).toLowerCase();
  }

  if (type === "species" || type === "genus" || type === "subgenus") {
    const italic = document.createElement("i");
    italic.textContent = formattedName;
    parent.appendChild(italic);
  }
  else {
    parent.appendChild(document.createTextNode(formattedName));
  }

  return true;
}


/**
 * Construit une cellule contenant le nom scientifique et, si disponible,
 * le lien vers la fiche espèce.
 */
function createScientificNameCell(row, speciesLink) {

  const cell = document.createElement("td");
  const url = speciesLink(row);
  const nameContainer = document.createElement(url ? "a" : "span");

  nameContainer.className = url ? "species-link" : "species-text";

  // speciesLink() construit une URL locale vers la fiche espèce.
  if (url) {
    nameContainer.href = url;
  }

  const hasGenus = appendTaxonName(nameContainer, row.genus, "genus");
  const hasSpecies = appendTaxonName(nameContainer, row.species, "species");

  if (hasGenus && hasSpecies) {
    nameContainer.insertBefore(
      document.createTextNode(" "),
      nameContainer.lastChild
    );
  }

  cell.appendChild(nameContainer);

  /* ----------------------------------------------------
     Indicateur de statut de la fiche espèce
  ---------------------------------------------------- */

  const lang =
    (document.documentElement.lang || "fr")
      .toLowerCase()
      .split("-")[0];

  const status = row[`status_${lang}`] || "";

  if (row.has_ecology && status) {

    const statusIndicator = document.createElement("span");
    statusIndicator.classList.add("species-status");

    if (status === "ready") {
      statusIndicator.classList.add("status-ready");
    }
    else if (status === "in_progress") {
      statusIndicator.classList.add("status-progress");
    }
    else if (status === "draft") {
      statusIndicator.classList.add("status-draft");
    }

    statusIndicator.title = status;
    cell.appendChild(statusIndicator);
  }

  return cell;
}


/* ==========================================================
   Rendu du tableau
========================================================== */

export function renderTable({
  rows = [],
  tbody,
  speciesLink
}) {

  if (!tbody) return;

  // Supprime le contenu précédent sans analyser de chaîne HTML.
  tbody.replaceChildren();

  if (!rows.length) {

    const tr = document.createElement("tr");
    const cell = document.createElement("td");

    cell.colSpan = 6;
    cell.className = "taxo-empty";
    cell.textContent = "No results";

    tr.appendChild(cell);
    tbody.appendChild(tr);

    return;
  }

  rows.forEach(row => {

    const taxon = row || {};
    const tr = document.createElement("tr");

    const familyCell = document.createElement("td");
    familyCell.textContent = taxon.family ?? "";
    tr.appendChild(familyCell);

    const subfamilyCell = document.createElement("td");
    subfamilyCell.textContent = taxon.subfamily ?? "";
    tr.appendChild(subfamilyCell);

    const tribeCell = document.createElement("td");
    tribeCell.textContent = taxon.tribe ?? "";
    tr.appendChild(tribeCell);

    const genusCell = document.createElement("td");
    appendTaxonName(genusCell, taxon.genus, "genus");
    tr.appendChild(genusCell);

    const subgenusCell = document.createElement("td");
    appendTaxonName(subgenusCell, taxon.subgenus, "subgenus");
    tr.appendChild(subgenusCell);

    tr.appendChild(createScientificNameCell(taxon, speciesLink));

    tbody.appendChild(tr);
  });

}
