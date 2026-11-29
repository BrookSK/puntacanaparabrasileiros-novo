<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Coupon;

/**
 * Validação e cálculo de desconto de cupons promocionais.
 */
class CouponService
{
    private Coupon $model;

    public function __construct()
    {
        $this->model = new Coupon();
    }

    /**
     * Valida um cupom para um determinado subtotal.
     *
     * @return array{
     *     valid: bool,
     *     message: string,
     *     discount: float,
     *     coupon: array|null
     * }
     */
    public function validate(string $code, float $subtotal, ?array $cartSummary = null): array
    {
        $fail = fn(string $msg) => [
            'valid' => false, 'message' => $msg, 'discount' => 0.0, 'coupon' => null,
        ];

        $code = trim($code);
        if ($code === '') {
            return $fail('Informe um código de cupom.');
        }

        $coupon = $this->model->findByCode($code);
        if (!$coupon) {
            return $fail('Cupom inválido ou inexistente.');
        }

        if ((int) $coupon['active'] !== 1) {
            return $fail('Este cupom não está mais ativo.');
        }

        $now = time();
        if (!empty($coupon['starts_at']) && strtotime($coupon['starts_at']) > $now) {
            return $fail('Este cupom ainda não está disponível.');
        }
        if (!empty($coupon['expires_at']) && strtotime($coupon['expires_at']) < $now) {
            return $fail('Este cupom expirou.');
        }

        if (!empty($coupon['max_uses']) && (int) $coupon['used_count'] >= (int) $coupon['max_uses']) {
            return $fail('Este cupom atingiu o limite de usos.');
        }

        if (!empty($coupon['min_order']) && $subtotal < (float) $coupon['min_order']) {
            return $fail('Este cupom exige um pedido mínimo de ' . money((float) $coupon['min_order']) . '.');
        }

        // Base do desconto: só os itens em que o cupom vale (passeios marcados / transfers)
        $base = $this->eligibleBase($coupon, $subtotal, $cartSummary);
        if ($base <= 0) {
            return $fail('Este cupom não vale para os passeios do seu carrinho.');
        }

        $discount = $this->calculateDiscount($coupon, $base);
        if ($discount <= 0) {
            return $fail('Este cupom não gera desconto para este pedido.');
        }

        return [
            'valid' => true,
            'message' => 'Cupom aplicado com sucesso!',
            'discount' => $discount,
            'coupon' => $coupon,
        ];
    }

    /**
     * Valor sobre o qual o cupom incide. Cupom sem restrição = subtotal inteiro.
     * Com restrição (coupons.trip_ids / applies_to_transfers) usa os itens do carrinho.
     */
    public function eligibleBase(array $coupon, float $subtotal, ?array $cartSummary): float
    {
        $tripIds = !empty($coupon['trip_ids']) ? array_map('intval', (array) json_decode((string) $coupon['trip_ids'], true)) : [];
        $transfersOk = !array_key_exists('applies_to_transfers', $coupon) || (int) $coupon['applies_to_transfers'] === 1;
        if (!$tripIds && $transfersOk) return $subtotal;
        if ($cartSummary === null) return $subtotal;

        $base = 0.0;
        foreach (($cartSummary['trips'] ?? []) as $t) {
            if (!$tripIds || in_array((int) ($t['trip_id'] ?? 0), $tripIds, true)) $base += (float) ($t['total'] ?? 0);
        }
        if ($transfersOk) {
            foreach (($cartSummary['transfers'] ?? []) as $tr) $base += (float) ($tr['total'] ?? $tr['price'] ?? 0);
        }
        return min(round($base, 2), $subtotal);
    }

    /**
     * Calcula o valor do desconto, limitado ao subtotal.
     */
    public function calculateDiscount(array $coupon, float $subtotal): float
    {
        $value = (float) $coupon['value'];
        if ($coupon['type'] === 'percentage') {
            $discount = round($subtotal * ($value / 100), 2);
        } else {
            $discount = round($value, 2);
        }
        // Nunca descontar mais que o subtotal
        return min($discount, $subtotal);
    }
}
