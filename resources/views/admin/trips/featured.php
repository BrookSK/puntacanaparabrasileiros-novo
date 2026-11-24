<div class="card-header">
    <div>
        <h2>Passeios em Destaque</h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Escolha quais passeios aparecem em destaque (home e "Passeios em Destaque" da página dos passeios) e em que ordem.</p>
    </div>
    <a href="/admin/passeios" class="btn btn-outline">&larr; Voltar para Passeios</a>
</div>

<?php if (!$ready): ?>
<div class="admin-card" style="background:#fef2f2;border:1px solid #fecaca;"><p style="margin:0;color:#991b1b;">O banco ainda não foi atualizado (migration <code>037_trip_featured_order_related.sql</code>). Até lá, a ordem não é salva.</p></div>
<?php endif; ?>

<form method="POST" action="/admin/passeios/destaques" class="admin-form">
    <?= csrf_field() ?>
    <div class="admin-card">
        <p style="font-size:13px;color:#334155;margin:0 0 10px;">Coloque a <strong>posição</strong> de cada passeio (1 = primeiro, 2 = segundo…). Sem número = vai para o fim. Depois clique em <strong>Salvar</strong>.</p>
        <table class="table">
            <thead><tr><th style="width:110px;">Posição</th><th>Passeio</th><th style="width:120px;">Status</th><th style="width:150px;">Tirar do destaque</th></tr></thead>
            <tbody>
                <?php if (empty($trips)): ?>
                <tr><td colspan="4" class="text-center">Nenhum passeio em destaque ainda. Adicione abaixo.</td></tr>
                <?php endif; ?>
                <?php foreach ($trips as $t): ?>
                <tr>
                    <td><input type="number" min="1" name="order[<?= (int)$t['id'] ?>]" value="<?= e((string)($t['featured_order'] ?? '')) ?>" class="form-control"></td>
                    <td><a href="/admin/passeios/<?= (int)$t['id'] ?>/editar"><?= e($t['title']) ?></a></td>
                    <td><?= $t['status'] === 'published' ? 'Publicado' : '<span class="text-muted">Não aparece (não publicado)</span>' ?></td>
                    <td><label class="checkbox-label"><input type="checkbox" name="remove[]" value="<?= (int)$t['id'] ?>"> Tirar</label></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="form-group" style="margin-top:14px;max-width:480px;">
            <label>Adicionar um passeio ao destaque</label>
            <select name="add_trip_id" class="form-control">
                <option value="">— Escolha um passeio —</option>
                <?php foreach ($others as $o): ?>
                <option value="<?= (int)$o['id'] ?>"><?= e($o['title']) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-hint">Entra na última posição. Ajuste o número depois.</small>
        </div>
    </div>
    <div class="form-actions" style="border-top:none;padding-top:0;">
        <button type="submit" class="btn btn-primary">Salvar</button>
    </div>
</form>
