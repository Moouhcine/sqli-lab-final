SET NAMES utf8mb4;

CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    department VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO students (name, email, department) VALUES
    ('Ahmed Benali', 'ahmed@example.test', 'Cybersecurity'),
    ('Sara Mansouri', 'sara@example.test', 'Software Engineering'),
    ('Yacine Bouziane', 'yacine@example.test', 'Cybersecurity');

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (name) VALUES
    ('Informatique'),
    ('Accessoires');

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    category_id INT NOT NULL,
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO products (name, price, category_id) VALUES
    ('Clavier de démonstration', 29.99, 2),
    ('Écran de démonstration', 149.99, 1),
    ('Station USB-C fictive', 59.50, 2);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'student'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users_vulnerable (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    display_name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username, password_hash, display_name) VALUES
    ('alice', '$2y$12$e6yAK4XLIFW5CeQXnx1eyOHqor/Z0WJfBg7mr6ijduAxd69n3Z9Ju', 'Alice Démo'),
    ('yassine', '$2y$12$JGI4c0RjiqWoUKuTvZfp7uyiAMMdUvIoVz4JhkFvWjwqDUJMGKAiK', 'Yassine Démo')
AS demo
ON DUPLICATE KEY UPDATE password_hash = demo.password_hash, display_name = demo.display_name;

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

INSERT INTO users_vulnerable (username, password, display_name) VALUES
    ('yassine', 'yassine-demo-42', 'Yassine Démo'),
    ('alice', 'alice-demo-42', 'Alice Démo')
    
AS demo
ON DUPLICATE KEY UPDATE password = demo.password, display_name = demo.display_name;

-- The MySQL image creates this account from MYSQL_USER and MYSQL_PASSWORD.
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'sqli_app'@'%';
-- Escape the underscore so the grant matches only the exact database name.
GRANT SELECT ON `sqli\_lab`.* TO 'sqli_app'@'%';
