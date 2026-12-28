CREATE TABLE categories (
  id INTEGER PRIMARY KEY, parent_id INTEGER REFERENCES categories(id), slug TEXT NOT NULL UNIQUE,
  nom_fr TEXT NOT NULL, nom_he TEXT NOT NULL DEFAULT '', nom_en TEXT NOT NULL DEFAULT '',
  position INTEGER NOT NULL, archivee INTEGER NOT NULL DEFAULT 0, couverture_id INTEGER REFERENCES photos(id) ON DELETE SET NULL
);
CREATE TABLE photos (
  id INTEGER PRIMARY KEY, categorie_id INTEGER REFERENCES categories(id),
  emplacement TEXT NOT NULL CHECK (emplacement IN ('galerie','carrousel','a-propos')),
  fichier TEXT NOT NULL UNIQUE, largeur INTEGER NOT NULL, hauteur INTEGER NOT NULL,
  position INTEGER NOT NULL, creee_le INTEGER NOT NULL,
  CHECK ((emplacement = 'galerie') = (categorie_id IS NOT NULL))
);
CREATE TABLE tarif_groupes (
  id INTEGER PRIMARY KEY, rubrique TEXT NOT NULL, cle TEXT NOT NULL UNIQUE, position INTEGER NOT NULL,
  titre_fr TEXT NOT NULL DEFAULT '', titre_he TEXT NOT NULL DEFAULT '', titre_en TEXT NOT NULL DEFAULT '',
  colonnes TEXT NOT NULL
);
CREATE TABLE tarif_lignes (
  id INTEGER PRIMARY KEY, groupe_id INTEGER NOT NULL REFERENCES tarif_groupes(id), position INTEGER NOT NULL,
  nom_fr TEXT NOT NULL, nom_he TEXT NOT NULL DEFAULT '', nom_en TEXT NOT NULL DEFAULT '', valeurs TEXT NOT NULL
);
CREATE TABLE tarif_notes (
  id INTEGER PRIMARY KEY, groupe_id INTEGER NOT NULL REFERENCES tarif_groupes(id), position INTEGER NOT NULL,
  titre_fr TEXT NOT NULL DEFAULT '', titre_he TEXT NOT NULL DEFAULT '', titre_en TEXT NOT NULL DEFAULT '',
  texte_fr TEXT NOT NULL, texte_he TEXT NOT NULL DEFAULT '', texte_en TEXT NOT NULL DEFAULT ''
);
CREATE TABLE administratrice (
  id INTEGER PRIMARY KEY CHECK (id = 1), email TEXT NOT NULL, mot_de_passe TEXT NOT NULL,
  jeton TEXT, jeton_expire INTEGER
);
CREATE TABLE essais (id INTEGER PRIMARY KEY, sorte TEXT NOT NULL, origine TEXT NOT NULL, quand INTEGER NOT NULL);
CREATE INDEX essais_recherche ON essais (sorte, origine, quand);
CREATE INDEX photos_categorie ON photos (categorie_id, position);
CREATE INDEX lignes_groupe ON tarif_lignes (groupe_id, position);
