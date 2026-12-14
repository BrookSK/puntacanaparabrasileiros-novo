<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\TransferVehicle;
use App\Models\TransferLocation;
use App\Models\TransferBooking;
use App\Models\TransferPassengerCategory;

class TransfersController extends Controller
{
    private TransferVehicle $vehicleModel;
    private TransferLocation $locationModel;

    public function __construct()
    {
        parent::__construct();
        $this->requireManager();
        $this->vehicleModel = new TransferVehicle();
        $this->locationModel = new TransferLocation();
    }

    public function index(Request $request, Response $response): void
    {
        $this->redirect('/admin/transfers/veiculos');
    }

    public function vehicles(Request $request, Response $response): void
    {
        $vehicles = $this->vehicleModel->all('sort_order ASC');
        $this->view('admin/transfers/vehicles', [
            'vehicles' => $vehicles,
            'pageTitle' => 'Veículos de Transfer',
        ], 'admin');
    }

    public function createVehicle(Request $request, Response $response): void
    {
        $locations = $this->locationModel->getActive();
        $this->view('admin/transfers/vehicle-form', [
            'vehicle' => null,
            'locations' => $locations,
            'routes' => [],
            'pageTitle' => 'Novo Veículo',
        ], 'admin');
    }

    public function storeVehicle(Request $request, Response $response): void
    {
        $data = $request->only([
            'title', 'description', 'vehicle_type', 'max_passengers',
            'max_adults', 'max_children', 'max_infants', 'max_luggage',
            'wheelchair_accessible', 'sort_order', 'status',
        ]);

        $data['slug'] = $this->vehicleModel->generateSlug($data['title']);
        $data['wheelchair_accessible'] = (int) ($data['wheelchair_accessible'] ?? 0);

        if ($request->hasFile('image')) {
            $data['image'] = $this->uploadImage($request->file('image'));
        }

        $vehicleId = $this->vehicleModel->create($data);
        $this->saveRoutes($vehicleId, $request);

        $this->flash('success', 'Veículo criado com sucesso!');
        $this->redirect('/admin/transfers/veiculos/' . $vehicleId . '/editar');
    }

    public function editVehicle(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $vehicle = $this->vehicleModel->find($id);
        if (!$vehicle) $this->abort(404);

        $locations = $this->locationModel->getActive();
        $routes = $this->vehicleModel->getRoutes($id);
        foreach ($routes as &$route) {
            $route['tariffs'] = $this->vehicleModel->getTariffs((int) $route['id']);
        }

        $this->view('admin/transfers/vehicle-form', [
            'vehicle' => $vehicle,
            'locations' => $locations,
            'routes' => $routes,
            'pageTitle' => 'Editar: ' . $vehicle['title'],
        ], 'admin');
    }

    public function updateVehicle(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $vehicle = $this->vehicleModel->find($id);
        if (!$vehicle) $this->abort(404);

        $data = $request->only([
            'title', 'description', 'vehicle_type', 'max_passengers',
            'max_adults', 'max_children', 'max_infants', 'max_luggage',
            'wheelchair_accessible', 'sort_order', 'status',
        ]);

        $data['wheelchair_accessible'] = (int) ($data['wheelchair_accessible'] ?? 0);

        if ($data['title'] !== $vehicle['title']) {
            $data['slug'] = $this->vehicleModel->generateSlug($data['title'], $id);
        }

        if ($request->hasFile('image')) {
            $data['image'] = $this->uploadImage($request->file('image'));
        }

        $this->vehicleModel->update($id, $data);
        $this->saveRoutes($id, $request);

        $this->flash('success', 'Veículo atualizado!');
        $this->redirect('/admin/transfers/veiculos/' . $id . '/editar');
    }

    public function deleteVehicle(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        // Excluir rotas e tarifas associadas
        $routes = $this->db->fetchAll("SELECT id FROM transfer_routes WHERE vehicle_id = ?", [$id]);
        foreach ($routes as $route) {
            $this->db->delete('transfer_tariffs', 'route_id = ?', [(int) $route['id']]);
        }
        $this->db->delete('transfer_routes', 'vehicle_id = ?', [$id]);
        $this->vehicleModel->delete($id);
        $this->flash('success', 'Veículo excluído!');
        $this->redirect('/admin/transfers/veiculos');
    }

