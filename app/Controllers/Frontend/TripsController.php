<?php
declare(strict_types=1);

namespace App\Controllers\Frontend;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Trip;
use App\Models\TripCategory;
use App\Models\TripPackage;
use App\Models\Wishlist;

class TripsController extends Controller
{
    private Trip $tripModel;
    private TripCategory $categoryModel;
    private TripPackage $packageModel;

    public function __construct()
    {
        parent::__construct();
        $this->tripModel = new Trip();
        $this->categoryModel = new TripCategory();
        $this->packageModel = new TripPackage();
    }

    public function index(Request $request, Response $response): void
    {
        $page = max(1, (int) $request->query('page', '1'));
        $category = $request->query('categoria');
        $search = $request->query('busca');
        $orderBy = $request->query('ordenar', 'relevancia');
        $duration = $request->query('duracao');

        // Validar valores permitidos
        $allowedOrders = ['relevancia', 'preco_asc', 'preco_desc', 'recente', 'antigo'];
        if (!in_array($orderBy, $allowedOrders)) {
            $orderBy = 'relevancia';
        }

        if ($search) {
            $trips = $this->tripModel->search($search, $page, 12);
        } elseif ($category) {
            $cat = $this->categoryModel->findBySlug($category);
            if ($cat) {
                $trips = $this->tripModel->getByCategory((int) $cat['id'], $page, 12, $orderBy);
            } else {
                $trips = $this->tripModel->getPublished($page, 12, $orderBy);
            }
        } else {
            $trips = $this->tripModel->getPublished($page, 12, $orderBy);
        }

        // Adicionar preço mínimo a cada trip
        foreach ($trips['items'] as &$trip) {
            $packages = $this->packageModel->getByTrip((int) $trip['id']);
            $trip['min_price'] = 0;
            $trip['regular_price'] = 0;
            if (!empty($trip['group_pricing_enabled']) && !empty($trip['group_pricing'])) {
                $gpRules = json_decode($trip['group_pricing'], true);
                if (is_array($gpRules) && !empty($gpRules)) {
                    usort($gpRules, fn($a, $b) => (int)($a['pax'] ?? 0) - (int)($b['pax'] ?? 0));
                    $trip['min_price'] = (float) $gpRules[0]['price'];
                    $trip['regular_price'] = $trip['min_price'];
                }
            } elseif (!empty($packages)) {
                $trip['min_price'] = $this->packageModel->getBasePrice((int) $packages[0]['id']);
                $trip['regular_price'] = $this->packageModel->getRegularPrice((int) $packages[0]['id']);
            }
            $trip['rating'] = $this->tripModel->getAverageRating((int) $trip['id']);
        }

        $categories = $this->categoryModel->getWithTripCount();

        // Buscar passeios em destaque (featured)
        $featuredTrips = $this->tripModel->getFeatured(6);
        foreach ($featuredTrips as &$ft) {
            $packages = $this->packageModel->getByTrip((int) $ft['id']);
            $ft['min_price'] = 0;
            $ft['regular_price'] = 0;
            if (!empty($ft['group_pricing_enabled']) && !empty($ft['group_pricing'])) {
                $gpRules = json_decode($ft['group_pricing'], true);
                if (is_array($gpRules) && !empty($gpRules)) {
                    usort($gpRules, fn($a, $b) => (int)($a['pax'] ?? 0) - (int)($b['pax'] ?? 0));
                    $ft['min_price'] = (float) $gpRules[0]['price'];
                    $ft['regular_price'] = $ft['min_price'];
                }
            } elseif (!empty($packages)) {
                $ft['min_price'] = $this->packageModel->getBasePrice((int) $packages[0]['id']);
                $ft['regular_price'] = $this->packageModel->getRegularPrice((int) $packages[0]['id']);
            }
            $ft['rating'] = $this->tripModel->getAverageRating((int) $ft['id']);
        }

        $this->view('frontend/trips/index', [
            'trips' => $trips,
            'featuredTrips' => $featuredTrips,
            'categories' => $categories,
            'currentCategory' => $category,
            'currentSearch' => $search,
            'currentOrder' => $orderBy,
            'currentDuration' => $duration,
            'pageTitle' => 'Passeios em Punta Cana',
        ], 'app');
    }

