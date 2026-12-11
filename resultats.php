<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';

// 1. Fetch dynamic dropdown options from DB
$villes = $pdo->query("SELECT DISTINCT ville FROM pharmacie WHERE statut = 'active' ORDER BY ville ASC")
              ->fetchAll(PDO::FETCH_COLUMN);

$categories = $pdo->query("SELECT DISTINCT categorie FROM medicament WHERE categorie IS NOT NULL AND categorie <> '' ORDER BY categorie ASC")
                  ->fetchAll(PDO::FETCH_COLUMN);

$dosages = $pdo->query("SELECT DISTINCT dosage FROM medicament WHERE dosage IS NOT NULL AND dosage <> '' ORDER BY dosage ASC")
               ->fetchAll(PDO::FETCH_COLUMN);

$formes = $pdo->query("SELECT DISTINCT forme FROM medicament WHERE forme IS NOT NULL AND forme <> '' ORDER BY forme ASC")
              ->fetchAll(PDO::FETCH_COLUMN);

// 2. Sanitize & validate GET filters
$rawQ      = $_GET['q'] ?? '';
$q         = trim((string)preg_replace('/\s+/', ' ', $rawQ));
$ville     = trim((string)($_GET['ville'] ?? ''));
$categorie = trim((string)($_GET['categorie'] ?? ''));
$dosage    = trim((string)($_GET['dosage'] ?? ''));
$forme     = trim((string)($_GET['forme'] ?? ''));
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 6;

if ($ville !== '' && !in_array($ville, $villes, true)) {
    $ville = '';
}
if ($categorie !== '' && !in_array($categorie, $categories, true)) {
    $categorie = '';
}
if ($dosage !== '' && !in_array($dosage, $dosages, true)) {
    $dosage = '';
}
if ($forme !== '' && !in_array($forme, $formes, true)) {
    $forme = '';
}

$alnumOnly  = preg_replace('/[^\p{L}\p{N}]/u', '', $q);
$qLength    = mb_strlen($alnumOnly, 'UTF-8');
$queryError = null;
$results    = [];
$totalItems = 0;
$totalPages = 1;