    public function locations(Request $request, Response $response): void
    {
        $locations = $this->locationModel->all('sort_order ASC, title ASC');
        $this->view('admin/transfers/locations', [
            'locations' => $locations,
            'pageTitle' => 'Locais de Transfer',
        ], 'admin');
    }

    public function storeLocation(Request $request, Response $response): void
    {
        $data = $request->only(['title', 'address', 'latitude', 'longitude', 'location_type', 'sort_order']);
        $data['slug'] = slugify($data['title']);
        $data['status'] = 1;
        $data = $this->withPickupLead($data, $request);
        $this->locationModel->create($data);
        $this->flash('success', 'Local criado!');
        $this->redirect('/admin/transfers/locais');
    }

    public function updateLocation(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $data = $request->only(['title', 'address', 'latitude', 'longitude', 'location_type', 'sort_order', 'status']);
        $data = $this->withPickupLead($data, $request);
        $this->locationModel->update($id, $data);
        $this->flash('success', 'Local atualizado!');
        $this->redirect('/admin/transfers/locais');
    }

    /**
     * "Busca antes do voo" (horas) do local → pickup_lead_minutes.
     * Vazio = usa o padrão geral (Admin → Políticas e Câmbio). Só grava se a
     * coluna já existir (migration 036).
     */
    private function withPickupLead(array $data, Request $request): array
    {
        try {
            $this->db->fetchColumn("SELECT pickup_lead_minutes FROM transfer_locations LIMIT 1");
        } catch (\Throwable $e) {
            return $data;
        }
        $raw = str_replace(',', '.', trim((string) $request->input('pickup_lead_hours', '')));
        $data['pickup_lead_minutes'] = ($raw !== '' && is_numeric($raw) && (float) $raw >= 0 && (float) $raw <= 12)
            ? (int) round((float) $raw * 60)
            : null;
        return $data;
    }

    public function deleteLocation(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $this->locationModel->delete($id);
        $this->flash('success', 'Local excluído!');
        $this->redirect('/admin/transfers/locais');
    }

    public function bookings(Request $request, Response $response): void
    {
        $page = max(1, (int) $request->query('page', '1'));
        $transferModel = new TransferBooking();
        $bookings = $transferModel->paginate($page, 20, '1=1', [], 'created_at DESC');

        $this->view('admin/transfers/bookings', [
            'bookings' => $bookings,
            'pageTitle' => 'Reservas de Transfer',
        ], 'admin');
    }

    // ============================================================
    // Categorias de Passageiros
    // ============================================================

    public function passengerCategories(Request $request, Response $response): void
    {
        $categoryModel = new TransferPassengerCategory();
        $categories = $categoryModel->all('sort_order ASC');

        $this->view('admin/transfers/passenger-categories', [
            'categories' => $categories,
            'pageTitle' => 'Categorias de Passageiros',
        ], 'admin');
    }

    public function storePassengerCategory(Request $request, Response $response): void
    {
        $categoryModel = new TransferPassengerCategory();

        $data = $request->only([
            'name', 'age_min', 'age_max', 'age_label', 'default_quantity', 'status',
        ]);

        $data['slug'] = $categoryModel->generateSlug($data['name']);
        // field_name gerado automaticamente a partir do slug
        $data['field_name'] = str_replace('-', '_', $data['slug']);
        $data['age_min'] = (int) ($data['age_min'] ?? 0);
        $data['age_max'] = (int) ($data['age_max'] ?? 99);
        $data['min_quantity'] = 0;
        $data['max_quantity'] = 50;
        $data['default_quantity'] = (int) ($data['default_quantity'] ?? 0);
        // sort_order automático: próximo após o último
        $lastOrder = $this->db->fetchOne("SELECT MAX(sort_order) as max_order FROM transfer_passenger_categories");
        $data['sort_order'] = ($lastOrder ? (int) $lastOrder['max_order'] : 0) + 1;
        if (empty($data['status'])) $data['status'] = 'active';

        $categoryModel->create($data);
        $this->flash('success', 'Categoria de passageiro criada!');
        $this->redirect('/admin/transfers/passageiros');
    }

