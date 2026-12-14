<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Services\CartService;
use App\Services\CouponService;
use App\Models\TransferVehicle;
use App\Models\TransferLocation;

class CartController extends Controller
{
    private CartService $cartService;

    public function __construct()
    {
        parent::__construct();
        $this->cartService = new CartService();
    }

    public function addTransfer(Request $request, Response $response): void
    {
        $vehicleId = (int) $request->input('vehicle_id');
        $originId = (int) $request->input('origin_id');
        $destinationId = (int) $request->input('destination_id');
        $date = $request->input('date', '');
        $time = $request->input('time', '');
        $type = (string) $request->input('type', 'arrival'); // arrival or departure (multi_N é convertido abaixo)
        $serviceType = $request->input('service_type', 'private');
        $adults = (int) $request->input('adults', '1');
        $children = (int) $request->input('children', '0');
        $infants = (int) $request->input('infants', '0');
        $groupId = $request->input('group_id');
        $flightNumber = $request->input('flight_number');
        $flightTime = $request->input('flight_time');

        // Validação
        if (!$vehicleId || !$originId || !$destinationId || !$date || !$time) {
            $this->json(['error' => 'Dados incompletos.'], 400);
            return;
        }

        // Recalcular preço no servidor
        $vehicleModel = new TransferVehicle();
        $totalPax = $adults + $children + $infants;

        // Rota: usa a que a busca mostrou (route_id), desde que seja deste veículo e deste trajeto
        // (em qualquer sentido). Sem ela, procura a rota; no Multitransfer prefere as tarifas do Multitransfer.
        $route = null;
        $routeIdIn = (int) $request->input('route_id', 0);
        if ($routeIdIn > 0) {
            $route = $this->db->fetchOne(
                "SELECT id FROM transfer_routes WHERE id = ? AND vehicle_id = ?
                 AND ((origin_id = ? AND destination_id = ?) OR (origin_id = ? AND destination_id = ?))",
                [$routeIdIn, $vehicleId, $originId, $destinationId, $destinationId, $originId]
            );
        }
        if (!$route) {
            $order = '';
            if (TransferVehicle::scopeReady()) {
                $order = $request->input('scope') === 'multi'
                    ? " ORDER BY scope = 'multi' DESC"
                    : " ORDER BY scope = 'standard' DESC";
            }
            foreach ([[$originId, $destinationId], [$destinationId, $originId]] as [$from, $to]) {
                $route = $this->db->fetchOne(
                    "SELECT id FROM transfer_routes WHERE vehicle_id = ? AND origin_id = ? AND destination_id = ?" . $order . " LIMIT 1",
                    [$vehicleId, $from, $to]
                );
                if ($route) break;
            }
        }

        if (!$route) {
            $this->json(['error' => 'Rota não encontrada.'], 400);
            return;
        }

        $price = $vehicleModel->calculatePrice((int) $route['id'], $totalPax, $serviceType);
        if ($price === null) {
            $this->json(['error' => 'Preço não disponível para esta configuração.'], 400);
            return;
        }

        // Verificar capacidade disponível para o veículo no dia
        $vehicle = $vehicleModel->find($vehicleId);
        $maxCapacity = (int) ($vehicle['max_passengers'] ?? 0);
        $bookedPax = (int) $this->db->fetchColumn(
            "SELECT COALESCE(SUM(adults + children + infants), 0) FROM transfer_bookings WHERE vehicle_id = ? AND date = ? AND status != 'cancelled'",
            [$vehicleId, $date]
        );
        $remainingCapacity = max(0, $maxCapacity - $bookedPax);

        if ($totalPax > $remainingCapacity) {
            $vehicleTitle = $vehicle['title'] ?? 'Veículo';
            if ($remainingCapacity <= 0) {
                $this->json(['error' => "O {$vehicleTitle} está lotado para o dia {$date}. Capacidade máxima atingida."], 400);
            } else {
                $this->json(['error' => "O {$vehicleTitle} tem apenas {$remainingCapacity} vaga(s) disponível(is) para o dia {$date}. Você solicitou {$totalPax} passageiro(s)."], 400);
            }
            return;
        }
        $locationModel = new TransferLocation();
        $origin = $locationModel->find($originId);
        $destination = $locationModel->find($destinationId);

        // Saída para o aeroporto: a busca no hotel é sempre calculada pelo horário do voo
        // (padrão 4h antes; ou o tempo configurado no local — vale o maior dos dois locais).
        $flightTimeNorm = (is_string($flightTime) && preg_match('/^(\d{1,2}):(\d{2})/', $flightTime, $fm)) ? sprintf('%02d:%s', (int) $fm[1], $fm[2]) : null;
        $originIsAirport = ($origin['location_type'] ?? '') === 'airport';
        $destIsAirport = ($destination['location_type'] ?? '') === 'airport';
        if ($destIsAirport && !$originIsAirport && $flightTimeNorm !== null) {
            $leads = array_filter([
                $origin['pickup_lead_minutes'] ?? null,
                $destination['pickup_lead_minutes'] ?? null,
            ], static fn($v) => $v !== null && $v !== '');
            $lead = $leads ? max(array_map('intval', $leads)) : (int) $this->setting('transfer_pickup_lead_minutes', '240');
            [$h, $m] = array_map('intval', explode(':', $flightTimeNorm));
            $raw = $h * 60 + $m - $lead;
            $mins = (($raw % 1440) + 1440) % 1440;
            $time = sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
            // Voo de madrugada: a busca cai no dia anterior
            if ($raw < 0 && ($dObj = \DateTime::createFromFormat('Y-m-d', (string) $date))) {
                $date = $dObj->modify('-1 day')->format('Y-m-d');
            }
        }
        $flightTime = $flightTimeNorm;

        // A tabela transfer_bookings só aceita 'arrival' ou 'departure'. Os trechos de
        // "Múltiplos Transfers" chegam como multi_1, multi_2...: sem isso o checkout
        // quebrava ao gravar a reserva. Indo para o aeroporto = saída; o resto = entrada.
        if (!in_array($type, ['arrival', 'departure'], true)) {
            $type = ($destIsAirport && !$originIsAirport) ? 'departure' : 'arrival';
        }

        $transferItem = [
            'vehicle_id' => $vehicleId,
            'vehicle_title' => $vehicle['title'] ?? '',
            'vehicle_image' => $vehicle['image'] ?? '',
            'origin_id' => $originId,
            'origin_title' => $origin['title'] ?? '',
            'destination_id' => $destinationId,
            'destination_title' => $destination['title'] ?? '',
            'date' => $date,
            'time' => $time,
            'type' => $type,
            'service_type' => $serviceType,
            'adults' => $adults,
            'children' => $children,
            'infants' => $infants,
            'price' => $price,
            'group_id' => $groupId ?? uniqid('tg_'),
            'flight_number' => $flightNumber,
            'flight_time' => $flightTime,
        ];

        $this->cartService->addTransfer($transferItem);

        $this->json([
            'success' => true,
            'message' => 'Transfer adicionado ao carrinho!',
            'cart_count' => $this->cartService->getItemCount(),
            'transfer_total' => $this->cartService->getTransferTotal(),
        ]);
    }

