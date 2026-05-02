<?php
require_once __DIR__ . '/../vendor/autoload.php';
use Kalendarz\Core\Database;

echo "Atualizando estrutura da tabela users...\n";

$db = Database::getConnection();

// Verificar se coluna active existe
$cols = $db->query('DESCRIBE users')->fetchAll();
$hasActive = false;
foreach($cols as $col) {
    if ($col['Field'] === 'active') {
        $hasActive = true;
        break;
    }
}

if (!$hasActive) {
    echo "Adicionando coluna active...\n";
    $db->exec("ALTER TABLE users ADD COLUMN active TINYINT(1) DEFAULT 1 AFTER role");
}

// Verificar se role tem valor coordinator
$db->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'coordinator', 'leader', 'volunteer') DEFAULT 'volunteer'");

// Verificar se tabela password_resets existe
$tables = $db->query("SHOW TABLES LIKE 'password_resets'")->fetch();
if (!$tables) {
    echo "Criando tabela password_resets...\n";
    $db->exec("CREATE TABLE password_resets (
        id INT PRIMARY KEY AUTO_INCREMENT,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        used BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_token (token)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Verificar se usuário admin existe
$stmt = $db->prepare("SELECT COUNT(*) as cnt FROM users WHERE email = ?");
$stmt->execute(['admin@kalendarz.com']);
$adminExists = $stmt->fetch()['cnt'] > 0;

if (!$adminExists) {
    echo "Criando usuário admin...\n";
    $password = password_hash('admin123', PASSWORD_BCRYPT);
    $stmt = $db->prepare("INSERT INTO users (email, password, name, role, active) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['admin@kalendarz.com', $password, 'Administrador', 'admin', 1]);
    echo "✓ Admin criado (admin@kalendarz.com / admin123)\n";
}

echo "✅ Atualização concluída!\n";