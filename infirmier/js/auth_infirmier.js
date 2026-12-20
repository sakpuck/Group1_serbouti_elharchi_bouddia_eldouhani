// infirmier/js/auth_infirmier.js
// Validation Login / Signup Espace Infirmier (Cours Pr. BABA Naima : defer, const/let, =>, try/catch/throw)

// 1. Afficher / masquer le mot de passe
document.querySelectorAll(".toggle-password").forEach((btn) => {
    btn.addEventListener("click", () => {
        const cible = document.getElementById(btn.getAttribute("data-target"));
        if (!cible) return;
        if (cible.type === "password") {
            cible.type = "text";
            btn.textContent = "Masquer";
        } else {
            cible.type = "password";
            btn.textContent = "Afficher";
        }
    });
});

const afficherErreur = (idChamp, msg) => {
    const champ = document.getElementById(idChamp);
    const span = document.getElementById(`err-${idChamp}`);
    if (champ) champ.classList.add("input-error");
    if (span) span.textContent = msg;
};

const effacerErreurs = (form) => {
    form.querySelectorAll(".input-error").forEach((el) => el.classList.remove("input-error"));
    form.querySelectorAll(".field-error").forEach((el) => { el.textContent = ""; });
};

const verifierEmail = (email) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
const verifierTel = (tel) => /^[0-9+\s-]{10,20}$/.test(tel);
const validerMdp = (mdp) => {
    if (mdp.length < 6) throw new Error("Minimum 6 caractères.");
    if (!/[A-Z]/.test(mdp)) throw new Error("Doit contenir au moins une majuscule.");
};

// Login Infirmier
const loginForm = document.getElementById("infirmierLoginForm");
if (loginForm) {
    loginForm.addEventListener("submit", (e) => {
        effacerErreurs(loginForm);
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
        if (!valide) e.preventDefault();
    });
}

// Signup Infirmier
const signupForm = document.getElementById("infirmierSignupForm");
if (signupForm) {
    const champMdp = document.getElementById("mot_de_passe");
    if (champMdp) {
        champMdp.addEventListener("input", (e) => {
            const span = document.getElementById("err-mot_de_passe");
            try {
                validerMdp(e.target.value);
                champMdp.classList.remove("input-error");
                if (span) span.textContent = "";
            } catch (err) {
                champMdp.classList.add("input-error");
                if (span) span.textContent = err.message;
            }
        });
    }

    signupForm.addEventListener("submit", (e) => {
        effacerErreurs(signupForm);
        let valide = true;

        const nom = document.getElementById("nom").value.trim();
        const prenom = document.getElementById("prenom").value.trim();
        const email = document.getElementById("email").value.trim();
        const tel = document.getElementById("telephone").value.trim();
        const service = document.getElementById("service").value;
        const mdp = document.getElementById("mot_de_passe").value;
        const confirm = document.getElementById("confirm_mdp").value;

        if (nom.length < 2) { afficherErreur("nom", "Minimum 2 caractères."); valide = false; }
        if (prenom.length < 2) { afficherErreur("prenom", "Minimum 2 caractères."); valide = false; }
        if (!verifierEmail(email)) { afficherErreur("email", "Adresse email invalide."); valide = false; }
        if (!verifierTel(tel)) { afficherErreur("telephone", "Numéro invalide (ex: 0663000010)."); valide = false; }
        if (service === "") { afficherErreur("service", "Veuillez choisir un service."); valide = false; }

        try {
            validerMdp(mdp);
        } catch (err) {
            afficherErreur("mot_de_passe", err.message);
            valide = false;
        }

        if (mdp !== confirm) {
            afficherErreur("confirm_mdp", "Les deux mots de passe ne correspondent pas.");
            valide = false;
        }

        if (!valide) e.preventDefault();
    });
}