    /**
     * Comparador automático de passeios.
     * O cliente seleciona até 4 passeios e o sistema monta uma tabela comparativa
     * usando os dados já cadastrados (preço, duração, dificuldade, inclui/não inclui, etc.).
     */
    public function compare(Request $request, Response $response): void
    {
        // IDs vindos da query string: ?ids=1,2,3
        $idsParam = $request->query('ids', '');
        $ids = array_filter(array_map('intval', explode(',', (string) $idsParam)));
        $ids = array_slice(array_values($ids), 0, 4); // máximo 4

        $compareTrips = [];
        $allIncludeItems = [];

        if (!empty($ids)) {
            $found = $this->tripModel->findByIds($ids);

            // Reordenar conforme a ordem dos IDs enviados
            $byId = [];
            foreach ($found as $t) $byId[(int) $t['id']] = $t;

            foreach ($ids as $id) {
                if (!isset($byId[$id])) continue;
                $trip = $byId[$id];

                // Preço
                $packages = $this->packageModel->getByTrip((int) $trip['id']);
                $trip['min_price'] = 0;
                if (!empty($trip['group_pricing_enabled']) && !empty($trip['group_pricing'])) {
                    $gpRules = json_decode($trip['group_pricing'], true);
                    if (is_array($gpRules) && !empty($gpRules)) {
                        usort($gpRules, fn($a, $b) => (int)($a['pax'] ?? 0) - (int)($b['pax'] ?? 0));
                        $trip['min_price'] = (float) $gpRules[0]['price'];
                    }
                } elseif (!empty($packages)) {
                    $trip['min_price'] = $this->packageModel->getBasePrice((int) $packages[0]['id']);
                }

                $trip['rating'] = $this->tripModel->getAverageRating((int) $trip['id']);
                $trip['includes_arr'] = !empty($trip['includes']) ? (json_decode($trip['includes'], true) ?: []) : [];
                $trip['excludes_arr'] = !empty($trip['excludes']) ? (json_decode($trip['excludes'], true) ?: []) : [];

                // Coletar todos os itens de "inclui" para a tabela cruzada
                foreach ($trip['includes_arr'] as $inc) {
                    $key = mb_strtolower(trim($inc));
                    if ($key !== '') $allIncludeItems[$key] = trim($inc);
                }

                $compareTrips[] = $trip;
            }
        }

        // Ordenar itens de inclui alfabeticamente
        asort($allIncludeItems);

        // Lista de todos os passeios para o seletor
        $allTrips = $this->tripModel->getAllForSelect();

        $this->view('frontend/trips/compare', [
            'compareTrips' => $compareTrips,
            'allIncludeItems' => $allIncludeItems,
            'allTrips' => $allTrips,
            'selectedIds' => $ids,
            'pageTitle' => 'Comparar Passeios',
        ], 'app');
    }

