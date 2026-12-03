<div class="card-header">
    <div>
        <h2>E-mails enviados</h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Veja se cada e-mail saiu do sistema, teste o envio e reenvie vouchers.</p>
    </div>
</div>

<div class="admin-grid-2">
    <div class="admin-card">
        <h3 style="margin-top:0;">Cópia dos vouchers para a equipe</h3>
        <form method="POST" action="/admin/emails/configuracao" class="admin-form">
            <?= csrf_field() ?>
            <label class="checkbox-label" style="display:flex;margin-bottom:8px;"><input type="checkbox" name="voucher_copy_enabled" value="1" <?= $copyEnabled ? 'checked' : '' ?>> Enviar uma cópia de todo e-mail de vouchers para a equipe</label>
            <div class="form-group">
                <label>Para quais e-mails (separe por vírgula)</label>
                <input type="text" name="voucher_copy_emails" value="<?= e($copyEmails) ?>" class="form-control" placeholder="<?= e($adminEmail ?: 'reservas@seudominio.com, outro@gmail.com') ?>">
                <small class="form-hint">Vazio = usa o e-mail do administrador (<?= e($adminEmail ?: 'não configurado') ?>). Dica: coloque também um Gmail, que é o mais confiável para receber.</small>
            </div>
            <button type="submit" class="btn btn-primary">Salvar</button>
        </form>
    </div>
    <div class="admin-card">
        <h3 style="margin-top:0;">Testar envio</h3>
        <form method="POST" action="/admin/emails/teste" class="admin-form" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
            <?= csrf_field() ?>
            <input type="email" name="to" class="form-control" placeholder="seu@email.com" required style="flex:1;min-width:200px;">
            <button type="submit" class="btn btn-outline">Enviar teste</button>
        </form>
        <h3>Reenviar vouchers de uma reserva</h3>
        <form method="POST" action="/admin/emails/reenviar" class="admin-form" style="display:flex;gap:8px;flex-wrap:wrap;">
            <?= csrf_field() ?>
            <input type="text" name="booking_number" class="form-control" placeholder="Nº da reserva" required style="flex:1;min-width:160px;">
            <button type="submit" class="btn btn-outline">Reenviar</button>
        </form>
        <p class="text-muted" style="font-size:12px;margin-top:10px;">Servidor de envio: <strong><?= e($smtpHost ?: 'não configurado (usa mail() do servidor — pouco confiável)') ?></strong> · Remetente: <strong><?= e($fromEmail ?: '—') ?></strong></p>
    </div>
</div>

<div class="admin-card" style="background:#f8fafc;font-size:13px;">
    <strong>Como ler a lista:</strong> "Enviado" = o servidor de e-mail aceitou. Se o destinatário não recebeu, o bloqueio é do provedor dele (veja Spam/Lixo eletrônico, ou peça para a equipe técnica configurar SPF/DKIM do domínio). "Falhou" = não saiu do sistema; o motivo aparece ao lado.
</div>

<div class="admin-card">
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
        <select name="status" class="form-control" style="max-width:180px;">
            <option value="">Todos</option>
            <option value="sent" <?= $status === 'sent' ? 'selected' : '' ?>>Enviados</option>
            <option value="failed" <?= $status === 'failed' ? 'selected' : '' ?>>Falhou</option>
        </select>
        <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Buscar e-mail ou assunto" style="max-width:280px;">
        <button class="btn btn-outline">Filtrar</button>
    </form>
    <table class="table">
        <thead><tr><th>Data</th><th>Para</th><th>Assunto</th><th>Status</th><th>Motivo</th></tr></thead>
        <tbody>
        <?php if (empty($logs)): ?><tr><td colspan="5" class="text-center">Nenhum registro.</td></tr><?php endif; ?>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td style="white-space:nowrap;"><?= e(date('d/m/Y H:i', strtotime($l['created_at'] ?? 'now'))) ?></td>
                <td><?= e($l['to_email']) ?></td>
                <td><?= e($l['subject']) ?></td>
                <td><?= $l['status'] === 'sent' ? '<span class="badge badge-success">Enviado</span>' : '<span class="badge badge-danger">Falhou</span>' ?></td>
                <td style="font-size:12px;color:#991b1b;max-width:360px;"><?= e((string)($l['error_message'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
