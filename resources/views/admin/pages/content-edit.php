<?php
/** Campo de formulário do editor de conteúdo. $name = nome do input; $f = definição; $value = valor atual. */
$renderField = static function (string $name, array $f, string $value, string $id): string {
    $type = $f['type'] ?? 'text';
    $label = '<label for="' . e($id) . '">' . e($f['label'] ?? '') . '</label>';
    $hint = !empty($f['hint']) ? '<small class="form-hint">' . e($f['hint']) . '</small>' : '';
    if ($type === 'textarea') {
        $rows = max(2, min(12, (int) ceil(mb_strlen($value) / 90) + 1));
        return '<div class="form-group">' . $label . '<textarea id="' . e($id) . '" name="' . e($name) . '" class="form-control" rows="' . $rows . '">' . e($value) . '</textarea>' . $hint . '</div>';
    }
    if ($type === 'image' || $type === 'video') {
        $btn = $type === 'image'
            ? '<button type="button" class="btn btn-outline" data-upload-image="' . e($id) . '">Enviar foto</button>'
            : '<button type="button" class="btn btn-outline" data-upload-video="' . e($id) . '">Enviar vídeo</button>';
        $preview = $type === 'image'
            ? '<img data-preview-for="' . e($id) . '" src="' . e($value) . '" alt="" style="max-width:220px;max-height:120px;margin-top:6px;border-radius:6px;' . ($value === '' ? 'display:none;' : '') . '">'
            : '<video data-preview-for="' . e($id) . '" src="' . e($value) . '" muted loop playsinline controls style="max-width:320px;margin-top:6px;border-radius:6px;' . ($value === '' ? 'display:none;' : '') . '"></video>';
        return '<div class="form-group">' . $label . '<div style="display:flex;gap:8px;"><input type="text" id="' . e($id) . '" name="' . e($name) . '" value="' . e($value) . '" class="form-control" placeholder="/uploads/... ou https://...">' . $btn . '</div>' . $preview . $hint . '</div>';
    }
    return '<div class="form-group">' . $label . '<input type="text" id="' . e($id) . '" name="' . e($name) . '" value="' . e($value) . '" class="form-control">' . $hint . '</div>';
};
?>
<div class="card-header">
    <div>
        <h2><?= e($cfg['title']) ?></h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Dica: <strong>**palavra**</strong> deixa em negrito. Apagar um campo esconde aquele texto (ou volta ao padrão, se for obrigatório no layout).</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="<?= e($cfg['url']) ?>" target="_blank" rel="noopener" class="btn btn-outline">Ver página</a>
        <a href="/admin/paginas/conteudo" class="btn btn-outline">← Outras páginas</a>
    </div>
</div>

<form method="POST" action="/admin/paginas/conteudo/<?= e($slug) ?>" class="admin-form" id="cmsForm">
    <?= csrf_field() ?>
    <?php $sIdx = 0; foreach ($cfg['sections'] as $sectionTitle => $fields): $sIdx++; ?>
    <details class="admin-card cms-section" <?= $sIdx === 1 ? 'open' : '' ?>>
        <summary><h3 style="display:inline;margin:0;"><?= e($sectionTitle) ?></h3></summary>
        <div style="margin-top:14px;">
        <?php foreach ($fields as $name => $f): $id = 'f_' . $name; ?>
            <?php if (($f['type'] ?? '') === 'list'): $rows = cms_list($slug . '.' . $name); ?>
            <div class="form-group cms-list" data-list="<?= e($name) ?>">
                <label><?= e($f['label']) ?></label>
                <div class="cms-rows">
                    <?php foreach ($rows as $ri => $row): ?>
                    <div class="cms-row">
                        <div class="cms-row-head"><strong class="cms-row-num">Item <?= $ri + 1 ?></strong>
                            <span><button type="button" class="btn btn-sm btn-outline" data-move="-1" title="Subir">↑</button>
                            <button type="button" class="btn btn-sm btn-outline" data-move="1" title="Descer">↓</button>
                            <button type="button" class="btn btn-sm btn-danger" data-remove>Remover</button></span>
                        </div>
                        <?php foreach ($f['fields'] as $sub => $sf): ?>
                        <?= $renderField('cms[' . $name . '][' . $ri . '][' . $sub . ']', $sf, (string) ($row[$sub] ?? ''), $id . '_' . $ri . '_' . $sub) ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <template class="cms-template">
                    <div class="cms-row">
                        <div class="cms-row-head"><strong class="cms-row-num">Novo item</strong>
                            <span><button type="button" class="btn btn-sm btn-outline" data-move="-1">↑</button>
                            <button type="button" class="btn btn-sm btn-outline" data-move="1">↓</button>
                            <button type="button" class="btn btn-sm btn-danger" data-remove>Remover</button></span>
                        </div>
                        <?php foreach ($f['fields'] as $sub => $sf): ?>
                        <?= $renderField('cms[' . $name . '][__i__][' . $sub . ']', $sf, '', $id . '___i___' . $sub) ?>
                        <?php endforeach; ?>
                    </div>
                </template>
                <input type="hidden" name="cms[<?= e($name) ?>][]" value="">
                <button type="button" class="btn btn-outline btn-sm" data-add>+ Adicionar item</button>
            </div>
            <?php else: ?>
            <?= $renderField('cms[' . $name . ']', $f, cms_raw($slug . '.' . $name), $id) ?>
            <?php endif; ?>
        <?php endforeach; ?>
        </div>
    </details>
    <?php endforeach; ?>

    <div class="form-actions cms-save-bar">
        <button type="submit" class="btn btn-primary">Salvar alterações</button>
        <a href="<?= e($cfg['url']) ?>" target="_blank" rel="noopener" class="btn btn-outline">Ver página</a>
    </div>
