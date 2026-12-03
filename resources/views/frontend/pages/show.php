<?php $cover = str_replace(["'", '"', '(', ')', '\\', "\n", "\r"], '', (string) ($page['cover_image'] ?? '')); ?>
<section class="page-header cms-page-header<?= $cover !== '' ? ' has-cover' : '' ?>"<?= $cover !== '' ? ' style="background-image:linear-gradient(rgba(0,0,0,.45),rgba(0,0,0,.45)),url(\'' . e($cover) . '\')"' : '' ?>>
    <div class="container">
        <nav class="cms-breadcrumb" aria-label="breadcrumb"><a href="/">Início</a> › <span><?= e($page['title']) ?></span></nav>
        <h1><?= e($page['title']) ?></h1>
        <?php if (!empty($page['subtitle'])): ?><p class="cms-subtitle"><?= e($page['subtitle']) ?></p><?php endif; ?>
    </div>
</section>
<section class="section">
    <div class="container">
        <article class="page-content cms-content">
            <?= $page['content'] ?>
            <?php if (!empty($page['cta_text']) && !empty($page['cta_url'])): ?>
            <p class="cms-cta"><a href="<?= e($page['cta_url']) ?>" class="btn btn-primary btn-lg"><?= e($page['cta_text']) ?></a></p>
            <?php endif; ?>
        </article>
    </div>
</section>
