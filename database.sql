-- ============================================
-- SISTEMA DE HOTELARIA - SCRIPT DO BANCO
-- ============================================

CREATE DATABASE IF NOT EXISTS hotel_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_system;

-- USUÁRIOS DO SISTEMA
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- QUARTOS
CREATE TABLE IF NOT EXISTS quartos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(10) NOT NULL UNIQUE,
    tipo ENUM('simples','casal','luxo') NOT NULL DEFAULT 'simples',
    diaria DECIMAL(10,2) NOT NULL,
    status ENUM('disponivel','ocupado','manutencao') NOT NULL DEFAULT 'disponivel',
    descricao TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- HÓSPEDES
CREATE TABLE IF NOT EXISTS hospedes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    cpf VARCHAR(20),
    telefone VARCHAR(20),
    email VARCHAR(150),
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- RESERVAS
CREATE TABLE IF NOT EXISTS reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hospede_id INT NOT NULL,
    quarto_id INT NOT NULL,
    data_entrada DATE NOT NULL,
    data_saida DATE NOT NULL,
    status ENUM('reservado','confirmado','cancelado') NOT NULL DEFAULT 'reservado',
    observacoes TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hospede_id) REFERENCES hospedes(id),
    FOREIGN KEY (quarto_id) REFERENCES quartos(id)
);

-- HOSPEDAGENS (CHECK-IN / CHECK-OUT)
CREATE TABLE IF NOT EXISTS hospedagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reserva_id INT,
    hospede_id INT NOT NULL,
    quarto_id INT NOT NULL,
    checkin DATETIME NOT NULL,
    checkout DATETIME,
    total_diarias INT,
    valor_total DECIMAL(10,2),
    status ENUM('ativo','finalizado') NOT NULL DEFAULT 'ativo',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reserva_id) REFERENCES reservas(id),
    FOREIGN KEY (hospede_id) REFERENCES hospedes(id),
    FOREIGN KEY (quarto_id) REFERENCES quartos(id)
);

-- PAGAMENTOS
CREATE TABLE IF NOT EXISTS pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hospedagem_id INT NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    forma_pagamento ENUM('dinheiro','cartao_credito','cartao_debito','pix','transferencia') NOT NULL,
    status ENUM('pendente','pago','cancelado') NOT NULL DEFAULT 'pendente',
    data_pagamento DATETIME,
    observacoes TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hospedagem_id) REFERENCES hospedagens(id)
);

-- CONFIGURAÇÕES DO SISTEMA
CREATE TABLE IF NOT EXISTS configuracoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chave VARCHAR(100) NOT NULL UNIQUE,
    valor TEXT,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Dados padrão do hotel
INSERT INTO configuracoes (chave,valor) VALUES
('hotel_nome','Belle Vue Hotel'),
('hotel_endereco','Rua das Flores, 100 — Centro'),
('hotel_telefone','(63) 99999-0000'),
('hotel_email','contato@bellevue.com.br'),
('hotel_cnpj','00.000.000/0001-00')
ON DUPLICATE KEY UPDATE valor=VALUES(valor);


-- Usuário admin (senha: admin123)
INSERT INTO usuarios (nome, email, senha) VALUES
('Administrador', 'admin@hotel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Quartos de exemplo
INSERT INTO quartos (numero, tipo, diaria, status, descricao) VALUES
('101', 'simples', 150.00, 'disponivel', 'Quarto simples com cama de solteiro'),
('102', 'simples', 150.00, 'disponivel', 'Quarto simples com cama de solteiro'),
('201', 'casal', 250.00, 'disponivel', 'Quarto casal com cama queen size'),
('202', 'casal', 250.00, 'disponivel', 'Quarto casal com cama queen size'),
('301', 'luxo', 450.00, 'disponivel', 'Suíte luxo com vista panorâmica'),
('302', 'luxo', 450.00, 'manutencao', 'Suíte luxo em manutenção');
