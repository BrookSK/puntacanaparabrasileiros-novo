<?php
$isEdit = !empty($trip);
$action = $isEdit ? '/admin/passeios/' . $trip['id'] . '/editar' : '/admin/passeios/criar';
?>

<div class="card-header">
    <h2><?= $isEdit ? 'Editar Passeio' : 'Novo Passeio' ?></h2>
    <?php if ($isEdit): ?>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-left:auto;margin-right:8px;">
        <a href="/admin/passeios/<?= (int)$trip['id'] ?>/precos" class="btn btn-outline">Preços</a>
        <a href="/admin/passeios/<?= (int)$trip['id'] ?>/disponibilidade" class="btn btn-outline">Dias e Horários</a>
    </div>
    <?php endif; ?>
    <a href="/admin/passeios" class="btn btn-back">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
        Voltar para Passeios
    </a>
</div>

<form method="POST" action="<?= $action ?>" enctype="multipart/form-data" class="admin-form">
    <?= csrf_field() ?>
    <div class="admin-grid-2">
        <!-- Coluna Principal -->
        <div>
            <!-- Informações Básicas -->
            <div class="admin-card">
                <div class="admin-card-header"><div class="admin-card-icon admin-card-icon-blue"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 010 20 14.5 14.5 0 010-20"/><path d="M2 12h20"/></svg></div><div><h3>Informações Básicas</h3><p class="admin-card-subtitle">Dados principais do passeio</p></div></div>
                <div class="form-group"><label>Título <span class="required">*</span></label><input type="text" name="title" value="<?= e($trip['title'] ?? '') ?>" class="form-control" placeholder="Ex: Saona Island VIP Tour" required></div>
                <div class="form-row"><div class="form-group col-6"><label>Duração</label><input type="number" name="duration" value="<?= e($trip['duration'] ?? '') ?>" class="form-control" min="1" placeholder="Ex: 8"></div><div class="form-group col-6"><label>Unidade</label><select name="duration_unit" class="form-control"><option value="hours" <?= ($trip['duration_unit'] ?? '') === 'hours' ? 'selected' : '' ?>>Horas</option><option value="days" <?= ($trip['duration_unit'] ?? '') === 'days' ? 'selected' : '' ?>>Dias</option></select></div></div>
                <div class="form-row"><div class="form-group col-6"><label>Mín. Passageiros</label><input type="number" name="min_pax" value="<?= e($trip['min_pax'] ?? '1') ?>" class="form-control" min="1"></div><div class="form-group col-6"><label>Máx. Passageiros</label><input type="number" name="max_pax" value="<?= e($trip['max_pax'] ?? '') ?>" class="form-control" min="1"></div></div>
                <div class="form-group"><label>Descrição Curta</label><textarea name="short_description" class="form-control" rows="3" placeholder="Resumo do passeio"><?= e($trip['short_description'] ?? '') ?></textarea></div>
                <div class="form-group"><label>Descrição Completa</label><textarea name="description" class="form-control" rows="8" placeholder="Descrição detalhada..."><?= e($trip['description'] ?? '') ?></textarea></div>
                <div class="form-group"><label>Ponto de Encontro</label><input type="text" name="meeting_point" value="<?= e($trip['meeting_point'] ?? '') ?>" class="form-control" placeholder="Ex: Lobby do hotel"></div>
                <div class="form-row">
                    <div class="form-group col-6"><label>Saída do hotel — De</label><input type="time" name="departure_time_start" value="<?= e(substr((string)($trip['departure_time_start'] ?? ''), 0, 5)) ?>" class="form-control"></div>
                    <div class="form-group col-6"><label>Saída do hotel — Até</label><input type="time" name="departure_time_end" value="<?= e(substr((string)($trip['departure_time_end'] ?? ''), 0, 5)) ?>" class="form-control"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-6"><label>Retorno ao hotel — De</label><input type="time" name="return_time_start" value="<?= e(substr((string)($trip['return_time_start'] ?? ''), 0, 5)) ?>" class="form-control"></div>
                    <div class="form-group col-6"><label>Retorno ao hotel — Até</label><input type="time" name="return_time_end" value="<?= e(substr((string)($trip['return_time_end'] ?? ''), 0, 5)) ?>" class="form-control"></div>
                </div>
                <small class="form-hint" style="display:block;margin:-6px 0 12px;">Informe a janela operacional (ex.: saída entre 07:00 e 08:00). Deixe "Até" em branco para mostrar só um horário.</small>
                <div class="form-group"><label>Disponibilidade</label><input type="text" name="availability_info" value="<?= e($trip['availability_info'] ?? '') ?>" class="form-control" placeholder="Ex: Sujeita a quórum, capacidade e clima"><small class="form-hint">Deixe em branco para usar o texto padrão "Sujeita a quórum, capacidade e clima".</small></div>
                <div class="form-group"><label>Notas Importantes</label><textarea name="important_notes" class="form-control" rows="3" placeholder="Informações importantes..."><?= e($trip['important_notes'] ?? '') ?></textarea></div>
            </div>

            <!-- Detalhes do passeio (cards de destaque abaixo do título) -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="admin-card-icon" style="background:#dcfce7;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1B6F00" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    </div>
                    <div><h3>Detalhes do passeio</h3><p class="admin-card-subtitle">Informações curtas destacadas logo abaixo do título (ex.: Guia em português, Transfer incluído, Almoço buffet). Independente do Roteiro.</p></div>
                </div>
                <div class="form-group">
                    <div id="detailhighlights-list" class="repeater-list">
                        <?php
                        $detailHighlights = $isEdit && !empty($trip['detail_highlights']) ? json_decode($trip['detail_highlights'], true) : [];
                        if (!is_array($detailHighlights) || empty($detailHighlights)) $detailHighlights = [''];
                        foreach ($detailHighlights as $dh): ?>
                        <div class="repeater-item"><input type="text" name="detail_highlights[]" value="<?= e($dh) ?>" class="form-control" placeholder="Ex: Guia em português"><button type="button" class="btn btn-sm btn-danger repeater-remove">&times;</button></div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline" onclick="addRepeater('detailhighlights-list', 'detail_highlights[]', 'Ex: Guia em português')">+ Adicionar</button>
                    <small class="form-hint">Deixe em branco para esconder essa área. Esses itens NÃO vêm do Roteiro — são cadastrados aqui.</small>
                </div>
            </div>

            <!-- Vídeo YouTube -->
            <div class="admin-card">
                <div class="admin-card-header"><div class="admin-card-icon admin-card-icon-blue"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg></div><div><h3>Vídeo do Passeio</h3><p class="admin-card-subtitle">Link do YouTube para exibir na página do passeio</p></div></div>
                <div class="form-group"><label>URL do YouTube</label>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <input type="url" name="youtube_url" id="youtubeUrlInput" value="<?= e($trip['youtube_url'] ?? '') ?>" class="form-control" placeholder="https://www.youtube.com/watch?v=XXXXXXXXX" style="flex:1;">
                        <button type="button" class="btn btn-sm btn-primary" id="addYoutubeBtn" style="white-space:nowrap;">+ Adicionar Vídeo</button>
                    </div>
                    <small style="color:#6b7280;">Cole o link do vídeo e clique em "Adicionar Vídeo"</small>
                    <div id="youtubeThumbnail" style="margin-top:12px;<?= empty($trip['youtube_url']) ? 'display:none;' : '' ?>">
                        <?php
                        $ytId = '';
                        if (!empty($trip['youtube_url'])) {
                            if (preg_match('/[?&]v=([^&]+)/', $trip['youtube_url'], $m)) $ytId = $m[1];
                            elseif (preg_match('/youtu\.be\/([^?]+)/', $trip['youtube_url'], $m)) $ytId = $m[1];
                            elseif (preg_match('/embed\/([^?]+)/', $trip['youtube_url'], $m)) $ytId = $m[1];
                        }
                        ?>
                        <div style="position:relative;display:inline-block;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb;">
                            <img id="ytThumb" src="<?= $ytId ? 'https://img.youtube.com/vi/' . e($ytId) . '/mqdefault.jpg' : '' ?>" alt="Thumbnail" style="width:240px;height:135px;object-fit:cover;display:block;">
                            <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:40px;height:40px;background:rgba(0,0,0,0.7);border-radius:50%;display:flex;align-items:center;justify-content:center;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="#fff"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                            </div>
                            <button type="button" id="removeYoutubeBtn" style="position:absolute;top:6px;right:6px;background:#dc2626;color:#fff;border:none;border-radius:50%;width:22px;height:22px;font-size:14px;cursor:pointer;display:flex;align-items:center;justify-content:center;">&times;</button>
                        </div>
                    </div>
                </div>
                <script>
                document.getElementById('addYoutubeBtn')?.addEventListener('click', function() {
                    var url = document.getElementById('youtubeUrlInput').value.trim();
                    if (!url) { alert('Cole um link do YouTube primeiro.'); return; }
                    var ytId = '';
                    var m = url.match(/[?&]v=([^&]+)/) || url.match(/youtu\.be\/([^?]+)/) || url.match(/embed\/([^?]+)/);
                    if (m) ytId = m[1];
                    if (!ytId) { alert('Link inválido. Use um link do YouTube válido.'); return; }
                    document.getElementById('ytThumb').src = 'https://img.youtube.com/vi/' + ytId + '/mqdefault.jpg';
                    document.getElementById('youtubeThumbnail').style.display = 'block';
                });
                document.getElementById('removeYoutubeBtn')?.addEventListener('click', function() {
                    document.getElementById('youtubeUrlInput').value = '';
                    document.getElementById('youtubeThumbnail').style.display = 'none';
                });
                </script>
            </div>

            <!-- FAQs por Passeio -->
            <div class="admin-card">
                <div class="admin-card-header"><div class="admin-card-icon admin-card-icon-orange"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div><div><h3>FAQ do Passeio</h3><p class="admin-card-subtitle">Perguntas frequentes específicas deste passeio</p></div></div>
                <div id="faqsList">
                    <?php
                    $faqs = json_decode($trip['faqs'] ?? '[]', true) ?: [];
                    if (empty($faqs)) $faqs = [['question' => '', 'answer' => '']];
                    foreach ($faqs as $fi => $faq):
                    ?>
                    <div class="faq-item-admin" style="padding:14px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:10px;">
                        <div class="form-group" style="margin-bottom:8px;"><label>Pergunta</label><input type="text" name="faqs[<?= $fi ?>][question]" value="<?= e($faq['question'] ?? '') ?>" class="form-control" placeholder="Ex: Preciso saber nadar?"></div>
                        <div class="form-group" style="margin-bottom:0;"><label>Resposta</label><textarea name="faqs[<?= $fi ?>][answer]" class="form-control" rows="2" placeholder="Resposta..."><?= e($faq['answer'] ?? '') ?></textarea></div>
                        <?php if ($fi > 0): ?><button type="button" class="btn btn-sm btn-danger" style="margin-top:8px;" onclick="this.closest('.faq-item-admin').remove()">Remover</button><?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-outline" id="addFaqBtn">+ Adicionar Pergunta</button>
            </div>

            <!-- Categorias - Multi-select com pesquisa v2 -->
            <div class="admin-card">
                <div class="admin-card-header"><div class="admin-card-icon admin-card-icon-green"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg></div><div><h3>Categorias</h3><p class="admin-card-subtitle">Selecione as categorias deste passeio</p></div></div>
                <div class="multiselect-wrapper" id="categoriesSelect">
                    <div class="multiselect-selected" id="categoriesSelected">
                        <?php
                        $selectedCats = $tripCategories ?? [];
                        foreach ($categories as $cat):
                            if (in_array($cat['id'], $selectedCats)):
                        ?>
                        <span class="multiselect-tag" data-value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?><button type="button" class="multiselect-tag-remove" onclick="removeCategory(this, <?= (int)$cat['id'] ?>)">&times;</button></span>
                        <?php endif; endforeach; ?>
                    </div>
                    <input type="text" class="multiselect-search" id="categoriesSearch" placeholder="Buscar categorias..." autocomplete="off">
                    <div class="multiselect-dropdown" id="categoriesDropdown">
                        <?php foreach ($categories as $cat): ?>
                        <label class="multiselect-option <?= in_array($cat['id'], $selectedCats) ? 'selected' : '' ?>" data-value="<?= (int)$cat['id'] ?>" data-name="<?= e(mb_strtolower($cat['name'])) ?>">
                            <input type="checkbox" name="categories[]" value="<?= (int)$cat['id'] ?>" <?= in_array($cat['id'], $selectedCats) ? 'checked' : '' ?>>
                            <span><?= e($cat['name']) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Documentos Extras -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="admin-card-icon" style="background:#fef3c7;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </div>
                    <div>
                        <h3>Documentos Extras</h3>
                        <p class="admin-card-subtitle">Documentos que o cliente receberá ao reservar (termos, formulários, etc.)</p>
                    </div>
                </div>

                <!-- Documentos existentes -->
                <?php
                $existingDocs = ($isEdit && !empty($trip['documents'])) ? json_decode($trip['documents'], true) : [];
                ?>
                <?php if (!empty($existingDocs)): ?>
                <div id="docs-current" style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
                    <?php foreach ($existingDocs as $idx => $doc): ?>
                    <div class="doc-item" style="display:flex;align-items:center;gap:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" style="flex-shrink:0;"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <span style="flex:1;font-size:13px;color:#334155;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($doc['name'] ?? basename($doc['path'] ?? '')) ?></span>
                        <span style="font-size:11px;color:#94a3b8;text-transform:uppercase;"><?= e(strtoupper($doc['type'] ?? '')) ?></span>
                        <input type="hidden" name="docs_existing[]" value="<?= e(json_encode($doc)) ?>">
                        <button type="button" onclick="this.closest('.doc-item').remove()" style="background:#ef4444;color:#fff;border:none;border-radius:50%;width:22px;height:22px;font-size:13px;cursor:pointer;display:flex;align-items:center;justify-content:center;">&times;</button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Upload novos documentos -->
                <label for="docFiles" class="btn btn-outline" style="cursor:pointer;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    Adicionar Documentos
                </label>
                <input type="file" name="doc_files[]" id="docFiles" multiple accept=".pdf,.png,.jpg,.jpeg,.gif,.webp,.doc,.docx,.xls,.xlsx" style="display:none;" onchange="previewDocFiles(this)">
                <p style="font-size:10px;color:#94a3b8;margin-top:6px;">PDF, PNG, JPG, DOC, XLS — Máx. 10MB cada</p>
                <div id="docPreviews" style="display:flex;flex-direction:column;gap:6px;margin-top:10px;"></div>
            </div>

            <!-- Inclui / Não Inclui -->
            <div class="admin-card">
                <div class="admin-card-header"><div class="admin-card-icon admin-card-icon-blue"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div><div><h3>O que Inclui / Não Inclui</h3><p class="admin-card-subtitle">Itens inclusos e não inclusos</p></div></div>
                <div class="form-group"><label>Inclui</label><div id="includes-list" class="repeater-list"><?php $includes = $isEdit && !empty($trip['includes']) ? json_decode($trip['includes'], true) : ['']; foreach ($includes as $inc): ?><div class="repeater-item"><input type="text" name="includes[]" value="<?= e($inc) ?>" class="form-control" placeholder="Ex: Almoço incluso"><button type="button" class="btn btn-sm btn-danger repeater-remove">&times;</button></div><?php endforeach; ?></div><button type="button" class="btn btn-sm btn-outline" onclick="addRepeater('includes-list', 'includes[]', 'Ex: Almoço incluso')">+ Adicionar</button></div>
                <div class="form-group"><label>Não Inclui</label><div id="excludes-list" class="repeater-list"><?php $excludes = $isEdit && !empty($trip['excludes']) ? json_decode($trip['excludes'], true) : ['']; foreach ($excludes as $exc): ?><div class="repeater-item"><input type="text" name="excludes[]" value="<?= e($exc) ?>" class="form-control" placeholder="Ex: Bebidas alcoólicas"><button type="button" class="btn btn-sm btn-danger repeater-remove">&times;</button></div><?php endforeach; ?></div><button type="button" class="btn btn-sm btn-outline" onclick="addRepeater('excludes-list', 'excludes[]', 'Ex: Bebidas alcoólicas')">+ Adicionar</button></div>
                <div class="form-group"><label>O que levar</label><div id="whattobring-list" class="repeater-list"><?php $whatToBring = $isEdit && !empty($trip['what_to_bring']) ? json_decode($trip['what_to_bring'], true) : ['']; if (!is_array($whatToBring) || empty($whatToBring)) $whatToBring = ['']; foreach ($whatToBring as $wtb): ?><div class="repeater-item"><input type="text" name="what_to_bring[]" value="<?= e($wtb) ?>" class="form-control" placeholder="Ex: Protetor solar"><button type="button" class="btn btn-sm btn-danger repeater-remove">&times;</button></div><?php endforeach; ?></div><button type="button" class="btn btn-sm btn-outline" onclick="addRepeater('whattobring-list', 'what_to_bring[]', 'Ex: Protetor solar')">+ Adicionar</button><small class="form-hint">Itens que o cliente deve levar neste passeio (ex.: Roupa de banho, Protetor solar, Repelente). Específico por passeio.</small></div>
                <div class="form-group"><label>Ideal para</label><div id="idealfor-list" class="repeater-list"><?php $idealFor = $isEdit && !empty($trip['ideal_for']) ? json_decode($trip['ideal_for'], true) : ['']; foreach ($idealFor as $if): ?><div class="repeater-item"><input type="text" name="ideal_for[]" value="<?= e($if) ?>" class="form-control" placeholder="Ex: Casais"><button type="button" class="btn btn-sm btn-danger repeater-remove">&times;</button></div><?php endforeach; ?></div><button type="button" class="btn btn-sm btn-outline" onclick="addRepeater('idealfor-list', 'ideal_for[]', 'Ex: Casais')">+ Adicionar</button><small class="form-hint">Perfis exibidos como etiquetas na página (ex.: Casais, Famílias, Grupos de amigos).</small></div>
            </div>

            <!-- Roteiro / Itinerário -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="admin-card-icon" style="background:#dcfce7;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1B6F00" stroke-width="2"><circle cx="12" cy="10" r="3"/><path d="M12 2a8 8 0 00-8 8c0 5.4 8 12 8 12s8-6.6 8-12a8 8 0 00-8-8z"/></svg>
                    </div>
                    <div><h3>Roteiro</h3><p class="admin-card-subtitle">Etapas do passeio, em ordem. Para mostrar um horário/duração no card, comece a descrição com ele seguido de "|" — ex.: "7h00 – 8h00 | Busca no hotel...".</p></div>
                </div>
                <!-- Sentinela: garante que a chave "itinerary" sempre chegue ao POST,
                     permitindo salvar um roteiro vazio (apagar todas as etapas). -->
                <input type="hidden" name="itinerary[__sentinel__]" value="1">
                <div id="itinerary-list" class="itinerary-list">
                    <?php
                    $itineraryItems = ($isEdit && !empty($itinerary)) ? $itinerary : [];
                    ?>
                    <?php if (!empty($itineraryItems)): ?>
                    <?php foreach ($itineraryItems as $idx => $step): ?>
                    <div class="itinerary-item">
                        <span class="itinerary-num"><?= $idx + 1 ?></span>
                        <div class="itinerary-fields">
                            <div class="form-row">
                                <div class="form-group col-3"><input type="time" name="itinerary[<?= $idx ?>][step_time]" value="<?= e(substr((string)($step['step_time'] ?? ''), 0, 5)) ?>" class="form-control" title="Horário da etapa (opcional)"></div>
                                <div class="form-group col-9"><input type="text" name="itinerary[<?= $idx ?>][title]" value="<?= e($step['title'] ?? '') ?>" class="form-control" placeholder="Título da etapa — ex.: Saída do hotel"></div>
                            </div>
                            <textarea name="itinerary[<?= $idx ?>][description]" class="form-control" rows="2" placeholder="Descrição da etapa"><?= e($step['description'] ?? '') ?></textarea>
                        </div>
                        <button type="button" class="btn btn-sm btn-danger itinerary-remove" title="Remover etapa">&times;</button>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-outline" id="addItineraryBtn">+ Adicionar etapa</button>
            </div>

            <!-- Tabela de Preços por Grupo -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="admin-card-icon" style="background:#dbeafe;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
                    </div>
                    <div>
                        <h3>Tabela de Preços por Grupo</h3>
                        <p class="admin-card-subtitle">Preço fixo total por número de passageiros (não multiplicativo)</p>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:16px;">
                    <label class="checkbox-label"><input type="checkbox" name="group_pricing_enabled" id="groupPricingEnabled" <?= !empty($trip['group_pricing_enabled']) ? 'checked' : '' ?>> Ativar tabela de preços por grupo</label>
                    <small style="display:block;color:#6b7280;margin-top:4px;">Quando ativo, o preço dos adultos será o valor fixo definido abaixo de acordo com o número de adultos. Crianças e infantis mantêm preço por pessoa.</small>
                </div>
                <div id="groupPricingSection" style="<?= empty($trip['group_pricing_enabled']) ? 'display:none;' : '' ?>">
                    <div id="groupPricingList">
                        <?php
                        $groupPricing = ($isEdit && !empty($trip['group_pricing'])) ? json_decode($trip['group_pricing'], true) : [];
                        if (empty($groupPricing)) $groupPricing = [['pax' => '1', 'price' => '']];
                        foreach ($groupPricing as $gpi => $gp):
                        ?>
                        <div class="group-pricing-item" style="display:flex;align-items:center;gap:12px;padding:12px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:8px;">
                            <div style="flex:0 0 120px;">
                                <label style="font-size:12px;font-weight:600;color:#475569;">Adultos</label>
                                <input type="number" name="group_pricing[<?= $gpi ?>][pax]" value="<?= e($gp['pax'] ?? '') ?>" class="form-control" min="1" max="50" placeholder="Qtd">
                            </div>
                            <div style="flex:1;">
                                <label style="font-size:12px;font-weight:600;color:#475569;">Preço Total (USD)</label>
                                <input type="number" name="group_pricing[<?= $gpi ?>][price]" value="<?= e($gp['price'] ?? '') ?>" class="form-control" min="0" step="0.01" placeholder="Ex: 120.00">
                            </div>
                            <?php if ($gpi > 0): ?>
                            <button type="button" class="btn btn-sm btn-danger" style="margin-top:18px;" onclick="this.closest('.group-pricing-item').remove();">&times;</button>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-outline" id="addGroupPricingBtn" style="margin-top:4px;">+ Adicionar Faixa</button>
                    <p style="font-size:11px;color:#94a3b8;margin-top:8px;">Ex: 1 adulto = US$70, 2 adultos = US$120, 3 adultos = US$160. Crianças e infantis somam separadamente pelo preço por pessoa.</p>
                </div>
            </div>

            <!-- Pacotes por Composição -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="admin-card-icon" style="background:#fce7f3;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#db2777" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="23 7 16 12 16 2 23 7"/><line x1="1" y1="20" x2="23" y2="20"/><line x1="1" y1="23" x2="23" y2="23"/></svg>
                    </div>
                    <div>
                        <h3>Pacotes por Composição</h3>
                        <p class="admin-card-subtitle">Defina opções de passeio baseadas na quantidade de pessoas e veículos</p>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:16px;">
                    <label class="checkbox-label"><input type="checkbox" name="composition_pricing_enabled" id="compositionPricingEnabled" <?= !empty($trip['composition_pricing_enabled']) ? 'checked' : '' ?>> Ativar pacotes por composição</label>
                    <small style="display:block;color:#6b7280;margin-top:4px;">O cliente escolhe o pacote na reserva. Cada opção tem seu próprio preço.</small>
                </div>
                <div id="compositionPricingSection" style="<?= empty($trip['composition_pricing_enabled'] ?? null) ? 'display:none;' : '' ?>">
                    <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:12px 16px;margin-bottom:16px;">
                        <p style="margin:0;font-size:13px;color:#1e40af;line-height:1.5;"><strong>Como funciona:</strong> Cadastre uma opção para cada combinação possível. O sistema filtra automaticamente pelo total de pessoas na reserva.</p>
                        <p style="margin:6px 0 0;font-size:12px;color:#3b82f6;">Exemplo: Para um passeio de Buggy com 2 pessoas, cadastre: "2 pessoas em 1 Buggy" e "1 pessoa por Buggy (2 buggies)".</p>
                    </div>
                    <div id="compositionPackagesList" style="max-height:340px;overflow-y:auto;padding-right:4px;">
                        <?php
                        $compPkgs = $compositionPackages ?? [];
                        if (empty($compPkgs)) $compPkgs = [['label' => '', 'pax' => '', 'units' => '1', 'unit_label' => '', 'pax_per_unit' => '', 'price' => '']];
                        foreach ($compPkgs as $cpi => $cp):
                        ?>
                        <div class="composition-pkg-item" style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:10px;box-shadow:0 1px 3px rgba(0,0,0,0.04);overflow:hidden;">
                            <div class="comp-pkg-header" style="display:flex;align-items:center;gap:8px;padding:12px 16px;cursor:pointer;background:#f8fafc;" onclick="toggleCompPkg(this)">
                                <span style="width:24px;height:24px;background:#f0fdf4;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#166534;flex-shrink:0;"><?= $cpi + 1 ?></span>
                                <span class="comp-pkg-title" style="font-size:13px;font-weight:600;color:#334155;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= !empty($cp['label']) ? e($cp['label']) : 'Opção ' . ($cpi + 1) ?></span>
                                <?php if ($cpi > 0): ?>
                                <button type="button" class="btn btn-sm btn-danger" style="font-size:11px;padding:4px 10px;flex-shrink:0;" onclick="event.stopPropagation();this.closest('.composition-pkg-item').remove();"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" style="vertical-align:middle;"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
                                <?php endif; ?>
                                <svg class="comp-pkg-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.5" style="flex-shrink:0;transition:transform .2s;<?= $cpi === 0 ? 'transform:rotate(180deg);' : '' ?>"><polyline points="6 9 12 15 18 9"/></svg>
                            </div>
                            <div class="comp-pkg-body" style="padding:16px 18px;border-top:1px solid #e5e7eb;<?= $cpi === 0 ? '' : 'display:none;' ?>">
                                <div class="form-group" style="margin-bottom:12px;">
                                    <label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>Nome da opção (o que o cliente vai ver)</label>
                                    <input type="text" name="composition_packages[<?= $cpi ?>][label]" value="<?= e($cp['label'] ?? '') ?>" class="form-control comp-label-input" placeholder="Ex: 2 pessoas em 1 Buggy, ou 1 pessoa por Buggy">
                                </div>
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>Total de pessoas</label>
                                        <input type="number" name="composition_packages[<?= $cpi ?>][pax]" value="<?= e($cp['pax'] ?? '') ?>" class="form-control" min="1" placeholder="Ex: 2">
                                        <small style="color:#94a3b8;font-size:11px;">Pra quantas pessoas é essa opção?</small>
                                    </div>
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>Preço total (USD)</label>
                                        <input type="number" name="composition_packages[<?= $cpi ?>][price]" value="<?= e($cp['price'] ?? '') ?>" class="form-control" min="0" step="0.01" placeholder="Ex: 120.00">
                                        <small style="color:#94a3b8;font-size:11px;">Quanto custa essa opção?</small>
                                    </div>
                                </div>
                                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><path d="M14 16H9m10 0h3v-3.15a1 1 0 00-.84-.99L16 11l-2.7-3.6a1 1 0 00-.8-.4H5.24a2 2 0 00-1.8 1.1l-.8 1.63A6 6 0 002 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>Qtd de veículos</label>
                                        <input type="number" name="composition_packages[<?= $cpi ?>][units]" value="<?= e($cp['units'] ?? '1') ?>" class="form-control" min="1" placeholder="1">
                                        <small style="color:#94a3b8;font-size:11px;">Quantos buggies/veículos?</small>
                                    </div>
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>Nome do veículo</label>
                                        <input type="text" name="composition_packages[<?= $cpi ?>][unit_label]" value="<?= e($cp['unit_label'] ?? '') ?>" class="form-control" placeholder="Ex: Buggy">
                                        <small style="color:#94a3b8;font-size:11px;">Buggy, Quadriciclo, etc.</small>
                                    </div>
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>Pessoas por veículo</label>
                                        <input type="number" name="composition_packages[<?= $cpi ?>][pax_per_unit]" value="<?= e($cp['pax_per_unit'] ?? '') ?>" class="form-control" min="1" placeholder="Opcional">
                                        <small style="color:#94a3b8;font-size:11px;">Quantas em cada veículo?</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-outline" id="addCompositionPkgBtn" style="margin-top:4px;">+ Adicionar Opção</button>
                </div>
            </div>

            <!-- Acompanhantes -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="admin-card-icon" style="background:#e0e7ff;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                    </div>
                    <div>
                        <h3>Acompanhantes</h3>
                        <p class="admin-card-subtitle">Configurar opção de acompanhante com preço e regras para este passeio</p>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:16px;">
                    <label class="checkbox-label"><input type="checkbox" name="companion_enabled" id="companionEnabled" <?= !empty($trip['companion_enabled']) ? 'checked' : '' ?>> Permitir acompanhantes neste passeio</label>
                    <small style="display:block;color:#6b7280;margin-top:4px;">Quando ativo, o cliente pode adicionar acompanhantes com preço diferenciado.</small>
                </div>
                <div id="companionSection" style="<?= empty($trip['companion_enabled']) ? 'display:none;' : '' ?>">
                    <div class="form-row" style="grid-template-columns: 1fr 1fr; gap:14px;">
                        <div class="form-group">
                            <label>Nome da opção</label>
                            <input type="text" name="companion_label" value="<?= e($trip['companion_label'] ?? 'Acompanhante') ?>" class="form-control" placeholder="Ex: Acompanhante, Espectador, Observador">
                            <small style="color:#94a3b8;">Como será chamado no site (ex: "Acompanhante")</small>
                        </div>
                        <div class="form-group">
                            <label>Preço por Acompanhante (USD)</label>
                            <input type="number" name="companion_price" value="<?= e($trip['companion_price'] ?? '') ?>" class="form-control" min="0" step="0.01" placeholder="Ex: 25.00">
                            <small style="color:#94a3b8;">Valor cobrado por cada acompanhante</small>
                        </div>
                    </div>
                    <div class="form-row" style="grid-template-columns: 1fr 1fr; gap:14px;">
                        <div class="form-group">
                            <label>Máx. acompanhantes por participante</label>
                            <input type="number" name="companion_max_per_participant" value="<?= e($trip['companion_max_per_participant'] ?? '') ?>" class="form-control" min="1" placeholder="Ex: 1 (deixe vazio = sem limite)">
                            <small style="color:#94a3b8;">Quantos acompanhantes cada participante pode levar</small>
                        </div>
                        <div class="form-group">
                            <label>Máx. total de acompanhantes</label>
                            <input type="number" name="companion_max_total" value="<?= e($trip['companion_max_total'] ?? '') ?>" class="form-control" min="1" placeholder="Ex: 5 (deixe vazio = sem limite)">
                            <small style="color:#94a3b8;">Limite total de acompanhantes por reserva</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Descrição / Regras</label>
                        <textarea name="companion_description" class="form-control" rows="2" placeholder="Ex: Acompanhante não participa da atividade, apenas observa. Inclui transporte e acesso ao local."><?= e($trip['companion_description'] ?? '') ?></textarea>
                        <small style="color:#94a3b8;">Informação exibida ao cliente sobre o que o acompanhante inclui</small>
                    </div>
                </div>
            </div>

            <!-- Pacotes -->
            <div class="admin-card">
                <div class="admin-card-header"><div class="admin-card-icon admin-card-icon-orange"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/></svg></div><div><h3>Pacotes</h3><p class="admin-card-subtitle">Pacotes de preço disponíveis</p></div></div>
                <div id="packages-list"><?php $pkgs = $packages ?? [['title' => '', 'description' => '', 'categories' => []]]; foreach ($pkgs as $i => $pkg): ?><div class="package-item card-inner"><div class="form-row"><div class="form-group col-6"><label>Nome <span class="required">*</span></label><input type="text" name="packages[<?= $i ?>][title]" value="<?= e($pkg['title'] ?? '') ?>" class="form-control package-title-input"></div><div class="form-group col-6"><label>Descrição</label><input type="text" name="packages[<?= $i ?>][description]" value="<?= e($pkg['description'] ?? '') ?>" class="form-control"></div></div><div class="form-group"><label>Categorias de Viajante</label><input type="hidden" name="packages[<?= $i ?>][categories_present]" value="1"><div class="checkbox-grid"><?php foreach ($travelerCategories as $tc): ?><label class="checkbox-label"><input type="checkbox" name="packages[<?= $i ?>][categories][]" value="<?= (int)$tc['id'] ?>" <?= in_array($tc['id'], array_column($pkg['categories'] ?? [], 'traveler_category_id')) ? 'checked' : '' ?>> <?= e($tc['name']) ?></label><?php endforeach; ?></div></div><button type="button" class="btn btn-sm btn-danger repeater-remove" style="margin-top:4px;">&times; Remover Pacote</button></div><?php endforeach; ?></div>
                <button type="button" class="btn btn-outline" id="addPackageBtn">+ Adicionar Pacote</button>
            </div>

            <!-- Passeios relacionados (escolha manual) -->
            <?php $relSel = !empty($trip['related_trip_ids']) ? array_map('intval', (array) json_decode((string) $trip['related_trip_ids'], true)) : []; ?>
            <div class="admin-card">
                <div class="admin-card-header"><div class="admin-card-icon admin-card-icon-blue"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg></div><div><h3>Passeios relacionados</h3><p class="admin-card-subtitle">Aparecem em "Passeios relacionados que podem te interessar" na página deste passeio (até 4).</p></div></div>
                <?php if (empty($relatedFeatureReady)): ?>
                <p class="text-muted" style="font-size:13px;">Disponível depois que a equipe técnica atualizar o banco (migration 037).</p>
                <?php else: ?>
                <input type="hidden" name="related_present" value="1">
                <input type="text" class="form-control" id="relatedFilter" placeholder="Digite para filtrar os passeios..." style="margin-bottom:8px;">
                <div id="relatedList" style="max-height:240px;overflow:auto;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;">
                    <?php foreach (($allTrips ?? []) as $rt): ?>
                    <label class="checkbox-label related-opt" style="display:flex;margin:4px 0;"><input type="checkbox" name="related_trip_ids[]" value="<?= (int)$rt['id'] ?>" <?= in_array((int)$rt['id'], $relSel, true) ? 'checked' : '' ?>> <?= e($rt['title']) ?><?= $rt['status'] !== 'published' ? ' <small class="text-muted">(não publicado)</small>' : '' ?></label>
                    <?php endforeach; ?>
                </div>
                <small class="form-hint">Marque até 4. Nenhum marcado = o site escolhe sozinho passeios da mesma categoria. Passeios não publicados não aparecem no site.</small>
                <script>
                (function(){
                    var f = document.getElementById('relatedFilter');
                    f.addEventListener('input', function(){
                        var q = f.value.toLowerCase();
                        document.querySelectorAll('#relatedList .related-opt').forEach(function(l){ l.style.display = l.textContent.toLowerCase().indexOf(q) !== -1 ? 'flex' : 'none'; });
                    });
                    document.getElementById('relatedList').addEventListener('change', function(e){
                        if (document.querySelectorAll('#relatedList input:checked').length > 4) { e.target.checked = false; alert('Escolha no máximo 4 passeios relacionados.'); }
                    });
                })();
                </script>
                <?php endif; ?>
            </div>

            <!-- SEO -->
            <div class="admin-card">
                <div class="admin-card-header"><div class="admin-card-icon admin-card-icon-green"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></div><div><h3>SEO</h3><p class="admin-card-subtitle">Otimização para buscadores</p></div></div>
                <div class="form-group"><label>Meta Title</label><input type="text" name="meta_title" value="<?= e($trip['meta_title'] ?? '') ?>" class="form-control" placeholder="Título para Google"></div>
                <div class="form-group"><label>Meta Description</label><textarea name="meta_description" class="form-control" rows="2" placeholder="Descrição para Google"><?= e($trip['meta_description'] ?? '') ?></textarea></div>
            </div>

            <?php if ($isEdit): ?>
            <!-- Horários por Hotel -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="admin-card-icon admin-card-icon-orange">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <div>
                        <h3>Horários por Hotel</h3>
                        <p class="admin-card-subtitle">Hotéis e horários de busca para este passeio. Com mais de uma saída (em "Dias e Horários"), cadastre a busca de cada hotel na mesma ordem das saídas: 1ª busca = 1ª saída.</p>
                    </div>
                </div>

                <div class="schedule-actions" style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;">
                    <a href="/admin/passeios/<?= (int)$trip['id'] ?>/horarios/hotel/criar" class="btn-schedule btn-schedule--primary">+ Adicionar Hotel</a>
                    <a href="/admin/passeios/<?= (int)$trip['id'] ?>/horarios/importar" class="btn-schedule btn-schedule--default">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        Importar Planilha
                    </a>
                    <?php if (!empty($tripHotels ?? [])): ?>
                    <button type="button" class="btn-schedule btn-schedule--danger" style="margin-left:auto;" onclick="submitHotelAction('/admin/passeios/<?= (int)$trip['id'] ?>/horarios/limpar', 'Remover todos os hotéis e horários deste passeio?')">Limpar Tudo</button>
                    <?php endif; ?>
                </div>

                <?php if (empty($tripHotels ?? [])): ?>
                <div style="text-align:center;padding:30px 10px;color:#94a3b8;">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom:8px;opacity:0.5;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <p style="margin:0;font-size:13px;">Nenhum hotel/horário cadastrado ainda.</p>
                </div>
                <?php else: ?>
                <div class="hotels-schedule-list">
                    <?php foreach ($tripHotels as $th): ?>
                    <div class="hotel-schedule-row">
                        <div class="hotel-schedule-row__info">
                            <strong class="hotel-schedule-row__name">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-3px;opacity:0.6;"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                                <?= e($th['hotel_name']) ?>
                            </strong>
                            <?php if (!$th['is_active']): ?>
                            <span class="badge badge-secondary">Inativo</span>
                            <?php endif; ?>
                            <div class="hotel-schedule-row__times">
                                <?php if (!empty($th['schedules'])): ?>
                                    <?php foreach ($th['schedules'] as $sch): ?>
                                    <span class="schedule-chip"><?= substr($sch['pickup_time'], 0, 5) ?></span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span style="font-size:13px;color:#94a3b8;">Sem horários</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="hotel-schedule-row__actions">
                            <a href="/admin/passeios/<?= (int)$trip['id'] ?>/horarios/hotel/<?= (int)$th['id'] ?>/editar" class="btn-schedule btn-schedule--default">Editar</a>
                            <button type="button" class="btn-schedule btn-schedule--danger" onclick="submitHotelAction('/admin/passeios/<?= (int)$trip['id'] ?>/horarios/hotel/<?= (int)$th['id'] ?>/excluir', 'Excluir este hotel e seus horários?')">&#10005;</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p style="margin:12px 0 0;font-size:12px;color:#94a3b8;"><?= count($tripHotels) ?> hotel(éis) cadastrado(s)</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Coluna Direita -->
        <div>
            <div class="admin-card admin-card-sticky summary-card">
                <div class="summary-card-header"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2h0a2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4"/></svg><h3>Publicação</h3></div>
                <div class="summary-card-body">
                    <div class="form-group"><label>Status</label><select name="status" class="form-control"><option value="draft" <?= ($trip['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Rascunho</option><option value="published" <?= ($trip['status'] ?? '') === 'published' ? 'selected' : '' ?>>Publicado</option><option value="disabled" <?= ($trip['status'] ?? '') === 'disabled' ? 'selected' : '' ?>>Desativado</option></select></div>
                    <div class="form-group"><label>Dificuldade</label><select name="difficulty" class="form-control"><option value="easy" <?= ($trip['difficulty'] ?? '') === 'easy' ? 'selected' : '' ?>>Fácil</option><option value="moderate" <?= ($trip['difficulty'] ?? '') === 'moderate' ? 'selected' : '' ?>>Moderado</option><option value="hard" <?= ($trip['difficulty'] ?? '') === 'hard' ? 'selected' : '' ?>>Difícil</option></select></div>
                    <?php /* Campo "Ordem" oculto: a ordenação é automática (mais novo primeiro).
                             Mantido em hidden para reativação futura (destaque manual/promoção).
                             Para voltar a exibir, troque o hidden por um input number visível. */ ?>
                    <input type="hidden" name="sort_order" value="<?= e($trip['sort_order'] ?? '0') ?>">
                    <div class="form-group"><label class="checkbox-label"><input type="checkbox" name="featured" <?= !empty($trip['featured']) ? 'checked' : '' ?>> Passeio em Destaque</label></div>
                    <div class="form-group"><label>Posição no destaque</label><input type="number" min="1" name="featured_order" value="<?= e((string)($trip['featured_order'] ?? '')) ?>" class="form-control" placeholder="Ex: 1"><small class="form-hint">1 = aparece primeiro. Para ordenar todos de uma vez: <a href="/admin/passeios/destaques">Passeios em Destaque</a>.</small></div>
                    <div class="form-group"><label>Imagem Destacada</label><input type="hidden" name="remove_featured_image" id="removeFeatImg" value="0"><div class="file-upload-area"><input type="file" name="featured_image" id="featImg" class="file-input-hidden" accept="image/*" onchange="previewFeaturedImage(this)"><label for="featImg" class="file-upload-label" onclick="document.getElementById('featImg').click(); return false;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg><span>Escolher imagem</span></label><div class="file-upload-preview" id="featImgPreview" style="<?= ($isEdit && !empty($trip['featured_image'])) ? '' : 'display:none;' ?>"><img id="featImgPreviewImg" src="<?= ($isEdit && !empty($trip['featured_image'])) ? e($trip['featured_image']) : '' ?>" alt=""><button type="button" class="img-remove-btn" onclick="removeFeaturedImage()" title="Remover imagem">&times;</button></div></div><small class="form-hint">JPG, PNG ou WebP. Recomendado: 1200x800px (proporção 3:2, paisagem).</small></div>
                    <div class="form-group">
                        <label>Galeria de Fotos</label>
                        <p style="font-size:11px;color:#94a3b8;margin-bottom:10px;">Adicione imagens ao carrossel do passeio (apenas upload)</p>
                        
                        <!-- Campo hidden para garantir que a galeria seja processada mesmo sem imagens existentes -->
                        <input type="hidden" name="gallery_marker" value="1">
                        
                        <!-- Imagens atuais (miniaturas) -->
                        <?php
                        $galleryImages = ($isEdit && !empty($trip['gallery'])) ? json_decode($trip['gallery'], true) : [];
                        ?>
                        <?php if (!empty($galleryImages)): ?>
                        <label style="font-size:11px;font-weight:600;color:#64748b;margin-bottom:6px;display:block;text-transform:uppercase;">Imagens atuais</label>
                        <div id="gallery-current" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
                            <?php foreach ($galleryImages as $idx => $gImg): ?>
                            <div class="gallery-thumb" id="galleryThumb<?= $idx ?>" style="position:relative;width:72px;height:72px;border-radius:8px;overflow:hidden;border:2px solid #e2e8f0;flex-shrink:0;">
                                <img src="<?= e($gImg) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
                                <input type="hidden" name="gallery_existing[]" value="<?= e($gImg) ?>">
                                <button type="button" onclick="this.closest('.gallery-thumb').remove()" style="position:absolute;top:2px;right:2px;width:18px;height:18px;border-radius:50%;background:#ef4444;color:#fff;border:none;font-size:11px;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1;">&times;</button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Upload de novas imagens -->
                        <div style="margin-bottom:14px;">
                            <label for="galleryFiles" class="btn btn-outline" style="cursor:pointer;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                Escolher Imagens
                            </label>
                            <input type="file" name="gallery_files[]" id="galleryFiles" multiple accept="image/*" style="display:none;" onchange="handleGalleryFileSelect(this)">
                            <span id="galleryCount" style="font-size:12px;color:#94a3b8;margin-left:10px;"></span>
                            <p style="font-size:10px;color:#94a3b8;margin-top:6px;">JPG, PNG, WebP, GIF, SVG, AVIF — Máx. 10MB cada. Recomendado: 1200x800px (proporção 3:2, paisagem).</p>
                            <div id="galleryPreviews" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;"></div>
                        </div>
                    </div>

                    <div class="form-group"><label class="checkbox-label"><input type="checkbox" name="partial_payment_enabled" <?= !empty($trip['partial_payment_enabled']) ? 'checked' : '' ?>> Pagamento Parcial</label></div>
                    <div class="form-group"><label>% Depósito</label><input type="number" name="partial_payment_percent" value="<?= e($trip['partial_payment_percent'] ?? '50') ?>" class="form-control" min="1" max="99"></div>
                </div>
                <div class="summary-card-actions">
                    <button type="submit" class="btn btn-primary btn-block btn-lg"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> <?= $isEdit ? 'Salvar Alterações' : 'Criar Passeio' ?></button>
                    <a href="/admin/passeios" class="btn btn-outline btn-block">Cancelar</a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
function addRepeater(listId, fieldName, placeholder) { const list = document.getElementById(listId); const div = document.createElement('div'); div.className = 'repeater-item'; div.innerHTML = `<input type="text" name="${fieldName}" value="" class="form-control" placeholder="${placeholder}"><button type="button" class="btn btn-sm btn-danger repeater-remove">&times;</button>`; list.appendChild(div); }

function previewFeaturedImage(input) {
    var preview = document.getElementById('featImgPreview');
    var img = document.getElementById('featImgPreviewImg');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            preview.style.display = '';
        };
        reader.readAsDataURL(input.files[0]);
        // Escolheu nova imagem: cancela qualquer marcação de remoção.
        var flag = document.getElementById('removeFeatImg');
        if (flag) flag.value = '0';
    }
}

