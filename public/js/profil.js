
/* =====================================================
   MOULDWA - Profil utilisateur
   Compatible avec ProfilController.php
===================================================== */

const ROLES = {
    admin: "Administrateur",
    pharmacien: "Pharmacien"
};

/* Remplir les informations du profil */
function remplir(p) {
    const ini = initiales(p.nom);

    $("salut").textContent = "Bonjour, " + p.nom;
    $("topNom").textContent = p.nom;
    $("carteNom").textContent = p.nom;

    $("topIni").textContent = ini;
    $("avatar").textContent = ini;

    $("carteMail").textContent = p.email;
    $("carteRole").textContent = "Rôle : " + (ROLES[p.role] || p.role);

    $("cartePharmacie").textContent =
        p.nom_pharmacie || "Aucune pharmacie liée";

    $("carteVille").textContent = p.ville || "—";

    // date_creation n'est pas actuellement sélectionnée
    // par Profil.php : on affiche donc un tiret.
    $("carteDate").textContent = p.date_creation
        ? formaterDate(p.date_creation)
        : "—";

    $("nom").value = p.nom || "";
    $("email").value = p.email || "";

    $("role").value = ROLES[p.role] || p.role;

    $("pharmacie").value = p.nom_pharmacie
        ? `${p.nom_pharmacie} – ${p.ville || ""}`
        : "Aucune pharmacie liée";
}

/* Chargement initial */
(async function initialiserProfil() {
    initialiserBarre();

    $("today").textContent =
        new Date().toLocaleDateString("fr-FR");

    // Vérifier la session
    const moi = await appel("auth", "utilisateurConnecte");

    if (!moi.ok) {
        $("errInfo").textContent =
            moi.data.erreur || "Impossible de vérifier votre session.";
        return;
    }

    if (!moi.data.connecte) {
        $("errInfo").textContent =
            "Vous devez être connecté pour consulter votre profil.";
        return;
    }

    construireMenu(moi.data.role, "profil");

    // Charger le profil
    const r = await appel("profil", "get");

    if (!r.ok) {
        $("errInfo").textContent =
            r.data.erreur || "Impossible de charger le profil.";
        return;
    }

    remplir(r.data.data);
})();

/* =====================================================
   INFORMATIONS PERSONNELLES
===================================================== */

$("infoForm").addEventListener("submit", async (e) => {
    e.preventDefault();

    $("errInfo").textContent = "";

    const nom = $("nom").value.trim();
    const email = $("email").value.trim();

    if (!nom || !email) {
        $("errInfo").textContent =
            "Veuillez remplir tous les champs.";
        return;
    }

    const r = await appel("profil", "modifier", {
        nom: nom,
        email: email
    });

    if (!r.ok) {
        $("errInfo").textContent =
            r.data.erreur || "Erreur lors de la modification.";

        notifier("Profil non modifié.", true);
        return;
    }

    // Actualiser les informations visibles
    const ini = initiales(nom);

    $("salut").textContent = "Bonjour, " + nom;
    $("topNom").textContent = nom;
    $("carteNom").textContent = nom;

    $("topIni").textContent = ini;
    $("avatar").textContent = ini;

    $("carteMail").textContent = email;

    notifier("Profil mis à jour avec succès.");
});

/* =====================================================
   AFFICHER / MASQUER LES MOTS DE PASSE
===================================================== */

document.querySelectorAll(".eye").forEach(btn => {
    btn.addEventListener("click", () => {
        const input = $(btn.dataset.for);

        const voir = input.type === "password";

        input.type = voir ? "text" : "password";

        btn.setAttribute(
            "aria-label",
            voir ? "Masquer le mot de passe" : "Afficher le mot de passe"
        );
    });
});

/* =====================================================
   INDICATEUR DE ROBUSTESSE DU MOT DE PASSE
===================================================== */

function force(p) {
    let score = 0;

    if (p.length >= 6) score++;
    if (/[a-z]/i.test(p) && /\d/.test(p)) score++;
    if (/[A-Z]/.test(p) && /[a-z]/.test(p)) score++;
    if (/[^A-Za-z0-9]/.test(p) || p.length >= 12) score++;

    return score;
}

$("nouveau").addEventListener("input", () => {
    const valeur = $("nouveau").value;
    const score = force(valeur);

    const couleurs = [
        "#c0372c",
        "#c0372c",
        "#e8a020",
        "#7bbf3b",
        "#1f9d6b"
    ];

    const libelles = [
        "",
        "Faible",
        "Moyen",
        "Bon",
        "Très bon"
    ];

    $("meterBar").style.width = (score * 25) + "%";
    $("meterBar").style.background = couleurs[score];

    $("meterTxt").textContent = valeur
        ? "Robustesse : " + libelles[score]
        : "6 caractères minimum.";
});

/* =====================================================
   MODIFICATION DU MOT DE PASSE
===================================================== */

$("pwForm").addEventListener("submit", async (e) => {
    e.preventDefault();

    $("errPw").textContent = "";

    const ancien = $("actuel").value;
    const nouveau = $("nouveau").value;
    const confirmation = $("confirmation").value;

    if (!ancien || !nouveau || !confirmation) {
        $("errPw").textContent =
            "Veuillez remplir tous les champs.";
        return;
    }

    if (nouveau.length < 6) {
        $("errPw").textContent =
            "Le nouveau mot de passe doit contenir au moins 6 caractères.";
        return;
    }

    if (nouveau !== confirmation) {
        $("errPw").textContent =
            "Les mots de passe ne correspondent pas.";
        return;
    }

    const r = await appel("profil", "changerMotDePasse", {
        ancien_mot_de_passe: ancien,
        nouveau_mot_de_passe: nouveau,
        confirmation: confirmation
    });

    if (!r.ok) {
        $("errPw").textContent =
            r.data.erreur || "Erreur lors du changement du mot de passe.";

        notifier("Mot de passe non modifié.", true);
        return;
    }

    e.target.reset();

    $("meterBar").style.width = "0";
    $("meterTxt").textContent = "6 caractères minimum.";

    notifier("Mot de passe modifié avec succès.");
});

/* =====================================================
   PRÉFÉRENCES LOCALES
===================================================== */

const CLE = "mouldwa_prefs";

let prefs = {};

try {
    prefs = JSON.parse(localStorage.getItem(CLE)) || {};
} catch (_) {
    prefs = {};
}

document.querySelectorAll("[data-pref]").forEach(cb => {
    if (cb.dataset.pref in prefs) {
        cb.checked = prefs[cb.dataset.pref];
    }

    cb.addEventListener("change", () => {
        prefs[cb.dataset.pref] = cb.checked;

        try {
            localStorage.setItem(CLE, JSON.stringify(prefs));
        } catch (_) {
            // Le navigateur peut refuser le stockage local.
        }

        notifier("Préférence enregistrée.");
    });
});
