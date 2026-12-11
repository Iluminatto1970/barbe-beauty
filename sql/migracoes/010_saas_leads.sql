CREATE TABLE IF NOT EXISTS `saas_leads` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(120) NOT NULL,
    `email` VARCHAR(160) NULL DEFAULT NULL,
    `telefone` VARCHAR(20) NULL DEFAULT NULL,
    `consentimento` TINYINT(1) NOT NULL DEFAULT 0,
    `consentimento_em` DATETIME NOT NULL,
    `origem` VARCHAR(20) NOT NULL DEFAULT 'landing',
    `pagina` VARCHAR(255) NULL DEFAULT NULL,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_email` (`email`),
    KEY `idx_telefone` (`telefone`),
    KEY `idx_criado` (`criado_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
