<div class="card-header">
    <div>
        <h2>Páginas</h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Clique em <strong>Editar</strong> para mudar textos, fotos, vídeo, perguntas e a ordem das seções.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="/admin/seo" class="btn btn-outline">SEO do site</a>
        <a href="/admin/paginas/criar" class="btn btn-primary">+ Nova página</a>
    </div>
</div>

<?php if (!$migrationReady): ?>
<div class="alert alert-warning">Falta rodar a migration <strong>039_pages_seo.sql</strong> no banco. Sem ela as páginas novas funcionam, mas os campos de capa, subtítulo, imagem de compartilhamento, botão e "não indexar" ficam escondidos.</div>
<?php endif; ?>

<h3 class="pg-group-title">Páginas do site</h3>
<div class="pg-site-grid">
    <?php foreach ($sitePages as $slug => $sp): ?>
    <div class="pg-site-card">
        <div>
            <strong><?= e($sp['title']) ?></strong>
            <span><?= count($sp['blocks'] ?? []) ?> seções</span>
        </div>
        <div class="pg-site-actions">
            <a href="<?= e($sp['url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Ver</a>
            <a href="/admin/paginas/conteudo/<?= e($slug) ?>" class="btn btn-sm btn-primary">Editar</a>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<h3 class="pg-group-title">Páginas criadas por vocês</h3>
<div class="admin-card">
    <div class="table-responsive">
    <table class="table">
        <thead><tr><th>Título</th><th>Status</th><th>Atualizada</th><th style="width:220px;">Ações</th></tr></thead>
        <tbody>
        <?php if (empty($pages)): ?>
            <tr><td colspan="4" class="text-center">Nenhuma página ainda. Clique em "+ Nova página" (ex.: Ilha Saona).</td></tr>
        <?php endif; ?>
        <?php foreach ($pages as $p): ?>
            <tr>
                <td><strong><?= e($p['title']) ?></strong></td>
                <td><?= $p['status'] === 'published' ? '<span class="badge badge-success">Publicada</span>' : '<span class="badge badge-secondary">Rascunho</span>' ?></td>
                <td style="white-space:nowrap;"><?= e(format_datetime($p['updated_at'] ?? null)) ?></td>
                <td style="white-space:nowrap;">
                    <a href="/admin/paginas/<?= (int) $p['id'] ?>/editar" class="btn btn-sm btn-primary">Editar</a>
                    <?php if ($p['status'] === 'published'): ?>
                    <a href="/pagina/<?= e($p['slug']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Ver</a>
                    <?php endif; ?>
                    <form method="POST" action="/admin/paginas/<?= (int) $p['id'] ?>/excluir" style="display:inline;" onsubmit="return confirm('Excluir a página &quot;<?= e(addslashes($p['title'])) ?>&quot;? Não dá para desfazer.');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-danger">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<style>
.pg-group-title{font-size:15px;margin:18px 0 10px;color:#334155}
.pg-site-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px;margin-bottom:8px}
.pg-site-card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:16px;display:flex;justify-content:space-between;align-items:center;gap:10px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.pg-site-card strong{display:block;font-size:15px;color:#1f2937}
.pg-site-card span{font-size:12px;color:#94a3b8}
.pg-site-actions{display:flex;gap:6px}
</style>
