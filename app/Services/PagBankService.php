<?php
declare(strict_types=1);

namespace App\Services;

use Core\App;

/**
 * Serviço de integração com PagBank (PagSeguro) para pagamentos via PIX.
 */
class PagBankService
{
    private string $token;
    private string $baseUrl;
    private bool $sandbox;
    private string $lastError = '';

    /** Mensagem legível a partir do erro do PagBank (ex.: token inválido, CPF inválido). */
    private function describeError(int $code, string $body): string
    {
        if ($code === 401 || $code === 403) {
            return 'token do PagBank recusado (' . $code . '). Confira o token e se o modo (Sandbox/Produção) é o mesmo do token em Configurações → Pagamentos.';
        }
        $j = json_decode($body, true);
        $msgs = [];
        foreach (($j['error_messages'] ?? []) as $m) {
            $msgs[] = trim(($m['description'] ?? '') . (!empty($m['parameter_name']) ? ' [' . $m['parameter_name'] . ']' : ''));
        }
        return 'PagBank respondeu ' . $code . ($msgs ? ': ' . implode('; ', array_filter($msgs)) : ': ' . mb_substr($body, 0, 200));
    }

    public function __construct()
    {
        $app = App::getInstance();
        $this->token = $app->setting('pagbank_token', '');
        $this->sandbox = $app->setting('pagbank_mode', 'sandbox') === 'sandbox';
        $this->baseUrl = $this->sandbox
            ? 'https://sandbox.api.pagseguro.com'
            : 'https://api.pagseguro.com';
    }

    /**
     * Cria uma cobrança PIX.
     *
     * @param float $amount Valor em USD (será convertido para BRL se necessário)
     * @param string $description Descrição da cobrança
     * @param array $customer Dados do cliente ['name', 'email', 'cpf']
     * @param string $referenceId ID de referência (booking_number)
     * @return array ['qr_code_url', 'qr_code_text', 'charge_id', 'expiration']
     */
    public function createPixCharge(float $amount, string $description, array $customer, string $referenceId): array
    {
        // Converter USD para BRL (usar taxa configurada ou fixa)
        $app = App::getInstance();
        // Aceita "8,50" e "8.50" (antes "8,50" virava 8.00)
        $exchangeRate = (float) str_replace(',', '.', (string) $app->setting('pagbank_usd_brl_rate', '5.50'));
        if ($exchangeRate <= 0) $exchangeRate = 5.50;
        $amountBRL = round($amount * $exchangeRate, 2);
        $amountCents = (int) ($amountBRL * 100);

        if (trim($this->token) === '') {
            throw new \RuntimeException('Token do PagBank não configurado (Configurações → Pagamentos).');
        }
        $cpf = preg_replace('/\D/', '', (string) ($customer['cpf'] ?? ''));
        if (strlen($cpf) !== 11 && strlen($cpf) !== 14) {
            throw new \RuntimeException('CPF inválido. Digite os 11 números do CPF.');
        }
        if ($amountCents < 1) {
            throw new \RuntimeException('Valor do PIX inválido.');
        }

        // PIX no PagBank é criado pela API de Pedidos (/orders) com "qr_codes".
        // A API /charges (usada antes) não aceita PIX e respondia erro — por isso aparecia "null".
        $payload = [
            'reference_id' => $referenceId,
            'customer' => [
                'name' => mb_substr(trim((string) ($customer['name'] ?? '')) ?: 'Cliente', 0, 120),
                'email' => (string) ($customer['email'] ?? ''),
                'tax_id' => $cpf,
            ],
            'items' => [[
                'reference_id' => $referenceId,
                'name' => mb_substr($description, 0, 64),
                'quantity' => 1,
                'unit_amount' => $amountCents,
            ]],
            'qr_codes' => [[
                'amount' => ['value' => $amountCents],
                'expiration_date' => date('Y-m-d\TH:i:sP', strtotime('+30 minutes')),
            ]],
            'notification_urls' => [
                site_base_url() . '/api/webhooks/pagbank',
            ],
        ];

        $response = $this->request('POST', '/orders', $payload);

        if (!$response || !isset($response['id'])) {
            throw new \RuntimeException('Falha ao criar cobrança PIX no PagBank: ' . ($this->lastError ?: 'sem resposta do PagBank'));
        }

        // Extrair QR Code
        $qrCodes = $response['qr_codes'] ?? [];
        $qrCodeUrl = '';
        $qrCodeText = '';
        $expiration = '';

        if (!empty($qrCodes)) {
            $qr = $qrCodes[0];
            $qrCodeText = $qr['text'] ?? '';
            $expiration = $qr['expiration_date'] ?? '';
            // Links do QR Code (imagem)
            $links = $qr['links'] ?? [];
            foreach ($links as $link) {
                if (($link['rel'] ?? '') === 'QRCODE.PNG') {
                    $qrCodeUrl = $link['href'] ?? '';
                }
            }
        }

        return [
            'charge_id' => $response['id'],
            'status' => $response['status'] ?? 'WAITING',
            'qr_code_url' => $qrCodeUrl,
            'qr_code_text' => $qrCodeText,
            'expiration' => $expiration,
            'amount_brl' => $amountBRL,
            'exchange_rate' => $exchangeRate,
        ];
    }

    /**
     * Consulta status de uma cobrança.
     */
    public function getChargeStatus(string $chargeId): array
    {
        // Pedidos novos: ORDE_...; cobranças antigas: CHAR_...
        $endpoint = str_starts_with($chargeId, 'ORDE_') ? '/orders/' : '/charges/';
        $response = $this->request('GET', $endpoint . rawurlencode($chargeId));
        return $response ?? [];
    }

    /**
     * Verifica se o pagamento PIX foi confirmado.
     */
    public function isChargePaid(string $chargeId): bool
    {
        return self::isPaidPayload($this->getChargeStatus($chargeId));
    }

    /** Pago = status PAID no pedido/cobrança ou em alguma cobrança do pedido. */
    public static function isPaidPayload(array $data): bool
    {
        if (($data['status'] ?? '') === 'PAID') return true;
        foreach (($data['charges'] ?? []) as $c) {
            if (($c['status'] ?? '') === 'PAID') return true;
        }
        return false;
    }

    /**
     * Retorna o token para uso no frontend (se necessário).
     */
    public function getPublicKey(): string
    {
        $app = App::getInstance();
        return $app->setting('pagbank_public_key', '');
    }

    /**
     * Faz uma requisição HTTP à API do PagBank.
     */
    private function request(string $method, string $endpoint, ?array $data = null): ?array
    {
        $url = $this->baseUrl . $endpoint;

        $headers = [
            'Authorization: Bearer ' . $this->token,
            'Content-Type: application/json',
            'Accept: application/json',
            'x-api-version: 4.0',
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);
        $this->lastError = '';

        if ($response === false) {
            $this->lastError = 'não foi possível conectar ao PagBank (' . $curlErr . ')';
            error_log('PagBank API Error: ' . $this->lastError);
            return null;
        }
        if ($httpCode >= 400) {
            error_log("PagBank API Error [$httpCode]: $response");
            $this->lastError = $this->describeError($httpCode, (string) $response);
            return null;
        }

        return json_decode($response, true);
    }
}