// Remove a imagem destacada: limpa o preview, o input de arquivo e marca para o backend apagar.
function removeFeaturedImage() {
    var preview = document.getElementById('featImgPreview');
    var img = document.getElementById('featImgPreviewImg');
    var fileInput = document.getElementById('featImg');
    var flag = document.getElementById('removeFeatImg');
    if (img) img.src = '';
    if (preview) preview.style.display = 'none';
    if (fileInput) fileInput.value = '';
    if (flag) flag.value = '1';
}

// Array global para armazenar os arquivos da galeria
window._galleryFiles = window._galleryFiles || [];
window._galleryDT = window._galleryDT || null;

function handleGalleryFileSelect(input) {
    const previewsEl = document.getElementById('galleryPreviews');
    const countEl = document.getElementById('galleryCount');

    // Inicializar DataTransfer se necessário
    if (!window._galleryDT) {
        window._galleryDT = new DataTransfer();
    }

    // Adicionar SOMENTE os novos arquivos escolhidos ao DataTransfer acumulado
    for (let i = 0; i < input.files.length; i++) {
        window._galleryDT.items.add(input.files[i]);
        window._galleryFiles.push(input.files[i]);
    }

    // Atribuir todos os arquivos acumulados ao input (serão enviados no submit)
    input.files = window._galleryDT.files;

    // Recriar previews (também atualiza o contador)
    rebuildGalleryPreviews();
}

