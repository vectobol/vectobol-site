import { loadCollaborators } from "./api.js";
import { createTable } from "./table.js";
import { createPagination } from "./pagination.js";



const state = {

    collaborators: [],

    filtered: [],

    search: "",

    role: "",

    rowsPerPage: 10,

    currentPage: 1,

    sortKey: null,

    sortDirection: "asc"

};



let container;


    const t =
        window.VECTOBOL_I18N?.t
        ||
        ((key) => key);



function filterData() {


    state.filtered =
        state.collaborators.filter(c => {


            let okSearch = true;
            let okRole = true;



            if (state.search) {


                const text =
                    JSON.stringify(c)
                    .toLowerCase();


                okSearch =
                    text.includes(
                        state.search
                    );

            }



            if (state.role) {


                okRole =
                    c.roles &&
                    c.roles[state.role] === true;

            }



            return okSearch && okRole;


        });


}



function render() {


    filterData();

      updateCounter();

    const totalPages =
        state.rowsPerPage === "all"
        ? 1
        :
        Math.ceil(
            state.filtered.length /
            state.rowsPerPage
        );



    if (state.currentPage > totalPages)
        state.currentPage = totalPages || 1;



    let rows = [...state.filtered];

    const getSortValue = (collaborator, key) => {
        if (key === "nom") {
            return `${collaborator.nom ?? ""} ${collaborator.prenom ?? ""}`.trim();
        }

        if (key === "roles") {
            return Object.keys(collaborator.roles || {})
                .filter(role => collaborator.roles[role] === true)
                .sort()
                .join(" ");
        }

        return collaborator[key] ?? "";
    };

    // Sans tri demandé, on conserve l'ordre défini par ordre_affichage dans l'API.
    if (state.sortKey) {
        rows.sort((a, b) => {
            const comparison = String(getSortValue(a, state.sortKey))
                .localeCompare(
                    String(getSortValue(b, state.sortKey)),
                    document.documentElement.lang || "fr",
                    { numeric: true, sensitivity: "base" }
                );

            return state.sortDirection === "asc" ? comparison : -comparison;
        });
    }

    if (state.rowsPerPage !== "all") {


        const start =
            (state.currentPage - 1)
            *
            state.rowsPerPage;



        rows =
            rows.slice(
                start,
                start + state.rowsPerPage
            );

    }



    createTable(
        container,
        rows,
        state.sortKey,
        state.sortDirection
    );



    const top =
        document.getElementById(
            "vb-collaborators-pagination-top"
        );


    const bottom =
        document.getElementById(
            "vb-collaborators-pagination-bottom"
        );



    createPagination(
        top,
        state.currentPage,
        totalPages,
        changePage,
        state.rowsPerPage,
        changeRowsPerPage
    );


    createPagination(
        bottom,
        state.currentPage,
        totalPages,
        changePage,
        state.rowsPerPage,
        changeRowsPerPage
    );



}

function updateCounter() {


    const total =
        document.getElementById(
            "vb-collaborators-total"
        );


    const filtered =
        document.getElementById(
            "vb-collaborators-filtered"
        );



    if (total) {

        total.textContent =
        `${t("collaborators_total")} : ${state.collaborators.length}`;

    }



    if (filtered) {

        filtered.textContent =
         `${t("collaborators_filtered")} : ${state.filtered.length}`;

    }


}

function changePage(page) {


    state.currentPage = page;

    render();

}

function changeRowsPerPage(value) {


    state.rowsPerPage = value;

    state.currentPage = 1;

    render();

}