    public function updatePassengerCategory(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $categoryModel = new TransferPassengerCategory();
        $category = $categoryModel->find($id);
        if (!$category) $this->abort(404);

        $data = $request->only([
            'name', 'age_min', 'age_max', 'age_label', 'default_quantity', 'status',
        ]);

        if ($data['name'] !== $category['name']) {
            $data['slug'] = $categoryModel->generateSlug($data['name'], $id);
            $data['field_name'] = str_replace('-', '_', $data['slug']);
        }

        $data['age_min'] = (int) ($data['age_min'] ?? 0);
        $data['age_max'] = (int) ($data['age_max'] ?? 99);
        $data['default_quantity'] = (int) ($data['default_quantity'] ?? 0);

        $categoryModel->update($id, $data);
        $this->flash('success', 'Categoria atualizada!');
        $this->redirect('/admin/transfers/passageiros');
    }

    public function deletePassengerCategory(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $categoryModel = new TransferPassengerCategory();
        $categoryModel->delete($id);
        $this->flash('success', 'Categoria excluída!');
        $this->redirect('/admin/transfers/passageiros');
    }

    private function saveRoutes(int $vehicleId, Request $request): void
    {
        $routes = $request->input('routes', []);
        // Limpar rotas e tarifas antigas (só as normais; as do Multitransfer têm tela própria)
        $onlyStd = TransferVehicle::scopeReady() ? " AND scope = 'standard'" : '';
        $existingRoutes = $this->db->fetchAll("SELECT id FROM transfer_routes WHERE vehicle_id = ?" . $onlyStd, [$vehicleId]);
        foreach ($existingRoutes as $er) {
            $this->db->delete('transfer_tariffs', 'route_id = ?', [(int) $er['id']]);
        }
        $this->db->delete('transfer_routes', 'vehicle_id = ?' . $onlyStd, [$vehicleId]);

        foreach ($routes as $route) {
            if (empty($route['origin_id']) || empty($route['destination_id'])) continue;
            $routeId = $this->db->insert('transfer_routes', [
                'vehicle_id' => $vehicleId,
                'origin_id' => (int) $route['origin_id'],
                'destination_id' => (int) $route['destination_id'],
                'base_price' => (float) ($route['base_price'] ?? 0),
                'duration' => !empty($route['duration']) ? (int) $route['duration'] : null,
                'status' => 1,
            ]);

            // Tarifas por faixa
            if (!empty($route['tariffs'])) {
                foreach ($route['tariffs'] as $tariff) {
                    if (empty($tariff['price'])) continue;
                    $this->db->insert('transfer_tariffs', [
                        'route_id' => $routeId,
                        'service_type' => $tariff['service_type'] ?? 'private',
                        'min_pax' => (int) ($tariff['min_pax'] ?? 1),
                        'max_pax' => (int) ($tariff['max_pax'] ?? 10),
                        'price' => (float) $tariff['price'],
                    ]);
                }
            }
        }
    }

    // ================= MULTITRANSFER (tarifas por trecho, separadas) =================

    public function multiIndex(Request $request, Response $response): void
    {
        $ready = TransferVehicle::scopeReady();
        $q = trim((string) $request->query('q', ''));
        $routes = [];
        if ($ready) {
            $params = [];
            $where = "tr.scope = 'multi'";
            if ($q !== '') { $where .= ' AND (tlo.title LIKE ? OR tld.title LIKE ? OR tv.title LIKE ?)'; $params = ["%{$q}%", "%{$q}%", "%{$q}%"]; }
            $routes = $this->db->fetchAll(
                "SELECT tr.*, tv.title AS vehicle_title, tlo.title AS origin_title, tld.title AS destination_title
                 FROM transfer_routes tr
                 INNER JOIN transfer_vehicles tv ON tv.id = tr.vehicle_id
                 INNER JOIN transfer_locations tlo ON tlo.id = tr.origin_id
                 INNER JOIN transfer_locations tld ON tld.id = tr.destination_id
                 WHERE {$where} ORDER BY tlo.title, tld.title, tv.sort_order LIMIT 500",
                $params
            );
            foreach ($routes as &$r) $r['tariffs'] = $this->vehicleModel->getTariffs((int) $r['id']);
            unset($r);
        }
        $this->view('admin/transfers/multitransfer', [
            'ready' => $ready,
            'routes' => $routes,
            'q' => $q,
            'total' => $ready ? (int) $this->db->fetchColumn("SELECT COUNT(*) FROM transfer_routes WHERE scope = 'multi'") : 0,
            'vehicles' => $this->db->fetchAll("SELECT id, title FROM transfer_vehicles WHERE status = 'active' ORDER BY sort_order, title"),
            'locations' => $this->locationModel->getActive(),
            'pageTitle' => 'Multitransfer: tarifas por trecho',
        ], 'admin');
    }

