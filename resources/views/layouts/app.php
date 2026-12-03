<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
        $seoSiteName = setting('site_name', 'Punta Cana para Brasileiros');
        $seoTitle = $pageTitle ?? $seoSiteName;
        // Título final: "Página | Nome do Site" (sem duplicar a marca se já vier no título)
        $seoFullTitle = (mb_stripos($seoTitle, (string)$seoSiteName) !== false)
            ? $seoTitle
            : $seoTitle . ' | ' . $seoSiteName;
        // Título da página inicial definido em Admin → SEO
        $seoPath = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
        $seoHomeTitle = trim((string) setting('seo_home_title', ''));
        if ($seoPath === '' && $seoHomeTitle !== '') {
            $seoFullTitle = $seoHomeTitle;
        }
        $seoMetaDesc = $metaDescription ?? null;
        if ($seoMetaDesc === '') $seoMetaDesc = null;
        $seoOpts = [
            'fullTitle' => $seoFullTitle,
            'description' => $seoMetaDesc,
            'image' => ($ogImage ?? null) ?: (setting('seo_default_og_image', '') ?: null),
            'type' => $ogType ?? 'website',
            'noindex' => ($noindex ?? false) || setting('seo_noindex_site', '0') === '1',
        ];
        if (!empty($canonicalUrl)) $seoOpts['canonical'] = $canonicalUrl;
        $seoGsc = trim((string) setting('seo_google_verification', ''));
        $seoBing = trim((string) setting('seo_bing_verification', ''));
        $seoGtm = trim((string) setting('seo_gtm_id', ''));
        $seoPixel = trim((string) setting('seo_facebook_pixel_id', ''));
    ?>
    <title><?= e($seoFullTitle) ?></title>

    <!-- SEO: description, canonical, Open Graph, Twitter Cards, robots -->
    <?= seo_meta_tags($seoOpts) ?>
    <?php if ($seoGsc !== ''): ?><meta name="google-site-verification" content="<?= e($seoGsc) ?>"><?php endif; ?>
    <?php if ($seoBing !== ''): ?><meta name="msvalidate.01" content="<?= e($seoBing) ?>"><?php endif; ?>
    <?php if ($seoGtm !== ''): ?>
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= e($seoGtm) ?>');</script>
    <?php endif; ?>
    <?php if ($seoPixel !== ''): ?>
    <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= e($seoPixel) ?>');fbq('track','PageView');</script>
    <?php endif; ?>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/favicon.ico">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=<?= e(setting('font_primary', 'Poppins')) ?>:wght@300;400;500;600;700;800&family=Caveat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/phone-country.css') ?>">

    <!-- Custom CSS from settings -->
    <?php if (setting('custom_css')): ?>
    <style><?= setting('custom_css') ?></style>
    <?php endif; ?>

    <!-- Google Analytics (injetado automaticamente a partir da configuração) -->
    <?php $gaId = trim((string) setting('google_analytics_id', '')); ?>
    <?php if ($gaId !== ''): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($gaId) ?>"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '<?= e($gaId) ?>');
    </script>
    <?php endif; ?>

    <!-- Head Scripts from settings -->
    <?= setting('head_scripts', '') ?>

    <!-- Dados estruturados: Organização (global) -->
    <?= json_ld_organization() ?>

    <!-- Dados estruturados específicos da página (JSON-LD) -->
    <?php if (!empty($jsonLd)): ?>
    <?= $jsonLd ?>
    <?php endif; ?>

    <!-- CSRF Token for AJAX -->
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
</head>
<body>
    <?php if ($seoGtm !== ''): ?><noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e($seoGtm) ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript><?php endif; ?>
    <!-- Header -->
    <?= partial('header') ?>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Flash Messages -->
        <?php if (has_flash('success')): ?>
        <div class="container">
            <div class="alert alert-success alert-dismissible">
                <span><?= e(flash('success')) ?></span>
                <button class="alert-close">&times;</button>
            </div>
        </div>
        <?php endif; ?>
        <?php if (has_flash('error')): ?>
        <div class="container">
            <div class="alert alert-danger alert-dismissible">
                <span><?= e(flash('error')) ?></span>
                <button class="alert-close">&times;</button>
            </div>
        </div>
        <?php endif; ?>
        <?php if (has_flash('info')): ?>
        <div class="container">
            <div class="alert alert-info alert-dismissible">
                <span><?= e(flash('info')) ?></span>
                <button class="alert-close">&times;</button>
            </div>
        </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <!-- Footer -->
    <?= partial('footer') ?>

    <!-- WhatsApp Float Button -->
    <a href="https://api.whatsapp.com/send?phone=18294582170&text=Oi%2C%20tudo%20bem%3FPara%20ajudar%20voc%C3%AA%20da%20melhor%20forma%2C%20me%20diga%3A%C2%A0%C2%A0%C2%A0%E2%80%A2%C2%A0%C2%A0%C2%A0Seu%20nome%3A%C2%A0%C2%A0%C2%A0%E2%80%A2%C2%A0%C2%A0%C2%A0Quando%20voc%C3%AA%20vai%20chegar%3F%C2%A0%C2%A0%C2%A0%E2%80%A2%C2%A0%C2%A0%C2%A0Quantas%20pessoas%20s%C3%A3o%3F%C2%A0%C2%A0%C2%A0%E2%80%A2%C2%A0%C2%A0%C2%A0Em%20qual%20hotel%20voc%C3%AA%20vai%20ficar%3FEstou%20aqui%20para%20te%20ajudar%20com%20o%20que%20precisar!" target="_blank" class="whatsapp-float" title="Fale conosco pelo WhatsApp">
        <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.625.846 5.059 2.284 7.034L.789 23.492l4.625-1.472A11.94 11.94 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.818c-2.168 0-4.19-.588-5.932-1.614l-.424-.253-2.744.874.87-2.675-.278-.442A9.78 9.78 0 012.182 12c0-5.422 4.396-9.818 9.818-9.818S21.818 6.578 21.818 12s-4.396 9.818-9.818 9.818z"/></svg>
    </a>

    <!-- JavaScript -->
    <script src="<?= asset('js/app.js') ?>"></script>
    <script src="<?= asset('js/phone-country.js') ?>"></script>

    <!-- Google Translate -->
    <div id="google_translate_element" style="display:none;"></div>
    <script>
    function googleTranslateElementInit() {
        new google.translate.TranslateElement({
            pageLanguage: 'pt',
            includedLanguages: 'pt,en,es',
            autoDisplay: false
        }, 'google_translate_element');
    }

    function translatePage(lang) {
        // Se for PT, restaurar original
        if (lang === 'pt') {
            // Remover tradução
            var frame = document.querySelector('.goog-te-banner-frame');
            if (frame) {
                var innerDoc = frame.contentDocument || frame.contentWindow.document;
                var restoreBtn = innerDoc.querySelector('.goog-close-link');
                if (restoreBtn) restoreBtn.click();
            }
            // Fallback: setar cookie e recarregar
            document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
            document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=.' + location.hostname;
            if (window.location.href.indexOf('#googtrans') > -1) {
                window.location.href = window.location.href.split('#')[0];
            } else {
                location.reload();
            }
            return;
        }

        // Setar cookie de tradução e recarregar
        var langCode = '/pt/' + lang;
        document.cookie = 'googtrans=' + langCode + '; path=/;';
        document.cookie = 'googtrans=' + langCode + '; path=/; domain=.' + location.hostname;
        location.reload();
    }
    </script>
    <script src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
    <style>
    /* Esconder a barra do Google Translate */
    .goog-te-banner-frame { display: none !important; }
    body { top: 0 !important; }
    .goog-te-gadget { display: none !important; }
    .skiptranslate { display: none !important; }
    body { top: 0px !important; }
    </style>

    <!-- Body Scripts from settings -->
    <?= setting('body_scripts', '') ?>
</body>
</html>
