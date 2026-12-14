<?php cms_blocks_begin('passeios'); ?>
<?php cms_block('hero'); ?>
<section class="passeios-hero">
    <div class="container">
        <div class="passeios-hero-content">
            <h1><?= cms('passeios.hero_title') ?></h1>
            <p><?= cms('passeios.hero_text') ?></p>
            <a href="#passeios-grid" class="btn btn-secondary"><?= cms('passeios.hero_button') ?></a>
        </div>
    </div>
</section>

<?php cms_block('categories'); ?>
<!-- Categorias de Experiências -->
<section class="section section-categorias-passeios">
    <div class="container">
        <h2 class="section-title"><?= cms('passeios.categories_title') ?></h2>
        <div class="cat-carousel" data-cat-carousel>
        <button type="button" class="cat-carousel-arrow prev" aria-label="Categorias anteriores" data-dir="-1">&#8249;</button>
        <div class="categorias-cards-grid" tabindex="0">
            <?php
            // Cards de categoria: imagem e ordem vêm do painel (Admin → Categorias).
            // Os 3 cards originais servem de fallback para categoria sem imagem cadastrada.
            $catFallback = [
                'passeios-de-barco' => ['Praia e Barco', '/uploads/wp/2025/11/WhatsApp-Image-2025-11-14-at-08.50.25-990x490.jpeg'],
                'familia' => ['Adequado para crianças', '/uploads/wp/2025/05/972359ab-cc9a-4b24-847a-01fbf11ff36b-990x490.jpeg'],
                'cultural' => ['Passeio pela cidade', '/uploads/wp/2025/05/IMG-20250527-WA0044-990x490.jpg'],
            ];
            $catCards = [];
            foreach (($categories ?? []) as $c) {
                $slug = (string) ($c['slug'] ?? '');
                $img = !empty($c['image']) ? $c['image'] : ($catFallback[$slug][1] ?? '');
                if ($img === '') continue;
                $catCards[] = ['slug' => $slug, 'name' => $c['name'], 'img' => $img, 'order' => (int) ($c['sort_order'] ?? 0)];
            }
            if (!$catCards) foreach ($catFallback as $slug => [$n, $i]) $catCards[] = ['slug' => $slug, 'name' => $n, 'img' => $i, 'order' => 0];
            usort($catCards, fn($x, $y) => $x['order'] <=> $y['order']);
            ?>
            <?php foreach ($catCards as $cc): ?>
            <a href="/passeios/categoria/<?= e($cc['slug']) ?>" class="categoria-card-lg">
                <img src="<?= e($cc['img']) ?>" alt="<?= e($cc['name']) ?>" loading="lazy">
                <div class="categoria-card-overlay">
                    <span class="categoria-card-name"><?= e($cc['name']) ?> &rarr;</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <button type="button" class="cat-carousel-arrow next" aria-label="Próximas categorias" data-dir="1">&#8250;</button>
        </div>
    </div>
</section>
<script>
// Carrossel "Todos os Tipos de Experiências": setas rolam uma "página"; arrastar com o dedo é nativo (scroll-snap)
(function () {
    document.querySelectorAll('[data-cat-carousel]').forEach(function (root) {
        var track = root.querySelector('.categorias-cards-grid');
        var prev = root.querySelector('.prev'), next = root.querySelector('.next');
        function upd() {
            var max = track.scrollWidth - track.clientWidth - 2;
            root.classList.toggle('no-scroll', max <= 0);
            prev.disabled = track.scrollLeft <= 2;
            next.disabled = track.scrollLeft >= max;
        }
        [prev, next].forEach(function (b) {
            b.addEventListener('click', function () {
                track.scrollBy({ left: track.clientWidth * parseInt(b.dataset.dir, 10), behavior: 'smooth' });
            });
        });
        track.addEventListener('scroll', upd, { passive: true });
        window.addEventListener('resize', upd);
        upd();
    });
})();
</script>

