// assets/js/rendez_vous.js
// Page Mes rendez-vous — Cours Pr. BABA Naima :
// - DOM + classList + événements (input, change, click, submit)
// - Méthodes de tableau (filter)
// - Asynchrone : async / await + fetch + try / catch / finally + throw new Error

// 1. Recherche et filtre en direct sur le tableau des rendez-vous
const inputRecherche = document.getElementById("searchRdv");
const selectStatut = document.getElementById("filterStatutRdv");
const compteurRdv = document.getElementById("rdvCount");
const lignesRdv = Array.from(document.querySelectorAll("#rdvTable tbody tr[data-rdv-row]"));

const filtrerRendezVous = () => {
    const texte = (inputRecherche?.value || "").toLowerCase().trim();
    const statutChoisi = selectStatut?.value || "ALL";

    // On utilise .filter() (Chapitre 3) pour trouver les lignes correspondantes
    const lignesVisibles = lignesRdv.filter((ligne) => {
        const contenu = (ligne.getAttribute("data-search") || "").toLowerCase();
        const statut = ligne.getAttribute("data-statut") || "";
        const okTexte = texte === "" || contenu.includes(texte);
        const okStatut = statutChoisi === "ALL" || statut === statutChoisi;
        return okTexte && okStatut;
    });

    const lignesVisiblesSet = new Set(lignesVisibles);
    lignesRdv.forEach((ligne) => {
        ligne.style.display = lignesVisiblesSet.has(ligne) ? "" : "none";
    });

    if (compteurRdv) {
        compteurRdv.textContent = `${lignesVisibles.length} rendez-vous affiché(s)`;
    }
};

if (inputRecherche) inputRecherche.addEventListener("input", filtrerRendezVous);
if (selectStatut) selectStatut.addEventListener("change", filtrerRendezVous);
filtrerRendezVous();

// 2. Vérification asynchrone d'un créneau avec fetch() + async/await + try/catch/finally
const selectMedecin = document.getElementById("id_medecin");
const inputDateHeure = document.getElementById("date_heure");
const statutCreneau = document.getElementById("creneauStatus");
const btnConfirmerRdv = document.getElementById("btnConfirmerRdv");

async function verifierDisponibilite() {
    if (!selectMedecin || !inputDateHeure || !statutCreneau) return;

    const medecin = selectMedecin.value;
    const dateHeure = inputDateHeure.value;

    if (medecin === "" || dateHeure === "") {
        statutCreneau.textContent = "";
        return;
    }

    statutCreneau.textContent = "Vérification du créneau...";
    statutCreneau.style.color = "#64748b";

    try {
        const url = `check_creneau.php?medecin=${encodeURIComponent(medecin)}&date_heure=${encodeURIComponent(dateHeure)}`;
        const reponse = await fetch(url);

        if (!reponse.ok) {
            throw new Error("Erreur HTTP " + reponse.status);
        }

        const data = await reponse.json();
        statutCreneau.textContent = data.message;

        if (data.disponible) {
            statutCreneau.style.color = "#166534";
            if (btnConfirmerRdv) btnConfirmerRdv.disabled = false;
        } else {
            statutCreneau.style.color = "#dc2626";
            if (btnConfirmerRdv) btnConfirmerRdv.disabled = true;
        }
    } catch (erreur) {
        statutCreneau.textContent = "Impossible de vérifier le créneau (" + erreur.message + ").";
        statutCreneau.style.color = "#b45309";
    } finally {
        // Exécuté dans tous les cas (Chapitre 3, slide 30)
        console.log("Vérification du créneau terminée.");
    }
}

if (selectMedecin) selectMedecin.addEventListener("change", verifierDisponibilite);
if (inputDateHeure) inputDateHeure.addEventListener("change", verifierDisponibilite);

// 3. Validation du formulaire de nouveau RDV
const formNouveauRdv = document.getElementById("newRdvForm");
if (formNouveauRdv) {
    formNouveauRdv.addEventListener("submit", (e) => {
        const errEl = document.getElementById("err-new-rdv");
        if (errEl) errEl.textContent = "";

        const medecin = selectMedecin.value;
        const dateHeure = inputDateHeure.value;
        const motif = document.getElementById("motif").value.trim();

        try {
            if (medecin === "") {
                throw new Error("Veuillez choisir un médecin.");
            }
            if (dateHeure === "") {
                throw new Error("Veuillez choisir une date et une heure.");
            }
            if (motif.length < 3) {
                throw new Error("Veuillez indiquer un motif (minimum 3 caractères).");
            }
        } catch (erreur) {
            e.preventDefault();
            if (errEl) errEl.textContent = erreur.message;
        }
    });
}

// 4. Modale de modification d'un rendez-vous existant (UPDATE)
const modalEditRdv = document.getElementById("modalEditRdv");

const fermerModaleEdit = () => {
    if (modalEditRdv) modalEditRdv.classList.remove("open");
};

document.querySelectorAll(".btn-edit-rdv").forEach((btn) => {
    btn.addEventListener("click", () => {
        document.getElementById("edit_id_rdv").value = btn.getAttribute("data-id");
        document.getElementById("edit_medecin").value = btn.getAttribute("data-medecin");
        document.getElementById("edit_date_heure").value = btn.getAttribute("data-date");
        document.getElementById("edit_motif").value = btn.getAttribute("data-motif");
        if (modalEditRdv) modalEditRdv.classList.add("open");
    });
});

document.querySelectorAll("[data-close-modal]").forEach((btn) => {
    btn.addEventListener("click", fermerModaleEdit);
});

if (modalEditRdv) {
    modalEditRdv.addEventListener("click", (e) => {
        if (e.target === modalEditRdv) fermerModaleEdit();
    });
}

document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") fermerModaleEdit();
});
