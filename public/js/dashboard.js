
/* =====================================================
   MOULDWA - Dashboard
   Compatible avec DashboardController.php
===================================================== */

const COULEURS = ["blue", "green", "orange", "purple"];

const ICONES_CARTES = {
    medicaments: ICONES.medicaments,
    quantites: ICONES.stock,
    alertes: '<path d="M12 3L2 20h20zM12 10v5M12 18h.01"/>',
    rupture: '<path d="M21 8l-9-5-9 5 9 5zM3 8v8l9 5 9-5V8M12 13v8"/>'
};

function afficherBandeau(message, erreur = false) {
    const b = $("banner");
    b.textContent = message;
    b.hidden = false;
    b.classList.toggle("error", erreur);
}

function dessinerCartes(cartes) {
    $("stats").innerHTML = cartes.map((c, i) => `
        <div class="stat ${COULEURS[i % 4]}">
            <div class="ico">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    ${ICONES_CARTES[c.cle] || ""}
                </svg>
            </div>
            <div class="txt">
                <div class="num" data-cible="${Number(c.valeur) || 0}">0</div>
                <div class="lbl">${esc(c.libelle)}</div>
            </div>
        </div>
    `).join("");

    document.querySelectorAll(".num").forEach(el => {
        const cible = Number(el.dataset.cible);
        const debut = performance.now();

        function animation(now) {
            const progression = Math.min((now - debut) / 900, 1);
            el.textContent = Math.round(cible * progression);

            if (progression < 1) {
                requestAnimationFrame(animation);
            }
        }

        requestAnimationFrame(animation);
    });
}

/* Donut : état général des médicaments */
function dessinerAnneau(stats) {
    const total = Number(stats.nb_stocks ?? stats.nb_medicaments) || 0;
    const faible = Number(stats.stock_faible) || 0;
    const rupture = Number(stats.stock_epuise) || 0;

    const disponibles = Math.max(0, total - faible - rupture);

    const pctDisponibles = total ? disponibles / total * 100 : 0;
    const pctFaible = total ? faible / total * 100 : 0;
    const pctRupture = total ? rupture / total * 100 : 0;

    const donut = $("donut");

    donut.style.background = `
        conic-gradient(
            var(--green) 0% ${pctDisponibles}%,
            var(--blue) ${pctDisponibles}% ${pctDisponibles + pctFaible}%,
            var(--orange) ${pctDisponibles + pctFaible}% 100%
        )
    `;

    $("donutValue").textContent = Math.round(pctDisponibles) + "%";

    $("legend").innerHTML = `
        <li>
            <i style="background:var(--green)"></i>
            Disponibles (${disponibles})
        </li>
        <li>
            <i style="background:var(--blue)"></i>
            Stock faible (${faible})
        </li>
        <li>
            <i style="background:var(--orange)"></i>
            En rupture (${rupture})
        </li>
    `;
}

/* Tableau des dernières mises à jour */
function dessinerTableau(lignes) {
    $("tbody").innerHTML = lignes.length
        ? lignes.map(u => `
            <tr>
                <td>${esc(nomProduit(u))}</td>
                <td>${esc(u.pharmacie || "—")}</td>
                <td class="qty ${Number(u.quantite) === 0 ? "zero" : ""}">
                    ${Number(u.quantite) || 0}
                </td>
                <td>${esc(formaterDate(u.date_maj))}</td>
            </tr>
        `).join("")
        : '<tr><td colspan="4">Aucune mise à jour pour le moment.</td></tr>';
}

