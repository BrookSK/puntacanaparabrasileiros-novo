<?php
declare(strict_types=1);

namespace App\Controllers\Frontend;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Services\CartService;
use App\Services\PaymentService;
use App\Services\PayPalService;
use App\Services\StripeService;
use App\Services\VoucherService;
use App\Services\EmailService;
use App\Services\WhatsAppService;
use App\Services\AffiliateService;
use App\Services\AgencyService;
use App\Services\CouponService;
use App\Models\Booking;
use App\Models\TransferBooking;

class CheckoutController extends Controller
{
    private CartService $cartService;
    private PaymentService $paymentService;
    private Booking $bookingModel;

    public function __construct()
    {
        parent::__construct();
        $this->cartService = new CartService();
        $this->paymentService = new PaymentService();
        $this->bookingModel = new Booking();
    }

    public function index(Request $request, Response $response): void
    {
        if ($this->cartService->isEmpty()) {
            $this->flash('error', 'Seu carrinho está vazio.');
            $this->redirect('/carrinho');
            return;
        }

        $summary = $this->cartService->getSummary();

        // Verificar se os preços mudaram enquanto estavam no carrinho
        $priceChanges = $this->checkPriceChanges($summary);
        if (!empty($priceChanges)) {
            // Notificar admin sobre alteração de preço
            $this->notifyPriceChange($priceChanges, $summary);
            // Atualizar o carrinho com novos preços
            $summary = $this->cartService->getSummary();
        }

        $gateways = $this->paymentService->getAvailableGateways();
        $partialEnabled = $this->paymentService->isPartialPaymentEnabled();

        $paypalService = new PayPalService();
        $stripeService = new StripeService();

        // Calcular valor parcial efetivo considerando % por passeio
        $globalPercent = (float) $this->setting('partial_payment_percent', '50');
        $effectivePayAmount = 0;
        $tripModel = new \App\Models\Trip();
        foreach ($summary['trips'] as $tripItem) {
            $trip = $tripModel->find((int) $tripItem['trip_id']);
            if ($trip && !empty($trip['partial_payment_enabled']) && (float)($trip['partial_payment_percent'] ?? 0) > 0) {
                $itemPercent = (float) $trip['partial_payment_percent'];
            } else {
                $itemPercent = $globalPercent;
            }
            $effectivePayAmount += round((float)$tripItem['total'] * ($itemPercent / 100), 2);
        }
        foreach ($summary['transfers'] as $transferItem) {
            $effectivePayAmount += round((float)($transferItem['total'] ?? $transferItem['price'] ?? 0) * ($globalPercent / 100), 2);
        }
        if ($effectivePayAmount <= 0) {
            $effectivePayAmount = round($summary['grand_total'] * ($globalPercent / 100), 2);
        }
        // Calcular percentual efetivo para exibição
        $effectivePercent = $summary['grand_total'] > 0 ? round(($effectivePayAmount / $summary['grand_total']) * 100) : $globalPercent;

        // Cupom aplicado (revalida sobre o total atual; descarta se inválido)
        $appliedCoupon = $this->cartService->getCoupon();
        $couponDiscount = 0.0;
        if ($appliedCoupon && !empty($appliedCoupon['code'])) {
            $cr = (new CouponService())->validate($appliedCoupon['code'], $summary['grand_total'], $summary);
            if ($cr['valid']) {
                $couponDiscount = (float) $cr['discount'];
            } else {
                $this->cartService->clearCoupon();
                $appliedCoupon = null;
            }
        }

        $this->view('frontend/checkout/index', [
            'cart' => $summary,
            'gateways' => $gateways,
            'partialEnabled' => $partialEnabled,
            'partialPercent' => $effectivePercent,
            'partialAmount' => $effectivePayAmount,
            'appliedCoupon' => $appliedCoupon,
            'couponDiscount' => $couponDiscount,
            'paypalClientId' => $paypalService->getClientId(),
            'stripePublishableKey' => $stripeService->getPublishableKey(),
            'checkoutOnlineEnabled' => $this->setting('checkout_online_enabled', '1') === '1',
            'checkoutWhatsappEnabled' => $this->setting('checkout_whatsapp_enabled', '1') === '1',
            'priceChanges' => $priceChanges ?? [],
            'pageTitle' => 'Checkout',
        ], 'app');
    }

