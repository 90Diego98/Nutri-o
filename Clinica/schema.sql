-- Schema completo e atualizado do Raiz&Nutriente.
-- Para um banco que já existe, use migracao-fase0-fase1.sql.

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  usuario VARCHAR(30) NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,
  is_admin TINYINT NOT NULL DEFAULT 0,
  banido TINYINT NOT NULL DEFAULT 0,
  motivo_ban VARCHAR(255) NULL,
  banido_em DATETIME NULL,
  foto VARCHAR(255) NULL,
  foto_aprovada TINYINT NOT NULL DEFAULT 0,
  reset_token VARCHAR(64) NULL,
  reset_expira DATETIME NULL,
  totp_secret VARCHAR(64) NULL,
  totp_ativo TINYINT NOT NULL DEFAULT 0,
  totp_backup TEXT NULL,
  sala_token VARCHAR(64) NULL,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE agendamentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NULL,
  nome VARCHAR(150) NOT NULL,
  telefone VARCHAR(30) NOT NULL,
  email VARCHAR(150) NOT NULL,
  tipo VARCHAR(50) NOT NULL,
  formato VARCHAR(20) NOT NULL,
  data_consulta DATE NOT NULL,
  horario TIME NOT NULL,
  observacoes TEXT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pendente',
  visto TINYINT NOT NULL DEFAULT 0,
  sala_token VARCHAR(64) NULL,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

CREATE TABLE contatos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL,
  mensagem TEXT NOT NULL,
  respondido TINYINT NOT NULL DEFAULT 0,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE pagamentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NULL,
  valor DECIMAL(10,2) NOT NULL,
  txid VARCHAR(40) NOT NULL UNIQUE,
  status VARCHAR(20) DEFAULT 'pendente',
  forma VARCHAR(20) DEFAULT 'pix',
  cartao_final VARCHAR(4) NULL,
  descricao VARCHAR(255) NULL,
  item_tipo VARCHAR(20) NULL,
  item_id VARCHAR(50) NULL,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

CREATE TABLE pagamento_itens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pagamento_id INT NOT NULL,
  produto_id INT NULL,
  produto_nome VARCHAR(150) NOT NULL,
  preco DECIMAL(10,2) NOT NULL,
  quantidade INT NOT NULL DEFAULT 1,
  FOREIGN KEY (pagamento_id) REFERENCES pagamentos(id) ON DELETE CASCADE
);

CREATE TABLE produtos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  descricao VARCHAR(255) NOT NULL,
  preco DECIMAL(10,2) NOT NULL,
  imagem VARCHAR(255) NOT NULL,
  estoque INT NOT NULL DEFAULT 0,
  ativo TINYINT NOT NULL DEFAULT 1,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(200) NOT NULL,
  categoria VARCHAR(80) NOT NULL,
  resumo VARCHAR(300) NOT NULL,
  conteudo TEXT NOT NULL,
  imagem VARCHAR(255) NULL,
  publicado TINYINT NOT NULL DEFAULT 0,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE avaliacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  nota INT NOT NULL,
  comentario TEXT NOT NULL,
  resposta TEXT NULL,
  resposta_em DATETIME NULL,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE evolucao (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  peso DECIMAL(5,2) NOT NULL,
  observacao VARCHAR(255) NULL,
  registrado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE login_tentativas (
  email VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  tentativas INT NOT NULL DEFAULT 0,
  ultima_tentativa DATETIME NOT NULL,
  bloqueado_ate DATETIME NULL,
  PRIMARY KEY (email, ip)
);