<?php cms_block('featured'); ?>
<!-- Experiências em Destaque -->
<section class="section section-destaque-passeios">
    <div class="container">
        <h2 class="section-title"><?= cms('passeios.featured_title') ?></h2>

        <div class="destaque-trips-grid">
            <?php foreach ($featuredTrips as $ft): ?>
            <?php $ftGallery = !empty($ft['gallery']) ? json_decode($ft['gallery'], true) : []; ?>
            <?php $ftImages = array_merge(
                [$ft['featured_image'] ?? '/assets/images/placeholder.jpg'],
                is_array($ftGallery) ? $ftGallery : []
            ); ?>
            <div class="destaque-trip-card">
                <div class="card-carousel-wrapper">
                    <?php foreach ($ftImages as $imgIdx => $imgUrl): ?>
                    <img src="<?= e($imgUrl) ?>" alt="<?= e($ft['title']) ?>" loading="lazy" class="card-carousel-img <?= $imgIdx === 0 ? 'active' : '' ?>">
                    <?php endforeach; ?>
                    <a href="/passeios/<?= e($ft['slug']) ?>" class="card-carousel-link"></a>
                    <?php if (count($ftImages) > 1): ?>
                    <button class="card-carousel-btn card-carousel-prev" aria-label="Imagem anterior">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <button class="card-carousel-btn card-carousel-next" aria-label="Próxima imagem">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                    <div class="card-carousel-dots">
                        <?php foreach ($ftImages as $dotIdx => $dotImg): ?>
                        <span class="<?= $dotIdx === 0 ? 'active' : '' ?>"></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($ft['featured'])): ?>
                    <span class="ft-card-featured-badge" title="Destaque">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="white" stroke="none"><path d="M5 16L3 5l5.5 4L12 2l3.5 7L21 5l-2 11H5zm0 2h14v2H5v-2z"/></svg>
                    </span>
                    <?php endif; ?>
                    <?php if (isset($ft['regular_price']) && $ft['regular_price'] > $ft['min_price'] && $ft['min_price'] > 0): ?>
                    <?php $discount = round(100 - ($ft['min_price'] / $ft['regular_price'] * 100)); ?>
                    <span class="ft-card-discount"><?= $discount ?>% Off</span>
                    <?php endif; ?>
                </div>
                <div class="destaque-trip-body">
                    <h3 class="destaque-trip-title">
                        <a href="/passeios/<?= e($ft['slug']) ?>"><?= e($ft['title']) ?></a>
                    </h3>
                    <p class="destaque-trip-desc"><?= e(truncate($ft['short_description'] ?? '', 120)) ?></p>
                    <div class="destaque-trip-footer">
                        <div class="destaque-trip-meta">
                            <span class="meta-location">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                Punta Cana
                            </span>
                            <span class="meta-duration">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                <?= e($ft['duration'] ?? '') ?> <?= ($ft['duration_unit'] ?? 'hours') === 'hours' ? 'Horas' : 'Dias' ?>
                            </span>
                        </div>
                        <span class="destaque-trip-price"><?= money($ft['min_price'] ?? 0) ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="section-cta">
            <a href="#passeios-grid" class="btn-ver-todos">Ver Todos os Passeios &rarr;</a>
        </div>
    </div>
</section>

<?php cms_block('all'); ?>
<!-- Listagem Completa de Passeios -->
<section class="section section-todos-passeios" id="passeios-grid">
    <div class="container">
        <div class="passeios-content-header" style="margin-bottom:24px;">
            <h2 class="section-title">Todas as Experiências</h2>
        </div>

        <?php if (empty($trips['items'])): ?>
        <div class="empty-state">
            <p>Nenhum passeio encontrado.</p>
            <a href="/passeios" class="btn btn-outline">Limpar filtros</a>
        </div>
        <?php else: ?>
        <div class="destaque-trips-grid">
            <?php foreach ($trips['items'] as $trip): ?>
            <?php $gallery = !empty($trip['gallery']) ? json_decode($trip['gallery'], true) : []; ?>
            <?php $images = array_merge(
                [$trip['featured_image'] ?? '/assets/images/placeholder.jpg'],
                is_array($gallery) ? $gallery : []
            ); ?>
            <div class="destaque-trip-card">
                <div class="card-carousel-wrapper">
                    <?php foreach ($images as $imgIdx => $imgUrl): ?>
                    <img src="<?= e($imgUrl) ?>" alt="<?= e($trip['title']) ?>" loading="lazy" class="card-carousel-img <?= $imgIdx === 0 ? 'active' : '' ?>">
                    <?php endforeach; ?>
                    <a href="/passeios/<?= e($trip['slug']) ?>" class="card-carousel-link"></a>
                    <?php if (count($images) > 1): ?>
                    <button class="card-carousel-btn card-carousel-prev" aria-label="Imagem anterior">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <button class="card-carousel-btn card-carousel-next" aria-label="Próxima imagem">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                    <div class="card-carousel-dots">
                        <?php foreach ($images as $dotIdx => $dotImg): ?>
                        <span class="<?= $dotIdx === 0 ? 'active' : '' ?>"></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($trip['featured'])): ?>
                    <span class="ft-card-featured-badge" title="Destaque">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="white" stroke="none"><path d="M5 16L3 5l5.5 4L12 2l3.5 7L21 5l-2 11H5zm0 2h14v2H5v-2z"/></svg>
                    </span>
                    <?php endif; ?>
                    <?php if (isset($trip['regular_price']) && $trip['regular_price'] > $trip['min_price'] && $trip['min_price'] > 0): ?>
                    <?php $discount = round(100 - ($trip['min_price'] / $trip['regular_price'] * 100)); ?>
                    <span class="ft-card-discount"><?= $discount ?>% Off</span>
                    <?php endif; ?>
                </div>
                <div class="destaque-trip-body">
                    <h3 class="destaque-trip-title">
                        <a href="/passeios/<?= e($trip['slug']) ?>"><?= e($trip['title']) ?></a>
                    </h3>
                    <p class="destaque-trip-desc"><?= e(truncate($trip['short_description'] ?? '', 120)) ?></p>
                    <div class="destaque-trip-footer">
                        <div class="destaque-trip-meta">
                            <span class="meta-location">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                Punta Cana
                            </span>
                            <span class="meta-duration">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                <?= e($trip['duration'] ?? '') ?> <?= ($trip['duration_unit'] ?? 'hours') === 'hours' ? 'Horas' : 'Dias' ?>
                            </span>
                        </div>
                        <span class="destaque-trip-price"><?= money($trip['min_price'] ?? 0) ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Paginação -->
        <?php if ($trips['total_pages'] > 1): ?>
        <nav class="pagination">
            <?php for ($i = 1; $i <= $trips['total_pages']; $i++): ?>
            <a href="?page=<?= $i ?>#passeios-grid" class="page-link <?= $i === $trips['current_page'] ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php cms_block('testimonials'); ?>
