-- ========================================================
-- BANCO DE DADOS: Achados e Perdidos
-- Stack: MySQL 5.7+ / MariaDB 10+
-- Compatível com PDO MySQL
-- ========================================================

CREATE DATABASE IF NOT EXISTS `if0_43060889_felipe` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `if0_43060889_felipe`;

-- --------------------------------------------------------
-- Tabela: usuarios (Funcionários com acesso administrativo)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nome` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `senha` VARCHAR(255) NOT NULL, -- Senha tratada com hash BCRYPT
  `cargo` VARCHAR(50) NOT NULL DEFAULT 'Funcionário',
  `eh_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `permissoes` TEXT NULL,
  `foto` VARCHAR(255) NULL,
  `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: itens (Itens encontrados e cadastrados)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `itens` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `titulo` VARCHAR(150) NOT NULL,
  `descricao` TEXT NOT NULL,
  `categoria` VARCHAR(50) NOT NULL,
  `local_encontrado` VARCHAR(150) NOT NULL,
  `data_encontrado` DATE NOT NULL,
  `status` ENUM('aguardando_reivindicacao', 'em_processo', 'devolvido', 'doado_descartado') NOT NULL DEFAULT 'aguardando_reivindicacao',
  `foto` VARCHAR(255) NULL,
  `cadastrado_por` INT NULL,
  `entregue_para` VARCHAR(150) NULL,
  `documento_retirada` VARCHAR(50) NULL,
  `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`cadastrado_por`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: mensagens_contato (Mensagens de perdedores / visitantes)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `mensagens_contato` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `item_id` INT NULL,
  `nome_contato` VARCHAR(150) NOT NULL,
  `email_contato` VARCHAR(150) NOT NULL,
  `telefone_contato` VARCHAR(30) NULL,
  `mensagem` TEXT NOT NULL,
  `status` ENUM('nova', 'em_analise', 'respondida', 'finalizada') NOT NULL DEFAULT 'nova',
  `resposta_funcionario` TEXT NULL,
  `respondido_por` INT NULL,
  `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `respondido_em` DATETIME NULL,
  FOREIGN KEY (`item_id`) REFERENCES `itens`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`respondido_por`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: logs_auditoria (Histórico e auditoria de ações)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `logs_auditoria` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NULL,
  `usuario_nome` VARCHAR(150) NOT NULL,
  `acao` VARCHAR(100) NOT NULL,
  `detalhes` TEXT NOT NULL,
  `ip` VARCHAR(45) NULL,
  `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: objetos_perdidos (Relatos de perda enviados por usuários comuns)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `objetos_perdidos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `protocolo` VARCHAR(20) NOT NULL UNIQUE,
  `nome_solicitante` VARCHAR(150) NOT NULL,
  `email_solicitante` VARCHAR(150) NOT NULL,
  `telefone_solicitante` VARCHAR(30) NULL,
  `titulo_objeto` VARCHAR(150) NOT NULL,
  `categoria` VARCHAR(50) NOT NULL,
  `descricao` TEXT NOT NULL,
  `local_provavel` VARCHAR(150) NOT NULL,
  `data_perda` DATE NOT NULL,
  `status` ENUM('aberto', 'em_atendimento', 'encontrado', 'encerrado') NOT NULL DEFAULT 'aberto',
  `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: chat_mensagens (Chat entre usuário comum e funcionários)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `chat_mensagens` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `protocolo` VARCHAR(20) NOT NULL,
  `remetente_tipo` ENUM('usuario', 'funcionario') NOT NULL,
  `remetente_nome` VARCHAR(150) NOT NULL,
  `usuario_id` INT NULL,
  `mensagem` TEXT NOT NULL,
  `lida` TINYINT(1) NOT NULL DEFAULT 0,
  `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- DADOS INICIAIS
-- Usuário funcionário padrão (senha: admin123) com Bcrypt
-- $2y$10$w09lH3Q45l7vT3Z5xZz32u7dC791vM6Qf2h9sF5YQd9aO3zGkLmKG
-- --------------------------------------------------------
INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `cargo`, `eh_admin`, `permissoes`, `criado_em`) 
VALUES (
  1, 
  'Administrador do Setor', 
  'admin@achados.com', 
  '$2y$10$w09lH3Q45l7vT3Z5xZz32u7dC791vM6Qf2h9sF5YQd9aO3zGkLmKG', 
  'Gerente de Achados e Perdidos', 
  1,
  '["gerenciar_itens","registrar_devolucao","excluir_itens","atender_chat","ver_historico"]',
  NOW()
) ON DUPLICATE KEY UPDATE `eh_admin` = 1;

-- Itens iniciais de exemplo
INSERT INTO `itens` (`id`, `titulo`, `descricao`, `categoria`, `local_encontrado`, `data_encontrado`, `status`, `foto`, `cadastrado_por`)
VALUES 
(
  1, 
  'Mochila Dell Preta', 
  'Mochila acolchoada para notebook com zíperes prateados. Contém um caderno espiral e um estojo azul.', 
  'Acessórios', 
  'Biblioteca - 2º Andar, Mesa 14', 
  CURDATE() - INTERVAL 2 DAY, 
  'aguardando_reivindicacao', 
  NULL, 
  1
),
(
  2, 
  'Molho com 3 Chaves e Chaveiro do Batman', 
  'Três chaves tipo Yale presas a uma fita de gorgurão preta e amarela do Batman.', 
  'Chaves', 
  'Pátio Central / Banco próximo aos quiosques', 
  CURDATE() - INTERVAL 1 DAY, 
  'aguardando_reivindicacao', 
  NULL, 
  1
),
(
  3, 
  'Garrafa Térmica Stanley Verde 500ml', 
  'Garrafa de aço inox cor verde musgo com alguns adesivos de programação na lateral.', 
  'Outros', 
  'Laboratório de Informática 3', 
  CURDATE() - INTERVAL 4 DAY, 
  'em_processo', 
  NULL, 
  1
),
(
  4, 
  'Carteira de Couro Marrom', 
  'Contém documento de identidade e cartões de transporte. Retirada pelo proprietário.', 
  'Documentos', 
  'Refeitório Principal', 
  CURDATE() - INTERVAL 6 DAY, 
  'devolvido', 
  NULL, 
  1
) ON DUPLICATE KEY UPDATE `id` = `id`;

-- Atualização da carteira devolvida
UPDATE `itens` 
SET `entregue_para` = 'Lucas Gabriel Silva', `documento_retirada` = 'RG: 45.892.110-X' 
WHERE `id` = 4;

-- Registros iniciais de auditoria
INSERT INTO `logs_auditoria` (`usuario_id`, `usuario_nome`, `acao`, `detalhes`, `ip`, `criado_em`)
VALUES
(1, 'Administrador do Setor', 'SISTEMA_INICIADO', 'Banco de dados e sistema de Achados e Perdidos inicializado.', '127.0.0.1', NOW()),
(1, 'Administrador do Setor', 'CADASTRO_ITEM', 'Item #1 (Mochila Dell Preta) cadastrado.', '127.0.0.1', NOW() - INTERVAL 2 DAY),
(1, 'Administrador do Setor', 'CADASTRO_ITEM', 'Item #2 (Molho com 3 Chaves) cadastrado.', '127.0.0.1', NOW() - INTERVAL 1 DAY),
(1, 'Administrador do Setor', 'ALTERACAO_STATUS', 'Item #4 (Carteira de Couro Marrom) devolvido com sucesso para Lucas Gabriel Silva.', '127.0.0.1', NOW() - INTERVAL 6 DAY);