    public function process(Request $request, Response $response): void
    {
        // Validar CSRF (aceita _token do body ou X-CSRF-TOKEN do header)
        $token = $request->input('_token', '') ?: ($request->header('X-CSRF-TOKEN') ?? '');
        if (empty($token) || !$this->session->validateCsrfToken($token)) {
            $this->json(['success' => false, 'error' => 'Sessão expirada. Recarregue a página e tente novamente.'], 419);
            return;
        }

        if ($this->cartService->isEmpty()) {
            $this->json(['error' => 'Carrinho vazio.'], 400);
            return;
        }

        // Revalida disponibilidade (a data pode ter sido fechada depois de ir ao carrinho)
        $availability = new \App\Services\TripAvailabilityService();
        foreach (($this->cartService->getSummary()['trips'] ?? []) as $cartTrip) {
            $err = $availability->validate((int) ($cartTrip['trip_id'] ?? 0), (string) ($cartTrip['date'] ?? ''), $cartTrip['time'] ?? null);
            if ($err !== null) {
                $title = (string) ($cartTrip['trip_title'] ?? 'Passeio');
                $this->json(['success' => false, 'error' => $title . ': ' . $err . ' Remova o item do carrinho e escolha outra data.'], 400);
                return;
            }
        }

        $this->db->beginTransaction();

        try {
            $summary = $this->cartService->getSummary();

            // Dados de billing
            $billing = $request->only([
                'first_name', 'last_name', 'email', 'phone',
                'address', 'city', 'country',
            ]);
            // O formulário manda o endereço em partes (rua, número, complemento, bairro, estado, CEP).
            // Antes essas partes não eram gravadas; agora viram o endereço completo da reserva.
            if (empty($billing['address'])) {
                $street = trim((string) $request->input('address_street', ''));
                $number = trim((string) $request->input('address_number', ''));
                $parts = array_filter([
                    trim($street . ($number !== '' ? ', ' . $number : '')),
                    trim((string) $request->input('address_complement', '')),
                    trim((string) $request->input('address_neighborhood', '')),
                    trim((string) $request->input('state', '')),
                    ($zip = trim((string) $request->input('zip_code', ''))) !== '' ? 'CEP ' . $zip : '',
                ], static fn($p) => $p !== '' && $p !== ',');
                $billing['address'] = $parts ? mb_substr(implode(' - ', $parts), 0, 255) : null;
            }

            // Criar booking
            $bookingNumber = $this->bookingModel->generateBookingNumber();
            $paymentMode = 'partial';
            $gateway = $request->input('gateway', 'paypal');
            $total = $summary['grand_total'];
            $globalPercent = (float) $this->setting('partial_payment_percent', '50');

            // Calcular valor parcial considerando % específico de cada passeio
            $payAmount = 0;
            $tripModel = new \App\Models\Trip();
            foreach ($summary['trips'] as $tripItem) {
                $trip = $tripModel->find((int) $tripItem['trip_id']);
                if ($trip && !empty($trip['partial_payment_enabled']) && (float)($trip['partial_payment_percent'] ?? 0) > 0) {
                    $itemPercent = (float) $trip['partial_payment_percent'];
                } else {
                    $itemPercent = $globalPercent;
                }
                $payAmount += round((float)$tripItem['total'] * ($itemPercent / 100), 2);
            }
            // Transfers usam o percentual global
            foreach ($summary['transfers'] as $transferItem) {
                $payAmount += round((float)($transferItem['total'] ?? $transferItem['price'] ?? 0) * ($globalPercent / 100), 2);
            }
            // Se não calculou nada (carrinho vazio?), fallback pro global
            if ($payAmount <= 0) {
                $payAmount = round($total * ($globalPercent / 100), 2);
            }

            // Verificar afiliado (via cookie)
            $affiliateService = new AffiliateService();
            $affiliateId = $affiliateService->getActiveAffiliateId();

            // Verificar agência parceira (via cookie ?ag=)
            $agency = (new AgencyService())->getActiveAgency();
            $agencyId = $agency['id'] ?? null;
            $agencyRefCode = $agency['ref_code'] ?? null;

            // ── CUPOM DE DESCONTO ──────────────────────────────────────────
            // Revalida o cupom guardado na sessão sobre o total bruto.
            $discountAmount = 0.0;
            $couponId = null;
            $couponCode = null;
            $appliedCoupon = $this->cartService->getCoupon();
            if ($appliedCoupon && !empty($appliedCoupon['code'])) {
                $couponResult = (new CouponService())->validate($appliedCoupon['code'], $total, $summary);
                if ($couponResult['valid']) {
                    $discountAmount = (float) $couponResult['discount'];
                    $couponId = (int) $couponResult['coupon']['id'];
                    $couponCode = $couponResult['coupon']['code'];

                    // Cupom vinculado a afiliado sobrescreve o afiliado do cookie (é explícito)
                    if (!empty($couponResult['coupon']['affiliate_id'])) {
                        $affiliateId = (int) $couponResult['coupon']['affiliate_id'];
                    }
                } else {
                    // Cupom deixou de ser válido: descarta silenciosamente
                    $this->cartService->clearCoupon();
                    $appliedCoupon = null;
                }
            }

            // Total final e ajuste proporcional do valor a pagar agora (parcial)
            $finalTotal = max(0, round($total - $discountAmount, 2));
            if ($discountAmount > 0 && $total > 0) {
                $payAmount = round($payAmount * ($finalTotal / $total), 2);
            }

            // Ler dados UTM do cookie (tráfego pago)
            $utm = [];
            if (!empty($_COOKIE['pcb_utm'])) {
                $decoded = json_decode($_COOKIE['pcb_utm'], true);
                if (is_array($decoded)) $utm = $decoded;
            }

            $bookingId = $this->bookingModel->create([
                'user_id' => $this->currentUser() ? (int) $this->currentUser()['id'] : null,
                'booking_number' => $bookingNumber,
                'status' => 'pending',
                'subtotal' => $total,
                'discount_amount' => $discountAmount,
                'coupon_id' => $couponId,
                'coupon_code' => $couponCode,
                'total' => $finalTotal,
                'paid_amount' => 0,
                'due_amount' => $finalTotal,
                'payment_mode' => $paymentMode,
                'currency' => 'USD',
                'billing_first_name' => $billing['first_name'],
                'billing_last_name' => $billing['last_name'],
                'billing_email' => $billing['email'],
                'billing_phone' => $billing['phone'] ?? null,
                'billing_address' => $billing['address'] ?? null,
                'billing_city' => $billing['city'] ?? null,
                'billing_country' => $billing['country'] ?? null,
                'affiliate_id' => $affiliateId,
                'agency_id' => $agencyId,
                'agency_ref_code' => $agencyRefCode,
                'ip_address' => $request->ip(),
                'notes' => $request->input('notes', '') ?: null,
                'flight_voucher_path' => $request->input('flight_voucher_path', '') ?: null,
                'utm_source' => $utm['utm_source'] ?? null,
                'utm_medium' => $utm['utm_medium'] ?? null,
                'utm_campaign' => $utm['utm_campaign'] ?? null,
                'utm_term' => $utm['utm_term'] ?? null,
                'utm_content' => $utm['utm_content'] ?? null,
                'referrer' => $utm['referrer'] ?? null,
            ]);

            // Criar booking items (trips)
            foreach ($summary['trips'] as $tripItem) {
                $itemId = $this->db->insert('booking_items', [
                    'booking_id' => $bookingId,
                    'trip_id' => (int) $tripItem['trip_id'],
                    'package_id' => (int) $tripItem['package_id'],
                    'trip_date' => $tripItem['date'],
                    'trip_time' => $this->normalizeTime($tripItem['time'] ?? null),
                    'hotel_name' => $tripItem['hotel_name'] ?? null,
                    'pickup_time' => $this->normalizeTime($tripItem['pickup_time'] ?? null),
                    'pax' => json_encode($tripItem['pax']),
                    'extra_services' => !empty($tripItem['extra_services']) ? json_encode($tripItem['extra_services']) : null,
                    'price' => $tripItem['total'],
                    'group_discount' => $tripItem['group_discount'] ?? 0,
                ]);

                // Salvar dados dos viajantes
                $travelers = $request->input('travelers_' . $tripItem['id'], []);
                foreach ($travelers as $traveler) {
                    if (!empty($traveler['name'])) {
                        $this->db->insert('booking_travelers', [
                            'booking_item_id' => $itemId,
                            'full_name' => $traveler['name'],
                            'age_group' => $traveler['age_group'] ?? null,
                            'traveler_category_id' => $traveler['category_id'] ?? null,
                        ]);
                    }
                }
            }

            // Criar transfer bookings
            foreach ($summary['transfers'] as $transfer) {
                // Verificar capacidade antes de criar
                $transferPax = (int) ($transfer['adults'] ?? 1) + (int) ($transfer['children'] ?? 0) + (int) ($transfer['infants'] ?? 0);
                $bookedPax = (int) $this->db->fetchColumn(
                    "SELECT COALESCE(SUM(adults + children + infants), 0) FROM transfer_bookings WHERE vehicle_id = ? AND date = ? AND status != 'cancelled'",
                    [(int) $transfer['vehicle_id'], $transfer['date']]
                );
                $vehicleData = $this->db->fetchOne("SELECT max_passengers, title FROM transfer_vehicles WHERE id = ?", [(int) $transfer['vehicle_id']]);
                $maxCap = (int) ($vehicleData['max_passengers'] ?? 99);
                if ($bookedPax + $transferPax > $maxCap) {
                    $this->db->rollback();
                    $this->json(['success' => false, 'error' => 'O veículo "' . ($vehicleData['title'] ?? '') . '" está lotado para o dia ' . $transfer['date'] . '. Capacidade máxima atingida.'], 400);
                    return;
                }

                $this->db->insert('transfer_bookings', [
                    'booking_id' => $bookingId,
                    'group_id' => $transfer['group_id'] ?? null,
                    'vehicle_id' => (int) $transfer['vehicle_id'],
                    'origin_id' => (int) $transfer['origin_id'],
                    'destination_id' => (int) $transfer['destination_id'],
                    'date' => $transfer['date'],
                    'time' => $this->normalizeTime($transfer['time']),
                    // Carrinhos antigos podem ter trechos "multi_N" (Múltiplos Transfers): a coluna só aceita arrival/departure
                    'type' => in_array($transfer['type'] ?? '', ['arrival', 'departure'], true) ? $transfer['type'] : 'arrival',
                    'service_type' => $transfer['service_type'],
                    'price' => (float) $transfer['price'],
                    'adults' => (int) ($transfer['adults'] ?? 1),
                    'children' => (int) ($transfer['children'] ?? 0),
                    'infants' => (int) ($transfer['infants'] ?? 0),
                    'customer_name' => $billing['first_name'] . ' ' . $billing['last_name'],
                    'customer_email' => $billing['email'],
                    'customer_phone' => $billing['phone'] ?? null,
                    'passengers' => isset($transfer['passengers']) ? json_encode($transfer['passengers']) : null,
                    'flight_number' => $transfer['flight_number'] ?? null,
                    'flight_time' => $transfer['flight_time'] ?? null,
                    'status' => 'pending',
                ]);
            }

            // Criar pagamento pendente
            $paymentId = $this->paymentService->createPendingPayment($bookingId, $gateway, $payAmount, $paymentMode === 'partial' ? 'partial' : 'full');

            // Registrar uso do cupom (dentro da transação)
            if ($couponId) {
                (new \App\Models\Coupon())->incrementUsage($couponId);
            }

            $this->db->commit();

            // Cupom consumido: remove da sessão para não reaplicar em compras futuras
            if ($couponId) {
                $this->cartService->clearCoupon();
            }

            // Retornar dados para o frontend processar o pagamento
            $responseData = [
                'success' => true,
                'booking_id' => $bookingId,
                'booking_number' => $bookingNumber,
                'payment_id' => $paymentId,
                'amount' => $payAmount,
                'gateway' => $gateway,
            ];

            // Se Stripe, criar PaymentIntent
            if ($gateway === 'stripe') {
                try {
                    $stripeService = new StripeService();
                    $intent = $stripeService->createPaymentIntent($payAmount, 'usd', [
                        'booking_id' => $bookingId,
                        'payment_id' => $paymentId,
                    ]);
                    $responseData['stripe_client_secret'] = $intent['client_secret'];
                } catch (\Throwable $stripeError) {
                    $this->json([
                        'success' => false,
                        'error' => 'Erro ao processar cartão. Verifique se o Stripe está configurado. Detalhes: ' . $stripeError->getMessage(),
                    ], 400);
                    return;
                }
            }

            // Se PayPal, criar order
            if ($gateway === 'paypal') {
                try {
                    $paypalService = new PayPalService();
                    $order = $paypalService->createOrder($payAmount, 'USD', 'Reserva ' . $bookingNumber);
                    $responseData['paypal_order_id'] = $order['id'];
                } catch (\Throwable $paypalError) {
                    $this->json([
                        'success' => false,
                        'error' => 'Erro ao processar PayPal. Verifique se o PayPal está configurado. Detalhes: ' . $paypalError->getMessage(),
                    ], 400);
                    return;
                }
            }

            // Se PIX (PagBank), criar cobrança
            if ($gateway === 'pix') {
                try {
                    $pagBankService = new \App\Services\PagBankService();
                    $customer = [
                        'name' => ($billing['first_name'] ?? '') . ' ' . ($billing['last_name'] ?? ''),
                        'email' => $billing['email'] ?? '',
                        'cpf' => preg_replace('/\D/', '', $request->input('cpf', '')),
                    ];
                    $pixCharge = $pagBankService->createPixCharge(
                        $payAmount,
                        'Reserva ' . $bookingNumber,
                        $customer,
                        $bookingNumber
                    );
                    $responseData['pix'] = $pixCharge;

                    // Salvar charge_id no pagamento para consulta posterior
                    $this->db->update('payments', [
                        'transaction_id' => $pixCharge['charge_id'],
                    ], 'id = ?', [$paymentId]);
                } catch (\Throwable $pixError) {
                    // Se falhar ao criar PIX, retornar erro amigável
                    $this->json([
                        'success' => false,
                        'error' => 'Erro ao gerar PIX. Verifique se o PagBank está configurado corretamente. Detalhes: ' . $pixError->getMessage(),
                    ], 400);
                    return;
                }
            }

            // Se Simulação (apenas SuperAdmin), aprovar instantaneamente
            if ($gateway === 'simulate') {
                $currentUser = $this->currentUser();
                if (!$currentUser || ($currentUser['role'] ?? '') !== 'superadmin') {
                    $this->json(['success' => false, 'error' => 'Acesso negado.'], 403);
                    return;
                }

                // Confirmar pagamento imediatamente
                try {
                    $this->paymentService->confirmPayment(
                        $paymentId,
                        'SIM-' . strtoupper(bin2hex(random_bytes(8))),
                        json_encode(['gateway' => 'simulate', 'approved_at' => date('c')])
                    );
                } catch (\Throwable $simErr) {
                    $this->json(['success' => false, 'error' => 'Erro na simulação: ' . $simErr->getMessage()]);
                    return;
                }

                // NÃO executar postPaymentActions aqui: geração de vouchers + envio de
                // e-mail (SMTP) + WhatsApp deixam a requisição lenta e causam "erro de
                // conexão" no navegador (timeout), embora a compra seja concluída.
                // Essas ações são executadas na página de sucesso (success()), que já
                // chama postPaymentActions() e é protegida contra duplicação.

                // Limpar carrinho
                $this->cartService->clearAll();

                $responseData['gateway'] = 'simulate';
                $responseData['redirect'] = '/checkout/sucesso/' . $bookingNumber;
                $this->json($responseData);
                return;
            }

            $this->json($responseData);

        } catch (\Throwable $e) {
            try { $this->db->rollback(); } catch (\Throwable $rb) {}
            $this->json(['success' => false, 'error' => 'Erro ao processar reserva: ' . $e->getMessage()], 500);
        }
    }

