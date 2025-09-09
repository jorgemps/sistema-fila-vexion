-- =====================================================
-- Sistema de Fila de Atendimento - Vexion
-- Script de Criação do Banco de Dados
-- =====================================================

-- Criar banco de dados (opcional - pode ser criado via painel Hostinger)
-- CREATE DATABASE IF NOT EXISTS fila_vexion CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE fila_vexion;

-- =====================================================
-- Tabela: api_config
-- Armazena as configurações de API para cada CNPJ
-- =====================================================
CREATE TABLE IF NOT EXISTS api_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cnpj VARCHAR(18) UNIQUE NOT NULL COMMENT 'CNPJ da empresa/conta na ALMODE',
    descricao VARCHAR(100) NOT NULL COMMENT 'Nome amigável da configuração',
    api_url_base VARCHAR(255) NOT NULL COMMENT 'URL base da API ALMODE',
    api_login VARCHAR(100) NOT NULL COMMENT 'Login de acesso à API',
    api_senha VARCHAR(255) NOT NULL COMMENT 'Senha de acesso (criptografada)',
    api_access_token TEXT NULL COMMENT 'Token de acesso obtido da API',
    api_token_expira_em TIMESTAMP NULL COMMENT 'Data de expiração do token',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabela: lojas
-- Armazena as informações das unidades de negócio
-- =====================================================
CREATE TABLE IF NOT EXISTS lojas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_api_config INT NOT NULL COMMENT 'Liga a loja à sua configuração de API',
    nome VARCHAR(100) NOT NULL COMMENT 'Nome da loja',
    cidade VARCHAR(100) NOT NULL COMMENT 'Cidade da loja',
    estado VARCHAR(2) NOT NULL COMMENT 'Sigla do estado',
    ativo BOOLEAN DEFAULT TRUE COMMENT 'Status da loja (Ativa/Inativa)',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_api_config) REFERENCES api_config(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabela: usuarios
-- Gerencia quem pode acessar o sistema
-- =====================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL COMMENT 'Nome completo do usuário',
    email VARCHAR(100) UNIQUE NOT NULL COMMENT 'E-mail usado para login',
    senha VARCHAR(255) NOT NULL COMMENT 'Senha criptografada',
    perfil ENUM('admin', 'gerente') NOT NULL DEFAULT 'gerente' COMMENT 'Nível de acesso',
    id_loja INT NULL COMMENT 'Loja associada (NULL para admin)',
    ativo BOOLEAN DEFAULT TRUE COMMENT 'Status do usuário',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_loja) REFERENCES lojas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabela: vendedores
-- Cadastra os vendedores e controla a fila de atendimento
-- =====================================================
CREATE TABLE IF NOT EXISTS vendedores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    origem ENUM('api', 'manual') NOT NULL DEFAULT 'manual' COMMENT 'Origem do cadastro',
    id_vendedor_almode VARCHAR(255) NULL COMMENT 'ID do vendedor na API ALMODE',
    id_loja INT NOT NULL COMMENT 'Loja do vendedor',
    nome VARCHAR(100) NOT NULL COMMENT 'Nome do vendedor',
    cpf VARCHAR(14) NULL COMMENT 'CPF do vendedor',
    login_almode VARCHAR(100) NULL COMMENT 'Login na ALMODE (se aplicável)',
    ativo BOOLEAN DEFAULT TRUE COMMENT 'Status na fila (Ativo/Folga/Inativo)',
    ultimo_atendimento TIMESTAMP NULL COMMENT 'Data do último atendimento (para ordenar fila)',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_loja) REFERENCES lojas(id) ON DELETE CASCADE,
    UNIQUE KEY unique_vendedor_loja (id_loja, id_vendedor_almode),
    INDEX idx_fila (id_loja, ativo, ultimo_atendimento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabela: atendimentos
-- Registra cada interação de um vendedor com um cliente
-- =====================================================
CREATE TABLE IF NOT EXISTS atendimentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_vendedor INT NOT NULL COMMENT 'Vendedor que atendeu',
    id_loja INT NOT NULL COMMENT 'Loja onde ocorreu o atendimento',
    nome_cliente VARCHAR(150) NOT NULL COMMENT 'Nome do cliente atendido',
    cpf_cliente VARCHAR(14) NULL COMMENT 'CPF do cliente (para busca na API)',
    status_venda ENUM('comprou', 'nao_comprou') NOT NULL COMMENT 'Status da venda',
    valor_venda DECIMAL(10, 2) NULL COMMENT 'Valor da compra (se comprou)',
    id_pedido_erp VARCHAR(50) NULL COMMENT 'ID do pedido no ERP',
    produtos_vendidos_json TEXT NULL COMMENT 'Lista de produtos (formato JSON)',
    produto_procurado VARCHAR(255) NULL COMMENT 'O que o cliente buscava (se não comprou)',
    motivo_nao_compra TEXT NULL COMMENT 'Motivo da não compra',
    data_atendimento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_vendedor) REFERENCES vendedores(id) ON DELETE CASCADE,
    FOREIGN KEY (id_loja) REFERENCES lojas(id) ON DELETE CASCADE,
    INDEX idx_relatorios (id_loja, data_atendimento),
    INDEX idx_vendedor (id_vendedor, data_atendimento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Dados Iniciais para Teste
-- =====================================================

-- Inserir configuração de API de teste
INSERT INTO api_config (cnpj, descricao, api_url_base, api_login, api_senha) VALUES
('12.345.678/0001-99', 'Teste ALMODE', 'https://franquias.amctextil.com.br/api', 'teste1', 'teste123');

-- Inserir loja de teste
INSERT INTO lojas (id_api_config, nome, cidade, estado) VALUES
(1, 'Loja Teste', 'São Paulo', 'SP');

-- Inserir usuário administrador padrão
-- Senha: admin123 (hash MD5 para simplicidade inicial)
INSERT INTO usuarios (nome, email, senha, perfil, id_loja) VALUES
('Administrador', 'admin@vexion.com.br', MD5('admin123'), 'admin', NULL);

-- Inserir usuário gerente de teste
-- Senha: gerente123
INSERT INTO usuarios (nome, email, senha, perfil, id_loja) VALUES
('Gerente Teste', 'gerente@vexion.com.br', MD5('gerente123'), 'gerente', 1);

-- =====================================================
-- Fim do Script
-- =====================================================

