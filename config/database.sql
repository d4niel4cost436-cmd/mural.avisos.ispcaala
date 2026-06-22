-- ============================================================
-- BASE DE DADOS - MURAL DE AVISOS ISPCAALA
-- ============================================================
-- Como usar:
-- 1. Abrir phpMyAdmin (ou consola MySQL)
-- 2. Executar este ficheiro completo
-- 3. Confirmar que a tabela "avisos" foi criada com sucesso
-- ============================================================

CREATE DATABASE IF NOT EXISTS ispcaala_mural
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ispcaala_mural;

-- ------------------------------------------------------------
-- Tabela principal: avisos
-- Guarda todos os comunicados publicados pela administração
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS avisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    mensagem TEXT NOT NULL,
    categoria ENUM('Urgente', 'Academico', 'Evento', 'Geral') NOT NULL DEFAULT 'Geral',
    fixado TINYINT(1) NOT NULL DEFAULT 0,
    visualizacoes INT NOT NULL DEFAULT 0,
    data_postagem DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabela de administradores
-- A senha é guardada com password_hash() (nunca em texto puro)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Inserir o admin por defeito.
-- IMPORTANTE: o password_hash() gera um valor DIFERENTE cada vez
-- que é executado (por causa do "salt" aleatório), por isso não
-- existe um hash fixo universal para colocar aqui.
--
-- PASSO OBRIGATÓRIO antes de testar o login:
-- 1. Abre no navegador: http://localhost/ispcaala-mural/gerar_hash.php
-- 2. Copia o comando UPDATE que aparece na página
-- 3. Cola e executa esse comando aqui no phpMyAdmin (ou MySQL)
--
-- Por agora, inserimos a linha do admin com um hash temporário
-- (login NÃO vai funcionar até correres o gerar_hash.php):
-- ------------------------------------------------------------
INSERT INTO admins (usuario, senha_hash)
VALUES ('admin', 'SUBSTITUIR_PELO_HASH_GERADO_EM_gerar_hash.php')
ON DUPLICATE KEY UPDATE usuario = usuario;

-- ------------------------------------------------------------
-- Alguns avisos de exemplo para testar o sistema
-- (podes apagar estas linhas depois de testar)
-- ------------------------------------------------------------
INSERT INTO avisos (titulo, mensagem, categoria, fixado, visualizacoes, data_postagem) VALUES
('Início do Ano Académico 2026/2027', 'Informamos a toda a comunidade académica que o início das aulas do novo ano académico será no dia 1 de Setembro. Os horários definitivos serão publicados em breve no mural.', 'Academico', 1, 152, NOW() - INTERVAL 2 HOUR),
('Manutenção do Sistema de Notas', 'O sistema de consulta de notas estará indisponível este sábado, das 08h às 14h, devido a manutenção técnica. Pedimos desculpa pelo incómodo.', 'Urgente', 0, 89, NOW() - INTERVAL 1 DAY),
('Semana Cultural ISPCAALA 2026', 'Convidamos todos os estudantes a participarem na Semana Cultural, com atividades de música, dança e gastronomia angolana, de 24 a 28 deste mês no pátio principal.', 'Evento', 0, 234, NOW() - INTERVAL 3 DAY),
('Atualização do Regulamento Interno', 'O novo regulamento interno já está disponível na secretaria académica e no site institucional. Todos os alunos devem tomar conhecimento das alterações.', 'Geral', 0, 67, NOW() - INTERVAL 5 DAY);