    public function success(Request $request, Response $response): void
    {
        $bookingNumber = $request->param('booking_number', '');
        $booking = $this->bookingModel->findByNumber($bookingNumber);

        if (!$booking) {
            $this->redirect('/');
            return;
        }

        // Limpar carrinho
        $this->cartService->clearAll();

        // Gerar vouchers e enviar notificações (se ainda não feito)
        $this->postPaymentActions((int) $booking['id']);

        $items = $this->bookingModel->getItems((int) $booking['id']);
        $transfers = $this->bookingModel->getTransferBookings((int) $booking['id']);

        // Buscar documentos extras dos passeios
        $tripDocuments = [];
        foreach ($items as $item) {
            $trip = $this->db->fetchOne("SELECT documents FROM trips WHERE id = ?", [(int) $item['trip_id']]);
            if ($trip && !empty($trip['documents'])) {
                $docs = json_decode($trip['documents'], true);
                if (is_array($docs)) {
                    foreach ($docs as $doc) {
                        $doc['trip_name'] = $item['trip_title'] ?? '';
                        $tripDocuments[] = $doc;
                    }
                }
            }
        }

        $this->view('frontend/checkout/success', [
            'booking' => $booking,
            'items' => $items,
            'transfers' => $transfers,
            'tripDocuments' => $tripDocuments,
            'pageTitle' => 'Reserva Confirmada!',
        ], 'app');
    }

