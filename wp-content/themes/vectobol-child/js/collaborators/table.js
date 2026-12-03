function escapeHtml(value) {
    return String(value ?? "").replace(/[&<>"']/g, character => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[character]);
}

export function createTable(
    container,
    collaborators,
    sortKey = null,
    sortDirection = "asc"
) {
    const t =
        window.VECTOBOL_I18N?.t
        || ((key) => key);

    function formatRoles(roles = {}) {
        const labels = [];

        if (roles.echantillonnage) labels.push(t("role_echantillonnage"));
        if (roles.montage) labels.push(t("role_montage"));
        if (roles.identification) labels.push(t("role_identification"));
        if (roles.collection) labels.push(t("role_collection"));
        if (roles.fiche_espece) labels.push(t("role_fiche_espece"));
        if (roles.maintenance_listes) labels.push(t("role_maintenance_listes"));

        return labels.join(" · ");
    }

    function sortHeading(key, label) {
        const active = sortKey === key;
        const arrow = active ? (sortDirection === "asc" ? " ↑" : " ↓") : "";
        const direction = active
            ? (sortDirection === "asc" ? "ascending" : "descending")
            : "none";

        return `
            <th aria-sort="${direction}">
                <button
                    type="button"
                    class="vb-collaborators-sort"
                    data-sort="${key}"
                    aria-label="${escapeHtml(label)} — trier"
                >${escapeHtml(label)}<span aria-hidden="true">${arrow}</span></button>
            </th>
        `;
    }

    let html = `
        <table id="vb-collaborators">
            <thead>
                <tr>
                    ${sortHeading("nom", t("collaborators_name"))}
                    ${sortHeading("institution", t("collaborators_institution"))}
                    ${sortHeading("pays", t("collaborators_country"))}
                    ${sortHeading("roles", t("collaborators_roles"))}
                    <th scope="col">${escapeHtml(t("collaborators_profile"))}</th>
                </tr>
            </thead>
            <tbody>
    `;

    collaborators.forEach(c => {
        html += `
            <tr>
                <td>
                    ${c.profile_ready
                        ? `<button type="button" class="vb-collaborator-name" data-profile-id="${escapeHtml(c.id)}">${escapeHtml(`${c.nom ?? ""} ${c.prenom ?? ""}`.trim())}</button>`
                        : escapeHtml(`${c.nom ?? ""} ${c.prenom ?? ""}`.trim())}
                </td>
                <td>${escapeHtml(c.institution)}</td>
                <td>${escapeHtml(c.pays)}</td>
                <td>${escapeHtml(formatRoles(c.roles))}</td>
                <td class="vb-collaborator-profile-cell">
                    ${c.profile_ready
                        ? `<button type="button" class="vb-collaborator-profile-link" data-profile-id="${escapeHtml(c.id)}"><span class="vb-profile-status-dot vb-profile-status-ready" aria-hidden="true"></span>${escapeHtml(t("collaborator_view_profile"))}</button>`
                        : `<span class="vb-collaborator-profile-pending"><span class="vb-profile-status-dot vb-profile-status-pending" aria-hidden="true"></span>${escapeHtml(t("collaborator_profile_pending"))}</span>`}
                </td>
            </tr>
        `;
    });

    html += `
            </tbody>
        </table>
    `;

    container.innerHTML = html;
}
