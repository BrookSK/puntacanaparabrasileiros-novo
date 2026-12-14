<h1>Reserva Confirmada!</h1>
<p>Olá <strong><?= e($booking['billing_first_name'] ?? 'Cliente') ?></strong>,</p>
<p>Sua reserva foi confirmada com sucesso!</p>
<div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:20px;margin-bottom:24px;">
    <h3 style="font-size:14px;margin:0 0 12px;color:#1B6F00;text-transform:uppercase;letter-spacing:0.5px;">Resumo da Reserva</h3>
    <table style="width:100%;font-size:14px;">
        <tr><td style="padding:6px 0;color:#666;">Número:</td><td style="padding:6px 0;font-weight:600;"><?= e($booking['booking_number'] ?? '') ?></td></tr>
        <tr><td style="padding:6px 0;color:#666;">Total:</td><td style="padding:6px 0;font-weight:600;"><?= money((float) ($booking['total'] ?? 0)) ?> USD</td></tr>
        <tr><td style="padding:6px 0;color:#666;">Pago:</td><td style="padding:6px 0;font-weight:600;color:#059669;"><?= money((float) ($booking['paid_amount'] ?? 0)) ?> USD</td></tr>
        <?php if ((float) ($booking['due_amount'] ?? 0) > 0): ?>
        <tr><td style="padding:6px 0;color:#666;">Restante:</td><td style="padding:6px 0;font-weight:600;color:#d97706;"><?= money((float) $booking['due_amount']) ?> USD</td></tr>
        <?php endif; ?>
    </table>
</div>
<p>Seus vouchers estão em anexo neste e-mail. Apresente-os no dia do passeio/transfer.</p>
<?php if (setting('voucher_footer_text', '')): ?><p style="font-size:12px;color:#888;margin:0 0 14px;"><?= e(setting('voucher_footer_text', '')) ?></p><?php endif; ?>
<p>Boa viagem!<br><strong><?= e(setting('site_name', 'Punta Cana para Brasileiros')) ?></strong></p>
