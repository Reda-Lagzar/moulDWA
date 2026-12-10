// Fiche pharmacie : lit ?id=... dans l'URL, demande les infos à api.php et remplit la page.
const params = new URLSearchParams(window.location.search);
const id = params.get("id");
const message = document.getElementById("message");

async function chargerFiche() {
    if (!id) {
        message.textContent = "Aucune pharmacie sélectionnée.";
        return;
    }
    try {
        const reponse = await fetch("api.php?page=fiche&action=afficher&id=" + encodeURIComponent(id));
        const p = await reponse.json();

        if (!reponse.ok) {
            message.textContent = p.erreur;
            return;
        }

        // textContent (et pas innerHTML) : le texte de la base ne peut pas injecter du HTML
        document.getElementById("nom").textContent = p.nom;
        document.getElementById("badge").textContent = p.garde == 1 ? "De garde" : "Ouverte";
        document.getElementById("adresse").textContent = p.adresse + ", " + p.ville;
        document.getElementById("telephone").textContent = "Téléphone : " + (p.telephone || "Non renseigné");
        document.getElementById("pharmacien").textContent = "Pharmacien : " + (p.pharmacien || "Non renseigné");
        document.getElementById("horaires").textContent = "Horaires : " + (p.horaires || "Non renseignés");
        document.title = p.nom + " - MOULDWA";
        document.getElementById("fiche").hidden = false;
    } catch (err) {
        message.textContent = "Impossible de contacter le serveur.";
    }
}

chargerFiche();