-- Migração Raiz&Nutriente — Fases 0 e 1 (segurança + pagamento)
-- Rode UMA vez no phpMyAdmin, no banco do site, DEPOIS de fazer backup.
-- Não apaga dados: só cria tabelas/colunas que faltam.
-- Sintaxe MariaDB/MySQL com IF NOT EXISTS (InfinityFree usa MariaDB).

-- ---------- usuarios ----------
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS usuario VARCHAR(30) NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS is_admin TINYINT NOT NULL DEFAULT 0;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS banido TINYINT NOT NULL DEFAULT 0;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS motivo_ban VARCHAR(255) NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS banido_em DATETIME NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS foto VARCHAR(255) NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS foto_aprovada TINYINT NOT NULL DEFAULT 0;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS reset_token VARCHAR(64) NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS reset_expira DATETIME NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS totp_secret VARCHAR(64) NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS totp_ativo TINYINT NOT NULL DEFAULT 0;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS totp_backup TEXT NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS sala_token VARCHAR(64) NULL;

-- ---------- agendamentos ----------
ALTER TABLE agendamentos ADD COLUMN IF NOT EXISTS status VARCHAR(20) NOT NULL DEFAULT 'pendente';
ALTER TABLE agendamentos ADD COLUMN IF NOT EXISTS visto TINYINT NOT NULL DEFAULT 0;
ALTER TABLE agendamentos ADD COLUMN IF NOT EXISTS sala_token VARCHAR(64) NULL;

-- ---------- contatos ----------
ALTER TABLE contatos ADD COLUMN IF NOT EXISTS respondido TINYINT NOT NULL DEFAULT 0;

-- ---------- pagamentos ----------
ALTER TABLE pagamentos ADD COLUMN IF NOT EXISTS descricao VARCHAR(255) NULL;
ALTER TABLE pagamentos ADD COLUMN IF NOT EXISTS item_tipo VARCHAR(20) NULL;
ALTER TABLE pagamentos ADD COLUMN IF NOT EXISTS item_id VARCHAR(50) NULL;

-- ---------- tabelas que faltavam no schema.sql ----------
CREATE TABLE IF NOT EXISTS produtos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  descricao VARCHAR(255) NOT NULL,
  preco DECIMAL(10,2) NOT NULL,
  imagem VARCHAR(255) NOT NULL,
  estoque INT NOT NULL DEFAULT 0,
  ativo TINYINT NOT NULL DEFAULT 1,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(200) NOT NULL,
  categoria VARCHAR(80) NOT NULL,
  resumo VARCHAR(300) NOT NULL,
  conteudo TEXT NOT NULL,
  imagem VARCHAR(255) NULL,
  publicado TINYINT NOT NULL DEFAULT 0,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS avaliacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  nota INT NOT NULL,
  comentario TEXT NOT NULL,
  resposta TEXT NULL,
  resposta_em DATETIME NULL,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS login_tentativas (
  email VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  tentativas INT NOT NULL DEFAULT 0,
  ultima_tentativa DATETIME NOT NULL,
  bloqueado_ate DATETIME NULL,
  PRIMARY KEY (email, ip)
);

CREATE TABLE IF NOT EXISTS pagamento_itens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pagamento_id INT NOT NULL,
  produto_id INT NULL,
  produto_nome VARCHAR(150) NOT NULL,
  preco DECIMAL(10,2) NOT NULL,
  quantidade INT NOT NULL DEFAULT 1,
  FOREIGN KEY (pagamento_id) REFERENCES pagamentos(id) ON DELETE CASCADE
);

ALTER TABLE pagamento_itens ADD COLUMN IF NOT EXISTS produto_id INT NULL;
