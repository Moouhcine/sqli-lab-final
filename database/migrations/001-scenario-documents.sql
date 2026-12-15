SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS scenario_documents (
    id INT PRIMARY KEY,
    owner_username VARCHAR(80) NOT NULL,
    title VARCHAR(160) NOT NULL,
    body TEXT NOT NULL,
    CONSTRAINT fk_scenario_documents_owner
        FOREIGN KEY (owner_username) REFERENCES users (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO scenario_documents (id, owner_username, title, body) VALUES
    (101, 'alice', 'Compte-rendu de laboratoire', 'ALICE DEMO · résultat fictif · document 101'),
    (202, 'yassine', 'Dossier de facturation', 'YASSINE DEMO · montant fictif · document 202')
AS demo
ON DUPLICATE KEY UPDATE owner_username = demo.owner_username, title = demo.title, body = demo.body;