function escapeHtml(value) {
    return String(value ?? "").replace(/[&<>"']/g, character => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[character]);
}

function openCollaboratorModal(collaborator) {
    let dialog = document.getElementById("vb-collaborator-profile");

    if (!dialog) {
        dialog = document.createElement("dialog");
        dialog.id = "vb-collaborator-profile";
        dialog.className = "vb-collaborator-modal";
        document.body.appendChild(dialog);

        dialog.addEventListener("click", event => {
            if (event.target === dialog) dialog.close();
        });

        dialog.addEventListener("click", event => {
            if (event.target.closest("[data-modal-close]")) dialog.close();
        });
    }

    const t = window.VECTOBOL_I18N?.t || (key => key);
    const fullName = `${collaborator.nom ?? ""} ${collaborator.prenom ?? ""}`.trim();

    const links = [];
    if (collaborator.orcid) {
        links.push(`<a href="${escapeHtml(collaborator.orcid)}" target="_blank" rel="noopener noreferrer">${escapeHtml(t("collaborator_orcid"))}</a>`);
    }
    if (collaborator.site_web) {
        links.push(`<a href="${escapeHtml(collaborator.site_web)}" target="_blank" rel="noopener noreferrer">${escapeHtml(t("collaborator_website"))}</a>`);
    }
    if (collaborator.institution_url) {
        links.push(`<a href="${escapeHtml(collaborator.institution_url)}" target="_blank" rel="noopener noreferrer">${escapeHtml(t("collaborator_institution_site"))}</a>`);
    }

    const photo = collaborator.photo
        ? `<img class="vb-collaborator-modal-photo" src="${escapeHtml(collaborator.photo)}" alt="${escapeHtml(fullName)}">`
        : "";

    const institution = [collaborator.institution, collaborator.pays]
        .filter(Boolean)
        .map(escapeHtml)
        .join(" — ");

    dialog.innerHTML = `
        <div class="vb-collaborator-modal-panel">
            <button type="button" class="vb-collaborator-modal-close" data-modal-close aria-label="${escapeHtml(t("collaborator_close"))}">×</button>
            <div class="vb-collaborator-modal-heading">
                ${photo}
                <div>
                    <h2>${escapeHtml(fullName)}</h2>
                    ${institution ? `<p class="vb-collaborator-modal-institution">${institution}</p>` : ""}
                    ${collaborator.fonction ? `<p class="vb-collaborator-modal-function">${escapeHtml(collaborator.fonction)}</p>` : ""}
                </div>
            </div>
            ${collaborator.description ? `<div class="vb-collaborator-modal-description">${collaborator.description}</div>` : ""}
            ${links.length ? `<nav class="vb-collaborator-modal-links" aria-label="Links">${links.join(" <span aria-hidden='true'>·</span> ")}</nav>` : ""}
        </div>
    `;

    if (!dialog.open) dialog.showModal();
}

function attachEvents() {

    container.addEventListener("click", event => {
        const profileButton = event.target.closest("[data-profile-id]");

        if (profileButton) {
            const collaborator = state.collaborators.find(
                item => String(item.id) === profileButton.dataset.profileId
            );

            if (collaborator && collaborator.profile_ready) {
                openCollaboratorModal(collaborator);
            }

            return;
        }

        const sortButton = event.target.closest("[data-sort]");
        if (!sortButton) return;

        const nextKey = sortButton.dataset.sort;

        if (state.sortKey === nextKey) {
            state.sortDirection = state.sortDirection === "asc" ? "desc" : "asc";
        } else {
            state.sortKey = nextKey;
            state.sortDirection = "asc";
        }

        state.currentPage = 1;
        render();
    });

    const search =
        document.getElementById(
            "vb-collaborators-search"
        );


        if (search) {

            search.placeholder =
                t("collaborators_search_placeholder");

        
            search.oninput = () => {


            state.search =
                search.value
                .toLowerCase()
                .trim();


            state.currentPage = 1;

            render();

        };


        const reset =
            document.getElementById(
                "vb-collaborators-reset"
            );


        if (reset) {


            reset.onclick = () => {


                state.search = "";

                state.role = "";

                state.currentPage = 1;



                const search =
                    document.getElementById(
                        "vb-collaborators-search"
                    );


                if (search)
                    search.value = "";



                const role =
                    document.getElementById(
                        "vb-collaborators-role-filter"
                    );


                if (role)
                    role.value = "";



                render();


            };

        }

    }



    const role =
        document.getElementById(
            "vb-collaborators-role-filter"
        );


    if (role) {


        role.onchange = () => {


            state.role =
                role.value;


            state.currentPage = 1;


            render();

        };

    }



}



async function init() {


    container =
        document.getElementById(
            "vectobol-collaborators-table"
        );


    if (!container)
        return;



    try {
        state.collaborators = await loadCollaborators();
        state.filtered = state.collaborators;

        render();
        attachEvents();
    } catch (error) {
        console.error("VECTOBOL collaborators: loading failed.", error);
        container.textContent = t("collaborators_load_error");
    }


}



init();