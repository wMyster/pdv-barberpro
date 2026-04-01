-- ============================================================
-- BarberPro — Schema do Banco de Dados
-- Charset: UTF-8 | Engine: InnoDB | MariaDB / MySQL 8+
-- ============================================================

CREATE DATABASE IF NOT EXISTS barber_pro
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE barber_pro;

-- ------------------------------------------------------------
-- 1. CLIENTE
-- CPF é dado sensível (LGPD): armazenado só dígitos, sem pontos/traços.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cliente (
    id_cliente   INT          NOT NULL AUTO_INCREMENT,
    nome         VARCHAR(120) NOT NULL,
    cpf          CHAR(11)     NOT NULL COMMENT 'Somente dígitos — dado sensível (LGPD)',
    telefone     VARCHAR(20)  NOT NULL,
    criado_em    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_cliente),
    UNIQUE KEY uq_cliente_cpf (cpf)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. BARBEIRO
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS barbeiro (
    id_barbeiro  INT          NOT NULL AUTO_INCREMENT,
    nome         VARCHAR(120) NOT NULL,
    especialidade VARCHAR(80) NOT NULL DEFAULT 'Corte e Barba',
    criado_em    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_barbeiro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. SERVICO
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS servico (
    id_servico     INT            NOT NULL AUTO_INCREMENT,
    nome_servico   VARCHAR(100)   NOT NULL,
    valor          DECIMAL(8,2)   NOT NULL,
    tempo_duracao  SMALLINT       NOT NULL COMMENT 'Duração em minutos',
    criado_em      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_servico)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. AGENDAMENTO
-- ON DELETE RESTRICT: protege integridade referencial.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS agendamento (
    id_agendamento   INT     NOT NULL AUTO_INCREMENT,
    id_cliente       INT     NOT NULL,
    id_barbeiro      INT     NOT NULL,
    id_servico       INT     NOT NULL,
    data_agendamento DATE    NOT NULL,
    horario          TIME    NOT NULL,
    status           ENUM('Pendente','Confirmado','Cancelado') NOT NULL DEFAULT 'Pendente',
    criado_em        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_agendamento),
    INDEX idx_data (data_agendamento),
    INDEX idx_status (status),
    CONSTRAINT fk_ag_cliente  FOREIGN KEY (id_cliente)  REFERENCES cliente(id_cliente)  ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_ag_barbeiro FOREIGN KEY (id_barbeiro) REFERENCES barbeiro(id_barbeiro) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_ag_servico  FOREIGN KEY (id_servico)  REFERENCES servico(id_servico)  ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Dados de demonstração
-- ------------------------------------------------------------
INSERT INTO barbeiro (nome, especialidade) VALUES
('Carlos Mendes', 'Corte Degradê e Barba'),
('Rafael Lima',   'Corte Clássico'),
('Diego Santos',  'Barba e Bigode');

INSERT INTO servico (nome_servico, valor, tempo_duracao) VALUES
('Corte Simples',      35.00, 30),
('Corte + Barba',      55.00, 50),
('Barba Completa',     30.00, 30),
('Corte Degradê',      45.00, 40),
('Hidratação Capilar', 40.00, 35);

INSERT INTO cliente (nome, cpf, telefone) VALUES
('João Silva',     '12345678901', '(11) 99999-0001'),
('Pedro Almeida',  '98765432100', '(11) 98888-0002'),
('Lucas Ferreira', '55544433322', '(11) 97777-0003');

INSERT INTO agendamento (id_cliente, id_barbeiro, id_servico, data_agendamento, horario, status) VALUES
(1, 1, 2, CURDATE(), '09:00:00', 'Confirmado'),
(2, 2, 1, CURDATE(), '10:00:00', 'Pendente'),
(3, 3, 3, CURDATE(), '11:00:00', 'Pendente'),
(1, 1, 4, CURDATE(), '14:00:00', 'Pendente'),
(2, 2, 5, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:30:00', 'Pendente');