    public function removeTransfer(Request $request, Response $response): void
    {
        $itemId = $request->input('item_id', '');
        $groupId = $request->input('group_id');

        if ($groupId) {
            $this->cartService->removeTransferGroup($groupId);
        } else {
            $this->cartService->removeTransfer($itemId);
        }

        $this->json([
            'success' => true,
            'cart_count' => $this->cartService->getItemCount(),
            'grand_total' => $this->cartService->getGrandTotal(),
        ]);
    }

    public function count(Request $request, Response $response): void
    {
        $this->json([
            'count' => $this->cartService->getItemCount(),
            'total' => $this->cartService->getGrandTotal(),
        ]);
    }

    public function wishlistCount(Request $request, Response $response): void
    {
        $user = $this->currentUser();
        if (!$user) {
            $this->json(['count' => 0]);
            return;
        }
        $wishlistModel = new \App\Models\Wishlist();
        $count = $wishlistModel->countByUser((int) $user['id']);
        $this->json(['count' => $count]);
    }

    /**
     * Inscrição na newsletter via AJAX.
     */
    public function newsletterSubscribe(Request $request, Response $response): void
    {
        $email = trim($request->input('email', ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['error' => 'Informe um email válido.'], 400);
            return;
        }

        $model = new \App\Models\NewsletterSubscriber();
        $subscribed = $model->subscribe($email, null, 'blog_sidebar', $request->ip());

        if ($subscribed) {
            // Enviar email de confirmação/boas-vindas
            $emailService = new \App\Services\EmailService();
            $siteUrl = site_base_url();
            $emailService->sendTemplate(
                $email,
                '',
                'Bem-vindo à Newsletter - Punta Cana para Brasileiros',
                'newsletter-welcome',
                ['siteUrl' => $siteUrl]
            );

            $this->json(['success' => true, 'message' => 'Inscrição realizada com sucesso!']);
        } else {
            $this->json(['success' => true, 'message' => 'Este email já está inscrito.']);
        }
    }

