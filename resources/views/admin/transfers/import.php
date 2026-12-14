<div class="card-header">
    <div>
        <h2>Importar Rotas e Tarifas</h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Cadastre todas as rotas e preços dos transfers de uma vez, por planilha.</p>
    </div>
    <a href="/admin/transfers/veiculos" class="btn btn-outline">&larr; Veículos</a>
</div>

<div class="alert alert-info" style="font-size:13px;">Esta tela é para as rotas de <strong>Somente ida / Ida e volta</strong>. Origem e destino podem ser quaisquer locais (aeroporto → hotel ou hotel → hotel). Para preços próprios do <strong>Múltiplos Transfers</strong>, use <a href="/admin/transfers/multitransfer">Transfers → Multitransfer</a>.</div>

<div class="admin-card" style="background:#f8fafc;">
    <p style="margin:0 0 8px;font-size:14px;"><strong>Passo a passo</strong></p>
    <ol style="margin:0;padding-left:20px;font-size:13px;color:#334155;line-height:1.7;">
        <li>Clique em <a href="/admin/transfers/importar/modelo"><strong>Baixar modelo</strong></a> e abra no Excel.</li>
        <li>Uma linha por tarifa, com as colunas: <strong>Veículo | Origem | Destino | Tipo de serviço | Mín pax | Máx pax | Preço USD | Duração min</strong>.</li>
        <li>Os nomes de <strong>Veículo</strong>, <strong>Origem</strong> e <strong>Destino</strong> são comparados sem ligar para acentos, maiúsculas, "(PUJ)" ou "de/do" (ex.: "Barceló Bávaro" = "Barcelo Bavaro"). No veículo basta o tipo: "Van", "Micro-ônibus" ou "Ônibus" encontra "Transfer Privativo em Van" etc. Veículos novos: cadastre antes em Transfers → + Novo Veículo.</li>
        <li>Pode usar vírgula ou ponto e vírgula como separador do CSV, e a coluna Duração pode ficar vazia.</li>
        <li><strong>Tipo de serviço</strong>: "Privado" ou "Compartilhado".</li>
        <li>Mesma rota com faixas diferentes de passageiros = várias linhas (ex.: 1–4 pax $40; 5–8 pax $60).</li>
        <li>Salve como <strong>.xlsx</strong> ou <strong>.csv</strong>, escolha o arquivo abaixo e clique em <strong>Importar</strong>.</li>
        <li>A rota vale nos dois sentidos (ida e volta). Não precisa repetir invertida.</li>
    </ol>
</div>

<form method="POST" action="/admin/transfers/importar" enctype="multipart/form-data" class="admin-form">
    <?= csrf_field() ?>
    <div class="admin-card">
        <div class="form-group">
            <label>Planilha (.xlsx ou .csv) *</label>
            <input type="file" name="file" accept=".xlsx,.csv,.txt" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Veículo padrão (usado só nas linhas com a coluna Veículo vazia)</label>
            <select name="vehicle_id" class="form-control" style="max-width:420px;">
                <option value="">— Nenhum —</option>
                <?php foreach ($vehicles as $v): ?>
                <option value="<?= (int)$v['id'] ?>"><?= e($v['title']) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-hint">Veículos cadastrados hoje: <?= $vehicles ? e(implode(' · ', array_column($vehicles, 'title'))) : 'nenhum' ?></small>
        </div>
        <input type="hidden" name="replace_tariffs" value="0">
        <label class="checkbox-label" style="display:flex;margin-bottom:8px;"><input type="checkbox" name="replace_tariffs" value="1" checked> Substituir as tarifas atuais das rotas que estão na planilha (recomendado). Rotas que não estão na planilha não mudam.</label>
        <input type="hidden" name="create_locations" value="0">
        <label class="checkbox-label" style="display:flex;"><input type="checkbox" name="create_locations" value="1" checked> Criar automaticamente os locais que ainda não existem (nomes com "Aeroporto" viram tipo Aeroporto; os outros viram Hotel. Depois confira em Gerenciar Locais.)</label>
    </div>
    <div class="form-actions" style="border-top:none;padding-top:0;">
        <button type="submit" class="btn btn-primary">Importar</button>
        <a href="/admin/transfers/veiculos" class="btn btn-outline">Cancelar</a>
    </div>
    <p class="text-muted" style="font-size:12px;">Se der erro em alguma linha, as outras são importadas e a mensagem mostra quais linhas foram ignoradas e por quê.</p>
</form>
