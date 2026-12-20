// assets/js/factures.js
// Page Mes factures — Cours Pr. BABA Naima (Chapitre 3 : filter, reduce, DOM, événements)

const selectStatut = document.getElementById("filterStatutFacture");
const selectMode = document.getElementById("filterModeFacture");
const totalFiltreEl = document.getElementById("totalFiltre");
const nbFiltreEl = document.getElementById("nbFiltre");
const lignesFactures = Array.from(document.querySelectorAll("#facturesTable tbody tr[data-facture-row]"));

// 1. Filtrer les factures avec .filter() et calculer le total en direct avec .reduce()
const filtrerFactures = () => {
    const statutChoisi = selectStatut?.value || "ALL";
    const modeChoisi = selectMode?.value || "ALL";

    // .filter() garde uniquement les lignes qui correspondent aux critères (Chapitre 3, slide 13)
    const visibles = lignesFactures.filter((ligne) => {
        const statut = ligne.getAttribute("data-statut");
        const mode = ligne.getAttribute("data-mode");
        const okStatut = statutChoisi === "ALL" || statut === statutChoisi;
        const okMode = modeChoisi === "ALL" || mode === modeChoisi;
        return okStatut && okMode;
    });

    // Afficher ou masquer chaque ligne
    const visiblesSet = new Set(visibles);
    lignesFactures.forEach((ligne) => {
        ligne.style.display = visiblesSet.has(ligne) ? "" : "none";
    });

    // .reduce() additionne les montants des factures visibles (Chapitre 3, slide 14)
    const somme = visibles.reduce((total, ligne) => {
        return total + Number(ligne.getAttribute("data-montant") || 0);
    }, 0);

    if (nbFiltreEl) {
        nbFiltreEl.textContent = `${visibles.length} facture(s)`;
    }
    if (totalFiltreEl) {
        totalFiltreEl.textContent = `${somme.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} DH`;
    }
};

if (selectStatut) selectStatut.addEventListener("change", filtrerFactures);
if (selectMode) selectMode.addEventListener("change", filtrerFactures);
filtrerFactures();

// 2. Modale de paiement d'une facture impayée
const modalPayer = document.getElementById("modalPayer");
const modalRecu = document.getElementById("modalRecu");

const fermerModales = () => {
    if (modalPayer) modalPayer.classList.remove("open");
    if (modalRecu) modalRecu.classList.remove("open");
};

document.querySelectorAll(".btn-payer-facture").forEach((btn) => {
    btn.addEventListener("click", () => {
        document.getElementById("pay_id_facture").value = btn.getAttribute("data-id");
        document.getElementById("pay_num_label").textContent = `#FAC-${btn.getAttribute("data-id")}`;
        document.getElementById("pay_montant_label").textContent = `${btn.getAttribute("data-montant-fmt")} DH`;
        document.getElementById("pay_mode").value = btn.getAttribute("data-mode") || "BANQUE";
        if (modalPayer) modalPayer.classList.add("open");
    });
});

// 3. Modale d'aperçu / impression d'un reçu de facture
document.querySelectorAll(".btn-recu-facture").forEach((btn) => {
    btn.addEventListener("click", () => {
        document.getElementById("recu_numero").textContent = `#FAC-${btn.getAttribute("data-id")}`;
        document.getElementById("recu_date").textContent = btn.getAttribute("data-date");
        document.getElementById("recu_objet").textContent = btn.getAttribute("data-objet");
        document.getElementById("recu_mode").textContent = btn.getAttribute("data-mode");
        document.getElementById("recu_statut").textContent = btn.getAttribute("data-statut");
        document.getElementById("recu_montant").textContent = `${btn.getAttribute("data-montant-fmt")} DH`;
        if (modalRecu) modalRecu.classList.add("open");
    });
});

const btnImprimer = document.getElementById("btnImprimerPage");
if (btnImprimer) {
    btnImprimer.addEventListener("click", () => window.print());
}

const btnImprimerRecu = document.getElementById("btnImprimerRecu");
if (btnImprimerRecu) {
    btnImprimerRecu.addEventListener("click", () => window.print());
}

document.querySelectorAll("[data-close-modal]").forEach((btn) => {
    btn.addEventListener("click", fermerModales);
});

[modalPayer, modalRecu].forEach((m) => {
    if (!m) return;
    m.addEventListener("click", (e) => {
        if (e.target === m) fermerModales();
    });
});

document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") fermerModales();
});