    public function transferSuccess(Request $request, Response $response): void
    {
        $this->cartService->clearAll();

        $this->view('frontend/checkout/success', [
            'booking' => null,
            'isTransferOnly' => true,
            'pageTitle' => 'Transfer Reservado com Sucesso!',
        ], 'app');
    }

    /**
     * Ações pós-pagamento: vouchers, emails, WhatsApp, comissões.
     * Método público para poder ser chamado pelo WebhookController
     * após confirmação de pagamento via PayPal/Stripe/PagBank.
     */
    public function postPaymentActions(int $bookingId): void
    {
        $booking = $this->bookingModel->find($bookingId);
        if (!$booking || $booking['status'] === 'pending') return;

        // Verificar se vouchers já foram gerados (evitar duplicação)
        $existingVouchers = $this->db->fetchOne(
            "SELECT COUNT(*) as total FROM vouchers WHERE booking_id = ?",
            [$bookingId]
        );
        if ((int)($existingVouchers['total'] ?? 0) > 0) return;

        // Gerar vouchers para cada item de trip
        $voucherService = new VoucherService();
        $items    = $this->bookingModel->getItems($bookingId);
        $transfers = $this->bookingModel->getTransferBookings($bookingId);

        foreach ($items as $item) {
            try {
                $voucherService->generateTripVoucher($bookingId, (int) $item['id']);
            } catch (\Throwable $e) { /* continua */ }
        }

        // Gerar vouchers para transfers
        foreach ($transfers as $transfer) {
            try {
                $voucherService->generateTransferVoucher((int) $transfer['id']);
            } catch (\Throwable $e) { /* continua */ }
        }

        // ── EMAIL AO CLIENTE ───────────────────────────────────────────────

        $emailService = new EmailService();

        // Email único com vouchers (já inclui detalhes da reserva + vouchers para passeios e transfers)
        $voucherService->sendVouchersByEmail($bookingId);

        // ── NOTIFICAÇÃO ADMIN ──────────────────────────────────────────────

        $adminEmail = $this->setting('admin_email', '');
        if ($adminEmail) {
            $emailService->sendTemplate(
                $adminEmail, 'Admin',
                'Nova Reserva: ' . $booking['booking_number'],
                'admin-notification',
                [
                    'booking'   => $booking,
                    'items'     => $items,
                    'transfers' => $transfers,
                    'siteUrl'   => site_base_url(),
                ]
            );
        }

        // ── WHATSAPP (VOUCHERS + NOTIFICAÇÃO ADMIN) ─────────────────────────

        // Enviar vouchers por WhatsApp ao cliente (já envia tudo consolidado)
        $voucherService->sendVouchersByWhatsApp($bookingId);

        // Notificar admin por WhatsApp sobre nova venda
        $this->notifyAdminNewBooking($booking, $items, $transfers);

        // ── COMISSÕES (AFILIADO e AGÊNCIA são INDEPENDENTES) ───────────────
        // Cada um recebe a sua comissão, com a sua própria porcentagem, sobre a mesma venda.

        if (!empty($booking['affiliate_id'])) {
            $affiliateService = new AffiliateService();
            $affiliateService->createCommission(
                (int) $booking['affiliate_id'],
                $bookingId,
                (float) $booking['total']
            );
        }

        if (!empty($booking['agency_id'])) {
            (new AgencyService())->createCommission(
                (int) $booking['agency_id'],
                $bookingId,
                (float) $booking['total']
            );
        }
    }

