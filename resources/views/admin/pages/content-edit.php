<?php
/**
 * Campo do editor. Imagem e vídeo mostram só a prévia e os botões (o endereço do arquivo fica escondido).
 * $inList = item de lista (pode remover a foto); $default = valor original (botão "Original").
 */
$renderField = static function (string $name, array $f, string $value, string $id, bool $inList = false): string {
    $type = $f['type'] ?? 'text';
    $label = '<label class="ce-label" for="' . e($id) . '">' . e($f['label'] ?? '') . '</label>';
    $hint = !empty($f['hint']) ? '<small class="form-hint">' . e($f['hint']) . '</small>' : '';
    if ($type === 'textarea') {
        $rows = max(2, min(10, (int) ceil(mb_strlen($value) / 80) + 1));
        return '<div class="ce-field">' . $label . '<textarea id="' . e($id) . '" name="' . e($name) . '" class="form-control" rows="' . $rows . '">' . e($value) . '</textarea>' . $hint . '</div>';
    }
    if ($type === 'image' || $type === 'video') {
        $default = (string) ($f['default'] ?? '');
        $isImg = $type === 'image';
        $media = $isImg
            ? '<img data-preview src="' . e($value) . '" alt=""' . ($value === '' ? ' hidden' : '') . '>'
            : '<video data-preview src="' . e($value) . '" muted loop playsinline autoplay' . ($value === '' ? ' hidden' : '') . '></video>';
        $empty = '<div class="ce-media-empty"' . ($value !== '' ? ' hidden' : '') . '>' . ($isImg ? 'Sem foto' : 'Sem vídeo') . '</div>';
        $btns = '<button type="button" class="btn btn-sm btn-primary" data-upload="' . $type . '">' . ($value === '' ? 'Enviar ' : 'Trocar ') . ($isImg ? 'foto' : 'vídeo') . '</button>';
        if ($inList || $default === '') $btns .= '<button type="button" class="btn btn-sm btn-outline" data-clear>Remover</button>';
        if ($default !== '') $btns .= '<button type="button" class="btn btn-sm btn-outline" data-original="' . e($default) . '" title="Voltar para a original">Original</button>';
        return '<div class="ce-field">' . $label . '<div class="ce-media" data-type="' . $type . '">'
            . '<input type="hidden" id="' . e($id) . '" name="' . e($name) . '" value="' . e($value) . '">'
            . '<div class="ce-media-box">' . $media . $empty . '</div><div class="ce-media-btns">' . $btns . '</div></div>' . $hint . '</div>';
    }
    return '<div class="ce-field">' . $label . '<input type="text" id="' . e($id) . '" name="' . e($name) . '" value="' . e($value) . '" class="form-control">' . $hint . '</div>';
};
$blocks = cms_block_order($slug);
?>
<div class="ce-top">
    <a href="/admin/paginas" class="ce-back">← Páginas</a>
    <div class="ce-top-row">
        <h2><?= e($cfg['title']) ?></h2>
        <a href="<?= e($cfg['url']) ?>" target="_blank" rel="noopener" class="btn btn-outline">Ver página no site</a>
    </div>
</div>