function rebuildGalleryPreviews() {
    const previewsEl = document.getElementById('galleryPreviews');
    const countEl = document.getElementById('galleryCount');

    // Limpar previews
    previewsEl.innerHTML = '';

    // Atualizar contador
    const total = window._galleryDT ? window._galleryDT.files.length : 0;
    countEl.textContent = total > 0 ? total + ' arquivo(s) selecionado(s)' : '';

    // Criar previews
    if (window._galleryDT) {
        for (let i = 0; i < window._galleryDT.files.length; i++) {
            const file = window._galleryDT.files[i];
            const idx = i;
            const reader = new FileReader();
            reader.onload = function(e) {
                const thumb = document.createElement('div');
                thumb.id = 'galleryPreview' + idx;
                thumb.style.cssText = 'position:relative;width:64px;height:64px;border-radius:8px;overflow:hidden;border:2px solid #e2e8f0;flex-shrink:0;';
                thumb.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;">' +
                    '<button type="button" onclick="removeGalleryFileByIndex(' + idx + ')" style="position:absolute;top:2px;right:2px;width:18px;height:18px;border-radius:50%;background:#ef4444;color:#fff;border:none;font-size:11px;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1;">&times;</button>';
                previewsEl.appendChild(thumb);
            };
            reader.readAsDataURL(file);
        }
    }
}

