<div class="card-header">
    <div>
        <h2>Conteúdo das páginas do site</h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Escolha a página, troque textos, fotos, vídeo, perguntas frequentes e botões, e salve. O layout continua o mesmo.</p>
    </div>
    <a href="/admin/paginas" class="btn btn-outline">Páginas criadas por vocês</a>
</div>

<div class="admin-grid-2">
    <?php foreach ($pages as $slug => $p): ?>
    <div class="admin-card" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div>
            <h3 style="margin:0 0 4px;"><?= e($p['title']) ?></h3>
            <p class="text-muted" style="margin:0;font-size:13px;"><?= e(implode(' · ', array_keys($p['sections']))) ?></p>
        </div>
        <div style="display:flex;gap:8px;">
            <a href="<?= e($p['url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Ver</a>
            <a href="/admin/paginas/conteudo/<?= e($slug) ?>" class="btn btn-sm btn-primary">Editar</a>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="admin-card" style="background:#f8fafc;font-size:13px;">
    <strong>Outras telas que também mudam o site:</strong> passeios, categorias e destaques (Passeios), equipe da página Sobre Nós (Equipe), textos de políticas e termos (Políticas e Câmbio), SEO (SEO) e páginas novas como "Ilha Saona" (Páginas).
</div>