/* Chargement du Dashboard */
(async function initialiserDashboard() {
    initialiserBarre();

    $("today").textContent =
        "Aujourd'hui : " + new Date().toLocaleDateString("fr-FR");

    // Vérifier la session
    const moi = await appel("auth", "utilisateurConnecte");

    if (!moi.ok) {
        afficherBandeau(
            moi.data.erreur || "Impossible de vérifier votre session.",
            true
        );
        return;
    }

    if (!moi.data.connecte) {
        afficherBandeau(
            "Vous devez être connecté pour accéder au tableau de bord.",
            true
        );
        return;
    }

    construireMenu(moi.data.role, "dashboard");

    $("salut").textContent = "Bonjour, " + moi.data.nom + " !";
    $("topNom").textContent = moi.data.nom;

    // Charger les données du Dashboard en parallèle
    const [rStats, rRepartition, rAlertes, rDernieres] =
        await Promise.all([
            appel("dashboard", "statistiques"),
            appel("dashboard", "repartition"),
            appel("dashboard", "alertes"),
            appel("dashboard", "dernieresMisesAJour")
        ]);

    if (!rStats.ok) {
        $("sous").textContent = "";
        afficherBandeau(
            rStats.data.erreur || "Impossible de charger les statistiques.",
            true
        );
        return;
    }

    const stats = rStats.data.data || {};

    // Informations de bienvenue selon le rôle
    if (moi.data.role === "admin") {
        $("sous").textContent =
            "Voici un aperçu de l'état actuel de toutes les pharmacies.";
    } else {
        $("sous").textContent =
            "Voici un aperçu de l'état actuel de votre stock.";
    }

    // Cartes statistiques
    dessinerCartes([
        {
            cle: "medicaments",
            libelle: "Médicaments référencés dans le stock",
            valeur: stats.nb_medicaments
        },
        {
            cle: "quantites",
            libelle: "Quantité totale en stock",
            valeur: stats.total_quantites
        },
        {
            cle: "alertes",
            libelle: "Stocks faibles",
            valeur: stats.stock_faible
        },
        {
            cle: "rupture",
            libelle: "Médicaments en rupture",
            valeur: stats.stock_epuise
        }
    ]);

    // Répartition de l'état du stock
    dessinerAnneau(stats);

    // Dernières mises à jour
    if (rDernieres.ok) {
        const lignes = rDernieres.data.data || [];
        dessinerTableau(lignes);

        if (lignes.length && lignes[0].date_maj) {
            $("lastUpdate").textContent =
                "Dernière mise à jour : " +
                formaterDate(lignes[0].date_maj);
        }
    } else {
        dessinerTableau([]);
    }

    // Alertes
    if (rAlertes.ok) {
        const alertes = rAlertes.data.data || [];
        const n = alertes.length;

        $("notifCount").textContent = n;
        $("notifCount").hidden = n === 0;
    }

    // La répartition par catégorie est récupérée pour les futurs graphiques.
    if (rRepartition.ok) {
        console.log("Répartition par catégorie :", rRepartition.data.data);
    }
})();

/* Recherche rapide des médicaments en stock */
$("searchForm").addEventListener("submit", async (e) => {
    e.preventDefault();

    const q = $("q").value.trim();

    if (!q) {
        $("result").textContent = "Saisissez le nom d'un médicament.";
        return;
    }

    $("result").textContent = "Recherche en cours…";

    const reponse = await appel("dashboard", "rechercheRapide", { q });

    if (!reponse.ok) {
        $("result").textContent =
            reponse.data.erreur || "La recherche a échoué.";
        return;
    }

    const resultats = reponse.data.data || [];

    if (resultats.length === 0) {
        $("result").textContent = "Aucun médicament correspondant.";
        return;
    }

    $("result").innerHTML = resultats.map(m => {
        const statut = Number(m.quantite) === 0
            ? "En rupture"
            : Number(m.quantite) <= Number(m.seuil_alerte)
                ? "Stock faible"
                : "Disponible";

        return `${esc(nomProduit(m))} — ${esc(m.pharmacie)} : `
            + `${Number(m.quantite)} en stock · ${statut}`;
    }).join("<br>");
});

/* Clic sur la cloche */
$("cloche").addEventListener("click", async () => {
    const r = await appel("dashboard", "alertes");

    if (!r.ok) {
        notifier(r.data.erreur || "Impossible de charger les alertes.", true);
        return;
    }

    const alertes = r.data.data || [];

    $("notifCount").textContent = alertes.length;
    $("notifCount").hidden = alertes.length === 0;

    if (alertes.length === 0) {
        notifier("Aucune alerte de stock.");
        return;
    }

    afficherBandeau(
        `${alertes.length} alerte(s) : vérifiez les niveaux de stock.`,
        false
    );
});
