// assets/js/auth.js
// Conforme au cours JavaScript de Pr. BABA Naima (Chapitres 2 & 3) :
// const/let, ===, fonctions fléchées (=>), DOM (getElementById, textContent, classList),
// événements (addEventListener, e.preventDefault), et gestion d'erreurs (try/catch/throw).

// 1. Afficher / masquer le mot de passe (sans onclick dans le HTML)
const boutonsToggle = document.querySelectorAll(".toggle-password");
boutonsToggle.forEach((bouton) => {
    bouton.addEventListener("click", () => {
        const cibleId = bouton.getAttribute("data-target");
        const champ = document.getElementById(cibleId);

        if (champ.type === "password") {
            champ.type = "text";
            bouton.textContent = "Masquer";
        } else {
            champ.type = "password";
            bouton.textContent = "Afficher";
        }
    });
});

// Fonctions utilitaires fléchées pour afficher / nettoyer les erreurs
const afficherErreur = (idChamp, message) => {
    const champ = document.getElementById(idChamp);
    const spanErreur = document.getElementById(`err-${idChamp}`);
    if (champ) champ.classList.add("input-error");
    if (spanErreur) spanErreur.textContent = message;
};

const effacerErreurs = (formulaire) => {
    formulaire.querySelectorAll(".input-error").forEach((el) => {
        el.classList.remove("input-error");
    });
    formulaire.querySelectorAll(".field-error").forEach((el) => {
        el.textContent = "";
    });
};

// Validation par expressions régulières (Regex)
const verifierEmail = (email) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
const verifierTelephone = (tel) => /^[0-9+\s-]{10,20}$/.test(tel);
const contientMajuscule = (mdp) => /[A-Z]/.test(mdp);

// Fonction qui valide le mot de passe et lance une erreur avec throw (Chapitre 3)
const validerMotDePasse = (mdp) => {
    if (mdp.length < 6) {
        throw new Error("Le mot de passe doit contenir au moins 6 caractères.");
    }
    if (!contientMajuscule(mdp)) {
        throw new Error("Le mot de passe doit contenir au moins une lettre majuscule.");
    }
};

// 2. Validation en direct pendant la frappe du mot de passe (événement "input")
const champMdpSignup = document.getElementById("mot_de_passe");
const formSignup = document.getElementById("signupForm");

if (formSignup && champMdpSignup) {
    champMdpSignup.addEventListener("input", (e) => {
        const valeur = e.target.value;
        const spanErr = document.getElementById("err-mot_de_passe");
        try {
            validerMotDePasse(valeur);
            champMdpSignup.classList.remove("input-error");
            spanErr.textContent = "";
        } catch (erreur) {
            champMdpSignup.classList.add("input-error");
            spanErr.textContent = erreur.message;
        }
    });
}

// 3. Validation du formulaire de CONNEXION (login.php)
const formLogin = document.getElementById("loginForm");
if (formLogin) {
    formLogin.addEventListener("submit", (e) => {
        effacerErreurs(formLogin);
        let valide = true;

        const email = document.getElementById("email").value.trim();
        const mdp = document.getElementById("mot_de_passe").value;

        if (!verifierEmail(email)) {
            afficherErreur("email", "Veuillez entrer une adresse email valide.");
            valide = false;
        }

        if (mdp.length === 0) {
            afficherErreur("mot_de_passe", "Veuillez saisir votre mot de passe.");
            valide = false;
        }

        if (!valide) {
            e.preventDefault(); // Empêche l'envoi si une erreur existe
        }
    });
}

// 4. Validation du formulaire d'INSCRIPTION (signup.php)
if (formSignup) {
    formSignup.addEventListener("submit", (e) => {
        effacerErreurs(formSignup);
        let valide = true;

        const nom = document.getElementById("nom").value.trim();
        const prenom = document.getElementById("prenom").value.trim();
        const email = document.getElementById("email").value.trim();
        const telephone = document.getElementById("telephone").value.trim();
        const dateNaissance = document.getElementById("date_naissance").value;
        const adresse = document.getElementById("adresse").value.trim();
        const mdp = document.getElementById("mot_de_passe").value;
        const confirmMdp = document.getElementById("confirm_mdp").value;

        if (nom.length < 2) {
            afficherErreur("nom", "Le nom doit contenir au moins 2 caractères.");
            valide = false;
        }

        if (prenom.length < 2) {
            afficherErreur("prenom", "Le prénom doit contenir au moins 2 caractères.");
            valide = false;
        }

        if (!verifierEmail(email)) {
            afficherErreur("email", "Adresse email invalide (ex: nom@email.com).");
            valide = false;
        }

        if (!verifierTelephone(telephone)) {
            afficherErreur("telephone", "Numéro invalide (ex: 0612345678).");
            valide = false;
        }

        if (dateNaissance === "") {
            afficherErreur("date_naissance", "Veuillez sélectionner votre date de naissance.");
            valide = false;
        }

        if (adresse.length < 5) {
            afficherErreur("adresse", "Veuillez entrer une adresse complète.");
            valide = false;
        }

        // Vérification du mot de passe avec try / catch (Chapitre 3)
        try {
            validerMotDePasse(mdp);
        } catch (erreur) {
            afficherErreur("mot_de_passe", erreur.message);
            valide = false;
        }

        if (mdp !== confirmMdp) {
            afficherErreur("confirm_mdp", "Les deux mots de passe ne correspondent pas.");
            valide = false;
        }

        if (!valide) {
            e.preventDefault();
        }
    });
}
