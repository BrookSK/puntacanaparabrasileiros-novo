-- Migration: campos de SEO e imagem de capa nas páginas criadas pelo admin.
-- Data: 2026-12-03
-- Idempotente.

-- Imagem de capa (topo da página e imagem de compartilhamento no WhatsApp/Facebook)
ALTER TABLE pages ADD COLUMN IF NOT EXISTS cover_image VARCHAR(500) DEFAULT NULL;
-- Resumo/subtítulo exibido abaixo do título
ALTER TABLE pages ADD COLUMN IF NOT EXISTS subtitle VARCHAR(500) DEFAULT NULL;
-- Imagem específica para redes sociais (se vazio usa a capa)
ALTER TABLE pages ADD COLUMN IF NOT EXISTS og_image VARCHAR(500) DEFAULT NULL;
-- Palavra-chave principal (apenas referência para quem escreve)
ALTER TABLE pages ADD COLUMN IF NOT EXISTS focus_keyword VARCHAR(255) DEFAULT NULL;
-- URL canônica personalizada (vazio = a própria página)
ALTER TABLE pages ADD COLUMN IF NOT EXISTS canonical_url VARCHAR(500) DEFAULT NULL;
-- 1 = pedir ao Google para não indexar
ALTER TABLE pages ADD COLUMN IF NOT EXISTS noindex TINYINT(1) NOT NULL DEFAULT 0;
-- Botão de chamada no fim da página (ex.: "Reservar Ilha Saona")
ALTER TABLE pages ADD COLUMN IF NOT EXISTS cta_text VARCHAR(255) DEFAULT NULL;
ALTER TABLE pages ADD COLUMN IF NOT EXISTS cta_url VARCHAR(500) DEFAULT NULL;
