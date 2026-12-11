// Page "Gestion des stocks" : liste, recherche, filtre, ajout / modification / suppression.
// Tout passe par api.php?page=stock&action=...
const API = "api.php?page=stock";

// ---------- Éléments de la page ----------
const tbody = document.getElementById("tbody");
const champRecherche = document.getElementById("recherche");
const boutonFiltre = document.getElementById("btn-filtre");
const labelFiltre = document.getElementById("filtre-label");

// Interface centrale (ajout / modification / suppression)
const overlay = document.getElementById("stockModal");
const titre = document.getElementById("stockModalTitle");
const boutonValider = document.getElementById("stockSubmitBtn");
const formStock = document.getElementById("stockForm");
const formSuppression = document.getElementById("deleteStockForm");
const messageForm = document.getElementById("stockMessage");
const champNom = document.getElementById("nom");
const champQuantite = document.getElementById("quantite");
const champDate = document.getElementById("date");
const sectionSuppression = document.querySelector(".delete-section");
const separateur = document.querySelector(".form-divider");

// ---------- État ----------
let ligneEnCours = null;      // null = ajout ; sinon la ligne de stock modifiée
let catalogue = {};           // "doliprane 1000 mg (comprimé)" -> id_medicament
const FILTRES = ["", "Disponible", "Stock faible", "Rupture"];
let numeroFiltre = 0;

// ---------- Outils ----------

// Appelle l'API. Renvoie les données, ou lève une Error avec le message du serveur.
async function appeler(action, params, post) {
    let url = API + "&action=" + action;
    const options = {};
    if (post) {
        options.method = "POST";
        options.body = params;
    } else if (params) {
        url += "&" + new URLSearchParams(params).toString();
    }

    let reponse;
    try {
        reponse = await fetch(url, options);
    } catch (e) {
        throw new Error("Impossible de contacter le serveur.");
    }
    let data = null;
    try {
        data = await reponse.json();
    } catch (e) {}

    // Pas connecté ou pas pharmacien : retour à la connexion
    if (reponse.status === 401 || reponse.status === 403) {
        window.location.href = "login.html";
        throw new Error("Connexion requise.");
    }
    if (!reponse.ok) {
        throw new Error((data && data.erreur) || "Erreur serveur.");
    }
    return data;
}

// "Doliprane 1000 mg (Comprimé)"
function nomComplet(m) {
    let nom = m.nom;
    if (m.dosage) nom += " " + m.dosage;
    if (m.forme) nom += " (" + m.forme + ")";
    return nom;
}

// "2028-06-30" -> "30/06/2028"
function formaterDate(iso) {
    if (!iso) return "—";
    return iso.split("-").reverse().join("/");
}

// Pastille de statut : rouge = rupture ou expiré, orange = stock faible, vert = disponible
function classeStatut(l) {
    if (l.statut === "Rupture" || l.expire) return "expired";
    if (l.statut === "Stock faible") return "low";
    return "available";
}

// Crée une cellule <td> avec du texte (textContent = pas de risque XSS)
function cellule(texte) {
    const td = document.createElement("td");
    td.textContent = texte;
    return td;
}

// Crée un bouton avec une icône
function boutonIcone(titreBouton, image, auClic) {
    const b = document.createElement("button");
    b.type = "button";
    b.className = "icon-btn";
    b.title = titreBouton;
    const img = document.createElement("img");
    img.src = image;
    img.alt = titreBouton;
    b.appendChild(img);
    b.addEventListener("click", auClic);
    return b;
}

// ---------- Tableau, cartes et historique ----------

function creerLigne(l) {
    const tr = document.createElement("tr");
    tr.appendChild(cellule(nomComplet(l)));
    tr.appendChild(cellule(l.quantite));
    tr.appendChild(cellule(formaterDate(l.date_expiration)));

    const tdStatut = document.createElement("td");
    const pastille = document.createElement("span");
    pastille.className = "status " + classeStatut(l);
    pastille.title = l.expire ? "Expiré" : l.statut;
    tdStatut.appendChild(pastille);
    tr.appendChild(tdStatut);

    const tdActions = document.createElement("td");
    tdActions.className = "actions";
    tdActions.appendChild(boutonIcone("Modifier", "images/edit.svg", () => ouvrir("edit", l)));
    tdActions.appendChild(boutonIcone("Supprimer", "images/delete.svg", () => supprimer(l)));
    tr.appendChild(tdActions);
    return tr;
}

// Charge la liste (recherche + filtre) et remplit les cartes
async function chargerListe() {
    try {
        const data = await appeler("liste", { q: champRecherche.value, statut: FILTRES[numeroFiltre] });
        document.getElementById("stat-total").textContent = data.stats.total;
        document.getElementById("stat-dispo").textContent = data.stats.disponible;
        document.getElementById("stat-restant").textContent = data.stats.alerte;

        tbody.innerHTML = "";
        if (data.stock.length === 0) {
            const tr = document.createElement("tr");
            const td = cellule("Aucun médicament trouvé.");
            td.colSpan = 5;
            tr.appendChild(td);
            tbody.appendChild(tr);
        }
        data.stock.forEach((l) => tbody.appendChild(creerLigne(l)));
    } catch (e) {
        alert(e.message);
    }
}

