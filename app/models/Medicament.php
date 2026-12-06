<?php
/**
 * Modèle Medicament : accès à la table `medicament` (requêtes préparées PDO).
 * Le PDO doit être créé avec PDO::ERRMODE_EXCEPTION.
 */
class Medicament
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Liste avec filtres optionnels : q (nom/substance/labo), categorie, ordonnance (0|1) */
    public function liste(array $filtres = []): array
    {
        $sql = "SELECT * FROM medicament WHERE 1=1";
        $params = [];

        if (!empty($filtres['q'])) {
    $sql .= " AND (nom LIKE :q1 OR substance_active LIKE :q2 OR laboratoire LIKE :q3)";
    $like = '%' . $filtres['q'] . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
        if (!empty($filtres['categorie'])) {
            $sql .= " AND categorie = :categorie";
            $params[':categorie'] = $filtres['categorie'];
        }
        if (isset($filtres['ordonnance']) && $filtres['ordonnance'] !== '') {
            $sql .= " AND ordonnance = :ordonnance";
            $params[':ordonnance'] = (int) $filtres['ordonnance'];
        }
        $sql .= " ORDER BY nom ASC";

        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Un médicament par id (ou null) */
    public function get(int $id): ?array
    {
        $st = $this->pdo->prepare("SELECT * FROM medicament WHERE id_medicament = :id");
        $st->execute([':id' => $id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Insère et retourne le nouvel id */
    public function ajouter(array $d): int
    {
        $st = $this->pdo->prepare(
            "INSERT INTO medicament
             (nom, substance_active, categorie, dosage, forme, laboratoire, prix, ordonnance, description, image)
             VALUES
             (:nom, :substance_active, :categorie, :dosage, :forme, :laboratoire, :prix, :ordonnance, :description, :image)"
        );
        $st->execute($this->params($d));
        return (int) $this->pdo->lastInsertId();
    }

    /** Met à jour ; retourne true si la ligne existe (même sans changement) */
    public function modifier(int $id, array $d): bool
    {
        $st = $this->pdo->prepare(
            "UPDATE medicament SET
                nom = :nom, substance_active = :substance_active, categorie = :categorie,
                dosage = :dosage, forme = :forme, laboratoire = :laboratoire,
                prix = :prix, ordonnance = :ordonnance, description = :description, image = :image
             WHERE id_medicament = :id"
        );
        $st->execute($this->params($d) + [':id' => $id]);
        return $this->get($id) !== null;
    }

    /** Supprime ; échoue (PDOException 1451) si le médicament est encore dans un stock */
    public function supprimer(int $id): bool
    {
        $st = $this->pdo->prepare("DELETE FROM medicament WHERE id_medicament = :id");
        $st->execute([':id' => $id]);
        return $st->rowCount() > 0;
    }

    private function params(array $d): array
    {
        return [
            ':nom'              => $d['nom'],
            ':substance_active' => $d['substance_active'] ?? null,
            ':categorie'        => $d['categorie'],
            ':dosage'           => $d['dosage'] ?? null,
            ':forme'            => $d['forme'] ?? null,
            ':laboratoire'      => $d['laboratoire'] ?? null,
            ':prix'             => $d['prix'] ?? 0,
            ':ordonnance'       => $d['ordonnance'] ?? 0,
            ':description'      => $d['description'] ?? null,
            ':image'            => $d['image'] ?? null,
        ];
    }
}