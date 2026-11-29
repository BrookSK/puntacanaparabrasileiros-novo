-- Migration: ordem manual da listagem de passeios e cupons por passeio.
-- Data: 2026-11-27
-- Idempotente.

-- Posição em "Todas as Experiências" (1 = primeiro). NULL = vai para o fim.
ALTER TABLE trips ADD COLUMN IF NOT EXISTS list_order INT UNSIGNED DEFAULT NULL;

-- Passeios em que o cupom vale (JSON com IDs). NULL = vale para todos os passeios.
ALTER TABLE coupons ADD COLUMN IF NOT EXISTS trip_ids TEXT DEFAULT NULL;
-- 1 = o cupom também desconta transfers. Padrão 1 (comportamento atual).
ALTER TABLE coupons ADD COLUMN IF NOT EXISTS applies_to_transfers TINYINT(1) NOT NULL DEFAULT 1;
