<div class="card-header">
    <div>
        <h2>SEO do site</h2>
        <p class="text-muted" style="margin:4px 0 0;font-size:13px;">Configurações que valem para o site inteiro. O SEO de cada passeio fica no próprio passeio; o de cada página, em <a href="/admin/paginas">Páginas</a>.</p>
    </div>
</div>

<form method="POST" action="/admin/seo" class="admin-form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="admin-grid-2">
        <div class="admin-card">
            <h3 style="margin-top:0;">Página inicial no Google</h3>
            <div class="form-group">
                <label>Título da página inicial</label>
                <input type="text" name="seo_home_title" value="<?= e($v['seo_home_title']) ?>" class="form-control" maxlength="120" placeholder="Ex.: Passeios em Punta Cana em português | Punta Cana para Brasileiros">
                <small class="form-hint">Vazio = usa o título atual. Ideal até 60 caracteres.</small>
            </div>
            <div class="form-group">
                <label>Descrição padrão do site</label>
                <textarea name="meta_description" rows="3" class="form-control" placeholder="Usada na página inicial e em toda página sem descrição própria"><?= e($v['meta_description']) ?></textarea>
                <small class="form-hint">Ideal: 120 a 160 caracteres.</small>
            </div>
            <div class="form-group">
                <label>Imagem padrão de compartilhamento</label>
                <input type="text" name="seo_default_og_image" value="<?= e($v['seo_default_og_image']) ?>" class="form-control" placeholder="Vazio = logo do site">
                <input type="file" name="seo_default_og_image_file" accept="image/jpeg,image/png,image/webp" class="form-control" style="margin-top:6px;">
                <small class="form-hint">Aparece quando alguém compartilha o site no WhatsApp/Facebook. Tamanho ideal 1200×630.</small>
                <?php if ($v['seo_default_og_image'] !== ''): ?><img src="<?= e($v['seo_default_og_image']) ?>" alt="" style="max-width:220px;margin-top:6px;border-radius:6px;"><?php endif; ?>
            </div>
            <label class="checkbox-label" style="display:flex;gap:6px;color:#b91c1c;"><input type="checkbox" name="seo_noindex_site" value="1" <?= $v['seo_noindex_site'] === '1' ? 'checked' : '' ?>> Esconder o site inteiro do Google (use só em site de teste)</label>
        </div>

        <div class="admin-card">
            <h3 style="margin-top:0;">Ferramentas do Google e anúncios</h3>
            <div class="form-group">
                <label>Google Search Console (código de verificação)</label>
                <input type="text" name="seo_google_verification" value="<?= e($v['seo_google_verification']) ?>" class="form-control" placeholder='Cole a tag &lt;meta name="google-site-verification" ...&gt; ou só o código'>
                <small class="form-hint">No Search Console escolha "Tag HTML". Depois envie o sitemap: <code><?= e(rtrim(site_base_url(), '/')) ?>/sitemap.xml</code></small>
            </div>
            <div class="form-group">
                <label>Bing Webmaster (código de verificação)</label>
                <input type="text" name="seo_bing_verification" value="<?= e($v['seo_bing_verification']) ?>" class="form-control" placeholder='Tag msvalidate.01 ou só o código'>
            </div>
            <div class="form-group">
                <label>Google Analytics 4 (ID)</label>
                <input type="text" name="google_analytics_id" value="<?= e($v['google_analytics_id']) ?>" class="form-control" placeholder="G-XXXXXXXXXX">
            </div>
            <div class="form-group">
                <label>Google Tag Manager (ID)</label>
                <input type="text" name="seo_gtm_id" value="<?= e($v['seo_gtm_id']) ?>" class="form-control" placeholder="GTM-XXXXXXX">
            </div>
            <div class="form-group">
                <label>Pixel do Facebook/Meta (ID)</label>
                <input type="text" name="seo_facebook_pixel_id" value="<?= e($v['seo_facebook_pixel_id']) ?>" class="form-control" placeholder="Só os números, ex.: 123456789012345">
            </div>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="admin-card">
            <h3 style="margin-top:0;">Redes sociais (informadas ao Google)</h3>
            <div class="form-group"><label>Instagram</label><input type="text" name="seo_instagram_url" value="<?= e($v['seo_instagram_url']) ?>" class="form-control" placeholder="https://www.instagram.com/puntacanaparabrasileiros"></div>
            <div class="form-group"><label>Facebook</label><input type="text" name="seo_facebook_url" value="<?= e($v['seo_facebook_url']) ?>" class="form-control" placeholder="https://www.facebook.com/..."></div>
            <div class="form-group"><label>YouTube</label><input type="text" name="seo_youtube_url" value="<?= e($v['seo_youtube_url']) ?>" class="form-control" placeholder="https://www.youtube.com/@..."></div>
        </div>
        <div class="admin-card">
            <h3 style="margin-top:0;">Códigos extras no &lt;head&gt; (avançado)</h3>
            <textarea name="head_scripts" rows="8" class="form-control" style="font-family:monospace;font-size:12px;" placeholder="Cole aqui códigos que uma ferramenta pedir para colocar no head (TikTok pixel, Hotjar...)"><?= e($v['head_scripts']) ?></textarea>
            <small class="form-hint">Cuidado: código errado aqui pode quebrar o site. Os campos acima já colocam Analytics, Tag Manager e Pixel sozinhos.</small>
        </div>
    </div>

    <div class="admin-card" style="background:#f8fafc;font-size:13px;">
        <strong>O que o site já faz sozinho:</strong> título e descrição em cada página, imagem de compartilhamento, endereço canônico, dados estruturados (empresa, passeios, artigos), <a href="/sitemap.xml" target="_blank">sitemap.xml</a> com passeios, blog e páginas publicadas, e <a href="/robots.txt" target="_blank">robots.txt</a> bloqueando áreas privadas.
    </div>

    <button type="submit" class="btn btn-primary">Salvar SEO</button>
</form>