    public function uploadFlightVoucher(Request $request, Response $response): void
    {
        if (!$request->hasFile('flight_voucher')) {
            $this->json(['error' => 'Nenhum arquivo enviado.', 'debug' => 'hasFile=false'], 400);
            return;
        }

        $file = $request->file('flight_voucher');
        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($file['type'], $allowedTypes)) {
            $this->json(['error' => 'Formato não permitido. Use PDF, JPG ou PNG.'], 400);
            return;
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            $this->json(['error' => 'Arquivo muito grande. Máximo 5MB.'], 400);
            return;
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'flight-voucher-' . uniqid() . '-' . time() . '.' . $ext;
        $dir = BASE_PATH . '/public/uploads/flight-vouchers';
        $destination = $dir . '/' . $filename;

        // Criar diretório se não existir
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $this->json([
                'success' => true,
                'path' => '/uploads/flight-vouchers/' . $filename,
                'filename' => $file['name'],
            ]);
        } else {
            $this->json(['error' => 'Erro ao salvar arquivo. Verifique permissões do servidor.'], 500);
        }
    }

    /**
     * Aplica/valida um cupom de desconto sobre o total do carrinho.
     * POST /api/coupon/validate  (body: code)
     */
    public function applyCoupon(Request $request, Response $response): void
    {
        $code = trim((string) $request->input('code', ''));
        $subtotal = $this->cartService->getGrandTotal();

        if ($this->cartService->isEmpty()) {
            $this->json(['success' => false, 'message' => 'Seu carrinho está vazio.'], 400);
            return;
        }

        $result = (new CouponService())->validate($code, $subtotal, $this->cartService->getSummary());

        if (!$result['valid']) {
            $this->cartService->clearCoupon();
            $this->json(['success' => false, 'message' => $result['message']]);
            return;
        }

        // Guarda o cupom na sessão para uso no checkout
        $this->cartService->setCoupon($result['coupon']);

        $discount = $result['discount'];
        $newTotal = max(0, round($subtotal - $discount, 2));

        $this->json([
            'success' => true,
            'message' => $result['message'],
            'code' => $result['coupon']['code'],
            'discount' => $discount,
            'discount_formatted' => money($discount),
            'subtotal' => $subtotal,
            'new_total' => $newTotal,
            'new_total_formatted' => money($newTotal),
        ]);
    }

    /**
     * Remove o cupom aplicado.
     * POST /api/coupon/remove
     */
    public function removeCoupon(Request $request, Response $response): void
    {
        $this->cartService->clearCoupon();
        $subtotal = $this->cartService->getGrandTotal();
        $this->json([
            'success' => true,
            'new_total' => $subtotal,
            'new_total_formatted' => money($subtotal),
        ]);
    }
}
