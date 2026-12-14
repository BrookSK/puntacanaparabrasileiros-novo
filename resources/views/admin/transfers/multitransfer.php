<div class="card-header">
    <div>
        <h2>Multitransfer: tarifas por trecho</h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Preços usados na aba <strong>Múltiplos Transfers</strong> do site, separados das rotas de Somente ida / Ida e volta. Cadastre cada trecho (ex.: hotel → hotel) com as faixas de passageiros.</p>
    </div>
    <a href="/admin/transfers/veiculos" class="btn btn-outline">&larr; Veículos</a>
</div>

<?php if (!$ready): ?>
<div class="alert alert-warning">Falta rodar a migration <strong>040_transfer_routes_scope_multi.sql</strong> no banco. Depois dela esta tela libera o cadastro e a importação.</div>
<?php endif; ?>

<div class="admin-card" style="background:#f8fafc;font-size:13px;line-height:1.7;">
    <strong>Como o site usa estas tarifas</strong>
    <ul style="margin:6px 0 0;padding-left:18px;">
        <li>No <strong>Múltiplos Transfers</strong>, cada trecho procura primeiro aqui. Se o trecho não estiver aqui, usa a tarifa normal (Somente ida / Ida e volta).</li>
        <li>Na busca <strong>Somente ida / Ida e volta</strong>, um trecho que não existe nas rotas normais (ex.: Barceló Bávaro → Palladium) usa a tarifa daqui. Assim os trechos entre hotéis passam a ter preço.</li>
        <li>O trecho vale nos dois sentidos. Aparecem só os veículos com tarifa do tipo escolhido (Privado/Compartilhado) e com faixa que cubra o número de passageiros.</li>
    </ul>
</div>

<div class="admin-grid-2">
    <div class="admin-card">
        <h3 style="margin-top:0;">Importar planilha</h3>
        <form method="POST" action="/admin/transfers/importar" enctype="multipart/form-data" class="admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="scope" value="multi">
            <p style="font-size:13px;margin:0 0 8px;">Mesmo formato da importação normal: <strong>Veículo | Origem | Destino | Tipo de serviço | Mín pax | Máx pax | Preço USD | Duração min</strong>. <a href="/admin/transfers/multitransfer/modelo">Baixar modelo</a>.</p>
            <div class="form-group"><input type="file" name="file" accept=".xlsx,.csv,.txt" class="form-control" required <?= $ready ? '' : 'disabled' ?>></div>
            <input type="hidden" name="replace_tariffs" value="0">
            <label class="checkbox-label" style="display:flex;margin-bottom:6px;"><input type="checkbox" name="replace_tariffs" value="1" checked> Substituir as tarifas dos trechos que estão na planilha</label>
            <input type="hidden" name="create_locations" value="0">
            <label class="checkbox-label" style="display:flex;margin-bottom:10px;"><input type="checkbox" name="create_locations" value="1" checked> Criar os locais que ainda não existem</label>
            <button type="submit" class="btn btn-primary" <?= $ready ? '' : 'disabled' ?>>Importar para o Multitransfer</button>
        </form>
    </div>

    <div class="admin-card">
        <h3 style="margin-top:0;">Cadastrar um trecho</h3>
        <form method="POST" action="/admin/transfers/multitransfer/rota" class="admin-form" id="multiRouteForm">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Veículo</label>
                <select name="vehicle_id" class="form-control" required>
                    <option value="">Escolha...</option>
                    <?php foreach ($vehicles as $v): ?><option value="<?= (int) $v['id'] ?>"><?= e($v['title']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Origem</label>
                    <select name="origin_id" class="form-control" required>
                        <option value="">Escolha...</option>
                        <?php foreach ($locations as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['title']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Destino</label>
                    <select name="destination_id" class="form-control" required>
                        <option value="">Escolha...</option>
                        <?php foreach ($locations as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['title']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group" style="max-width:180px;"><label>Duração (min, opcional)</label><input type="number" name="duration" min="0" class="form-control"></div>
            <label>Faixas de preço</label>
            <div id="multiTariffs">
                <?php for ($i = 0; $i < 3; $i++): ?>
                <div class="form-row multi-tariff">
                    <div class="form-group"><select name="tariffs[<?= $i ?>][service_type]" class="form-control"><option value="private">Privado</option><option value="shared">Compartilhado</option></select></div>
                    <div class="form-group"><input type="number" name="tariffs[<?= $i ?>][min_pax]" min="1" class="form-control" placeholder="Mín pax"></div>
                    <div class="form-group"><input type="number" name="tariffs[<?= $i ?>][max_pax]" min="1" class="form-control" placeholder="Máx pax"></div>
                    <div class="form-group"><input type="text" name="tariffs[<?= $i ?>][price]" class="form-control" placeholder="Preço USD"></div>
                </div>
                <?php endfor; ?>
            </div>
            <button type="button" class="btn btn-sm btn-outline" id="addTariffRow" style="margin-bottom:10px;">+ Faixa</button>
            <div><button type="submit" class="btn btn-primary" <?= $ready ? '' : 'disabled' ?>>Salvar trecho</button></div>
            <small class="form-hint">Se o trecho já existir para esse veículo, as faixas dele são substituídas.</small>
        </form>
    </div>
</div>

<div class="admin-card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
        <h3 style="margin:0;">Trechos cadastrados (<?= (int) $total ?>)</h3>
        <form method="GET" style="display:flex;gap:6px;">
            <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Buscar hotel ou veículo">
            <button class="btn btn-outline">Buscar</button>
        </form>
    </div>
    <div class="table-responsive">
    <table class="table">
        <thead><tr><th>Origem ⇄ Destino</th><th>Veículo</th><th>Faixas</th><th></th></tr></thead>
        <tbody>
        <?php if (empty($routes)): ?><tr><td colspan="4" class="text-center">Nenhum trecho<?= $q !== '' ? ' encontrado' : ' cadastrado ainda' ?>.</td></tr><?php endif; ?>
        <?php foreach ($routes as $r): ?>
            <tr>
                <td><?= e($r['origin_title']) ?> ⇄ <?= e($r['destination_title']) ?></td>
                <td><?= e($r['vehicle_title']) ?></td>
                <td style="font-size:12px;">
                    <?php foreach ($r['tariffs'] as $t): ?>
                    <div><?= $t['service_type'] === 'shared' ? 'Compart.' : 'Privado' ?> · <?= (int) $t['min_pax'] ?>–<?= (int) $t['max_pax'] ?> pax · <strong>$<?= number_format((float) $t['price'], 2) ?></strong></div>
                    <?php endforeach; ?>
                </td>
                <td>
                    <form method="POST" action="/admin/transfers/multitransfer/rota/<?= (int) $r['id'] ?>/excluir" onsubmit="return confirm('Excluir este trecho?');">
                        <?= csrf_field() ?><button class="btn btn-sm btn-danger">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php if ($total > count($routes) && $q === ''): ?><p class="text-muted" style="font-size:12px;">Mostrando os primeiros <?= count($routes) ?>. Use a busca para achar um trecho.</p><?php endif; ?>
</div>

<script>
document.getElementById('addTariffRow').addEventListener('click', function () {
    var box = document.getElementById('multiTariffs');
    var rows = box.querySelectorAll('.multi-tariff');
    var i = rows.length;
    var html = rows[0].outerHTML.replace(/tariffs\[0\]/g, 'tariffs[' + i + ']');
    box.insertAdjacentHTML('beforeend', html);
    box.lastElementChild.querySelectorAll('input').forEach(function (el) { el.value = ''; });
});
</script>