if ($q !== '' && $qLength < 2) {
    $queryError = "Veuillez saisir au moins 2 caractères pour rechercher un médicament.";
} else {
    $escapedQ = addcslashes($q, '%_\\');
    $pattern  = ($qLength <= 3) ? ($escapedQ . '%') : ('%' . $escapedQ . '%');

    $whereClauses = ["p.statut = 'active'"];
    $params = [];

    if ($q !== '') {
        $whereClauses[] = "(m.nom LIKE :q1 OR m.substance_active LIKE :q2)";
        $params[':q1'] = $pattern;
        $params[':q2'] = $pattern;
    }

    if ($ville !== '') {
        $whereClauses[] = "p.ville = :ville";
        $params[':ville'] = $ville;
    }

    if ($categorie !== '') {
        $whereClauses[] = "m.categorie = :categorie";
        $params[':categorie'] = $categorie;
    }

    if ($dosage !== '') {
        $whereClauses[] = "m.dosage = :dosage";
        $params[':dosage'] = $dosage;
    }

    if ($forme !== '') {
        $whereClauses[] = "m.forme = :forme";
        $params[':forme'] = $forme;
    }

    $whereSql = implode(' AND ', $whereClauses);

    // Count total matching records for pagination
    $countSql = "
        SELECT COUNT(*)
        FROM stock s
        INNER JOIN pharmacie p ON s.id_pharmacie = p.id_pharmacie
        INNER JOIN medicament m ON s.id_medicament = m.id_medicament
        WHERE $whereSql
    ";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalItems = (int)$stmtCount->fetchColumn();

    $totalPages = max(1, (int)ceil($totalItems / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    // Fetch paginated results + linked pharmacist name
    $sql = "
        SELECT 
            p.id_pharmacie,
            p.nom AS pharmacie_nom,
            p.ville,
            p.adresse,
            p.telephone,
            p.horaires,
            p.garde,
            u.nom AS pharmacien_nom,
            m.id_medicament,
            m.nom AS medicament_nom,
            m.substance_active,
            m.categorie,
            m.dosage,
            m.forme,
            m.laboratoire,
            m.prix,
            m.ordonnance,
            m.description,
            s.quantite,
            s.seuil_alerte
        FROM stock s
        INNER JOIN pharmacie p ON s.id_pharmacie = p.id_pharmacie
        INNER JOIN medicament m ON s.id_medicament = m.id_medicament
        LEFT JOIN utilisateur u ON u.id_pharmacie = p.id_pharmacie AND u.role = 'pharmacien'
        WHERE $whereSql
        ORDER BY (s.quantite > 0) DESC, p.garde DESC, p.nom ASC, m.nom ASC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll();
}

function buildPageUrl(int $targetPage): string {
    $query = $_GET;
    $query['page'] = $targetPage;
    return 'resultats.php?' . http_build_query($query);
}

$startItem = $totalItems > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endItem   = min($totalItems, $page * $perPage);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta charset="utf-8" />
  <title>MOULDWA - Recherche de médicaments</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="public/acceuil.css">
</head>

<body>
  <div class="MOULDWA-accueil">
    <div class="group">
      <!-- Top Navigation Bar -->
      <div class="navigation">
        <a href="index.php" class="marque" style="text-decoration: none;">
          <div class="background">
            <div class="SVG">
              <svg viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 4v16M4 12h16" />
              </svg>
            </div>
          </div>
          <div class="text-wrapper">MOULDWA</div>
        </a>

        <div class="frame-wrapper">
          <div class="frame">
            <a href="index.php" class="nav" style="text-decoration: none;">
              <div class="div">Accueil</div>
            </a>
            <a href="public/devenir-pharmacien.html" id="lien-devenir" class="accueil-wrapper" style="text-decoration: none;">
              <div class="div">Devenir pharmacien</div>
            </a>
            <a href="public/devenir-partenaire.html" class="accueil-wrapper" style="text-decoration: none;">
              <div class="div">Devenir partenaire</div>
            </a>  
          </div>
        </div>

        <div class="authentification">
          <div class="connexion-wrapper">
            <div class="connexion">
              <a href="public/login.html" id="lien-connexion" class="boutton" style="text-decoration: none;">
                <div class="div-wrapper">
                  <div class="text-wrapper-2">Connexion</div>
                </div>
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Search Content Area -->
      <main class="search-page-main">
        <!-- Breadcrumb -->
        <nav class="breadcrumb-nav" aria-label="Fil d'Ariane">
          <a href="index.php">Accueil</a>
          <span>/</span>
          <span class="current">Recherche de médicaments</span>
        </nav>

        <!-- Page Heading -->
        <header class="search-page-header">
          <h1>Votre médicament, dans la bonne pharmacie.</h1>
          <p>Recherchez un médicament et retrouvez uniquement les pharmacies qui le proposent.</p>
        </header>

        <!-- Multi-Filter Card -->
        <form action="resultats.php" method="GET" class="filter-panel">
          <div class="filter-row-top">
            <div class="filter-input-box">
              <svg viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8" />
                <path d="m21 21-4.3-4.3" />
              </svg>
              <input
                type="text"
                name="q"
                value="<?= htmlspecialchars($q) ?>"
                placeholder="Rechercher un médicament (ex: Paracétamol, Doliprane...)"
                autocomplete="off"
              />
            </div>

            <div class="filter-city-box">
              <select name="ville" aria-label="Ville">
                <option value="">Toutes les villes</option>
                <?php foreach ($villes as $v): ?>
                  <option value="<?= htmlspecialchars($v) ?>" <?= $ville === $v ? 'selected' : '' ?>>
                    <?= htmlspecialchars($v) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <button type="submit" class="btn-rechercher">Rechercher</button>
            <a href="resultats.php" class="btn-reinitialiser">Réinitialiser</a>
          </div>

          <div class="filter-row-bottom">
            <div class="filter-select-group">
              <label for="f-categorie">Catégorie</label>
              <select id="f-categorie" name="categorie" onchange="this.form.submit()">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= htmlspecialchars($cat) ?>" <?= $categorie === $cat ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="filter-select-group">
              <label for="f-dosage">Dosage</label>
              <select id="f-dosage" name="dosage" onchange="this.form.submit()">
                <option value="">Tous les dosages</option>
                <?php foreach ($dosages as $dos): ?>
                  <option value="<?= htmlspecialchars($dos) ?>" <?= $dosage === $dos ? 'selected' : '' ?>>
                    <?= htmlspecialchars($dos) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="filter-select-group">
              <label for="f-forme">Forme</label>
              <select id="f-forme" name="forme" onchange="this.form.submit()">
                <option value="">Toutes les formes</option>
                <?php foreach ($formes as $frm): ?>
                  <option value="<?= htmlspecialchars($frm) ?>" <?= $forme === $frm ? 'selected' : '' ?>>
                    <?= htmlspecialchars($frm) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </form>

        <!-- Results Grid -->
        <?php if ($queryError !== null): ?>
          <div class="empty-results-box">
            <h3>Terme de recherche trop court</h3>
            <p><?= htmlspecialchars($queryError) ?></p>
            <a href="resultats.php" class="btn-rechercher" style="text-decoration: none; display: inline-flex; margin-top: 8px;">Voir tous les résultats</a>
          </div>

        <?php elseif (!empty($results)): ?>
          <section class="pharmacy-cards-grid">
            <?php foreach ($results as $idx => $row): ?>
              <?php
                $qty   = (int)$row['quantite'];
                $seuil = (int)$row['seuil_alerte'];
                $isGarde = (int)$row['garde'] === 1;

                if ($qty === 0) {
                    $medStatusText  = 'Rupture';
                    $medStatusClass = 'status-rupture';
                } elseif ($qty <= $seuil) {
                    $medStatusText  = 'Stock faible';
                    $medStatusClass = 'status-faible';
                } else {
                    $medStatusText  = 'Disponible';
                    $medStatusClass = 'status-dispo';
                }

                $pharmacien = !empty($row['pharmacien_nom']) ? 'Dr. ' . $row['pharmacien_nom'] : 'Équipe officinale';
                $descId = 'desc-' . $idx;
              ?>
              <article class="pharmacy-card">
                <!-- Card Header: Pharmacy Icon, Name, City & Status Pill -->
                <div class="pcard-header">
                  <div class="pcard-title-wrap">
                    <div class="pcard-icon-box">
                      <svg viewBox="0 0 24 24" fill="none" stroke="#16805c" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" />
                        <path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                      </svg>
                    </div>
                    <div>
                      <h2 class="pcard-pharm-name"><?= htmlspecialchars($row['pharmacie_nom']) ?></h2>
                      <div class="pcard-pharm-city"><?= htmlspecialchars($row['ville']) ?></div>
                    </div>
                  </div>

                  <?php if ($isGarde): ?>
                    <span class="pill-status pill-garde">• De garde</span>
                  <?php else: ?>
                    <span class="pill-status pill-ouverte">• Ouverte</span>
                  <?php endif; ?>
                </div>

                <!-- Inner Medication Box -->
                <div class="pcard-med-box">
                  <div class="pcard-med-top">
                    <span class="pcard-med-name"><?= htmlspecialchars($row['medicament_nom']) ?></span>
                    <span class="med-avail <?= $medStatusClass ?>">• <?= $medStatusText ?></span>
                  </div>

                  <div class="pcard-med-meta">
                    <div>Catégorie : <?= htmlspecialchars($row['categorie']) ?></div>
                    <div class="pcard-med-specs">
                      <span>Dosage : <?= htmlspecialchars($row['dosage'] ?? '-') ?></span>
                      <span>·</span>
                      <span>Forme : <?= htmlspecialchars($row['forme'] ?? '-') ?></span>
                    </div>
                  </div>

                  <div class="pcard-price-strip">
                    Prix : <?= number_format((float)$row['prix'], 2, ',', ' ') ?> DH
                  </div>

                  <button
                    type="button"
                    class="btn-med-desc"
                    onclick="toggleDescription('<?= $descId ?>', this)"
                  >
                    Voir description médicament
                  </button>

                  <div id="<?= $descId ?>" class="pcard-desc-drawer" hidden>
                    <p><strong>Substance active :</strong> <?= htmlspecialchars($row['substance_active'] ?? 'Non précisée') ?></p>
                    <?php if (!empty($row['laboratoire'])): ?>
                      <p><strong>Laboratoire :</strong> <?= htmlspecialchars($row['laboratoire']) ?></p>
                    <?php endif; ?>
                    <p><?= htmlspecialchars($row['description'] ?? 'Aucune description disponible.') ?></p>
                    <?php if ((int)$row['ordonnance'] === 1): ?>
                      <span class="rx-warning">Ordonnance médicale obligatoire</span>
                    <?php endif; ?>
                  </div>
                </div>

                <!-- Pharmacist & Phone Details -->
                <div class="pcard-contact">
                  <div class="contact-pharmacien">Pharmacien : <?= htmlspecialchars($pharmacien) ?></div>
                  <div class="contact-tel">Téléphone : <?= htmlspecialchars($row['telephone'] ?? 'Non renseigné') ?></div>
                </div>

                <!-- Bottom Full-Width Button -->
                <button
                  type="button"
                  class="btn-voir-fiche"
                  data-pharmacie="<?= htmlspecialchars($row['pharmacie_nom']) ?>"
                  data-ville="<?= htmlspecialchars($row['ville']) ?>"
                  data-adresse="<?= htmlspecialchars($row['adresse'] ?? '') ?>"
                  data-telephone="<?= htmlspecialchars($row['telephone'] ?? '') ?>"
                  data-horaires="<?= htmlspecialchars($row['horaires'] ?? '') ?>"
                  data-garde="<?= $isGarde ? '1' : '0' ?>"
                  data-pharmacien="<?= htmlspecialchars($pharmacien) ?>"
                  data-medicament="<?= htmlspecialchars($row['medicament_nom']) ?>"
                  data-dosage="<?= htmlspecialchars($row['dosage'] ?? '') ?>"
                  data-forme="<?= htmlspecialchars($row['forme'] ?? '') ?>"
                  data-prix="<?= number_format((float)$row['prix'], 2, ',', ' ') ?> DH"
                  data-stock="<?= htmlspecialchars($medStatusText . ' (' . $qty . ' unité(s))') ?>"
                  onclick="openFicheModal(this)"
                >
                  Voir fiche →
                </button>
              </article>
            <?php endforeach; ?>
          </section>

          <!-- Pagination Footer -->
          <div class="pagination-bar">
            <div class="pagination-info">
              Affichage de <?= $startItem ?> à <?= $endItem ?> sur <?= $totalItems ?> résultat(s)
            </div>
            <div class="pagination-controls">
              <?php if ($page > 1): ?>
                <a href="<?= htmlspecialchars(buildPageUrl($page - 1)) ?>" class="page-btn">Précédent</a>
              <?php else: ?>
                <span class="page-btn disabled">Précédent</span>
              <?php endif; ?>

              <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a
                  href="<?= htmlspecialchars(buildPageUrl($p)) ?>"
                  class="page-num <?= $p === $page ? 'active' : '' ?>"
                >
                  <?= $p ?>
                </a>
              <?php endfor; ?>

              <?php if ($page < $totalPages): ?>
                <a href="<?= htmlspecialchars(buildPageUrl($page + 1)) ?>" class="page-btn">Suivant</a>
              <?php else: ?>
                <span class="page-btn disabled">Suivant</span>
              <?php endif; ?>
            </div>
          </div>

        <?php else: ?>
          <div class="empty-results-box">
            <h3>Aucune pharmacie trouvée</h3>
            <p>Aucun médicament ne correspond à vos critères actuels. Essayez de réinitialiser les filtres.</p>
            <a href="resultats.php" class="btn-rechercher" style="text-decoration: none; display: inline-flex; margin-top: 8px;">Réinitialiser la recherche</a>
          </div>
        <?php endif; ?>

        <!-- Bottom Advisory Notice -->
        <aside class="advisory-banner">
          <div class="advisory-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10" />
              <path d="M12 16v-4M12 8h.01" />
            </svg>
          </div>
          <div>
            <strong>Un appel avant de vous déplacer</strong>
            <p>Les disponibilités affichées sont illustratives. Contactez la pharmacie pour confirmer le stock, le prix et les horaires avant de vous déplacer.</p>
          </div>
        </aside>
      </main>

      <!-- Pharmacy Details Modal (for "Voir fiche ->") -->
      <div id="ficheModal" class="fiche-modal-backdrop" hidden onclick="if(event.target===this) closeFicheModal()">
        <div class="fiche-modal-card" role="dialog" aria-modal="true" aria-labelledby="modalPharmTitle">
          <div class="fiche-modal-header">
            <div>
              <h3 id="modalPharmTitle"></h3>
              <span id="modalPharmVille" class="pcard-pharm-city"></span>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeFicheModal()" aria-label="Fermer">✕</button>
          </div>
          <div class="fiche-modal-body">
            <p><strong>Adresse :</strong> <span id="modalAdresse"></span></p>
            <p><strong>Horaires :</strong> <span id="modalHoraires"></span></p>
            <p><strong>Pharmacien titulaire :</strong> <span id="modalPharmacien"></span></p>
            <p><strong>Téléphone :</strong> <span id="modalTel"></span></p>
            <hr class="modal-sep" />
            <p><strong>Médicament consulté :</strong> <span id="modalMed"></span></p>
            <p><strong>Prix :</strong> <span id="modalPrix"></span></p>
            <p><strong>État du stock :</strong> <span id="modalStock"></span></p>
          </div>
          <div class="fiche-modal-footer">
            <a id="modalCallLink" href="#" class="btn-voir-fiche" style="text-decoration: none;">Appeler la pharmacie</a>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="pied-de-page">
        <p class="element-mouldwa-les">© 2026 Mouldwa. Les informations disponibles ne remplacent pas l’avis d’un professionnel de santé.</p>
      </div>
    </div>
  </div>

  <script>
    function toggleDescription(id, btn) {
      const box = document.getElementById(id);
      if (!box) return;
      const isHidden = box.hasAttribute('hidden');
      if (isHidden) {
        box.removeAttribute('hidden');
        btn.textContent = 'Masquer description médicament';
      } else {
        box.setAttribute('hidden', '');
        btn.textContent = 'Voir description médicament';
      }
    }

    function openFicheModal(btn) {
      const data = btn.dataset;
      document.getElementById('modalPharmTitle').textContent = data.pharmacie + (data.garde === '1' ? ' (De garde)' : '');
      document.getElementById('modalPharmVille').textContent = data.ville;
      document.getElementById('modalAdresse').textContent = data.adresse || 'Non précisée';
      document.getElementById('modalHoraires').textContent = data.horaires || 'Non précisés';
      document.getElementById('modalPharmacien').textContent = data.pharmacien;
      document.getElementById('modalTel').textContent = data.telephone || 'Non renseigné';
      document.getElementById('modalMed').textContent = data.medicament + ' (' + data.dosage + ' - ' + data.forme + ')';
      document.getElementById('modalPrix').textContent = data.prix;
      document.getElementById('modalStock').textContent = data.stock;

      const callLink = document.getElementById('modalCallLink');
      if (data.telephone) {
        callLink.href = 'tel:' + data.telephone.replace(/\s+/g, '');
        callLink.textContent = 'Appeler : ' + data.telephone;
        callLink.style.display = 'flex';
      } else {
        callLink.style.display = 'none';
      }

      document.getElementById('ficheModal').removeAttribute('hidden');
    }

    function closeFicheModal() {
      document.getElementById('ficheModal').setAttribute('hidden', '');
    }
  </script>
  <script src="public/js/nav.js"></script>
</body>
</html>