function removeGalleryFileByIndex(idx) {
    const input = document.getElementById('galleryFiles');

    // Criar novo DataTransfer sem o arquivo removido (não re-adiciona, evita duplicar)
    const newDT = new DataTransfer();
    for (let i = 0; i < window._galleryDT.files.length; i++) {
        if (i !== idx) {
            newDT.items.add(window._galleryDT.files[i]);
        }
    }

    // Atualizar referências
    window._galleryDT = newDT;
    window._galleryFiles = Array.from(newDT.files);
    input.files = newDT.files;

    // Reconstruir previews
    rebuildGalleryPreviews();
}

function removeGalleryFile(idx) {
    // Mantido para compatibilidade, redireciona para nova função
    removeGalleryFileByIndex(idx);
}
document.addEventListener('click', function(e) { if (e.target.classList.contains('repeater-remove')) { e.target.closest('.repeater-item, .package-item').remove(); } });

// ==================== ROTEIRO / ITINERÁRIO ====================
(function() {
    var list = document.getElementById('itinerary-list');
    var addBtn = document.getElementById('addItineraryBtn');
    if (!list || !addBtn) return;

    // Renumera os itens e reindexa os name="itinerary[i][...]" após adicionar/remover.
    function reindex() {
        var items = list.querySelectorAll('.itinerary-item');
        items.forEach(function(item, i) {
            var num = item.querySelector('.itinerary-num');
            if (num) num.textContent = (i + 1);
            var time = item.querySelector('input[type="time"]');
            var title = item.querySelector('input[type="text"]');
            var desc = item.querySelector('textarea');
            if (time) time.name = 'itinerary[' + i + '][step_time]';
            if (title) title.name = 'itinerary[' + i + '][title]';
            if (desc) desc.name = 'itinerary[' + i + '][description]';
        });
    }

    function addItem() {
        var i = list.querySelectorAll('.itinerary-item').length;
        var div = document.createElement('div');
        div.className = 'itinerary-item';
        div.innerHTML =
            '<span class="itinerary-num">' + (i + 1) + '</span>' +
            '<div class="itinerary-fields">' +
                '<div class="form-row">' +
                    '<div class="form-group col-3"><input type="time" name="itinerary[' + i + '][step_time]" value="" class="form-control" title="Horário da etapa (opcional)"></div>' +
                    '<div class="form-group col-9"><input type="text" name="itinerary[' + i + '][title]" value="" class="form-control" placeholder="Título da etapa — ex.: Saída do hotel"></div>' +
                '</div>' +
                '<textarea name="itinerary[' + i + '][description]" class="form-control" rows="2" placeholder="Descrição da etapa"></textarea>' +
            '</div>' +
            '<button type="button" class="btn btn-sm btn-danger itinerary-remove" title="Remover etapa">&times;</button>';
        list.appendChild(div);
    }

    addBtn.addEventListener('click', addItem);
    list.addEventListener('click', function(e) {
        if (e.target.classList.contains('itinerary-remove')) {
            e.target.closest('.itinerary-item').remove();
            reindex();
        }
    });
})();

