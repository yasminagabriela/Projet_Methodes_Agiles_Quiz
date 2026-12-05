-- À importer une fois dans phpMyAdmin (après init.sql)
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS details_tentatives (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tentative_id INT NOT NULL,
    numero INT NOT NULL,
    enonce TEXT NOT NULL,
    reponses_choisies TEXT NOT NULL,
    bonnes_reponses TEXT NOT NULL,
    est_correcte BOOL NOT NULL,
    FOREIGN KEY (tentative_id) REFERENCES tentatives(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
