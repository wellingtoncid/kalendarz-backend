-- Tabela users para autenticação
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    role ENUM('admin', 'coordinator', 'volunteer') DEFAULT 'volunteer',
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela password_resets para recuperação de senha
CREATE TABLE IF NOT EXISTS password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adicionar user_id na tabela volunteers (se não existir)
ALTER TABLE volunteers 
    ADD COLUMN IF NOT EXISTS user_id INT NULL AFTER id,
    ADD CONSTRAINT fk_volunteers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- Adicionar password na tabela volunteers (se não existir)
ALTER TABLE volunteers 
    ADD COLUMN IF NOT EXISTS password VARCHAR(255) NULL AFTER phone;

-- Inserir usuário admin padrão (senha: admin123)
INSERT INTO users (email, password, name, role) 
VALUES (
    'admin@kalendarz.com',
    '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewY5G0Z3X9V9H9aG',
    'Administrador',
    'admin'
) ON DUPLICATE KEY UPDATE name='Administrador';