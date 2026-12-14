-- Migration: tarifas próprias do Multitransfer (e trechos entre hotéis), separadas das
-- rotas de "Somente ida" / "Ida e volta".
-- scope = 'standard' (rotas normais, como hoje) | 'multi' (cadastradas em Transfers → Multitransfer)
-- Data: 2026-12-09

ALTER TABLE transfer_routes ADD COLUMN IF NOT EXISTS scope VARCHAR(20) NOT NULL DEFAULT 'standard';

-- A mesma combinação veículo + origem + destino pode existir nas duas áreas (preços diferentes)
ALTER TABLE transfer_routes DROP INDEX IF EXISTS uk_troute_combo;
ALTER TABLE transfer_routes ADD UNIQUE KEY IF NOT EXISTS uk_troute_combo_scope (vehicle_id, origin_id, destination_id, scope);
