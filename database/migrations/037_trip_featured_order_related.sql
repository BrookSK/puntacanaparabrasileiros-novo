-- Migration: ordem dos "Passeios em Destaque" e passeios relacionados escolhidos à mão.
-- Data: 2026-11-24
-- Idempotente.

-- Posição no destaque (1 = primeiro). NULL = vai para o fim.
ALTER TABLE trips ADD COLUMN IF NOT EXISTS featured_order INT UNSIGNED DEFAULT NULL;

-- IDs dos passeios relacionados, na ordem escolhida (JSON). NULL = automático (mesma categoria).
ALTER TABLE trips ADD COLUMN IF NOT EXISTS related_trip_ids TEXT DEFAULT NULL;
