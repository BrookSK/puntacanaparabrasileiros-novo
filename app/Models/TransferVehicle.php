<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class TransferVehicle extends Model
{
    protected string $table = 'transfer_vehicles';
    protected array $fillable = [
        'title', 'slug', 'description', 'image', 'vehicle_type',
        'max_passengers', 'max_adults', 'max_children', 'max_infants',
        'max_luggage', 'wheelchair_accessible', 'amenities', 'sort_order', 'status',
    ];

    public function getActive(): array
    {
        return $this->where("status = 'active'", [], 'sort_order ASC');
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->findWhere('slug', $slug);
    }

    /** true quando a migration 040 (coluna transfer_routes.scope) já rodou. */
    public static function scopeReady(): bool
    {
        static $ready = null;
        if ($ready === null) {
            try {
                \Core\Database::getInstance()->fetchColumn("SELECT scope FROM transfer_routes LIMIT 1");
                $ready = true;
            } catch (\Throwable $e) {
                $ready = false;
            }
        }
        return $ready;
    }

    /** Rotas normais (Somente ida / Ida e volta) do veículo. As do Multitransfer ficam na tela própria. */
    public function getRoutes(int $vehicleId): array
    {
        return $this->db->fetchAll(
            "SELECT tr.*, tlo.title as origin_title, tld.title as destination_title
             FROM transfer_routes tr
             INNER JOIN transfer_locations tlo ON tr.origin_id = tlo.id
             INNER JOIN transfer_locations tld ON tr.destination_id = tld.id
             WHERE tr.vehicle_id = ?" . (self::scopeReady() ? " AND tr.scope = 'standard'" : '') . "
             ORDER BY tlo.title ASC",
            [$vehicleId]
        );
    }

    public function getTariffs(int $routeId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM transfer_tariffs WHERE route_id = ? ORDER BY min_pax ASC",
            [$routeId]
        );
    }

    /**
     * Busca veículos disponíveis para uma rota específica.
     */
    /**
     * $scope: 'standard' (Somente ida / Ida e volta) ou 'multi' (Multitransfer).
     * Procura primeiro nas tarifas da área pedida; se o trecho não estiver lá, usa as da outra área.
     * Assim um trecho entre hotéis cadastrado no Multitransfer também aparece na busca "Somente ida".
     */
    public function searchAvailable(int $originId, int $destinationId, int $totalPax, string $serviceType, bool $needsWheelchair = false, string $scope = 'standard'): array
    {
        if (!self::scopeReady()) return $this->searchInScope($originId, $destinationId, $totalPax, $serviceType, $needsWheelchair, null);
        $order = $scope === 'multi' ? ['multi', 'standard'] : ['standard', 'multi'];
        foreach ($order as $sc) {
            $r = $this->searchInScope($originId, $destinationId, $totalPax, $serviceType, $needsWheelchair, $sc);
            if ($r) return $r;
        }
        return [];
    }

    private function searchInScope(int $originId, int $destinationId, int $totalPax, string $serviceType, bool $needsWheelchair, ?string $scope): array
    {
        // Acessibilidade:
        // - Se o cliente marcou cadeirante/acessibilidade -> mostra SÓ os acessíveis.
        // - Se NÃO marcou -> esconde os acessíveis (só transfers comuns).
        $wheelchairCondition = $needsWheelchair
            ? ' AND tv.wheelchair_accessible = 1'
            : ' AND tv.wheelchair_accessible = 0';

        $sql = "SELECT tv.*, tr.id as route_id, tr.base_price, tr.duration, tr.distance_km
                FROM transfer_vehicles tv
                INNER JOIN transfer_routes tr ON tv.id = tr.vehicle_id
                WHERE tr.origin_id = ? AND tr.destination_id = ?
                AND tv.status = 'active' AND tr.status = 1
                AND tv.max_passengers >= ?{$wheelchairCondition}"
                . ($scope !== null ? " AND tr.scope = ?" : '') . "
                ORDER BY tv.sort_order ASC";

        // Só entra o veículo que tem tarifa do tipo escolhido (privado/compartilhado)
        // para essa quantidade de passageiros. Tenta a rota no sentido inverso se nada servir.
        $result = [];
        foreach ([[$originId, $destinationId], [$destinationId, $originId]] as [$from, $to]) {
            $params = [$from, $to, $totalPax];
            if ($scope !== null) $params[] = $scope;
            foreach ($this->db->fetchAll($sql, $params) as $vehicle) {
                $price = $this->calculatePrice((int) $vehicle['route_id'], $totalPax, $serviceType);
                if ($price !== null) {
                    $vehicle['calculated_price'] = $price;
                    $result[] = $vehicle;
                }
            }
            if ($result) break;
        }

        return $result;
    }

    /**
     * Calcula o preço de transfer baseado na lógica de faixa.
     */
    public function calculatePrice(int $routeId, int $totalPax, string $serviceType): ?float
    {
        $serviceType = $serviceType === 'shared' ? 'shared' : 'private';

        // Tarifas da rota (todas, para saber se a rota tem tarifa cadastrada)
        $tariffs = $this->db->fetchAll(
            "SELECT * FROM transfer_tariffs WHERE route_id = ? ORDER BY min_pax ASC",
            [$routeId]
        );

        if (!empty($tariffs)) {
            // Só vale a tarifa do MESMO tipo de serviço e com faixa que cubra os passageiros.
            // Antes, sem tarifa do tipo pedido (ou fora da faixa), caía no preço base e o
            // veículo compartilhado aparecia na busca de privado (e vice-versa).
            foreach ($tariffs as $tariff) {
                if ($tariff['service_type'] === $serviceType
                    && $totalPax >= (int) $tariff['min_pax'] && $totalPax <= (int) $tariff['max_pax']) {
                    return (float) $tariff['price'];
                }
            }
            return null;
        }

        // Rota sem nenhuma tarifa: usa o preço base, mas só se o veículo for do tipo pedido
        // (nome/tipo com "compartilhado"/"shared" = compartilhado; o resto = privado).
        $route = $this->db->fetchOne(
            "SELECT tr.base_price, tv.title, tv.vehicle_type FROM transfer_routes tr
             INNER JOIN transfer_vehicles tv ON tv.id = tr.vehicle_id WHERE tr.id = ?",
            [$routeId]
        );
        if (!$route) return null;
        $isShared = (bool) preg_match('/compartilhad|shared/i', ($route['title'] ?? '') . ' ' . ($route['vehicle_type'] ?? ''));
        if ($isShared !== ($serviceType === 'shared')) return null;
        return (float) $route['base_price'] > 0 ? (float) $route['base_price'] : null;
    }

    public function generateSlug(string $title, ?int $excludeId = null): string
    {
        $slug = slugify($title);

        $baseSlug = $slug;
        $counter = 1;
        while ($this->exists('slug', $slug, $excludeId)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        return $slug;
    }
}