    public function category(Request $request, Response $response): void
    {
        $slug = $request->param('slug', '');
        $page = max(1, (int) $request->query('page', '1'));
        $orderBy = $request->query('ordenar', 'relevancia');

        // Validar valores permitidos
        $allowedOrders = ['relevancia', 'preco_asc', 'preco_desc', 'recente'];
        if (!in_array($orderBy, $allowedOrders)) {
            $orderBy = 'relevancia';
        }

        $cat = $this->categoryModel->findBySlug($slug);
        if (!$cat) {
            $this->abort(404, 'Categoria não encontrada.');
        }

        // Coletar todos os filtros da sidebar
        $priceRange = $this->tripModel->getPriceRange();
        $durationRange = $this->tripModel->getDurationRange();

        $currentFilters = [
            'destino' => array_filter((array) ($request->query('destino') ?? [])),
            'preco_min' => $request->query('preco_min'),
            'preco_max' => $request->query('preco_max'),
            'duracao_min' => $request->query('duracao_min'),
            'duracao_max' => $request->query('duracao_max'),
            'atividade' => array_filter((array) ($request->query('atividade') ?? [])),
            'tag' => array_filter((array) ($request->query('tag') ?? [])),
            'data' => array_filter((array) ($request->query('data') ?? [])),
        ];

        // Não aplicar filtro de preço se os valores são iguais ao range completo
        if ((int)($currentFilters['preco_min'] ?? 0) <= $priceRange['min']) {
            $currentFilters['preco_min'] = null;
        }
        if ((int)($currentFilters['preco_max'] ?? 0) >= $priceRange['max']) {
            $currentFilters['preco_max'] = null;
        }
        // Não aplicar filtro de duração se os valores são iguais ao range completo
        if ((int)($currentFilters['duracao_min'] ?? 0) <= $durationRange['min']) {
            $currentFilters['duracao_min'] = null;
        }
        if ((int)($currentFilters['duracao_max'] ?? 0) >= $durationRange['max']) {
            $currentFilters['duracao_max'] = null;
        }

        // Buscar passeios com filtros
        $trips = $this->tripModel->getFiltered((int) $cat['id'], $currentFilters, $orderBy, $page, 12);

        // Adicionar preço mínimo e próximas datas a cada trip
        foreach ($trips['items'] as &$trip) {
            $packages = $this->packageModel->getByTrip((int) $trip['id']);
            $trip['min_price'] = 0;
            $trip['regular_price'] = 0;
            if (!empty($trip['group_pricing_enabled']) && !empty($trip['group_pricing'])) {
                $gpRules = json_decode($trip['group_pricing'], true);
                if (is_array($gpRules) && !empty($gpRules)) {
                    usort($gpRules, fn($a, $b) => (int)($a['pax'] ?? 0) - (int)($b['pax'] ?? 0));
                    $trip['min_price'] = (float) $gpRules[0]['price'];
                    $trip['regular_price'] = $trip['min_price'];
                }
            } elseif (!empty($packages)) {
                $trip['min_price'] = $this->packageModel->getBasePrice((int) $packages[0]['id']);
                $trip['regular_price'] = $this->packageModel->getRegularPrice((int) $packages[0]['id']);
            }
            $trip['next_dates'] = $this->tripModel->getFixedDates((int) $trip['id'], true);
        }

        // Dados para os filtros da sidebar
        $categories = $this->categoryModel->getWithTripCount();

        // Tags e datas (requerem migration 017)
        try {
            $destinations = $this->tripModel->getTagsWithCount('destino');
            $activities = $this->tripModel->getTagsWithCount('atividade');
            $tags = $this->tripModel->getTagsWithCount('tag');
            $availableDates = $this->tripModel->getAvailableMonths();
        } catch (\Throwable $e) {
            $destinations = [];
            $activities = [];
            $tags = [];
            $availableDates = [];
        }

        // Mapeamento categoria → tag que deve estar pré-selecionada
        $categoryTagMap = [
            'familia' => 'adequado-para-criancas',
            'aventura' => 'amigo-da-natureza',
            'noturno' => 'vida-noturna',
            'romantico' => 'romantico',
        ];
        $lockedTag = $categoryTagMap[$cat['slug']] ?? null;

        // Se tem tag travada, garantir que está nos filtros
        if ($lockedTag && !in_array($lockedTag, $currentFilters['tag'])) {
            $currentFilters['tag'][] = $lockedTag;
        }

        $this->view('frontend/trips/category', [
            'trips' => $trips,
            'category' => $cat,
            'categories' => $categories,
            'destinations' => $destinations,
            'activities' => $activities,
            'tags' => $tags,
            'availableDates' => $availableDates,
            'priceRange' => $priceRange,
            'durationRange' => $durationRange,
            'currentFilters' => $currentFilters,
            'currentOrder' => $orderBy,
            'lockedTag' => $lockedTag,
            'pageTitle' => $cat['name'] . ' - Passeios em Punta Cana',
        ], 'app');
    }