    /** Cadastro manual de um trecho do Multitransfer (substitui as tarifas se o trecho já existir). */
    public function multiStoreRoute(Request $request, Response $response): void
    {
        if (!TransferVehicle::scopeReady()) {
            $this->flash('error', 'Rode a migration 040_transfer_routes_scope_multi.sql antes de cadastrar.');
            $this->redirect('/admin/transfers/multitransfer');
            return;
        }
        $vehicleId = (int) $request->input('vehicle_id');
        $originId = (int) $request->input('origin_id');
        $destId = (int) $request->input('destination_id');
        if (!$vehicleId || !$originId || !$destId || $originId === $destId) {
            $this->flash('error', 'Escolha o veículo, a origem e um destino diferente da origem.');
            $this->redirect('/admin/transfers/multitransfer');
            return;
        }
        $tariffs = [];
        foreach ((array) $request->input('tariffs', []) as $t) {
            $price = (float) str_replace(',', '.', (string) ($t['price'] ?? ''));
            if ($price <= 0) continue;
            $min = max(1, (int) ($t['min_pax'] ?? 1));
            $tariffs[] = [
                'service_type' => ($t['service_type'] ?? '') === 'shared' ? 'shared' : 'private',
                'min_pax' => $min,
                'max_pax' => max($min, (int) ($t['max_pax'] ?? $min)),
                'price' => $price,
            ];
        }
        if (!$tariffs) {
            $this->flash('error', 'Informe pelo menos uma faixa com preço.');
            $this->redirect('/admin/transfers/multitransfer');
            return;
        }
        $this->db->beginTransaction();
        try {
            $routeId = (int) $this->db->fetchColumn(
                "SELECT id FROM transfer_routes WHERE vehicle_id = ? AND origin_id = ? AND destination_id = ? AND scope = 'multi'",
                [$vehicleId, $originId, $destId]
            );
            $duration = (int) $request->input('duration', 0) ?: null;
            $minPrice = min(array_column($tariffs, 'price'));
            if ($routeId) {
                $this->db->update('transfer_routes', ['status' => 1, 'duration' => $duration, 'base_price' => $minPrice], 'id = ?', [$routeId]);
                $this->db->delete('transfer_tariffs', 'route_id = ?', [$routeId]);
            } else {
                $routeId = $this->db->insert('transfer_routes', [
                    'vehicle_id' => $vehicleId, 'origin_id' => $originId, 'destination_id' => $destId,
                    'base_price' => $minPrice, 'duration' => $duration, 'status' => 1, 'scope' => 'multi',
                ]);
            }
            foreach ($tariffs as $t) $this->db->insert('transfer_tariffs', $t + ['route_id' => $routeId]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            $this->flash('error', 'Não foi possível salvar: ' . $e->getMessage());
            $this->redirect('/admin/transfers/multitransfer');
            return;
        }
        $this->flash('success', 'Trecho salvo com ' . count($tariffs) . ' faixa(s) de preço. Vale nos dois sentidos.');
        $this->redirect('/admin/transfers/multitransfer');
    }

    public function multiDeleteRoute(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        if (TransferVehicle::scopeReady()) {
            $ok = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM transfer_routes WHERE id = ? AND scope = 'multi'", [$id]);
            if ($ok) {
                $this->db->delete('transfer_tariffs', 'route_id = ?', [$id]);
                $this->db->delete('transfer_routes', 'id = ?', [$id]);
                $this->flash('success', 'Trecho excluído.');
            }
        }
        $this->redirect('/admin/transfers/multitransfer');
    }

    /** Modelo CSV do Multitransfer (trechos entre hotéis). */
    public function multiTemplate(Request $request, Response $response): void
    {
        $v = $this->db->fetchColumn("SELECT title FROM transfer_vehicles ORDER BY id ASC LIMIT 1") ?: 'Transfer Privativo em Van';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="modelo_multitransfer.csv"');
        echo "\xEF\xBB\xBF";
        echo "Veiculo;Origem;Destino;Tipo de servico;Min pax;Max pax;Preco USD;Duracao min\n";
        echo "{$v};Barceló Bávaro Palace;Palladium Punta Cana;Privado;1;4;30;20\n";
        echo "{$v};Barceló Bávaro Palace;Palladium Punta Cana;Privado;5;8;45;20\n";
        echo "{$v};Aeroporto de Punta Cana;Barceló Bávaro Palace;Privado;1;4;35;30\n";
        exit;
    }

    // ================= IMPORTAR ROTAS E TARIFAS (planilha) =================

    public function importForm(Request $request, Response $response): void
    {
        $this->view('admin/transfers/import', [
            'vehicles' => $this->db->fetchAll("SELECT id, title FROM transfer_vehicles ORDER BY title ASC"),
            'pageTitle' => 'Importar Rotas e Tarifas',
        ], 'admin');
    }

    /** Modelo CSV (abre no Excel). */
    public function importTemplate(Request $request, Response $response): void
    {
        $v = $this->db->fetchColumn("SELECT title FROM transfer_vehicles ORDER BY id ASC LIMIT 1") ?: 'Van Privativa';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="modelo_rotas_tarifas.csv"');
        echo "\xEF\xBB\xBF";
        echo "Veiculo;Origem;Destino;Tipo de servico;Min pax;Max pax;Preco USD;Duracao min\n";
        echo "{$v};Aeroporto de Punta Cana (PUJ);Barceló Bávaro Palace;Privado;1;4;40;30\n";
        echo "{$v};Aeroporto de Punta Cana (PUJ);Barceló Bávaro Palace;Privado;5;8;60;30\n";
        echo "{$v};Aeroporto de Punta Cana (PUJ);Barceló Bávaro Palace;Compartilhado;1;10;15;30\n";
        exit;
    }

    public function import(Request $request, Response $response): void
    {
        // scope=multi quando vem da tela Multitransfer (tarifas separadas das de Somente ida / Ida e volta)
        $scope = ($request->input('scope') === 'multi' && TransferVehicle::scopeReady()) ? 'multi' : 'standard';
        $back = $scope === 'multi' ? '/admin/transfers/multitransfer' : '/admin/transfers/importar';
        $scopeSql = TransferVehicle::scopeReady() ? ' AND scope = ?' : '';
        $file = $_FILES['file'] ?? null;
        if (!$file || (int) $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $this->flash('error', 'Escolha a planilha (.xlsx ou .csv) antes de clicar em Importar.');
            $this->redirect($back);
            return;
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            $this->flash('error', 'Formato não aceito. Salve a planilha como .xlsx ou .csv.');
            $this->redirect($back);
            return;
        }

        try {
            $rows = (new \App\Services\ExcelReaderService())->read($file['tmp_name'], $file['name']);
        } catch (\Throwable $e) {
            $this->flash('error', 'Não foi possível ler a planilha: ' . $e->getMessage());
            $this->redirect($back);
            return;
        }

        // Comparação tolerante: ignora acentos, maiúsculas, pontuação, "(PUJ)" e palavras como "de/do".
        // Ex.: "Barceló Bávaro Beach" = "Barcelo Bavaro Beach"; "Aeroporto de Punta Cana" = "Aeroporto Punta Cana (PUJ)".
        $key = static function ($s): string {
            $s = preg_replace('/\([^)]*\)/u', ' ', (string) $s);
            $s = str_replace('&', ' ', $s);
            $words = array_diff(explode('-', slugify($s)), ['', 'de', 'do', 'da', 'dos', 'das', 'e', 'and', 'the', 'y', 'el', 'la']);
            return implode('-', $words);
        };
        // Veículo: compara só as palavras que identificam o tipo ("Van", "Micro Ônibus", "Ônibus"),
        // então "Van" = "Transfer Privativo em Van" e "Micro-ônibus" = "Transfer em Micro Ônibus Privativo".
        $vehKey = static function ($s) use ($key): string {
            $w = array_diff(explode('-', $key($s)), ['transfer', 'transfers', 'privativo', 'privativa', 'privado', 'privada', 'compartilhado', 'compartilhada', 'em', 'servico', 'veiculo']);
            sort($w);
            return implode('-', $w);
        };
        $vehicles = [];
        $vehiclesByKey = [];
        $vehicleNames = [];
        foreach ($this->db->fetchAll("SELECT id, title FROM transfer_vehicles") as $v) {
            $vehicles[$key($v['title'])] = (int) $v['id'];
            $vehiclesByKey[$vehKey($v['title'])][] = (int) $v['id'];
            $vehicleNames[] = $v['title'];
        }
        $findVehicle = static function (string $name) use ($vehicles, $vehiclesByKey, $key, $vehKey): int {
            if (isset($vehicles[$key($name)])) return $vehicles[$key($name)];
            $k = $vehKey($name);
            if ($k !== '' && isset($vehiclesByKey[$k]) && count($vehiclesByKey[$k]) === 1) return $vehiclesByKey[$k][0];
            return 0;
        };
        $locations = [];
        $usedSlugs = [];
        foreach ($this->db->fetchAll("SELECT id, title, slug FROM transfer_locations") as $l) {
            $locations[$key($l['title'])] ??= (int) $l['id'];
            $locations[$key(str_replace('-', ' ', (string) $l['slug']))] ??= (int) $l['id'];
            $usedSlugs[(string) $l['slug']] = true;
        }

        $createLocations = (bool) $request->input('create_locations', '1');
        $replace = (bool) $request->input('replace_tariffs', '1');
        $defaultVehicle = (int) $request->input('vehicle_id', 0);

        $stats = ['routes' => 0, 'tariffs' => 0, 'locations' => 0];
        $errors = [];
        $touched = [];
        $missingVehicles = [];

        $this->db->beginTransaction();
        try {
            foreach ($rows as $i => $row) {
                $line = $i + 1;
                $row = array_map(static fn($c) => trim((string) $c), array_values((array) $row));
                if (count(array_filter($row, static fn($c) => $c !== '')) === 0) continue;
                // Cabeçalho
                if ($i === 0 && preg_match('/ve[ií]culo|origem/iu', implode(' ', $row))) continue;

                [$vName, $oName, $dName, $type, $min, $max, $price, $dur] = array_pad($row, 8, '');

                $vehicleId = $vName !== '' ? $findVehicle($vName) : $defaultVehicle;
                if (!$vehicleId) {
                    $missingVehicles[$vName] = true;
                    $errors[] = "Linha {$line}: veículo \"{$vName}\" não existe.";
                    continue;
                }

                $ids = [];
                foreach ([$oName, $dName] as $locName) {
                    if ($locName === '') { $ids[] = 0; continue; }
                    $lk = $key($locName);
                    $id = $locations[$lk] ?? 0;
                    if (!$id && $createLocations && $lk !== '') {
                        // Endereço único: se já existir (mesmo de um local inativo), acrescenta -2, -3...
                        $baseSlug = slugify($locName) ?: 'local';
                        $slug = $baseSlug;
                        for ($n = 2; isset($usedSlugs[$slug]); $n++) $slug = $baseSlug . '-' . $n;
                        $usedSlugs[$slug] = true;
                        $id = $this->locationModel->create([
                            'title' => mb_substr($locName, 0, 255),
                            'slug' => $slug,
                            'location_type' => preg_match('/aeroporto|airport|\bpuj\b|\bsdq\b/iu', $locName) ? 'airport' : 'hotel',
                            'status' => 1,
                            'sort_order' => 0,
                        ]);
                        $locations[$lk] = $id;
                        $stats['locations']++;
                    }
                    $ids[] = $id;
                }
                [$originId, $destId] = $ids;
                if (!$originId || !$destId) {
                    $errors[] = "Linha {$line}: local \"" . (!$originId ? $oName : $dName) . "\" não encontrado (confira o nome em Gerenciar Locais ou marque \"criar locais\").";
                    continue;
                }

                $priceVal = (float) str_replace(',', '.', preg_replace('/[^\d,.\-]/', '', $price));
                if ($priceVal <= 0) { $errors[] = "Linha {$line}: preço inválido \"{$price}\"."; continue; }
                $minPax = max(1, (int) $min ?: 1);
                $maxPax = max($minPax, (int) $max ?: $minPax);
                $service = preg_match('/compart|shared/iu', $type) ? 'shared' : 'private';
                $duration = (int) $dur > 0 ? (int) $dur : null;

                $rParams = [$vehicleId, $originId, $destId];
                if ($scopeSql !== '') $rParams[] = $scope;
                $route = $this->db->fetchOne("SELECT id, base_price FROM transfer_routes WHERE vehicle_id = ? AND origin_id = ? AND destination_id = ?" . $scopeSql, $rParams);
                if ($route) {
                    $routeId = (int) $route['id'];
                    $upd = ['status' => 1];
                    if ($duration) $upd['duration'] = $duration;
                    $this->db->update('transfer_routes', $upd, 'id = ?', [$routeId]);
                } else {
                    $routeId = $this->db->insert('transfer_routes', [
                        'vehicle_id' => $vehicleId, 'origin_id' => $originId, 'destination_id' => $destId,
                        'base_price' => $priceVal, 'duration' => $duration, 'status' => 1,
                    ] + ($scopeSql !== '' ? ['scope' => $scope] : []));
                    $stats['routes']++;
                }

                // Na primeira linha de cada rota: apaga as tarifas antigas dela (substitui pelo arquivo)
                if ($replace && !isset($touched[$routeId])) {
                    $this->db->delete('transfer_tariffs', 'route_id = ?', [$routeId]);
                }
                $touched[$routeId] = true;

                $this->db->insert('transfer_tariffs', [
                    'route_id' => $routeId, 'service_type' => $service,
                    'min_pax' => $minPax, 'max_pax' => $maxPax, 'price' => $priceVal,
                ]);
                $stats['tariffs']++;
            }

            // Preço base da rota = menor tarifa
            foreach (array_keys($touched) as $rid) {
                $minPrice = $this->db->fetchColumn("SELECT MIN(price) FROM transfer_tariffs WHERE route_id = ?", [$rid]);
                if ($minPrice !== null && $minPrice !== false) $this->db->update('transfer_routes', ['base_price' => (float) $minPrice], 'id = ?', [$rid]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            $this->flash('error', 'Importação cancelada (nada foi salvo): ' . $e->getMessage());
            $this->redirect($back);
            return;
        }

        $msg = "Importação concluída: {$stats['tariffs']} tarifa(s) em " . count($touched) . " rota(s) ({$stats['routes']} nova(s))"
            . ($stats['locations'] ? ", {$stats['locations']} local(is) criado(s)" : '') . '.';
        if ($missingVehicles) {
            // Resumo em vez de centenas de linhas repetidas
            $errors = array_values(array_filter($errors, static fn($e) => !str_contains($e, 'veículo "')));
            array_unshift($errors, 'Veículo(s) não encontrado(s): "' . implode('", "', array_keys($missingVehicles)) . '". '
                . 'Veículos cadastrados: ' . ($vehicleNames ? '"' . implode('", "', $vehicleNames) . '"' : 'nenhum')
                . '. Cadastre o veículo em Transfers → Novo Veículo ou use um desses nomes na coluna Veículo.');
        }
        if ($errors) {
            $msg .= ' Linhas ignoradas: ' . implode(' ', array_slice($errors, 0, 15)) . (count($errors) > 15 ? ' (+' . (count($errors) - 15) . ' outras)' : '');
            $this->flash('error', $msg);
        } else {
            $this->flash('success', $msg);
        }
        $this->redirect($back);
    }

    private function uploadImage(array $file): ?string
    {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($file['type'], $allowedTypes)) return null;
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'vehicle-' . uniqid() . '.' . $ext;
        $destination = BASE_PATH . '/public/uploads/' . $filename;
        move_uploaded_file($file['tmp_name'], $destination);
        return '/uploads/' . $filename;
    }
}
