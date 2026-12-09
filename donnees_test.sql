USE mouldwa_test;

INSERT INTO pharmacie
    (nom, ville, adresse, telephone, horaires, garde)
VALUES
    ('Pharmacie Al Amal', 'Casablanca', '12 rue des Fleurs', '0522000001', '09:00 - 21:00', 0),
    ('Pharmacie Atlas', 'Rabat', '8 avenue Hassan II', '0537000002', '08:30 - 22:00', 1);

INSERT INTO utilisateur
    (nom, email, mot_de_passe, role, id_pharmacie)
VALUES
    ('Admin test', 'admin@mouldwa.test', '$2y$10$9qKfHcp3IpJolQQ8KkFxMuzaZCTf4Aqgcp3GqSgDOV/HLCu0Vakry', 'admin', NULL),
    ('Pharmacien test', 'pharmacien@mouldwa.test', '$2y$10$9qKfHcp3IpJolQQ8KkFxMuzaZCTf4Aqgcp3GqSgDOV/HLCu0Vakry', 'pharmacien', 1);

INSERT INTO medicament
    (nom, substance_active, categorie, dosage, forme, laboratoire, prix, ordonnance)
VALUES
    ('Paracétamol', 'Paracétamol', 'Antidouleur', '1000 mg', 'Comprimé', 'Test Pharma', 25.00, 0),
    ('Amoxicilline', 'Amoxicilline', 'Antibiotique', '500 mg', 'Gélule', 'Test Pharma', 42.50, 1),
    ('Loratadine', 'Loratadine', 'Antiallergique', '10 mg', 'Comprimé', 'Test Pharma', 31.00, 0),
    ('Sirop contre la toux', 'Dextrométhorphane', 'Respiratoire', '15 mg/5 ml', 'Sirop', 'Test Pharma', 38.00, 0);

INSERT INTO stock (id_pharmacie, id_medicament, quantite, seuil_alerte)
VALUES
    (1, 1, 30, 5),
    (1, 2, 3, 5),
    (1, 3, 0, 4),
    (1, 4, 18, 5),
    (2, 1, 2, 5),
    (2, 2, 14, 5),
    (2, 3, 11, 5),
    (2, 4, 0, 5);
