// assets/js/consultations.js
// Page Mes consultations — Recherche en direct & impression du compte-rendu (Cours Pr. BABA Naima)

const inputSearchConsult = document.getElementById("searchConsult");
const selectSpecConsult = document.getElementById("filterSpecConsult");
const countConsultEl = document.getElementById("consultCount");
const cartesConsult = Array.from(document.querySelectorAll(".consult-card[data-consult-card]"));

// 1. Filtrer les consultations en direct avec .filter()
const filtrerConsultations = () => {
    const q = (inputSearchConsult?.value || "").toLowerCase().trim();
    const spec = selectSpecConsult?.value || "ALL";

    const visibles = cartesConsult.filter((carte) => {
        const texte = (carte.getAttribute("data-search") || "").toLowerCase();
        const carteSpec = carte.getAttribute("data-spec") || "";
        const okTexte = q === "" || texte.includes(q);
        const okSpec = spec === "ALL" || carteSpec === spec;
        return okTexte && okSpec;
    });

    const visiblesSet = new Set(visibles);
    cartesConsult.forEach((carte) => {
        carte.style.display = visiblesSet.has(carte) ? "" : "none";
    });

    if (countConsultEl) {
        countConsultEl.textContent = `${visibles.length} consultation(s) affichée(s)`;
    }
};

if (inputSearchConsult) inputSearchConsult.addEventListener("input", filtrerConsultations);
if (selectSpecConsult) selectSpecConsult.addEventListener("change", filtrerConsultations);
filtrerConsultations();

// 2. Bouton Imprimer le compte-rendu
const btnPrintConsult = document.getElementById("btnImprimerConsult");
if (btnPrintConsult) {
    btnPrintConsult.addEventListener("click", () => window.print());
}