    /**
     * Normaliza horário para o formato TIME do MySQL (HH:MM:SS).
     * Aceita formatos como "3:00 PM", "15:00", "3:00 PM PM", etc.
     */
    private function normalizeTime(?string $time): ?string
    {
        if (empty($time)) return null;

        $time = trim($time);

        // Se for um intervalo (ex: "3:00 PM – 6:00 PM"), pegar só o horário de início
        $time = preg_replace('/\s*[–\-—].*$/u', '', $time);
        $time = trim($time);

        // Remover "PM PM" ou "AM AM" duplicados
        $time = preg_replace('/\s*(AM|PM)\s*(AM|PM)/i', ' $1', $time);

        // Se já está no formato 24h (HH:MM ou HH:MM:SS), retornar direto
        if (preg_match('/^(\d{1,2}):(\d{2})(:(\d{2}))?$/', $time, $m) && stripos($time, 'M') === false) {
            $h = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $s = isset($m[4]) ? $m[4] : '00';
            return "{$h}:{$m[2]}:{$s}";
        }

        // Tentar converter formato AM/PM para 24h
        $ts = strtotime($time);
        if ($ts !== false) {
            return date('H:i:s', $ts);
        }

        return null;
    }

    /**
     * Notifica admin por WhatsApp sobre nova venda.
     */
    private function notifyAdminNewBooking(array $booking, array $items, array $transfers): void
    {
        try {
            $instance = $this->db->fetchOne("SELECT * FROM whatsapp_instances WHERE connection_status = 'open' LIMIT 1");
            if (!$instance) $instance = $this->db->fetchOne("SELECT * FROM whatsapp_instances WHERE is_default = 1 LIMIT 1");
            if (!$instance) return;

            $evolutionApi = \App\Services\EvolutionApi::fromInstance($instance);
            $customerName = trim(($booking['billing_first_name'] ?? '') . ' ' . ($booking['billing_last_name'] ?? ''));

            $msg = "🛒 *NOVA VENDA!*\n\n";
            $msg .= "👤 Cliente: *{$customerName}*\n";
            $msg .= "📧 Email: {$booking['billing_email']}\n";
            $msg .= "📱 Tel: {$booking['billing_phone']}\n";
            $msg .= "🔢 Reserva: *{$booking['booking_number']}*\n";
            $msg .= "💰 Total: *\$" . number_format((float)$booking['total'], 2) . " USD*\n";
            $msg .= "💳 Pago agora: \$" . number_format((float)$booking['paid_amount'], 2) . " USD\n\n";

            if (!empty($items)) {
                $msg .= "🎯 *PASSEIOS:*\n";
                foreach ($items as $item) {
                    $msg .= "• {$item['trip_title']}\n";
                    $msg .= "  📅 " . (!empty($item['trip_date']) ? date('d/m/Y', strtotime($item['trip_date'])) : '') . " às {$item['trip_time']}\n";
                    $msg .= "  👥 " . pax_label($item['pax'] ?? [], (int)($item['total_pax'] ?? 1)) . "\n";
                    if (!empty($item['hotel_name'])) {
                        $msg .= "  🏨 Hotel: {$item['hotel_name']}\n";
                    }
                    $msg .= "\n";
                }
            }

            if (!empty($transfers)) {
                $msg .= "🚐 *TRANSFERS:*\n";
                foreach ($transfers as $tr) {
                    $msg .= "• {$tr['vehicle_title']}\n";
                    $msg .= "  📍 {$tr['origin_title']} → {$tr['destination_title']}\n";
                    $msg .= "  📅 " . (!empty($tr['date']) ? date('d/m/Y', strtotime($tr['date'])) : '') . " às {$tr['time']}\n";
                    $msg .= "  👥 " . transfer_pax_label($tr['adults'] ?? 0, $tr['children'] ?? 0, $tr['infants'] ?? 0) . "\n\n";
                }
            }

            // Enviar para todos os números de admin configurados
            $adminPhones = $this->setting('admin_whatsapp_numbers', '18294582170');
            $phoneList = array_filter(array_map('trim', explode(',', $adminPhones)));

            foreach ($phoneList as $adminPhone) {
                $phone = \App\Services\EvolutionApi::normalizePhone($adminPhone);
                $evolutionApi->sendText($phone, $msg);
                usleep(500000);
            }
        } catch (\Throwable $e) {}
    }