// Validação: todo pacote precisa ter um nome preenchido antes de salvar.
document.querySelector('form.admin-form')?.addEventListener('submit', function(e) {
    const titleInputs = document.querySelectorAll('#packages-list .package-title-input');
    let firstEmpty = null;
    titleInputs.forEach(function(input) {
        // Limpa marcação de erro anterior.
        input.style.borderColor = '';
        if (input.value.trim() === '') {
            if (!firstEmpty) firstEmpty = input;
            input.style.borderColor = '#ef4444';
        }
    });
    if (firstEmpty) {
        e.preventDefault();
        alert('Cada pacote precisa ter um nome. Preencha o nome do pacote antes de salvar.');
        firstEmpty.focus();
        firstEmpty.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});

// Chamado no onchange do input: adiciona os arquivos recém-escolhidos ao acumulado.
function previewDocFiles(input) {
    if (!window._docDT) window._docDT = new DataTransfer();
    for (let i = 0; i < input.files.length; i++) {
        window._docDT.items.add(input.files[i]);
    }
    syncDocInput();
}

// Reflete o DataTransfer acumulado no input e (re)desenha a lista.
function syncDocInput() {
    const input = document.getElementById('docFiles');
    const container = document.getElementById('docPreviews');
    if (!window._docDT) window._docDT = new DataTransfer();

    input.files = window._docDT.files;
    container.innerHTML = '';
    for (let i = 0; i < window._docDT.files.length; i++) {
        const file = window._docDT.files[i];
        const div = document.createElement('div');
        div.style.cssText = 'display:flex;align-items:center;gap:10px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 14px;font-size:13px;color:#166534;';
        div.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg><span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + file.name + '</span><span style="font-size:11px;color:#64748b;">' + (file.size / 1024 / 1024).toFixed(2) + ' MB</span><button type="button" onclick="removeDocFile(' + i + ')" style="background:#ef4444;color:#fff;border:none;border-radius:50%;width:18px;height:18px;font-size:11px;cursor:pointer;display:flex;align-items:center;justify-content:center;">&times;</button>';
        container.appendChild(div);
    }
}

function removeDocFile(idx) {
    const dt = new DataTransfer();
    for (let i = 0; i < window._docDT.files.length; i++) {
        if (i !== idx) dt.items.add(window._docDT.files[i]);
    }
    window._docDT = dt;
    syncDocInput();
}
document.getElementById('addPackageBtn')?.addEventListener('click', function() { const list = document.getElementById('packages-list'), i = list.children.length; const cats = <?= json_encode($travelerCategories ?? []) ?>; let ch = ''; cats.forEach(tc => { ch += `<label class="checkbox-label"><input type="checkbox" name="packages[${i}][categories][]" value="${tc.id}"> ${tc.name}</label>`; }); const d = document.createElement('div'); d.className = 'package-item card-inner'; d.innerHTML = `<div class="form-row"><div class="form-group col-6"><label>Nome <span class="required">*</span></label><input type="text" name="packages[${i}][title]" class="form-control package-title-input"></div><div class="form-group col-6"><label>Descrição</label><input type="text" name="packages[${i}][description]" class="form-control"></div></div><div class="form-group"><label>Categorias</label><input type="hidden" name="packages[${i}][categories_present]" value="1"><div class="checkbox-grid">${ch}</div></div><button type="button" class="btn btn-sm btn-danger repeater-remove">&times; Remover Pacote</button>`; list.appendChild(d); });

// Categories Multi-select
(function() {
    const search = document.getElementById('categoriesSearch');
    const dropdown = document.getElementById('categoriesDropdown');
    const selected = document.getElementById('categoriesSelected');
    if (!search || !dropdown) return;

    search.addEventListener('focus', () => dropdown.classList.add('open'));
    search.addEventListener('input', () => {
        const q = search.value.toLowerCase();
        dropdown.querySelectorAll('.multiselect-option').forEach(opt => {
            opt.style.display = opt.dataset.name.includes(q) ? '' : 'none';
        });
        dropdown.classList.add('open');
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('#categoriesSelect')) dropdown.classList.remove('open');
    });

    dropdown.querySelectorAll('.multiselect-option').forEach(opt => {
        opt.addEventListener('click', (e) => {
            if (e.target.tagName === 'BUTTON') return;
            const cb = opt.querySelector('input[type="checkbox"]');
            cb.checked = !cb.checked;
            opt.classList.toggle('selected', cb.checked);
            updateTags();
        });
    });

    window.removeCategory = function(btn, val) {
        const opt = dropdown.querySelector(`.multiselect-option[data-value="${val}"]`);
        if (opt) { opt.querySelector('input').checked = false; opt.classList.remove('selected'); }
        btn.closest('.multiselect-tag').remove();
    };

    function updateTags() {
        selected.innerHTML = '';
        dropdown.querySelectorAll('.multiselect-option.selected').forEach(opt => {
            const val = opt.dataset.value;
            const name = opt.querySelector('span').textContent;
            selected.innerHTML += `<span class="multiselect-tag" data-value="${val}">${name}<button type="button" class="multiselect-tag-remove" onclick="removeCategory(this, ${val})">&times;</button></span>`;
        });
    }
})();

