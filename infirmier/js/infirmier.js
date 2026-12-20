// infirmier/js/infirmier.js
// Interactions JS Espace Infirmier : recherche/filtre .filter(), modales (soins & dossier patient), validation

// 1. Filtrage générique des tableaux (Hospitalisations, Soins, Patients) avec .filter()
const initFiltreTableau = (inputId, selectId, tableId, countId, labelSingulier) => {
    const input = document.getElementById(inputId);
    const select = selectId ? document.getElementById(selectId) : null;
    const countEl = document.getElementById(countId);
    const table = document.getElementById(tableId);
    if (!table) return;

    const lignes = Array.from(table.querySelectorAll("tbody tr[data-filter-row]"));

    const appliquerFiltre = () => {
        const q = (input?.value || "").toLowerCase().trim();
        const filtre = select?.value || "ALL";

        const visibles = lignes.filter((tr) => {
            const texte = (tr.getAttribute("data-search") || "").toLowerCase();
            const cat = tr.getAttribute("data-category") || "";
            const okTexte = q === "" || texte.includes(q);
            const okCat = filtre === "ALL" || cat === filtre;
            return okTexte && okCat;
        });

        const visiblesSet = new Set(visibles);
        lignes.forEach((tr) => {
            tr.style.display = visiblesSet.has(tr) ? "" : "none";
        });

        if (countEl) {
            countEl.textContent = `${visibles.length} ${labelSingulier}`;
        }
    };

    if (input) input.addEventListener("input", appliquerFiltre);
    if (select) select.addEventListener("change", appliquerFiltre);
    appliquerFiltre();
};

initFiltreTableau("searchHosp", "filterStatutHosp", "hospTable", "hospCount", "hospitalisation(s)");
initFiltreTableau("searchSoin", "filterTypeSoin", "soinsTable", "soinCount", "soin(s)");
initFiltreTableau("searchPatient", "filterGroupePatient", "patientsTable", "patientCount", "patient(s)");

// 2. Gestion des modales (Modifier soin + Voir dossier médical d'un patient)
const fermerModales = () => {
    document.querySelectorAll(".modal-backdrop.open").forEach((m) => m.classList.remove("open"));
};

document.querySelectorAll("[data-close-modal]").forEach((btn) => {
    btn.addEventListener("click", fermerModales);
});

document.querySelectorAll(".modal-backdrop").forEach((backdrop) => {
    backdrop.addEventListener("click", (e) => {
        if (e.target === backdrop) fermerModales();
    });
});

document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") fermerModales();
});

// Modale Modifier un soin (soins.php)
const modalEditSoin = document.getElementById("modalEditSoin");
document.querySelectorAll(".btn-edit-soin").forEach((btn) => {
    btn.addEventListener("click", () => {
        document.getElementById("edit_id_soin").value = btn.getAttribute("data-id");
        document.getElementById("edit_hosp").value = btn.getAttribute("data-hosp");
        document.getElementById("edit_date").value = btn.getAttribute("data-date");
        document.getElementById("edit_type").value = btn.getAttribute("data-type");
        document.getElementById("edit_desc").value = btn.getAttribute("data-desc");
        if (modalEditSoin) modalEditSoin.classList.add("open");
    });
});

// Modale Voir le dossier médical d'un patient (patients.php)
const modalVoirDossier = document.getElementById("modalVoirDossier");
document.querySelectorAll(".btn-voir-dossier").forEach((btn) => {
    btn.addEventListener("click", () => {
        document.getElementById("dm_patient").textContent = btn.getAttribute("data-patient");
        document.getElementById("dm_groupe").textContent = btn.getAttribute("data-groupe");
        document.getElementById("dm_allergies").textContent = btn.getAttribute("data-allergies");
        document.getElementById("dm_antecedents").textContent = btn.getAttribute("data-antecedents");
        document.getElementById("dm_traitement").textContent = btn.getAttribute("data-traitement");
        if (modalVoirDossier) modalVoirDossier.classList.add("open");
    });
});

// 3. Validation du formulaire d'ajout de soin (soins.php)
const formNewSoin = document.getElementById("newSoinForm");
if (formNewSoin) {
    formNewSoin.addEventListener("submit", (e) => {
        const errEl = document.getElementById("err-soin");
        if (errEl) errEl.textContent = "";

        const hosp = document.getElementById("fk_hosp").value;
        const typeSoin = document.getElementById("type_soin").value.trim();
        const desc = document.getElementById("description").value.trim();

        try {
            if (hosp === "") throw new Error("Veuillez sélectionner une hospitalisation.");
            if (typeSoin.length < 2) throw new Error("Veuillez indiquer le type de soin.");
            if (desc.length < 3) throw new Error("Veuillez décrire le soin réalisé (min 3 caractères).");
        } catch (err) {
            e.preventDefault();
            if (errEl) errEl.textContent = err.message;
        }
    });
}