    /**
     * Verifica se os preços dos itens no carrinho mudaram desde que foram adicionados.
     * Se mudaram, atualiza o carrinho e retorna as mudanças.
     */
    private function checkPriceChanges(array $summary): array
    {
        $changes = [];
        $pricingService = new \App\Services\PricingService();
        $trips = $this->cartService->getTrips();
        $updated = false;

        foreach ($trips as $idx => $item) {
            $packageId = (int) ($item['package_id'] ?? 0);
            $date = $item['date'] ?? '';
            $pax = $item['pax'] ?? [];
            $extras = $item['extra_services'] ?? [];

            if (!$packageId || !$date || empty($pax)) continue;

            try {
                $calculation = $pricingService->calculateItemTotal($packageId, $date, $pax, $extras);
                $newTotal = (float) $calculation['total'];
                $oldTotal = (float) ($item['total'] ?? 0);

                if (abs($newTotal - $oldTotal) > 0.01) {
                    $changes[] = [
                        'type' => 'trip',
                        'title' => $item['trip_title'] ?? 'Passeio',
                        'old_price' => $oldTotal,
                        'new_price' => $newTotal,
                        'date' => $date,
                    ];

                    // Atualizar o item no carrinho
                    $trips[$idx]['total'] = $newTotal;
                    $trips[$idx]['subtotal'] = $calculation['subtotal'];
                    $trips[$idx]['breakdown'] = $calculation['breakdown'];
                    $trips[$idx]['extras_total'] = $calculation['extras_total'];
                    $trips[$idx]['group_discount'] = $calculation['group_discount'];
                    $updated = true;
                }
            } catch (\Throwable $e) {
                // Se não conseguir recalcular, ignora
            }
        }

        if ($updated) {
            $this->session->set('cart_items', $trips);
        }

        return $changes;
    }