</form>

<form method="POST" action="/admin/paginas/conteudo/<?= e($slug) ?>/restaurar" onsubmit="return confirm('Voltar TODOS os textos desta página para o original? Não dá para desfazer.');" style="margin-top:10px;">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-sm btn-outline" style="color:#b91c1c;">Restaurar textos originais desta página</button>
</form>
<input type="file" id="cmsImageFile" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;">
<input type="file" id="cmsVideoFile" accept="video/mp4,video/webm" style="display:none;">

<style>
.cms-section summary{cursor:pointer;list-style:none}
.cms-section summary::before{content:'▸ ';color:#64748b}
.cms-section[open] summary::before{content:'▾ '}
.cms-row{border:1px solid #e5e7eb;border-radius:8px;padding:12px;margin-bottom:10px;background:#fafafa}
.cms-row-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px;flex-wrap:wrap}
.cms-save-bar{position:sticky;bottom:0;background:#fff;padding:12px 0;border-top:1px solid #e5e7eb;z-index:5}
</style>

<script>
(function () {
    var form = document.getElementById('cmsForm');
    var token = form.querySelector('input[name="_token"]').value;
    var imgInput = document.getElementById('cmsImageFile'), vidInput = document.getElementById('cmsVideoFile');
    var target = null;

    function renumber(list) {
        var name = list.dataset.list;
        list.querySelectorAll('.cms-rows > .cms-row').forEach(function (row, i) {
            row.querySelector('.cms-row-num').textContent = 'Item ' + (i + 1);
            row.querySelectorAll('[name]').forEach(function (el) {
                el.name = el.name.replace(new RegExp('^cms\\[' + name + '\\]\\[[^\\]]*\\]'), 'cms[' + name + '][' + i + ']');
            });
        });
    }
    form.addEventListener('click', function (ev) {
        var b = ev.target.closest('button'); if (!b) return;
        var list = b.closest('.cms-list');
        if (b.hasAttribute('data-add') && list) {
            var html = list.querySelector('.cms-template').innerHTML.replace(/__i__/g, 'n' + Date.now());
            list.querySelector('.cms-rows').insertAdjacentHTML('beforeend', html);
            renumber(list);
        } else if (b.hasAttribute('data-remove') && list) {
            if (confirm('Remover este item?')) { b.closest('.cms-row').remove(); renumber(list); }
        } else if (b.dataset.move && list) {
            var row = b.closest('.cms-row');
            if (b.dataset.move === '-1' && row.previousElementSibling) row.parentNode.insertBefore(row, row.previousElementSibling);
            if (b.dataset.move === '1' && row.nextElementSibling) row.parentNode.insertBefore(row.nextElementSibling, row);
            renumber(list);
        } else if (b.dataset.uploadImage) {
            target = document.getElementById(b.dataset.uploadImage); imgInput.click();
        } else if (b.dataset.uploadVideo) {
            target = document.getElementById(b.dataset.uploadVideo); vidInput.click();
        }
    });
    function upload(input, url, field) {
        var f = input.files[0]; if (!f || !target) return;
        var t = target, fd = new FormData(); fd.append(field, f); fd.append('_token', token);
        var btn = form.querySelector('[data-upload-' + (field === 'image' ? 'image' : 'video') + '="' + t.id + '"]');
        if (btn) { btn.disabled = true; btn.textContent = 'Enviando...'; }
        fetch(url, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j.url) { alert(j.error || 'Falha no envio.'); return; }
                t.value = j.url; t.dispatchEvent(new Event('input'));
            })
            .catch(function () { alert('Falha no envio. O arquivo pode ser grande demais para o servidor.'); })
            .finally(function () { input.value = ''; if (btn) { btn.disabled = false; btn.textContent = field === 'image' ? 'Enviar foto' : 'Enviar vídeo'; } });
    }
    imgInput.addEventListener('change', function () { upload(imgInput, '/admin/paginas/upload-imagem', 'image'); });
    vidInput.addEventListener('change', function () { upload(vidInput, '/admin/paginas/upload-video', 'video'); });
    form.addEventListener('input', function (ev) {
        var el = ev.target; if (!el.id) return;
        var pv = form.querySelector('[data-preview-for="' + el.id + '"]');
        if (pv) { pv.src = el.value; pv.style.display = el.value ? '' : 'none'; }
    });
})();
</script>
