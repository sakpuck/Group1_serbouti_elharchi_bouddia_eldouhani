// assets/js/app.js
// Script commun à toutes les pages de l'Espace Patient (Cours Pr. BABA Naima)

// 1. Ouvrir / fermer le menu latéral sur mobile avec classList.toggle()
const btnMenu = document.getElementById("menuToggle");
const sidebar = document.getElementById("sidebar");

if (btnMenu && sidebar) {
    btnMenu.addEventListener("click", () => {
        sidebar.classList.toggle("open");
    });
}

// 2. Faire disparaître automatiquement les messages de succès après 4 secondes (setTimeout - Chapitre 3)
const alertesAuto = document.querySelectorAll(".alert-auto-hide");
alertesAuto.forEach((alerte) => {
    setTimeout(() => {
        alerte.style.opacity = "0";
        setTimeout(() => alerte.remove(), 400);
    }, 4000);
});

// 3. Horloge / date en direct dans la barre supérieure (si présente)
const horlogeEl = document.getElementById("liveDate");
if (horlogeEl) {
    const mettreAJourDate = () => {
        const maintenant = new Date();
        horlogeEl.textContent = maintenant.toLocaleDateString("fr-FR", {
            weekday: "long",
            day: "numeric",
            month: "long",
            year: "numeric",
        });
    };
    mettreAJourDate();
}

// 4. Confirmation avant toute suppression (confirm() - Chapitre 2)
const formulairesConfirm = document.querySelectorAll(".confirm-form");
formulairesConfirm.forEach((form) => {
    form.addEventListener("submit", (e) => {
        const message = form.getAttribute("data-confirm") || "Êtes-vous sûr de vouloir continuer ?";
        if (!confirm(message)) {
            e.preventDefault();
        }
    });
});
