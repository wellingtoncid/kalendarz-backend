<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Kalendarz\Core\Database;

echo "Executando migrations de autenticação...\n";

$db = Database::getConnection();

// Criar tabela users
echo "Criando tabela users...\n";
$db->exec("CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    role ENUM('admin', 'coordinator', 'volunteer') DEFAULT 'volunteer',
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "✓ Tabela users criada\n";

// Criar tabela password_resets
echo "Criando tabela password_resets...\n";
$db->exec("CREATE TABLE IF NOT EXISTS password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "✓ Tabela password_resets criada\n";

// Adicionar user_id na tabela volunteers
echo "Adicionando coluna user_id em volunteers...\n";
try {
    $db->exec("ALTER TABLE volunteers ADD COLUMN user_id INT NULL AFTER id");
    $db->exec("ALTER TABLE volunteers ADD CONSTRAINT fk_volunteers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL");
    echo "✓ Coluna user_id adicionada\n";
} catch (Exception $e) {
    echo "ℹ user_id já existe\n";
}

// Adicionar password na tabela volunteers
echo "Adicionando coluna password em volunteers...\n";
try {
    $db->exec("ALTER TABLE volunteers ADD COLUMN password VARCHAR(255) NULL AFTER phone");
    echo "✓ Coluna password adicionada\n";
} catch (Exception $e) {
    echo "ℹ password já existe\n";
}

// Inserir usuário admin padrão
echo "Inserindo usuário admin...\n";
$adminPassword = password_hash('admin123', PASSWORD_BCRYPT);
$stmt = $db->prepare("INSERT INTO users (email, password, name, role) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE name='Administrador'");
$stmt->execute(['admin@kalendarz.com', $adminPassword, 'Administrador', 'admin']);
echo "✓ Usuário admin criado (admin@kalendarz.com / admin123)\n";

echo "\n✅ Migrations concluídas com sucesso!\n";