<form method="POST" action="/admin/paginas/conteudo/<?= e($slug) ?>" id="cmsForm">
    <?= csrf_field() ?>
    <div class="ce-layout">
        <div class="ce-main">
            <?php $sIdx = 0; foreach ($cfg['sections'] as $sectionTitle => $fields): $sIdx++; ?>
            <details class="ce-card" <?= $sIdx === 1 ? 'open' : '' ?>>
                <summary><span><?= e($sectionTitle) ?></span><span class="ce-chev">▾</span></summary>
                <div class="ce-body">
                <?php foreach ($fields as $name => $f): $id = 'f_' . $name; ?>
                    <?php if (($f['type'] ?? '') === 'list'): $rows = cms_list($slug . '.' . $name); ?>
                    <div class="ce-list" data-list="<?= e($name) ?>">
                        <div class="ce-label"><?= e($f['label']) ?></div>
                        <div class="ce-rows">
                            <?php foreach ($rows as $ri => $row): ?>
                            <div class="ce-row">
                                <div class="ce-row-head"><strong class="ce-row-num">Item <?= $ri + 1 ?></strong>
                                    <span class="ce-row-tools"><button type="button" class="ce-icon" data-move="-1" title="Subir">↑</button><button type="button" class="ce-icon" data-move="1" title="Descer">↓</button><button type="button" class="ce-icon ce-del" data-remove title="Remover">✕</button></span>
                                </div>
                                <?php foreach ($f['fields'] as $sub => $sf): ?>
                                <?= $renderField('cms[' . $name . '][' . $ri . '][' . $sub . ']', $sf, (string) ($row[$sub] ?? ''), $id . '_' . $ri . '_' . $sub, true) ?>
                                <?php endforeach; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <template class="ce-template">
                            <div class="ce-row">
                                <div class="ce-row-head"><strong class="ce-row-num">Novo item</strong>
                                    <span class="ce-row-tools"><button type="button" class="ce-icon" data-move="-1" title="Subir">↑</button><button type="button" class="ce-icon" data-move="1" title="Descer">↓</button><button type="button" class="ce-icon ce-del" data-remove title="Remover">✕</button></span>
                                </div>
                                <?php foreach ($f['fields'] as $sub => $sf): ?>
                                <?= $renderField('cms[' . $name . '][__i__][' . $sub . ']', $sf, '', $id . '___i___' . $sub, true) ?>
                                <?php endforeach; ?>
                            </div>
                        </template>
                        <input type="hidden" name="cms[<?= e($name) ?>][]" value="">
                        <button type="button" class="btn btn-sm btn-outline ce-add" data-add>+ Adicionar</button>
                    </div>
                    <?php else: ?>
                    <?= $renderField('cms[' . $name . ']', $f, cms_raw($slug . '.' . $name), $id) ?>
                    <?php endif; ?>
                <?php endforeach; ?>
                </div>
            </details>
            <?php endforeach; ?>
            <p class="ce-tip">Dica: escreva <strong>**assim**</strong> para deixar em negrito. Campo apagado some do site.</p>
        </div>

        <aside class="ce-side">
            <div class="ce-card ce-sticky">
                <div class="ce-side-title">Ordem das seções</div>
                <p class="ce-side-hint">Use as setas para mudar a ordem. Desmarque para esconder a seção do site.</p>
                <ul class="ce-order" id="ceOrder">
                    <?php foreach ($blocks as $b): ?>
                    <li class="<?= $b['visible'] ? '' : 'is-off' ?>">
                        <input type="hidden" name="__order[]" value="<?= e($b['id']) ?>">
                        <label class="ce-switch"><input type="checkbox" name="__visible[]" value="<?= e($b['id']) ?>" <?= $b['visible'] ? 'checked' : '' ?>><span><?= e($b['label']) ?></span></label>
                        <span class="ce-row-tools"><button type="button" class="ce-icon" data-order="-1" title="Subir">↑</button><button type="button" class="ce-icon" data-order="1" title="Descer">↓</button></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <button type="submit" class="btn btn-primary ce-save">Salvar alterações</button>
                <div class="ce-restore">
                    <span>Restaurar o original:</span>
                    <button type="submit" form="ceReset" name="what" value="texts" class="ce-link" onclick="return confirm('Voltar os textos e fotos desta página para o original?');">textos e fotos</button>
                    <button type="submit" form="ceReset" name="what" value="order" class="ce-link" onclick="return confirm('Voltar a ordem original das seções (e mostrar todas)?');">ordem das seções</button>
                    <button type="submit" form="ceReset" name="what" value="all" class="ce-link" onclick="return confirm('Voltar TUDO desta página para o original?');">tudo</button>
                </div>
            </div>
        </aside>
    </div>
</form>

<form method="POST" action="/admin/paginas/conteudo/<?= e($slug) ?>/restaurar" id="ceReset"><?= csrf_field() ?></form>
<input type="file" id="cmsImageFile" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
<input type="file" id="cmsVideoFile" accept="video/mp4,video/webm" hidden>