// FAQ - Adicionar pergunta
document.getElementById('addFaqBtn')?.addEventListener('click', function() {
    var list = document.getElementById('faqsList');
    var i = list.children.length;
    var div = document.createElement('div');
    div.className = 'faq-item-admin';
    div.style.cssText = 'padding:14px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:10px;';
    div.innerHTML = '<div class="form-group" style="margin-bottom:8px;"><label>Pergunta</label><input type="text" name="faqs[' + i + '][question]" class="form-control" placeholder="Ex: Preciso saber nadar?"></div><div class="form-group" style="margin-bottom:0;"><label>Resposta</label><textarea name="faqs[' + i + '][answer]" class="form-control" rows="2" placeholder="Resposta..."></textarea></div><button type="button" class="btn btn-sm btn-danger" style="margin-top:8px;" onclick="this.closest(\'.faq-item-admin\').remove()">Remover</button>';
    list.appendChild(div);
});

// Group Pricing - Toggle e adicionar faixas
document.getElementById('groupPricingEnabled')?.addEventListener('change', function() {
    document.getElementById('groupPricingSection').style.display = this.checked ? '' : 'none';
});

document.getElementById('addGroupPricingBtn')?.addEventListener('click', function() {
    var list = document.getElementById('groupPricingList');
    var i = list.children.length;
    var div = document.createElement('div');
    div.className = 'group-pricing-item';
    div.style.cssText = 'display:flex;align-items:center;gap:12px;padding:12px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:8px;';
    div.innerHTML = '<div style="flex:0 0 120px;"><label style="font-size:12px;font-weight:600;color:#475569;">Adultos</label><input type="number" name="group_pricing[' + i + '][pax]" class="form-control" min="1" max="50" placeholder="Qtd"></div><div style="flex:1;"><label style="font-size:12px;font-weight:600;color:#475569;">Preço Total (USD)</label><input type="number" name="group_pricing[' + i + '][price]" class="form-control" min="0" step="0.01" placeholder="Ex: 120.00"></div><button type="button" class="btn btn-sm btn-danger" style="margin-top:18px;" onclick="this.closest(\'.group-pricing-item\').remove();">&times;</button>';
    list.appendChild(div);
});

