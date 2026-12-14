<h1>Recuperação de senha</h1>
<p>Olá <strong><?= e($user['first_name'] ?? 'Cliente') ?></strong>,</p>
<p>Recebemos um pedido para criar uma nova senha na sua conta. Clique no botão abaixo para escolher a nova senha. O link vale por 1 hora.</p>
<div style="text-align:center;margin:24px 0;">
    <a href="<?= e($reset_url ?? '') ?>" style="background:#1B6F00;color:#fff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;display:inline-block;">Criar nova senha</a>
</div>
<p style="font-size:12px;color:#888;line-height:1.6;margin:0 0 14px;">Se o botão não abrir, copie e cole no navegador: <?= e($reset_url ?? '') ?></p>
<p>Se você não pediu a troca de senha, ignore este e-mail. Sua senha atual continua valendo.</p>