// Recharge la liste après une modification
function toutRecharger() {
    chargerListe();
}

// ---------- Catalogue (liste de saisie du nom) ----------
async function chargerCatalogue() {
    try {
        const data = await appeler("medicaments");
        const liste = document.getElementById("liste-medicaments");
        liste.innerHTML = "";
        catalogue = {};
        data.medicaments.forEach((m) => {
            const libelle = nomComplet(m);
            catalogue[libelle.toLowerCase()] = m.id_medicament;
            const option = document.createElement("option");
            option.value = libelle;
            liste.appendChild(option);
        });
    } catch (e) {}
}

// ---------- Interface centrale ----------

function afficherMessage(texte) {
    messageForm.textContent = texte;
    messageForm.hidden = false;
}

// mode = "add" ou "edit" (l = la ligne de stock cliquée)
function ouvrir(mode, l) {
    messageForm.hidden = true;
    formStock.reset();
    formSuppression.reset();

    if (mode === "edit" && l) {
        ligneEnCours = l;
        titre.textContent = "Modifier le stock";
        boutonValider.textContent = "Enregistrer";
        document.getElementById("label-quantite").textContent = "Quantité en stock";
        champNom.value = nomComplet(l);
        champNom.readOnly = true;
        champQuantite.value = l.quantite;
        champDate.value = l.date_expiration || "";

        // Partie suppression : informations en lecture seule
        document.getElementById("nom-suppression").value = nomComplet(l);
        document.getElementById("quantite-suppression").value = l.quantite;
        document.getElementById("date-suppression").value = l.date_expiration || "";
        ["nom-suppression", "quantite-suppression", "date-suppression"].forEach((id) => {
            document.getElementById(id).readOnly = true;
        });
        sectionSuppression.style.display = "";
        separateur.style.display = "";
    } else {
        ligneEnCours = null;
        titre.textContent = "Ajouter un médicament";
        boutonValider.textContent = "Ajouter";
        document.getElementById("label-quantite").textContent = "Quantité à ajouter";
        champNom.readOnly = false;
        // Rien à supprimer en mode ajout
        sectionSuppression.style.display = "none";
        separateur.style.display = "none";
    }

    overlay.classList.add("is-open");
    overlay.setAttribute("aria-hidden", "false");
    champNom.focus();
}

function fermer() {
    overlay.classList.remove("is-open");
    overlay.setAttribute("aria-hidden", "true");
}

// ---------- Envoi des formulaires ----------

// Ajouter une quantité (nouveau médicament ou existant) / modifier la quantité
formStock.addEventListener("submit", async (e) => {
    e.preventDefault();
    messageForm.hidden = true;

    const donnees = new FormData();
    donnees.append("quantite", champQuantite.value);
    donnees.append("date_expiration", champDate.value);

    let action;
    if (ligneEnCours) {
        action = "modifier";
        donnees.append("id_stock", ligneEnCours.id_stock);
    } else {
        action = "ajouter";
        const id = catalogue[champNom.value.trim().toLowerCase()];
        if (!id) {
            afficherMessage("Choisissez un médicament dans la liste proposée.");
            return;
        }
        donnees.append("id_medicament", id);
    }

    try {
        await appeler(action, donnees, true);
        fermer();
        toutRecharger();
    } catch (err) {
        afficherMessage(err.message);
    }
});

// Supprimer (depuis la partie suppression de l'interface)
formSuppression.addEventListener("submit", (e) => {
    e.preventDefault();
    if (ligneEnCours) supprimer(ligneEnCours);
});

async function supprimer(l) {
    if (!confirm("Retirer " + nomComplet(l) + " du stock ?")) return;
    const donnees = new FormData();
    donnees.append("id_stock", l.id_stock);
    try {
        await appeler("supprimer", donnees, true);
        fermer();
        toutRecharger();
    } catch (err) {
        // Dans l'interface ouverte : message dedans ; sinon alerte
        if (overlay.classList.contains("is-open")) afficherMessage(err.message);
        else alert(err.message);
    }
}

// ---------- Événements ----------
document.querySelectorAll('[data-mode="add"]').forEach((b) => {
    b.addEventListener("click", () => ouvrir("add", null));
});
document.querySelectorAll(".close-stock-modal").forEach((b) => b.addEventListener("click", fermer));
overlay.addEventListener("click", (e) => {
    if (e.target === overlay) fermer();
});
document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && overlay.classList.contains("is-open")) fermer();
});

champRecherche.addEventListener("input", chargerListe);

// Le bouton "Filtres" passe au statut suivant : Tous -> Disponible -> Stock faible -> Rupture
boutonFiltre.addEventListener("click", () => {
    numeroFiltre = (numeroFiltre + 1) % FILTRES.length;
    labelFiltre.textContent = FILTRES[numeroFiltre] || "Filtres";
    chargerListe();
});

// Démarrage
chargerCatalogue();
toutRecharger();
