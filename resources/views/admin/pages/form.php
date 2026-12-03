<?php
$isEdit = !empty($page['id']);
$action = $isEdit ? '/admin/paginas/' . (int) $page['id'] . '/editar' : '/admin/paginas/criar';
$val = static fn(string $k) => (string) ($page[$k] ?? '');
?>
<div class="card-header">
    <div>
        <h2><?= $isEdit ? 'Editar página' : 'Nova página' ?></h2>
        <?php if ($isEdit): ?>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Endereço: <a href="/pagina/<?= e($val('slug')) ?>" target="_blank" rel="noopener">/pagina/<?= e($val('slug')) ?></a><?= $val('status') !== 'published' ? ' (rascunho: só abre depois de publicar)' : '' ?></p>
        <?php endif; ?>
    </div>
    <a href="/admin/paginas" class="btn btn-outline">← Voltar</a>
</div>

<?php if (!$migrationReady): ?>
<div class="alert alert-warning">Rode a migration <strong>039_pages_seo.sql</strong> para liberar capa, subtítulo, imagem de compartilhamento, botão de reserva e "não indexar".</div>
<?php endif; ?>

<form method="POST" action="<?= e($action) ?>" class="admin-form" id="pageForm">
    <?= csrf_field() ?>
    <div class="page-form-grid">
        <div>
            <div class="admin-card">
                <div class="form-group">
                    <label>Título *</label>
                    <input type="text" name="title" id="pgTitle" value="<?= e($val('title')) ?>" class="form-control" required placeholder="Ex.: Ilha Saona: guia completo">
                </div>
                <?php if ($migrationReady): ?>
                <div class="form-group">
                    <label>Subtítulo (opcional)</label>
                    <input type="text" name="subtitle" value="<?= e($val('subtitle')) ?>" class="form-control" placeholder="Uma frase curta que aparece abaixo do título">
                </div>
                <?php endif; ?>

                <label>Conteúdo</label>
                <div class="pg-toolbar" id="pgToolbar">
                    <button type="button" data-cmd="formatBlock" data-val="H2" title="Título de seção">T1</button>
                    <button type="button" data-cmd="formatBlock" data-val="H3" title="Subtítulo">T2</button>
                    <button type="button" data-cmd="formatBlock" data-val="P" title="Parágrafo normal">¶</button>
                    <span class="sep"></span>
                    <button type="button" data-cmd="bold" title="Negrito"><b>B</b></button>
                    <button type="button" data-cmd="italic" title="Itálico"><i>I</i></button>
                    <button type="button" data-cmd="underline" title="Sublinhado"><u>U</u></button>
                    <span class="sep"></span>
                    <button type="button" data-cmd="insertUnorderedList" title="Lista">• Lista</button>
                    <button type="button" data-cmd="insertOrderedList" title="Lista numerada">1. Lista</button>
                    <button type="button" data-cmd="justifyCenter" title="Centralizar">Centro</button>
                    <span class="sep"></span>
                    <button type="button" data-act="link" title="Inserir link">🔗 Link</button>
                    <button type="button" data-act="image" title="Inserir imagem">🖼 Imagem</button>
                    <button type="button" data-act="video" title="Inserir vídeo do YouTube/Vimeo">▶ Vídeo</button>
                    <button type="button" data-act="button" title="Botão de destaque">Botão</button>
                    <span class="sep"></span>
                    <button type="button" data-cmd="removeFormat" title="Limpar formatação">Limpar</button>
                    <button type="button" data-act="html" title="Editar o HTML">&lt;/&gt; HTML</button>
                </div>
                <div class="pg-editor" id="pgEditor" contenteditable="true"><?= $val('content') ?></div>
                <textarea name="content" id="pgContent" class="form-control pg-source" style="display:none;"><?= e($val('content')) ?></textarea>
                <input type="file" id="pgImageFile" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;">
                <small class="form-hint">Dica: cole o texto direto do Word/Google Docs. Para trocar uma foto, clique nela e apague (Delete) e insira outra.</small>
            </div>

            <div class="admin-card">
                <h3 style="margin-top:0;">SEO desta página (Google)</h3>
                <div class="form-group">
                    <label>Título no Google <span class="text-muted" id="mtCount"></span></label>
                    <input type="text" name="meta_title" id="pgMetaTitle" value="<?= e($val('meta_title')) ?>" class="form-control" maxlength="255" placeholder="Vazio = usa o título da página">
                    <small class="form-hint">Ideal: até 60 caracteres, com a palavra-chave no começo.</small>
                </div>
                <div class="form-group">
                    <label>Descrição no Google <span class="text-muted" id="mdCount"></span></label>
                    <textarea name="meta_description" id="pgMetaDesc" class="form-control" rows="3" placeholder="Resumo que aparece embaixo do título no Google"><?= e($val('meta_description')) ?></textarea>
                    <small class="form-hint">Ideal: 120 a 160 caracteres.</small>
                </div>
                <?php if ($migrationReady): ?>
                <div class="form-group">
                    <label>Palavra-chave principal</label>
                    <input type="text" name="focus_keyword" id="pgKeyword" value="<?= e($val('focus_keyword')) ?>" class="form-control" placeholder="Ex.: ilha saona">
                    <small class="form-hint" id="kwHint">Só para orientar quem escreve: mostramos se ela aparece no título, descrição e texto.</small>
                </div>
                <div class="form-group">
                    <label>Imagem de compartilhamento (WhatsApp/Facebook)</label>
                    <div style="display:flex;gap:8px;">
                        <input type="text" name="og_image" id="pgOg" value="<?= e($val('og_image')) ?>" class="form-control" placeholder="Vazio = usa a imagem de capa">
                        <button type="button" class="btn btn-outline" data-upload-to="pgOg">Enviar</button>
                    </div>
                </div>
                <div class="form-group">
                    <label>URL canônica (avançado)</label>
                    <input type="text" name="canonical_url" value="<?= e($val('canonical_url')) ?>" class="form-control" placeholder="Deixe vazio na maioria dos casos">
                </div>
                <label class="checkbox-label" style="display:flex;gap:6px;"><input type="checkbox" name="noindex" value="1" <?= !empty($page['noindex']) ? 'checked' : '' ?>> Não mostrar esta página no Google (noindex)</label>
                <?php endif; ?>
                <div class="pg-preview">
                    <div class="pg-preview-url"><?= e(rtrim(site_base_url(), '/')) ?>/pagina/<span id="pvSlug"><?= e($val('slug')) ?></span></div>
                    <div class="pg-preview-title" id="pvTitle"></div>
                    <div class="pg-preview-desc" id="pvDesc"></div>
                </div>
            </div>
        </div>

        <div>
            <div class="admin-card">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="draft" <?= $val('status') !== 'published' ? 'selected' : '' ?>>Rascunho (escondida)</option>
                        <option value="published" <?= $val('status') === 'published' ? 'selected' : '' ?>>Publicada</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Endereço (slug)</label>
                    <input type="text" name="slug" id="pgSlug" value="<?= e($val('slug')) ?>" class="form-control" placeholder="gerado pelo título">
                    <small class="form-hint">Só letras minúsculas, números e hífen. Evite mudar depois de publicada (links antigos quebram).</small>
                </div>
                <div class="form-group">
                    <label>Ordem</label>
                    <input type="number" name="sort_order" value="<?= (int) ($page['sort_order'] ?? 0) ?>" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Salvar página</button>
            </div>
            <?php if ($migrationReady): ?>
            <div class="admin-card">
                <h3 style="margin-top:0;">Imagem de capa</h3>
                <div style="display:flex;gap:8px;">
                    <input type="text" name="cover_image" id="pgCover" value="<?= e($val('cover_image')) ?>" class="form-control" placeholder="/uploads/...">
                    <button type="button" class="btn btn-outline" data-upload-to="pgCover">Enviar</button>
                </div>
                <img id="pgCoverPreview" src="<?= e($val('cover_image')) ?>" alt="" style="max-width:100%;margin-top:8px;border-radius:6px;<?= $val('cover_image') === '' ? 'display:none;' : '' ?>">
                <small class="form-hint">Aparece no topo da página. Tamanho bom: 1600×600.</small>
            </div>
            <div class="admin-card">
                <h3 style="margin-top:0;">Botão no fim da página</h3>
                <div class="form-group">
                    <label>Texto do botão</label>
                    <input type="text" name="cta_text" value="<?= e($val('cta_text')) ?>" class="form-control" placeholder="Ex.: Reservar Ilha Saona">
                </div>
                <div class="form-group">
                    <label>Link do botão</label>
                    <input type="text" name="cta_url" value="<?= e($val('cta_url')) ?>" class="form-control" placeholder="Ex.: /passeios/ilha-saona">
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</form>