    /**
     * Notifica o admin sobre mudança de preço por email e WhatsApp.
     */
    private function notifyPriceChange(array $changes, array $summary): void
    {
        $user = $this->currentUser();
        $customerName = $user ? ($user['first_name'] . ' ' . ($user['last_name'] ?? '')) : 'Visitante';
        $customerEmail = $user['email'] ?? 'não identificado';

        // Montar mensagem
        $msg = "⚠️ ALERTA: Preço alterado no carrinho de um cliente\n\n";
        $msg .= "Cliente: {$customerName} ({$customerEmail})\n\n";
        $msg .= "Itens com preço alterado:\n";
        foreach ($changes as $change) {
            $msg .= "• {$change['title']} ({$change['date']})\n";
            $msg .= "  Preço anterior: \$" . number_format($change['old_price'], 2) . "\n";
            $msg .= "  Preço atual: \$" . number_format($change['new_price'], 2) . "\n\n";
        }

        // Enviar email ao admin
        try {
            $adminEmail = $this->setting('admin_email', '');
            if ($adminEmail) {
                $emailService = new \App\Services\EmailService();
                $htmlBody = '<h3>⚠️ Alerta: Preço alterado no carrinho</h3>';
                $htmlBody .= '<p>O preço de um item mudou enquanto estava no carrinho de um cliente.</p>';
                $htmlBody .= '<p><strong>Cliente:</strong> ' . htmlspecialchars($customerName) . ' (' . htmlspecialchars($customerEmail) . ')</p>';
                $htmlBody .= '<table style="border-collapse:collapse;width:100%;margin-top:16px;">';
                $htmlBody .= '<tr style="background:#f3f4f6;"><th style="padding:10px;text-align:left;border:1px solid #e5e7eb;">Item</th><th style="padding:10px;border:1px solid #e5e7eb;">Preço Anterior</th><th style="padding:10px;border:1px solid #e5e7eb;">Preço Atual</th></tr>';
                foreach ($changes as $change) {
                    $htmlBody .= '<tr>';
                    $htmlBody .= '<td style="padding:10px;border:1px solid #e5e7eb;">' . htmlspecialchars($change['title']) . ' (' . htmlspecialchars($change['date']) . ')</td>';
                    $htmlBody .= '<td style="padding:10px;border:1px solid #e5e7eb;color:#dc2626;">$' . number_format($change['old_price'], 2) . '</td>';
                    $htmlBody .= '<td style="padding:10px;border:1px solid #e5e7eb;color:#16a34a;font-weight:bold;">$' . number_format($change['new_price'], 2) . '</td>';
                    $htmlBody .= '</tr>';
                }
                $htmlBody .= '</table>';

                $emailService->send($adminEmail, 'Admin', 'Alerta: Preço alterado no carrinho de cliente', $htmlBody);
            }
        } catch (\Throwable $e) {}

        // Enviar WhatsApp ao admin via Evolution API
        try {
            $whatsappNumber = '18294582170';
            $evolutionApi = new \App\Services\EvolutionApi();
            $evolutionApi->sendText($whatsappNumber, $msg);
        } catch (\Throwable $e) {}

        // Flash para o cliente saber que o preço mudou
        $flashMsg = 'Atenção: o preço de alguns itens foi atualizado desde que foram adicionados ao carrinho.';
        foreach ($changes as $change) {
            $diff = $change['new_price'] - $change['old_price'];
            $flashMsg .= ' ' . $change['title'] . ': de $' . number_format($change['old_price'], 2) . ' para $' . number_format($change['new_price'], 2) . '.';
        }
        $this->flash('warning', $flashMsg);
    }
}
