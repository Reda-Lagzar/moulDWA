// Devenir partenaire : envoie le formulaire à api.php?page=demande&action=creer
const formulaire = document.getElementById("formulaire");
const message = document.getElementById("message");

formulaire.addEventListener("submit", async (e) => {
    e.preventDefault();          // on empêche le rechargement de la page
    message.className = "message erreur";
    message.textContent = "";

    try {
        const reponse = await fetch("api.php?page=demande&action=creer", {
            method: "POST",
            body: new FormData(formulaire),
        });
        const data = await reponse.json();

        if (reponse.ok) {
            message.className = "message succes";
            message.textContent = data.message;
            formulaire.reset();
        } else {
            message.textContent = data.erreur;
        }
    } catch (err) {
        message.textContent = "Impossible de contacter le serveur.";
    }
});