<!-- Seção Depoimentos -->
<section class="section section-depoimentos section-depoimentos-alt">
    <div class="container">
        <h2 class="section-title">O Que Dizem Nossos Clientes</h2>

        <div class="depoimentos-slider" id="depoimentosSliderPasseios">
            <div class="depoimentos-track" id="depoimentosTrackPasseios">
                <div class="depoimento-card">
                    <div class="depoimento-header">
                        <div class="depoimento-avatar"><svg width="36" height="36" viewBox="0 0 24 24" fill="#ddd"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg></div>
                        <div class="depoimento-info"><strong>Carlos Eduardo</strong><span>Rio de Janeiro, RJ</span></div>
                    </div>
                    <div class="depoimento-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                    <p class="depoimento-text">"Segunda vez que viajo com a PuntaCanaBR e mais uma vez superou as expectativas. Recomendo para quem busca tranquilidade e bom preço."</p>
                </div>

                <div class="depoimento-card">
                    <div class="depoimento-header">
                        <div class="depoimento-avatar"><svg width="36" height="36" viewBox="0 0 24 24" fill="#ddd"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg></div>
                        <div class="depoimento-info"><strong>Mariana Silva</strong><span>Belo Horizonte, MG</span></div>
                    </div>
                    <div class="depoimento-stars">&#9733;&#9733;&#9733;&#9733;&#9734;</div>
                    <p class="depoimento-text">"Amei a experiência, principalmente os passeios exclusivos. O único ponto a melhorar seria o tempo de transfer do aeroporto ao hotel."</p>
                </div>

                <div class="depoimento-card">
                    <div class="depoimento-header">
                        <div class="depoimento-avatar"><svg width="36" height="36" viewBox="0 0 24 24" fill="#ddd"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg></div>
                        <div class="depoimento-info"><strong>Ana Beatriz</strong><span>São Paulo, SP</span></div>
                    </div>
                    <div class="depoimento-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                    <p class="depoimento-text">"Viagem perfeita! Atendimento em português do início ao fim, hotel excelente e passeios bem organizados. Já estou planejando voltar no próximo ano."</p>
                </div>

                <div class="depoimento-card">
                    <div class="depoimento-header">
                        <div class="depoimento-avatar"><svg width="36" height="36" viewBox="0 0 24 24" fill="#ddd"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg></div>
                        <div class="depoimento-info"><strong>Fernanda Oliveira</strong><span>Curitiba, PR</span></div>
                    </div>
                    <div class="depoimento-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                    <p class="depoimento-text">"Tudo perfeito do início ao fim. O passeio à Isla Saona foi inesquecível. Equipe super atenciosa e dedicada!"</p>
                </div>

                <div class="depoimento-card">
                    <div class="depoimento-header">
                        <div class="depoimento-avatar"><svg width="36" height="36" viewBox="0 0 24 24" fill="#ddd"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg></div>
                        <div class="depoimento-info"><strong>Roberto Santos</strong><span>Brasília, DF</span></div>
                    </div>
                    <div class="depoimento-stars">&#9733;&#9733;&#9733;&#9733;&#9734;</div>
                    <p class="depoimento-text">"Ótimo custo-benefício. O transfer foi pontual e o motorista muito simpático. Voltarei com certeza."</p>
                </div>

                <div class="depoimento-card">
                    <div class="depoimento-header">
                        <div class="depoimento-avatar"><svg width="36" height="36" viewBox="0 0 24 24" fill="#ddd"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg></div>
                        <div class="depoimento-info"><strong>Juliana Costa</strong><span>Salvador, BA</span></div>
                    </div>
                    <div class="depoimento-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                    <p class="depoimento-text">"Melhor decisão que tomei foi reservar por aqui. Comunicação rápida pelo WhatsApp e sem surpresas desagradáveis."</p>
                </div>
            </div>

            <div class="depoimentos-dots" id="depoimentosDotsPasseios">
                <span class="dot active" data-slide="0"></span>
                <span class="dot" data-slide="1"></span>
                <span class="dot" data-slide="2"></span>
            </div>
        </div>
    </div>
</section>
<?php cms_block('__tail'); ?>

<?php cms_blocks_end(); ?>