    public function show(Request $request, Response $response): void
    {
        $slug = $request->param('slug', '');
        $trip = $this->tripModel->findBySlug($slug);

        if (!$trip || $trip['status'] !== 'published') {
            $this->abort(404, 'Passeio não encontrado.');
        }

        // Incrementar views
        $this->tripModel->incrementViews((int) $trip['id']);

        // Dados completos
        $tripId = (int) $trip['id'];
        $packages = $this->packageModel->getByTrip($tripId);
        foreach ($packages as &$pkg) {
            $pkg['categories'] = $this->packageModel->getCategories((int) $pkg['id']);
            // Antes de escolher a data, cada faixa mostra o MENOR preço da semana
            // (preço normal x regras por dia). Ao escolher a data, o modal busca o preço do dia.
            foreach ($pkg['categories'] as &$c) {
                $p = (float) $c['price'];
                $s = ($c['sale_price'] !== null && $c['sale_price'] !== '') ? (float) $c['sale_price'] : 0.0;
                $eff = ($s > 0 && $s < $p) ? $s : $p;
                if ($eff <= 0) continue;
                $minRule = $this->packageModel->minRulePrice((int) $pkg['id'], (int) $c['traveler_category_id']);
                if ($minRule !== null && $minRule < $eff) {
                    $c['price'] = $minRule;
                    $c['sale_price'] = null;
                }
            }
            unset($c);
            $pkg['base_price'] = $this->packageModel->getBasePrice((int) $pkg['id']);
        }
        unset($pkg);

        // Se group pricing ativo (e composition NÃO ativo), sobrescrever base_price com preço da 1ª faixa
        if (!empty($trip['group_pricing_enabled']) && !empty($trip['group_pricing']) && empty($trip['composition_pricing_enabled'])) {
            $gpRules = json_decode($trip['group_pricing'], true);
            if (is_array($gpRules) && !empty($gpRules)) {
                usort($gpRules, fn($a, $b) => (int)($a['pax'] ?? 0) - (int)($b['pax'] ?? 0));
                $gpFirstPrice = (float) $gpRules[0]['price'];
                foreach ($packages as &$pkg) {
                    $pkg['base_price'] = $gpFirstPrice;
                }
            }
        }

        $categories = $this->tripModel->getCategories($tripId);
        $itinerary = $this->tripModel->getItinerary($tripId);
        $extraServices = $this->tripModel->getExtraServices($tripId);
        $fixedDates = $this->tripModel->getFixedDates($tripId);
        $reviews = $this->tripModel->getReviews($tripId);
        $rating = $this->tripModel->getAverageRating($tripId);
        $relatedTrips = $this->tripModel->getRelated($tripId);
        // "Passeios em Destaque" da página: os marcados como destaque, na ordem do painel
        $featuredTrips = $this->tripModel->getFeatured(4, $tripId);

        // FAQs do passeio (primeiro tenta do campo JSON, depois da tabela)
        $tripFaqs = [];
        if (!empty($trip['faqs'])) {
            $tripFaqs = json_decode($trip['faqs'], true) ?: [];
        }
        if (empty($tripFaqs)) {
            $tripFaqs = $this->db->fetchAll(
                "SELECT * FROM trip_faqs WHERE trip_id = ? ORDER BY sort_order ASC",
                [$tripId]
            );
        }

        // Verificar wishlist
        $inWishlist = false;
        $user = $this->currentUser();
        if ($user) {
            $wishlistModel = new Wishlist();
            $inWishlist = $wishlistModel->isInWishlist((int) $user['id'], $tripId);
        }

        // Gallery
        $gallery = $trip['gallery'] ? json_decode($trip['gallery'], true) : [];
        $includes = $trip['includes'] ? json_decode($trip['includes'], true) : [];
        $excludes = $trip['excludes'] ? json_decode($trip['excludes'], true) : [];
        // O que levar (item individual por passeio)
        $whatToBring = !empty($trip['what_to_bring']) ? (json_decode($trip['what_to_bring'], true) ?: []) : [];
        $whatToBring = is_array($whatToBring) ? array_values(array_filter(array_map('trim', $whatToBring), fn($v) => $v !== '')) : [];

        // Avaliações reais do Google (Places API com cache, ou valores manuais do passeio)
        $googleReviews = null;
        try {
            $googleReviews = (new \App\Services\GoogleReviewsService())->getForTrip($trip);
        } catch (\Throwable $e) {
            $googleReviews = null;
        }

        // Pacotes de composição
        $compositionPackages = [];
        if (!empty($trip['composition_pricing_enabled'])) {
            $compositionModel = new \App\Models\TripCompositionPackage();
            $compositionPackages = $compositionModel->getByTrip($tripId);
        }

        // Dias fechados, datas especiais e horários de saída (calendário do modal de reserva)
        try {
            $tripAvailability = (new \App\Services\TripAvailabilityService())->getFrontendConfig($tripId);
        } catch (\Throwable $e) {
            $tripAvailability = ['closed_weekdays' => [], 'exceptions' => [], 'departure_times' => []];
        }

        // ── Dados estruturados (JSON-LD) para o Google ──
        $base = site_base_url();
        $minPrice = 0.0;
        foreach ($packages as $pkg) {
            $bp = (float) ($pkg['base_price'] ?? 0);
            if ($bp > 0 && ($minPrice === 0.0 || $bp < $minPrice)) $minPrice = $bp;
        }
        $tripImage = !empty($trip['featured_image'])
            ? (preg_match('#^https?://#', $trip['featured_image']) ? $trip['featured_image'] : $base . $trip['featured_image'])
            : $base . '/assets/images/layout/PUNTA-CANA-1.png';

        $productLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $trip['title'],
            'description' => $trip['meta_description'] ?: ($trip['short_description'] ?: ''),
            'image' => $tripImage,
            'brand' => ['@type' => 'Brand', 'name' => setting('site_name', 'Punta Cana para Brasileiros')],
            'url' => $base . '/passeios/' . $trip['slug'],
        ];
        if ($minPrice > 0) {
            $productLd['offers'] = [
                '@type' => 'Offer',
                'price' => number_format($minPrice, 2, '.', ''),
                'priceCurrency' => 'USD',
                'availability' => 'https://schema.org/InStock',
                'url' => $base . '/passeios/' . $trip['slug'],
            ];
        }
        $reviewCount = is_array($reviews) ? count($reviews) : 0;
        if ($rating > 0 && $reviewCount > 0) {
            $productLd['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) $rating,
                'reviewCount' => (string) $reviewCount,
                'bestRating' => '5',
                'worstRating' => '1',
            ];
        }

