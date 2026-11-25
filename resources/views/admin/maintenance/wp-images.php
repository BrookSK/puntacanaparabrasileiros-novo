<div class="card-header">
    <div>
        <h2>Imagens do WordPress antigo</h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Troca os endereços de imagens do site WordPress antigo pelas cópias guardadas neste site. Pode usar mais de uma vez sem problema.</p>
    </div>
</div>

<div class="admin-card">
    <?php if (empty($found)): ?>
    <p style="margin:0;color:#166534;font-weight:600;">Tudo certo: nenhum endereço do WordPress antigo no banco de dados.</p>
    <?php else: ?>
    <p style="margin:0 0 10px;">Encontrados endereços do WordPress nestes lugares:</p>
    <table class="table">
        <thead><tr><th>Tabela</th><th>Campo</th><th>Registros</th></tr></thead>
        <tbody>
        <?php foreach ($found as $f): ?>
            <tr><td><?= e($f['table']) ?></td><td><?= e($f['column']) ?></td><td><?= (int)$f['rows'] ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <form method="POST" action="/admin/manutencao/imagens-wordpress" onsubmit="return confirm('Trocar todos os endereços agora?')">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-primary">Trocar endereços agora</button>
    </form>
    <?php endif; ?>
</div>

<?php if (!empty($missing)): ?>
<div class="admin-card" style="background:#fef2f2;border:1px solid #fecaca;">
    <p style="margin:0 0 8px;color:#991b1b;"><strong><?= count($missing) ?> imagem(ns) citada(s) no banco não estão no backup copiado.</strong> Elas continuarão quebradas; troque-as pelo painel (editar o passeio/post e enviar outra foto).</p>
    <ul style="margin:0;padding-left:18px;font-size:12px;max-height:240px;overflow:auto;">
        <?php foreach (array_slice($missing, 0, 200) as $m): ?><li><?= e($m) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>