// Composition Pricing - Toggle e adicionar pacotes
document.getElementById('compositionPricingEnabled')?.addEventListener('change', function() {
    document.getElementById('compositionPricingSection').style.display = this.checked ? '' : 'none';
});

// Acompanhantes - Toggle
document.getElementById('companionEnabled')?.addEventListener('change', function() {
    document.getElementById('companionSection').style.display = this.checked ? '' : 'none';
});

// Toggle accordion de opção de composição
window.toggleCompPkg = function(header) {
    var body = header.nextElementSibling;
    var arrow = header.querySelector('.comp-pkg-arrow');
    var isOpen = body.style.display !== 'none';
    body.style.display = isOpen ? 'none' : 'block';
    if (arrow) arrow.style.transform = isOpen ? '' : 'rotate(180deg)';
};

// Sincroniza título do header quando o nome da opção muda
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('comp-label-input')) {
        var item = e.target.closest('.composition-pkg-item');
        var titleEl = item.querySelector('.comp-pkg-title');
        if (titleEl) {
            var idx = Array.from(document.getElementById('compositionPackagesList').children).indexOf(item);
            titleEl.textContent = e.target.value.trim() || ('Opção ' + (idx + 1));
        }
    }
});

document.getElementById('addCompositionPkgBtn')?.addEventListener('click', function() {
    var list = document.getElementById('compositionPackagesList');
    var i = list.children.length;
    var num = i + 1;
    var div = document.createElement('div');
    div.className = 'composition-pkg-item';
    div.style.cssText = 'background:#fff;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:10px;box-shadow:0 1px 3px rgba(0,0,0,0.04);overflow:hidden;';
    div.innerHTML = '<div class="comp-pkg-header" style="display:flex;align-items:center;gap:8px;padding:12px 16px;cursor:pointer;background:#f8fafc;" onclick="toggleCompPkg(this)"><span style="width:24px;height:24px;background:#f0fdf4;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#166534;flex-shrink:0;">' + num + '</span><span class="comp-pkg-title" style="font-size:13px;font-weight:600;color:#334155;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Opção ' + num + '</span><button type="button" class="btn btn-sm btn-danger" style="font-size:11px;padding:4px 10px;flex-shrink:0;" onclick="event.stopPropagation();this.closest(\'.composition-pkg-item\').remove();"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" style="vertical-align:middle;"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button><svg class="comp-pkg-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.5" style="flex-shrink:0;transition:transform .2s;transform:rotate(180deg);"><polyline points="6 9 12 15 18 9"/></svg></div><div class="comp-pkg-body" style="padding:16px 18px;border-top:1px solid #e5e7eb;"><div class="form-group" style="margin-bottom:12px;"><label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>Nome da opção (o que o cliente vai ver)</label><input type="text" name="composition_packages[' + i + '][label]" class="form-control comp-label-input" placeholder="Ex: 2 pessoas em 1 Buggy, ou 1 pessoa por Buggy"></div><div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;"><div class="form-group" style="margin-bottom:0;"><label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>Total de pessoas</label><input type="number" name="composition_packages[' + i + '][pax]" class="form-control" min="1" placeholder="Ex: 2"><small style="color:#94a3b8;font-size:11px;">Pra quantas pessoas é essa opção?</small></div><div class="form-group" style="margin-bottom:0;"><label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>Preço total (USD)</label><input type="number" name="composition_packages[' + i + '][price]" class="form-control" min="0" step="0.01" placeholder="Ex: 120.00"><small style="color:#94a3b8;font-size:11px;">Quanto custa essa opção?</small></div></div><div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;"><div class="form-group" style="margin-bottom:0;"><label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><path d="M14 16H9m10 0h3v-3.15a1 1 0 00-.84-.99L16 11l-2.7-3.6a1 1 0 00-.8-.4H5.24a2 2 0 00-1.8 1.1l-.8 1.63A6 6 0 002 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>Qtd de veículos</label><input type="number" name="composition_packages[' + i + '][units]" class="form-control" min="1" placeholder="1" value="1"><small style="color:#94a3b8;font-size:11px;">Quantos buggies/veículos?</small></div><div class="form-group" style="margin-bottom:0;"><label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>Nome do veículo</label><input type="text" name="composition_packages[' + i + '][unit_label]" class="form-control" placeholder="Ex: Buggy"><small style="color:#94a3b8;font-size:11px;">Buggy, Quadriciclo, etc.</small></div><div class="form-group" style="margin-bottom:0;"><label style="font-size:12px;font-weight:600;color:#475569;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:5px;"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>Pessoas por veículo</label><input type="number" name="composition_packages[' + i + '][pax_per_unit]" class="form-control" min="1" placeholder="Opcional"><small style="color:#94a3b8;font-size:11px;">Quantas em cada veículo?</small></div></div></div>';
    list.appendChild(div);
    // Rolar até a nova opção
    div.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
});