        $breadcrumbLd = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => $base . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Passeios', 'item' => $base . '/passeios'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $trip['title'], 'item' => $base . '/passeios/' . $trip['slug']],
            ],
        ];

        $jsonLd = json_ld($productLd) . "\n    " . json_ld($breadcrumbLd);

        $this->view('frontend/trips/show', [
            'trip' => $trip,
            'packages' => $packages,
            'categories' => $categories,
            'itinerary' => $itinerary,
            'extraServices' => $extraServices,
            'fixedDates' => $fixedDates,
            'reviews' => $reviews,
            'rating' => $rating,
            'relatedTrips' => $relatedTrips,
            'tripFaqs' => $tripFaqs,
            'inWishlist' => $inWishlist,
            'gallery' => $gallery,
            'includes' => $includes,
            'excludes' => $excludes,
            'whatToBring' => $whatToBring,
            'googleReviews' => $googleReviews,
            'compositionPackages' => $compositionPackages,
            'tripAvailability' => $tripAvailability,
            'featuredTrips' => $featuredTrips,
            'pageTitle' => $trip['meta_title'] ?: $trip['title'],
            'metaDescription' => $trip['meta_description'] ?: $trip['short_description'],
            'ogImage' => $tripImage,
            'ogType' => 'product',
            'jsonLd' => $jsonLd,
        ], 'app');
    }
}
