<?php
require_once __DIR__ . '/../models/Medicament.php';

/**
 * MedicamentController : liste, get, ajouter, modifier, supprimer.
 * Réponses en JSON  { "succes": bool, "message": "...", "data": ... }
 */
class MedicamentController
{
    private Medicament $model;
    private string $dossierImages;

    public function __construct(PDO $pdo)
    {
        $this->model = new Medicament($pdo);
        $this->dossierImages = __DIR__ . '/../../public/uploads/medicaments/';
    }

    /** GET : ?q=&categorie=&ordonnance=0|1 */
    public function liste(): void
    {
        $data = $this->model->liste([
            'q'          => trim($_GET['q'] ?? ''),
            'categorie'  => trim($_GET['categorie'] ?? ''),
            'ordonnance' => $_GET['ordonnance'] ?? '',
        ]);
        $this->repondre(true, 'Liste des médicaments', $data);
    }

    /** GET : un médicament */
    public function get(int $id): void
    {
        $m = $this->model->get($id);
        $m ? $this->repondre(true, 'Médicament trouvé', $m)
           : $this->repondre(false, 'Médicament introuvable', null, 404);
    }

    /** POST : création (JSON ou multipart avec fichier "image") */
    public function ajouter(): void
    {
        [$d, $erreurs] = $this->valider($this->lireDonnees());
        if ($erreurs) {
            $this->repondre(false, 'Données invalides', $erreurs, 422);
        }

        try {
            $d['image'] = $this->enregistrerImage();   // null si pas d'image
            $id = $this->model->ajouter($d);
            $this->repondre(true, 'Médicament ajouté', $this->model->get($id), 201);
        } catch (PDOException $e) {
            $this->erreurPdo($e);
        } catch (RuntimeException $e) {
            $this->repondre(false, $e->getMessage(), null, 422);
        }
    }

    /** POST (ou PUT en JSON) : modification */
    public function modifier(int $id): void
    {
        $ancien = $this->model->get($id);
        if (!$ancien) {
            $this->repondre(false, 'Médicament introuvable', null, 404);
        }

        [$d, $erreurs] = $this->valider($this->lireDonnees());
        if ($erreurs) {
            $this->repondre(false, 'Données invalides', $erreurs, 422);
        }

        try {
            $nouvelle = $this->enregistrerImage();
            $d['image'] = $nouvelle ?? $ancien['image'];       // garde l'ancienne si pas de nouvelle
            $this->model->modifier($id, $d);
            if ($nouvelle) {
                $this->supprimerFichier($ancien['image']);
            }
            $this->repondre(true, 'Médicament modifié', $this->model->get($id));
        } catch (PDOException $e) {
            $this->erreurPdo($e);
        } catch (RuntimeException $e) {
            $this->repondre(false, $e->getMessage(), null, 422);
        }
    }

    /** DELETE / POST : suppression */
    public function supprimer(int $id): void
    {
        $m = $this->model->get($id);
        if (!$m) {
            $this->repondre(false, 'Médicament introuvable', null, 404);
        }
        try {
            $this->model->supprimer($id);
            $this->supprimerFichier($m['image']);
            $this->repondre(true, 'Médicament supprimé');
        } catch (PDOException $e) {
            $this->erreurPdo($e);
        }
    }

    /* ================= méthodes privées ================= */

    private function lireDonnees(): array
    {
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
            return json_decode(file_get_contents('php://input'), true) ?? [];
        }
        return $_POST;
    }

    /** Nettoie + valide. Retourne [données propres, erreurs] */
    private function valider(array $in): array
    {
        $txt = fn($k) => ($v = trim((string) ($in[$k] ?? ''))) === '' ? null : $v;
        $d = [
            'nom'              => $txt('nom'),
            'substance_active' => $txt('substance_active'),
            'categorie'        => $txt('categorie'),
            'dosage'           => $txt('dosage'),
            'forme'            => $txt('forme'),
            'laboratoire'      => $txt('laboratoire'),
            'description'      => $txt('description'),
            'prix'             => $in['prix'] ?? 0,
            'ordonnance'       => in_array(strtolower((string) ($in['ordonnance'] ?? '0')), ['1', 'oui', 'true'], true) ? 1 : 0,
        ];

        $e = [];
        if (!$d['nom'])       $e['nom'] = 'Le nom est obligatoire';
        if (!$d['categorie']) $e['categorie'] = 'La catégorie est obligatoire';
        if ($d['prix'] === '' || !is_numeric($d['prix']) || $d['prix'] < 0) {
            $e['prix'] = 'Le prix doit être un nombre positif';
        } else {
            $d['prix'] = round((float) $d['prix'], 2);
        }
        if ($d['nom'] && mb_strlen($d['nom']) > 120) $e['nom'] = '120 caractères maximum';
        return [$d, $e];
    }

    /** Enregistre l'image envoyée (champ "image"). Retourne le nom de fichier ou null */
    private function enregistrerImage(): ?string
    {
        if (empty($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $f = $_FILES['image'];
        if ($f['error'] !== UPLOAD_ERR_OK)  throw new RuntimeException("Erreur lors de l'envoi de l'image");
        if ($f['size'] > 2 * 1024 * 1024)   throw new RuntimeException("Image trop lourde (2 Mo maximum)");

        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset($types[$mime])) throw new RuntimeException("Format accepté : JPG, PNG, GIF");

        if (!is_dir($this->dossierImages)) mkdir($this->dossierImages, 0775, true);
        $nom = uniqid('med_', true) . '.' . $types[$mime];
        if (!move_uploaded_file($f['tmp_name'], $this->dossierImages . $nom)) {
            throw new RuntimeException("Impossible d'enregistrer l'image");
        }
        return $nom;
    }

    private function supprimerFichier(?string $nom): void
    {
        if ($nom && is_file($this->dossierImages . basename($nom))) {
            unlink($this->dossierImages . basename($nom));
        }
    }

    private function erreurPdo(PDOException $e): void
    {
        $code = $e->errorInfo[1] ?? 0;
        if ($code === 1062) {
            $this->repondre(false, 'Ce médicament existe déjà (même nom, dosage et forme)', null, 409);
        }
        if ($code === 1451) {
            $this->repondre(false, 'Suppression impossible : ce médicament est présent dans le stock d\'une pharmacie', null, 409);
        }
        error_log($e->getMessage());
        $this->repondre(false, 'Erreur serveur', null, 500);
    }

    private function repondre(bool $succes, string $message, $data = null, int $http = 200): void
    {
        http_response_code($http);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['succes' => $succes, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }
}