<style>
.page-form-grid{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:start}
@media (max-width:900px){.page-form-grid{grid-template-columns:1fr}}
.pg-toolbar{display:flex;flex-wrap:wrap;gap:4px;padding:6px;border:1px solid #d1d5db;border-bottom:0;border-radius:6px 6px 0 0;background:#f8fafc;position:sticky;top:0;z-index:2}
.pg-toolbar button{border:1px solid #d1d5db;background:#fff;border-radius:4px;padding:4px 8px;font-size:13px;cursor:pointer}
.pg-toolbar button:hover{background:#eef2ff}
.pg-toolbar .sep{width:1px;background:#d1d5db;margin:0 2px}
.pg-editor{min-height:380px;border:1px solid #d1d5db;border-radius:0 0 6px 6px;padding:14px;background:#fff;line-height:1.6;overflow:auto}
.pg-editor:focus{outline:2px solid #93c5fd}
.pg-editor img{max-width:100%;height:auto}
.pg-editor iframe{max-width:100%}
.pg-source{min-height:380px;font-family:monospace;font-size:12px;border-radius:0 0 6px 6px}
.pg-preview{margin-top:12px;padding:12px;border:1px dashed #cbd5e1;border-radius:6px;font-family:Arial,sans-serif}
.pg-preview-url{color:#4d5156;font-size:12px;word-break:break-all}
.pg-preview-title{color:#1a0dab;font-size:18px;margin:2px 0}
.pg-preview-desc{color:#4d5156;font-size:13px}
</style>

<script>
(function () {
    var form = document.getElementById('pageForm');
    var editor = document.getElementById('pgEditor');
    var source = document.getElementById('pgContent');
    var fileInput = document.getElementById('pgImageFile');
    var token = form.querySelector('input[name="_token"]').value;
    var htmlMode = false, savedRange = null, uploadTarget = null;

    function saveRange() {
        var sel = window.getSelection();
        if (sel.rangeCount && editor.contains(sel.anchorNode)) savedRange = sel.getRangeAt(0);
    }
    function restoreRange() {
        editor.focus();
        if (savedRange) { var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(savedRange); }
    }
    function insertHtml(html) { restoreRange(); document.execCommand('insertHTML', false, html); }
    function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'); }
    editor.addEventListener('keyup', saveRange);
    editor.addEventListener('mouseup', saveRange);

    document.getElementById('pgToolbar').addEventListener('click', function (ev) {
        var b = ev.target.closest('button'); if (!b) return;
        if (b.dataset.cmd) {
            if (htmlMode) return;
            restoreRange();
            document.execCommand(b.dataset.cmd, false, b.dataset.val ? '<' + b.dataset.val + '>' : null);
            saveRange();
            return;
        }
        var act = b.dataset.act;
        if (act === 'html') {
            htmlMode = !htmlMode;
            if (htmlMode) { source.value = editor.innerHTML; source.style.display = ''; editor.style.display = 'none'; }
            else { editor.innerHTML = source.value; source.style.display = 'none'; editor.style.display = ''; }
            b.classList.toggle('active', htmlMode);
            return;
        }
        if (htmlMode) { alert('Volte para o modo visual (clique em </> HTML) para usar este botão.'); return; }
        if (act === 'link') {
            var url = prompt('Endereço do link (ex.: /passeios/ilha-saona ou https://...)'); if (!url) return;
            var sel = window.getSelection();
            var text = savedRange && !savedRange.collapsed ? savedRange.toString() : prompt('Texto do link', url);
            var ext = /^https?:\/\//i.test(url) && url.indexOf(location.host) === -1;
            insertHtml('<a href="' + esc(url) + '"' + (ext ? ' target="_blank" rel="noopener"' : '') + '>' + esc(text || url) + '</a>');
        } else if (act === 'image') {
            uploadTarget = null; fileInput.click();
        } else if (act === 'video') {
            var v = prompt('Cole o link do vídeo do YouTube ou Vimeo'); if (!v) return;
            var m = v.match(/(?:youtu\.be\/|v=|embed\/|shorts\/)([A-Za-z0-9_-]{11})/), src = null;
            if (m) src = 'https://www.youtube.com/embed/' + m[1];
            var vm = v.match(/vimeo\.com\/(?:video\/)?(\d+)/); if (!src && vm) src = 'https://player.vimeo.com/video/' + vm[1];
            if (!src) { alert('Link não reconhecido. Use um link do YouTube ou Vimeo.'); return; }
            insertHtml('<div class="page-video"><iframe src="' + src + '" title="Vídeo" loading="lazy" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe></div><p><br></p>');
        } else if (act === 'button') {
            var bu = prompt('Link do botão (ex.: /passeios/ilha-saona)'); if (!bu) return;
            var bt = prompt('Texto do botão', 'Reservar agora') || 'Reservar agora';
            insertHtml('<p class="page-cta-inline"><a class="btn btn-primary" href="' + esc(bu) + '">' + esc(bt) + '</a></p><p><br></p>');
        }
    });

    document.querySelectorAll('[data-upload-to]').forEach(function (b) {
        b.addEventListener('click', function () { uploadTarget = document.getElementById(b.dataset.uploadTo); fileInput.click(); });
    });

    fileInput.addEventListener('change', function () {
        var f = fileInput.files[0]; if (!f) return;
        var fd = new FormData(); fd.append('image', f); fd.append('_token', token);
        var target = uploadTarget;
        fetch('/admin/paginas/upload-imagem', { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                fileInput.value = '';
                if (!j.url) { alert(j.error || 'Falha no envio.'); return; }
                if (target) {
                    target.value = j.url;
                    if (target.id === 'pgCover') { var p = document.getElementById('pgCoverPreview'); p.src = j.url; p.style.display = ''; }
                } else {
                    var alt = prompt('Descreva a foto em poucas palavras (ajuda no Google)', '') || '';
                    insertHtml('<p><img src="' + esc(j.url) + '" alt="' + esc(alt) + '" loading="lazy"></p>');
                }
            })
            .catch(function () { fileInput.value = ''; alert('Falha no envio. Tente uma imagem menor.'); });
    });

    var cover = document.getElementById('pgCover');
    if (cover) cover.addEventListener('change', function () { var p = document.getElementById('pgCoverPreview'); p.src = cover.value; p.style.display = cover.value ? '' : 'none'; });

    form.addEventListener('submit', function () { if (!htmlMode) source.value = editor.innerHTML; });

    // Prévia do Google + contadores + checagem da palavra-chave
    var t = document.getElementById('pgTitle'), mt = document.getElementById('pgMetaTitle'), md = document.getElementById('pgMetaDesc'), sl = document.getElementById('pgSlug'), kw = document.getElementById('pgKeyword');
    function slug(s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9\s-]/g, '').trim().replace(/[\s-]+/g, '-'); }
    function update() {
        var title = mt.value || t.value, desc = md.value || (editor.innerText || '').replace(/\s+/g, ' ').trim().slice(0, 160);
        document.getElementById('pvTitle').textContent = title || 'Título da página';
        document.getElementById('pvDesc').textContent = desc || 'Descrição da página';
        document.getElementById('pvSlug').textContent = sl.value || slug(t.value);
        document.getElementById('mtCount').textContent = '(' + (mt.value || t.value).length + '/60)';
        document.getElementById('mdCount').textContent = '(' + md.value.length + '/160)';
        if (kw) {
            var k = kw.value.trim().toLowerCase(), h = document.getElementById('kwHint');
            if (!k) { h.textContent = 'Só para orientar quem escreve: mostramos se ela aparece no título, descrição e texto.'; return; }
            var body = (htmlMode ? source.value : editor.innerText).toLowerCase();
            h.textContent = 'Título: ' + (title.toLowerCase().indexOf(k) > -1 ? '✔' : '✘') + '  ·  Descrição: ' + (md.value.toLowerCase().indexOf(k) > -1 ? '✔' : '✘') + '  ·  Texto: ' + (body.indexOf(k) > -1 ? '✔' : '✘');
        }
    }
    [t, mt, md, sl, kw].forEach(function (el) { if (el) el.addEventListener('input', update); });
    editor.addEventListener('input', update);
    update();
})();
</script>
