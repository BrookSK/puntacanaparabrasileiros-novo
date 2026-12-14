<div class="card-header">
    <div>
        <h2>Páginas do site</h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Para mudar textos, vídeo e perguntas das páginas que já existem (Home, Transfers, Sobre Nós, Contato, Passeios), clique no botão verde ao lado. Abaixo ficam as páginas novas criadas por vocês (ex.: "Ilha Saona"), no endereço <strong>/pagina/endereço</strong>.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="/admin/paginas/conteudo" class="btn btn-primary">Editar Home, Transfers, Sobre, Contato...</a>
        <a href="/admin/seo" class="btn btn-outline">SEO do site</a>
        <a href="/admin/paginas/criar" class="btn btn-primary">+ Nova página</a>
    </div>
</div>

<?php if (!$migrationReady): ?>
<div class="alert alert-warning">Falta rodar a migration <strong>039_pages_seo.sql</strong> no banco. Sem ela as páginas funcionam, mas os campos de capa, subtítulo, imagem de compartilhamento, botão e "não indexar" ficam escondidos.</div>
<?php endif; ?>

<div class="admin-card">
    <div class="table-responsive">
    <table class="table">
        <thead><tr><th>Título</th><th>Endereço</th><th>Status</th><th>Atualizada</th><th style="width:220px;">Ações</th></tr></thead>
        <tbody>
        <?php if (empty($pages)): ?>
            <tr><td colspan="5" class="text-center">Nenhuma página ainda. Clique em "+ Nova página".</td></tr>
        <?php endif; ?>
        <?php foreach ($pages as $p): ?>
            <tr>
                <td><strong><?= e($p['title']) ?></strong></td>
                <td><code>/pagina/<?= e($p['slug']) ?></code></td>
                <td><?= $p['status'] === 'published' ? '<span class="badge badge-success">Publicada</span>' : '<span class="badge badge-secondary">Rascunho</span>' ?></td>
                <td style="white-space:nowrap;"><?= e(format_datetime($p['updated_at'] ?? null)) ?></td>
                <td style="white-space:nowrap;">
                    <a href="/admin/paginas/<?= (int) $p['id'] ?>/editar" class="btn btn-sm btn-outline">Editar</a>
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

<div class="admin-card" style="background:#f8fafc;font-size:13px;">
    <strong>Dica:</strong> para colocar a página no menu ou em um botão, copie o endereço (ex.: <code><?= e(rtrim(site_base_url(), '/')) ?>/pagina/ilha-saona</code>) e use como link. A página publicada entra sozinha no <a href="/sitemap.xml" target="_blank">sitemap.xml</a> que o Google lê.
</div>
