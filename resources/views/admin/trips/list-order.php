<div class="card-header">
    <div>
        <h2>Ordem da listagem</h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Ordem dos passeios em "Todas as Experiências" (página Passeios e páginas de categoria, ordenação padrão).</p>
    </div>
    <a href="/admin/passeios" class="btn btn-outline">&larr; Voltar para Passeios</a>
</div>

<?php if (!$ready): ?>
<div class="admin-card" style="background:#fef2f2;border:1px solid #fecaca;"><p style="margin:0;color:#991b1b;">O banco ainda não foi atualizado (migration <code>038_trip_list_order_coupon_trips.sql</code>). Até lá, a ordem não é salva.</p></div>
<?php endif; ?>

<div class="admin-card" style="background:#f8fafc;">
    <ul style="margin:0;padding-left:18px;font-size:13px;color:#334155;">
        <li><strong>Arraste</strong> as linhas (segure em ☰) ou use as setas ▲ ▼ para mudar a posição. O primeiro da lista aparece primeiro no site.</li>
        <li>O site mostra 3 passeios por linha: as posições 1-2-3 ficam na 1ª linha, 4-5-6 na 2ª, e assim por diante. Para deixar as modalidades de um passeio lado a lado (ex.: Saona Clássica, Saona Premium, Saona VIP), coloque-as em sequência começando numa posição 1, 4, 7, 10…</li>
        <li>Clique em <strong>Salvar ordem</strong> no final. Só aparecem passeios publicados.</li>
    </ul>
</div>

<form method="POST" action="/admin/passeios/ordem" class="admin-form">
    <?= csrf_field() ?>
    <div class="admin-card">
        <ol id="loList" class="lo-list">
            <?php foreach ($trips as $t): ?>
            <li class="lo-item" draggable="true">
                <input type="hidden" name="ids[]" value="<?= (int)$t['id'] ?>">
                <span class="lo-handle" title="Arrastar">☰</span>
                <span class="lo-pos"></span>
                <?php if (!empty($t['featured_image'])): ?><img src="<?= e($t['featured_image']) ?>" alt="" class="lo-img"><?php endif; ?>
                <span class="lo-title"><?= e($t['title']) ?></span>
                <span class="lo-row"></span>
                <button type="button" class="btn btn-sm btn-outline lo-up" title="Subir">▲</button>
                <button type="button" class="btn btn-sm btn-outline lo-down" title="Descer">▼</button>
            </li>
            <?php endforeach; ?>
        </ol>
    </div>
    <div class="form-actions" style="border-top:none;padding-top:0;">
        <button type="submit" class="btn btn-primary">Salvar ordem</button>
    </div>
</form>

<style>
.lo-list { list-style:none; margin:0; padding:0; }
.lo-item { display:flex; align-items:center; gap:10px; padding:8px 10px; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:6px; background:#fff; }
.lo-item.dragging { opacity:.5; }
.lo-handle { cursor:grab; font-size:18px; color:#64748b; user-select:none; }
.lo-pos { width:34px; font-weight:700; color:#1B6F00; text-align:right; }
.lo-img { width:54px; height:36px; object-fit:cover; border-radius:4px; }
.lo-title { flex:1; font-size:14px; }
.lo-row { font-size:11px; color:#94a3b8; white-space:nowrap; }
.lo-item.row-start { margin-top:14px; }
.lo-item.row-start:first-child { margin-top:0; }
</style>

<script>
(function () {
    var list = document.getElementById('loList');
    function refresh() {
        list.querySelectorAll('.lo-item').forEach(function (li, i) {
            li.querySelector('.lo-pos').textContent = (i + 1) + '.';
            li.querySelector('.lo-row').textContent = 'linha ' + (Math.floor(i / 3) + 1);
            li.classList.toggle('row-start', i % 3 === 0);
        });
    }
    var dragged = null;
    list.addEventListener('dragstart', function (e) { dragged = e.target.closest('.lo-item'); if (dragged) dragged.classList.add('dragging'); });
    list.addEventListener('dragend', function () { if (dragged) dragged.classList.remove('dragging'); dragged = null; refresh(); });
    list.addEventListener('dragover', function (e) {
        e.preventDefault();
        var over = e.target.closest('.lo-item');
        if (!dragged || !over || over === dragged) return;
        var r = over.getBoundingClientRect();
        list.insertBefore(dragged, (e.clientY - r.top) > r.height / 2 ? over.nextSibling : over);
    });
    list.addEventListener('click', function (e) {
        var li = e.target.closest('.lo-item');
        if (!li) return;
        if (e.target.classList.contains('lo-up') && li.previousElementSibling) list.insertBefore(li, li.previousElementSibling);
        if (e.target.classList.contains('lo-down') && li.nextElementSibling) list.insertBefore(li.nextElementSibling, li);
        refresh();
    });
    refresh();
})();
</script>
