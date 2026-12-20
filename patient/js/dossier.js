// assets/js/dossier.js
// Interactions de la page Mon dossier (Cours Pr. BABA Naima : DOM, classList, événements, try/catch)

// 1. Gestion générique des fenêtres modales (ouvrir / fermer)
const ouvrirModale = (idModale) => {
    const modale = document.getElementById(idModale);
    if (modale) modale.classList.add("open");
};

const fermerToutesModales = () => {
    document.querySelectorAll(".modal-backdrop.open").forEach((m) => {
        m.classList.remove("open");
    });
};

// Boutons d'ouverture grâce à l'attribut data-open-modal
document.querySelectorAll("[data-open-modal]").forEach((btn) => {
    btn.addEventListener("click", () => {
        const cible = btn.getAttribute("data-open-modal");
        ouvrirModale(cible);
    });
});

// Boutons de fermeture (croix × ou bouton Annuler)
document.querySelectorAll("[data-close-modal]").forEach((btn) => {
    btn.addEventListener("click", fermerToutesModales);
});

// Fermer si l'utilisateur clique sur le fond sombre hors de la boîte
document.querySelectorAll(".modal-backdrop").forEach((backdrop) => {
    backdrop.addEventListener("click", (e) => {
        if (e.target === backdrop) {
            fermerToutesModales();
        }
    });
});

// Fermer avec la touche Échap (événement "keydown" + e.key - Chapitre 2 slide 32)
document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
        fermerToutesModales();
    }
});

// 2. Compteur de caractères en direct sur les champs texte du dossier médical ("input")
const zonesTexte = document.querySelectorAll("[data-max-chars]");
zonesTexte.forEach((champ) => {
    const max = Number(champ.getAttribute("data-max-chars"));
    const compteurId = champ.getAttribute("data-counter");
    const compteur = document.getElementById(compteurId);

    const mettreAJourCompteur = () => {
        if (!compteur) return;
        const longueur = champ.value.length;
        compteur.textContent = `${longueur} / ${max} caractères`;
        if (longueur > max) {
            compteur.style.color = "#dc2626";
        } else {
            compteur.style.color = "#64748b";
        }
    };

    mettreAJourCompteur();
    champ.addEventListener("input", mettreAJourCompteur);
});

// 3. Validation du formulaire Dossier Médical avant envoi (try / catch / throw)
const formDossier = document.getElementById("dossierForm");
if (formDossier) {
    formDossier.addEventListener("submit", (e) => {
        const errBox = document.getElementById("err-dossier");
        if (errBox) errBox.textContent = "";

        const groupe = document.getElementById("groupe_sanguin").value;
        const antecedents = document.getElementById("antecedents").value.trim();
        const traitement = document.getElementById("traitement").value.trim();
        const allergies = document.getElementById("allergies").value.trim();

        try {
            if (groupe === "") {
                throw new Error("Veuillez sélectionner votre groupe sanguin.");
            }
            if (antecedents.length > 255) {
                throw new Error("Les antécédents ne doivent pas dépasser 255 caractères.");
            }
            if (traitement.length > 255) {
                throw new Error("Le traitement ne doit pas dépasser 255 caractères.");
            }
            if (allergies.length > 100) {
                throw new Error("Les allergies ne doivent pas dépasser 100 caractères.");
            }
        } catch (erreur) {
            e.preventDefault();
            if (errBox) errBox.textContent = erreur.message;
        }
    });
}

// 4. Validation du formulaire Profil Patient avant envoi
const formProfil = document.getElementById("profilForm");
if (formProfil) {
    formProfil.addEventListener("submit", (e) => {
        const errBox = document.getElementById("err-profil");
        if (errBox) errBox.textContent = "";

        const nom = document.getElementById("p_nom").value.trim();
        const prenom = document.getElementById("p_prenom").value.trim();
        const email = document.getElementById("p_email").value.trim();
        const tel = document.getElementById("p_telephone").value.trim();
        const adresse = document.getElementById("p_adresse").value.trim();

        try {
            if (nom.length < 2 || prenom.length < 2) {
                throw new Error("Le nom et le prénom doivent contenir au moins 2 caractères.");
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                throw new Error("Veuillez saisir une adresse email valide.");
            }
            if (!/^[0-9+\s-]{10,20}$/.test(tel)) {
                throw new Error("Veuillez saisir un numéro de téléphone valide.");
            }
            if (adresse.length < 5) {
                throw new Error("Veuillez saisir une adresse complète.");
            }
        } catch (erreur) {
            e.preventDefault();
            if (errBox) errBox.textContent = erreur.message;
        }
    });
}