<style>
.ce-top{margin-bottom:16px}
.ce-back{font-size:13px;color:#64748b;text-decoration:none}
.ce-top-row{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:4px}
.ce-top-row h2{margin:0;font-size:22px}
.ce-layout{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:18px;align-items:start}
.ce-card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;margin-bottom:12px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
details.ce-card>summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;align-items:center;padding:14px 18px;font-weight:600;font-size:15px;color:#1f2937}
details.ce-card>summary::-webkit-details-marker{display:none}
.ce-chev{color:#94a3b8;transition:transform .2s}
details.ce-card:not([open]) .ce-chev{transform:rotate(-90deg)}
.ce-body{padding:4px 18px 18px;border-top:1px solid #f1f5f9}
.ce-field{margin-top:14px}
.ce-label{display:block;font-size:13px;font-weight:600;color:#475569;margin-bottom:6px}
.ce-media{display:flex;gap:14px;align-items:center;flex-wrap:wrap}
.ce-media-box{width:180px;height:110px;border-radius:8px;background:#f1f5f9;overflow:hidden;display:flex;align-items:center;justify-content:center;border:1px solid #e2e8f0}
.ce-media-box img,.ce-media-box video{width:100%;height:100%;object-fit:cover}
.ce-media-empty{font-size:12px;color:#94a3b8}
.ce-media-btns{display:flex;gap:6px;flex-wrap:wrap}
.ce-list{margin-top:14px}
.ce-row{border:1px solid #e5e7eb;border-radius:10px;padding:10px 14px 14px;margin-bottom:10px;background:#fafbfc}
.ce-row .ce-field{margin-top:10px}
.ce-row-head{display:flex;justify-content:space-between;align-items:center}
.ce-row-num{font-size:13px;color:#334155}
.ce-row-tools{display:flex;gap:4px}
.ce-icon{width:28px;height:28px;border:1px solid #e2e8f0;background:#fff;border-radius:6px;cursor:pointer;font-size:13px;line-height:1;color:#475569}
.ce-icon:hover{background:#f1f5f9}
.ce-del:hover{background:#fee2e2;color:#b91c1c;border-color:#fecaca}
.ce-add{margin-top:2px}
.ce-tip{font-size:12px;color:#94a3b8}
.ce-sticky{position:sticky;top:16px;padding:16px}
.ce-side-title{font-weight:600;font-size:15px;color:#1f2937}
.ce-side-hint{font-size:12px;color:#94a3b8;margin:4px 0 10px}
.ce-order{list-style:none;margin:0 0 14px;padding:0}
.ce-order li{display:flex;justify-content:space-between;align-items:center;gap:6px;padding:7px 8px;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:6px;background:#fff;font-size:13px}
.ce-order li.is-off{opacity:.5;background:#f8fafc}
.ce-switch{display:flex;align-items:center;gap:8px;cursor:pointer;margin:0}
.ce-save{width:100%}
.ce-restore{margin-top:14px;padding-top:12px;border-top:1px solid #f1f5f9;font-size:12px;color:#64748b;display:flex;flex-wrap:wrap;gap:4px 10px}
.ce-restore span{width:100%}
.ce-link{background:none;border:0;padding:0;color:#b91c1c;cursor:pointer;font-size:12px;text-decoration:underline}
@media (max-width:960px){.ce-layout{grid-template-columns:1fr}.ce-side{order:-1}.ce-sticky{position:static}}
@media (max-width:560px){.ce-media-box{width:100%;height:160px}}
</style>

<script>
(function () {
    var form = document.getElementById('cmsForm');
    var token = form.querySelector('input[name="_token"]').value;
    var files = { image: document.getElementById('cmsImageFile'), video: document.getElementById('cmsVideoFile') };
    var targetBox = null;

    function setMedia(box, url) {
        var input = box.querySelector('input[type="hidden"]'), pv = box.querySelector('[data-preview]'), empty = box.querySelector('.ce-media-empty');
        var up = box.querySelector('[data-upload]'), isImg = box.dataset.type === 'image';
        input.value = url;
        pv.src = url; pv.hidden = !url; empty.hidden = !!url;
        up.textContent = (url ? 'Trocar ' : 'Enviar ') + (isImg ? 'foto' : 'vídeo');
    }
    function renumber(list) {
        var name = list.dataset.list;
        list.querySelectorAll('.ce-rows > .ce-row').forEach(function (row, i) {
            row.querySelector('.ce-row-num').textContent = 'Item ' + (i + 1);
            row.querySelectorAll('[name]').forEach(function (el) {
                el.name = el.name.replace(new RegExp('^cms\\[' + name + '\\]\\[[^\\]]*\\]'), 'cms[' + name + '][' + i + ']');
            });
        });
    }
    function move(el, dir) {
        if (dir < 0 && el.previousElementSibling) el.parentNode.insertBefore(el, el.previousElementSibling);
        if (dir > 0 && el.nextElementSibling) el.parentNode.insertBefore(el.nextElementSibling, el);
    }
    form.addEventListener('click', function (ev) {
        var b = ev.target.closest('button'); if (!b || b.type === 'submit') return;
        var list = b.closest('.ce-list'), media = b.closest('.ce-media');
        if (b.hasAttribute('data-add') && list) {
            var html = list.querySelector('.ce-template').innerHTML.replace(/__i__/g, 'n' + Date.now());
            list.querySelector('.ce-rows').insertAdjacentHTML('beforeend', html);
            renumber(list);
        } else if (b.hasAttribute('data-remove') && list) {
            if (confirm('Remover este item?')) { b.closest('.ce-row').remove(); renumber(list); }
        } else if (b.dataset.move && list) {
            move(b.closest('.ce-row'), parseInt(b.dataset.move, 10)); renumber(list);
        } else if (b.dataset.order) {
            move(b.closest('li'), parseInt(b.dataset.order, 10));
        } else if (b.dataset.upload && media) {
            targetBox = media; files[b.dataset.upload].click();
        } else if (b.hasAttribute('data-clear') && media) {
            setMedia(media, '');
        } else if (b.dataset.original !== undefined && media) {
            setMedia(media, b.dataset.original);
        }
    });
    form.addEventListener('change', function (ev) {
        if (ev.target.name === '__visible[]') ev.target.closest('li').classList.toggle('is-off', !ev.target.checked);
    });
    Object.keys(files).forEach(function (type) {
        var input = files[type];
        input.addEventListener('change', function () {
            var f = input.files[0], box = targetBox; if (!f || !box) return;
            var btn = box.querySelector('[data-upload]'), fd = new FormData();
            fd.append(type, f); fd.append('_token', token);
            btn.disabled = true; btn.textContent = 'Enviando...';
            fetch(type === 'image' ? '/admin/paginas/upload-imagem' : '/admin/paginas/upload-video', { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (j) { if (!j.url) { alert(j.error || 'Falha no envio.'); setMedia(box, box.querySelector('input[type="hidden"]').value); return; } setMedia(box, j.url); })
                .catch(function () { alert('Falha no envio. O arquivo pode ser grande demais.'); setMedia(box, box.querySelector('input[type="hidden"]').value); })
                .finally(function () { input.value = ''; btn.disabled = false; });
        });
    });
})();
</script>
