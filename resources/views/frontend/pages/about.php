<?php cms_blocks_begin('sobre'); ?>
<?php cms_block('hero'); ?>
<!-- Hero Sobre Nós -->
<section class="passeios-hero">
    <div class="container">
        <div class="passeios-hero-content">
            <h1><?= cms('sobre.hero_title') ?></h1>
            <p><?= cms('sobre.hero_text') ?></p>
        </div>
    </div>
</section>

<?php cms_block('founders'); ?>
<!-- Seção Anna & Danilo -->
<section class="section section-about-founders">
    <div class="container">
        <div class="founders-grid">
            <!-- Foto -->
            <div class="founders-image">
                <img src="<?= cms_attr('sobre.photo') ?>" alt="<?= cms_attr('sobre.title') ?>" loading="lazy">
            </div>

            <!-- Conteúdo -->
            <div class="founders-content">
                <h2><?= cms('sobre.title') ?></h2>
                <p class="founders-subtitle"><?= cms('sobre.subtitle') ?></p>

                <?= cms_paragraphs('sobre.text') ?>

                <?php if (cms_raw('sobre.quote') !== ''): ?>
                <p class="founders-quote"><em><?= cms('sobre.quote') ?></em></p>
                <?php endif; ?>

                <div class="founders-badges">
                    <?php if (cms_raw('sobre.badge1') !== ''): ?>
                    <span class="founder-badge">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
                        <?= cms('sobre.badge1') ?>
                    </span>
                    <?php endif; ?>
                    <?php if (cms_raw('sobre.badge2') !== ''): ?>
                    <span class="founder-badge">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
                        <?= cms('sobre.badge2') ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php cms_block('team'); ?>
<?php if (!empty($team)): ?>
<!-- Nossa Equipe (carrossel) -->
<section class="section section-nossa-equipe">
    <div class="container">
        <div class="section-intro">
            <h2 class="section-title"><?= cms('sobre.team_title') ?></h2>
            <p class="section-subtitle"><?= cms('sobre.team_text') ?></p>
        </div>

        <div class="equipe-slider" id="equipeSlider">
            <!-- Seta anterior -->
            <button type="button" class="equipe-arrow equipe-arrow-prev" id="equipePrev" aria-label="Anterior">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            </button>

            <div class="equipe-viewport">
                <div class="equipe-track" id="equipeTrack">
                    <?php foreach ($team as $member): ?>
                    <div class="equipe-card">
                        <div class="equipe-photo">
                            <?php if (!empty($member['photo'])): ?>
                            <img src="<?= e($member['photo']) ?>" alt="<?= e($member['name']) ?>" loading="lazy">
                            <?php else: ?>
                            <div class="equipe-photo-placeholder">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="equipe-info">
                            <h3 class="equipe-name"><?= e($member['name']) ?></h3>
                            <?php if (!empty($member['role'])): ?>
                            <span class="equipe-role"><?= e($member['role']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($member['bio'])): ?>
                            <p class="equipe-bio"><?= nl2br(e($member['bio'])) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Seta próxima -->
            <button type="button" class="equipe-arrow equipe-arrow-next" id="equipeNext" aria-label="Próximo">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>

        <!-- Dots + Contador (acompanham a quantidade de slides publicados) -->
        <div class="equipe-footer">
            <div class="equipe-dots" id="equipeDots">
                <?php foreach ($team as $i => $member): ?>
                <span class="equipe-dot<?= $i === 0 ? ' active' : '' ?>" data-slide="<?= $i ?>"></span>
                <?php endforeach; ?>
            </div>
            <div class="equipe-counter" id="equipeCounter">1 / <?= count($team) ?></div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php cms_block('features'); ?>
<!-- Experiências em Destaque -->
<section class="section section-experiencias-destaque">
    <div class="container">
        <div class="section-intro">
            <h2 class="section-title"><?= cms('sobre.features_title') ?></h2>
            <p class="section-subtitle"><?= cms('sobre.features_text') ?></p>
        </div>

        <div class="features-grid">
            <?php $ftIcons = array (
  0 => 
  array (
    0 => 'blue',
    1 => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>',
  ),
  1 => 
  array (
    0 => 'red',
    1 => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>',
  ),
  2 => 
  array (
    0 => 'green',
    1 => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>',
  ),
); foreach (cms_list('sobre.features') as $fi => $ft): $ic = $ftIcons[$fi % 3]; ?>
            <div class="feature-card">
                <div class="feature-icon feature-icon-<?= $ic[0] ?>">
                    <?= $ic[1] ?>
                </div>
                <h4><?= e($ft['title'] ?? '') ?></h4>
                <p><?= cms_format((string) ($ft['text'] ?? '')) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php cms_block('cta'); ?>
<!-- CTA - Vamos Planejar -->
<section class="section section-cta-planejar">
    <div class="container">
        <div class="cta-planejar-content">
            <h2><?= cms('sobre.cta_title') ?></h2>
            <p><?= cms('sobre.cta_text') ?></p>
            <a href="<?= cms_attr('sobre.cta_url') ?>" class="btn btn-accent"><?= cms('sobre.cta_button') ?></a>
        </div>
    </div>
</section>
<?php cms_block('__tail'); ?>

<?php cms_blocks_end(); ?>