// Submeter ação de hotel (limpar/excluir) via form dinâmico fora do form principal
window.submitHotelAction = function(actionUrl, confirmMsg) {
    if (!confirm(confirmMsg)) return;
    var f = document.createElement('form');
    f.method = 'POST';
    f.action = actionUrl;
    f.style.display = 'none';
    var tokenInput = document.querySelector('meta[name="csrf-token"]');
    var token = tokenInput ? tokenInput.getAttribute('content') : '';
    f.innerHTML = '<input type="hidden" name="_token" value="' + token + '">';
    document.body.appendChild(f);
    f.submit();
};
</script>

<style>
.hotels-schedule-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.hotel-schedule-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 18px;
    background: var(--bg-elevated, #f8fafc);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 10px;
    gap: 16px;
}
.hotel-schedule-row__info {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
    flex: 1;
}
.hotel-schedule-row__name {
    font-size: 15px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.hotel-schedule-row__times {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.hotel-schedule-row__actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
}
.schedule-chip {
    display: inline-flex;
    align-items: center;
    padding: 5px 14px;
    background: rgba(14, 165, 233, 0.08);
    color: var(--primary, #0ea5e9);
    border: 1px solid rgba(14, 165, 233, 0.18);
    border-radius: 14px;
    font-size: 13px;
    font-weight: 700;
    font-family: 'JetBrains Mono', 'Fira Code', 'Consolas', monospace;
    letter-spacing: 0.3px;
}

/* Botões clean da seção de horários */
.btn-schedule {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 22px;
    font-size: 13px;
    font-weight: 600;
    font-family: inherit;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    line-height: 1.3;
}
.btn-schedule--primary {
    background: transparent;
    color: #0ea5e9;
    border: 1.5px solid #0ea5e9;
}
.btn-schedule--primary:hover {
    background: #0ea5e9;
    color: #fff;
}
.btn-schedule--default {
    background: transparent;
    color: #64748b;
    border: 1.5px solid #cbd5e1;
}
.btn-schedule--default:hover {
    background: #f1f5f9;
    color: #334155;
    border-color: #94a3b8;
}
.btn-schedule--danger {
    background: transparent;
    color: #ef4444;
    border: 1.5px solid #ef4444;
}
.btn-schedule--danger:hover {
    background: #ef4444;
    color: #fff;
}
</style>
