<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Trip;
use App\Models\TripCategory;
use App\Models\TripPackage;

class TripsController extends Controller
{
    private Trip $tripModel;
    private TripCategory $categoryModel;
    private TripPackage $packageModel;

    /** Resumo do último processamento de galeria (uploads tentados x falhos). */
    private array $lastGalleryStats = ['attempted' => 0, 'failed' => 0];

    public function __construct()
    {
        parent::__construct();
        $this->requireManager();
        $this->tripModel = new Trip();
        $this->categoryModel = new TripCategory();
        $this->packageModel = new TripPackage();
    }

    public function index(Request $request, Response $response): void
    {
        $page = max(1, (int) $request->query('page', '1'));
        $status = $request->query('status');
        $search = $request->query('busca');

        // Ordenação automática: mais novo primeiro (created_at DESC).
        // sort_order fica como desempate opcional (destaque manual futuro): quem tiver
        // sort_order maior sobe. Como por padrão é 0 para todos, o critério efetivo é a data.
        $order = 'sort_order DESC, created_at DESC';
        if ($search) {
            $trips = $this->tripModel->paginate($page, 20, "title LIKE ?", ['%' . $search . '%'], $order);
        } elseif ($status) {
            $trips = $this->tripModel->paginate($page, 20, "status = ?", [$status], $order);
        } else {
            $trips = $this->tripModel->paginate($page, 20, '1=1', [], $order);
        }

        $this->view('admin/trips/index', [
            'trips' => $trips,
            'currentStatus' => $status,
            'currentSearch' => $search,
            'pageTitle' => 'Gerenciar Passeios',
        ], 'admin');
    }

    public function create(Request $request, Response $response): void
    {
        $categories = $this->categoryModel->getAll();
        $travelerCategories = $this->db->fetchAll("SELECT * FROM traveler_categories ORDER BY sort_order ASC");

        $this->view('admin/trips/form', [
            'trip' => null,
            'categories' => $categories,
            'travelerCategories' => $travelerCategories,
            'allTrips' => $this->db->fetchAll("SELECT id, title, status FROM trips ORDER BY title ASC"),
            'relatedFeatureReady' => $this->columnExists('trips', 'related_trip_ids'),
            'itinerary' => [],
            'pageTitle' => 'Novo Passeio',
        ], 'admin');
    }

    public function store(Request $request, Response $response): void
    {
        $data = $request->only([
            'title', 'description', 'short_description', 'duration', 'duration_unit',
            'difficulty', 'min_pax', 'max_pax', 'meeting_point', 'important_notes',
            'departure_time_info', 'return_time_info', 'availability_info',
            'partial_payment_enabled', 'partial_payment_percent',
            'group_discount_enabled', 'group_discount_rules',
            'group_pricing_enabled',
            'composition_pricing_enabled',
            'companion_enabled', 'companion_label', 'companion_price',
            'companion_max_per_participant', 'companion_max_total', 'companion_description',
            'youtube_url',
            'meta_title', 'meta_description', 'sort_order', 'featured', 'status',
        ]);

        $data['slug'] = $this->tripModel->generateSlug($data['title']);
        $data['partial_payment_enabled'] = isset($data['partial_payment_enabled']) ? 1 : 0;
        $data['group_discount_enabled'] = isset($data['group_discount_enabled']) ? 1 : 0;
        $data['group_pricing_enabled'] = isset($data['group_pricing_enabled']) ? 1 : 0;
        $data['composition_pricing_enabled'] = isset($data['composition_pricing_enabled']) ? 1 : 0;
        $data['companion_enabled'] = isset($data['companion_enabled']) ? 1 : 0;
        $data['companion_price'] = !empty($data['companion_price']) ? (float) $data['companion_price'] : null;
        $data['companion_max_per_participant'] = !empty($data['companion_max_per_participant']) ? (int) $data['companion_max_per_participant'] : null;
        $data['companion_max_total'] = !empty($data['companion_max_total']) ? (int) $data['companion_max_total'] : null;
        $data['featured'] = isset($data['featured']) ? 1 : 0;
        $data = $this->applyFeaturedAndRelated($data, $request);

        // min_pax / max_pax: campos numéricos que podem vir vazios do form.
        // Vazio vira NULL (sem limite) para não quebrar a coluna do banco.
        $data['min_pax'] = ($data['min_pax'] ?? '') !== '' ? (int) $data['min_pax'] : null;
        $data['max_pax'] = ($data['max_pax'] ?? '') !== '' ? (int) $data['max_pax'] : null;

        // Group pricing (tabela de preço fixo por número de passageiros)
        $groupPricing = $request->input('group_pricing', []);
        $groupPricing = array_filter($groupPricing, fn($gp) => !empty($gp['pax']) && !empty($gp['price']));
        $data['group_pricing'] = !empty($groupPricing) ? json_encode(array_values($groupPricing)) : null;

        // FAQs como JSON
        $faqs = $request->input('faqs', []);
        $faqs = array_filter($faqs, fn($f) => !empty($f['question']));
        $data['faqs'] = !empty($faqs) ? json_encode(array_values($faqs)) : null;

        // Includes/Excludes como JSON
        $includes = $request->input('includes', []);
        $excludes = $request->input('excludes', []);
        $data['includes'] = !empty($includes) ? json_encode(array_filter($includes)) : null;
        $data['excludes'] = !empty($excludes) ? json_encode(array_filter($excludes)) : null;

        // Ideal para (chips) como JSON
        $idealFor = $request->input('ideal_for', []);
        $data['ideal_for'] = !empty($idealFor) ? json_encode(array_values(array_filter($idealFor))) : null;

        // Detalhes do passeio (cards de destaque abaixo do título) — independentes do roteiro
        $detailHighlights = $request->input('detail_highlights', []);
        $detailHighlights = array_values(array_filter(array_map('trim', (array) $detailHighlights), fn($v) => $v !== ''));
        $data['detail_highlights'] = !empty($detailHighlights) ? json_encode($detailHighlights) : null;

        // O que levar (lista individual por passeio) como JSON
        $whatToBring = $request->input('what_to_bring', []);
        $whatToBring = array_values(array_filter(array_map('trim', (array) $whatToBring), fn($v) => $v !== ''));
        $data['what_to_bring'] = !empty($whatToBring) ? json_encode($whatToBring) : null;

        // Faixas de horário de saída/chegada do hotel (De/Até)
        $data = $this->applyTripTimeWindows($data, $request);

        // Upload de imagem
        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $this->uploadImage($request->file('featured_image'));
        }

        // Gallery
        $gallery = $this->processGalleryUploads($request);
        $data['gallery'] = !empty($gallery) ? json_encode($gallery) : null;

        // Documentos extras
        $documents = $this->processDocumentUploads($request);
        $data['documents'] = !empty($documents) ? json_encode($documents) : null;

        $tripId = $this->tripModel->create($data);

        // Categorias
        $categoryIds = $request->input('categories', []);
        $this->tripModel->syncCategories($tripId, $categoryIds);

        // Pacotes
        $this->savePackages($tripId, $request);

        // Itinerário
        $this->saveItinerary($tripId, $request);

        // Serviços extras
        $this->saveExtraServices($tripId, $request);

        // Pacotes de composição
        $this->saveCompositionPackages($tripId, $request);

        // Log de auditoria
        \App\Services\AuditService::getInstance()->logCreate(
            'trip',
            $tripId,
            $data['title'],
            ['title' => $data['title'], 'slug' => $data['slug'], 'status' => $data['status'] ?? 'draft']
        );

        $this->flash('success', 'Passeio criado com sucesso!');
        $this->redirect('/admin/passeios/' . $tripId . '/editar');
    }

    public function edit(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $trip = $this->tripModel->find($id);
        if (!$trip) $this->abort(404);

        $categories = $this->categoryModel->getAll();
        $tripCategories = $this->tripModel->getCategories($id);
        $packages = $this->packageModel->getByTrip($id);
        foreach ($packages as &$pkg) {
            $pkg['categories'] = $this->packageModel->getCategories((int) $pkg['id']);
        }
        $itinerary = $this->tripModel->getItinerary($id);
        $extraServices = $this->tripModel->getExtraServices($id);
        $fixedDates = $this->tripModel->getFixedDates($id, false);
        $travelerCategories = $this->db->fetchAll("SELECT * FROM traveler_categories ORDER BY sort_order ASC");

        // Hotéis e horários de pickup
        $tripHotelModel = new \App\Models\TripHotel();
        $tripHotels = $tripHotelModel->getByTripWithCount($id);
        foreach ($tripHotels as &$th) {
            $th['schedules'] = $tripHotelModel->getSchedules((int) $th['id']);
        }

        // Pacotes de composição
        $compositionPackages = [];
        try {
            $compositionModel = new \App\Models\TripCompositionPackage();
            $compositionPackages = $compositionModel->getAllByTrip($id);
        } catch (\Throwable $e) {
            $compositionPackages = [];
        }

        $this->view('admin/trips/form', [
            'trip' => $trip,
            'categories' => $categories,
            'tripCategories' => array_column($tripCategories, 'id'),
            'packages' => $packages,
            'itinerary' => $itinerary,
            'extraServices' => $extraServices,
            'fixedDates' => $fixedDates,
            'travelerCategories' => $travelerCategories,
            'allTrips' => $this->db->fetchAll("SELECT id, title, status FROM trips WHERE id != ? ORDER BY title ASC", [$id]),
            'relatedFeatureReady' => $this->columnExists('trips', 'related_trip_ids'),
            'tripHotels' => $tripHotels,
            'compositionPackages' => $compositionPackages,
            'pageTitle' => 'Editar: ' . $trip['title'],
        ], 'admin');
    }

    public function update(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $trip = $this->tripModel->find($id);
        if (!$trip) $this->abort(404);

        // Diagnóstico: registra o que chegou no request (chaves de $_FILES/$_POST)
        $this->uploadLog(sprintf(
            'update(id=%d): FILES=[%s] POST_keys=[%s] featured_hasFile=%s',
            $id,
            implode(',', array_keys($_FILES)),
            implode(',', array_keys($_POST)),
            $request->hasFile('featured_image') ? 'sim' : 'nao'
        ));

        $data = $request->only([
            'title', 'description', 'short_description', 'duration', 'duration_unit',
            'difficulty', 'min_pax', 'max_pax', 'meeting_point', 'important_notes',
            'departure_time_info', 'return_time_info', 'availability_info',
            'partial_payment_enabled', 'partial_payment_percent',
            'group_discount_enabled', 'group_discount_rules',
            'group_pricing_enabled',
            'composition_pricing_enabled',
            'companion_enabled', 'companion_label', 'companion_price',
            'companion_max_per_participant', 'companion_max_total', 'companion_description',
            'youtube_url',
            'meta_title', 'meta_description', 'sort_order', 'featured', 'status',
        ]);

        if ($data['title'] !== $trip['title']) {
            $data['slug'] = $this->tripModel->generateSlug($data['title'], $id);
        }

        $data['partial_payment_enabled'] = isset($data['partial_payment_enabled']) ? 1 : 0;
        $data['group_discount_enabled'] = isset($data['group_discount_enabled']) ? 1 : 0;
        $data['group_pricing_enabled'] = isset($data['group_pricing_enabled']) ? 1 : 0;
        $data['composition_pricing_enabled'] = isset($data['composition_pricing_enabled']) ? 1 : 0;
        $data['companion_enabled'] = isset($data['companion_enabled']) ? 1 : 0;
        $data['companion_price'] = !empty($data['companion_price']) ? (float) $data['companion_price'] : null;
        $data['companion_max_per_participant'] = !empty($data['companion_max_per_participant']) ? (int) $data['companion_max_per_participant'] : null;
        $data['companion_max_total'] = !empty($data['companion_max_total']) ? (int) $data['companion_max_total'] : null;
        $data['featured'] = isset($data['featured']) ? 1 : 0;
        $data = $this->applyFeaturedAndRelated($data, $request);

        // min_pax / max_pax: campos numéricos que podem vir vazios do form.
        // Vazio vira NULL (sem limite) para não quebrar a coluna do banco.
        $data['min_pax'] = ($data['min_pax'] ?? '') !== '' ? (int) $data['min_pax'] : null;
        $data['max_pax'] = ($data['max_pax'] ?? '') !== '' ? (int) $data['max_pax'] : null;

        // Group pricing (tabela de preço fixo por número de passageiros)
        $groupPricing = $request->input('group_pricing', []);
        $groupPricing = array_filter($groupPricing, fn($gp) => !empty($gp['pax']) && !empty($gp['price']));
        $data['group_pricing'] = !empty($groupPricing) ? json_encode(array_values($groupPricing)) : null;

        // FAQs como JSON
        $faqs = $request->input('faqs', []);
        $faqs = array_filter($faqs, fn($f) => !empty($f['question']));
        $data['faqs'] = !empty($faqs) ? json_encode(array_values($faqs)) : null;

        $includes = $request->input('includes', []);
        $excludes = $request->input('excludes', []);
        $data['includes'] = !empty($includes) ? json_encode(array_filter($includes)) : null;
        $data['excludes'] = !empty($excludes) ? json_encode(array_filter($excludes)) : null;

        // Ideal para (chips) como JSON
        $idealFor = $request->input('ideal_for', []);
        $data['ideal_for'] = !empty($idealFor) ? json_encode(array_values(array_filter($idealFor))) : null;

        // Detalhes do passeio (cards de destaque abaixo do título) — independentes do roteiro
        $detailHighlights = $request->input('detail_highlights', []);
        $detailHighlights = array_values(array_filter(array_map('trim', (array) $detailHighlights), fn($v) => $v !== ''));
        $data['detail_highlights'] = !empty($detailHighlights) ? json_encode($detailHighlights) : null;

        // O que levar (lista individual por passeio) como JSON
        $whatToBring = $request->input('what_to_bring', []);
        $whatToBring = array_values(array_filter(array_map('trim', (array) $whatToBring), fn($v) => $v !== ''));
        $data['what_to_bring'] = !empty($whatToBring) ? json_encode($whatToBring) : null;

        // Faixas de horário de saída/chegada do hotel (De/Até)
        $data = $this->applyTripTimeWindows($data, $request);

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $this->uploadImage($request->file('featured_image'));
        } elseif (in_array((string) $request->input('remove_featured_image', '0'), ['1', 'true', 'on'], true)) {
            // Admin clicou em remover a imagem destacada (sem enviar outra).
            $data['featured_image'] = null;
        }

        // Galeria: só atualiza se o form enviou campos de galeria. Assim
        // evitamos apagar a galeria inteira caso o request venha truncado ou
        // sem esses campos (grava null apagaria tudo silenciosamente).
        $galleryUploadFailed = false;
        if (array_key_exists('gallery_marker', $_POST) || array_key_exists('gallery_existing', $_POST) || isset($_FILES['gallery_files'])) {
            $this->uploadLog('update: processando galeria...');
            $gallery = $this->processGalleryUploads($request);
            $stats = $this->lastGalleryStats;

            if (!empty($gallery)) {
                // Há imagens para salvar (existentes mantidas e/ou novas enviadas).
                $data['gallery'] = json_encode($gallery);
                // Se alguma nova falhou no meio do caminho, avisa (mas salva o que deu certo).
                if ($stats['failed'] > 0) {
                    $galleryUploadFailed = true;
                }
            } elseif ($stats['attempted'] > 0 && $stats['failed'] > 0) {
                // O admin tentou enviar imagens, mas TODAS falharam (ex.: pasta de
                // uploads sem permissão de escrita). NÃO apaga a galeria existente:
                // preserva o que já estava salvo e sinaliza o erro.
                $galleryUploadFailed = true;
                unset($data['gallery']);
            } else {
                // Nenhuma tentativa de upload e nenhuma imagem existente mantida:
                // o admin realmente esvaziou a galeria.
                $data['gallery'] = null;
            }
            $this->uploadLog('update: gallery final=' . ($data['gallery'] ?? 'null'));
        } else {
            $this->uploadLog('update: galeria NAO sera processada (nenhum campo de galeria no POST)');
        }

        // Documentos extras: mesma proteção da galeria.
        if (array_key_exists('docs_existing', $_POST) || isset($_FILES['doc_files'])) {
            $documents = $this->processDocumentUploads($request);
            $data['documents'] = !empty($documents) ? json_encode($documents) : null;
        }

        $this->tripModel->update($id, $data);

        // Categorias
        $categoryIds = $request->input('categories', []);
        $this->tripModel->syncCategories($id, $categoryIds);

        // Pacotes
        $this->savePackages($id, $request);

        // Itinerário
        $this->saveItinerary($id, $request);

        // Serviços extras
        $this->saveExtraServices($id, $request);

        // Pacotes de composição
        $this->saveCompositionPackages($id, $request);

        // Datas fixas
        $this->saveFixedDates($id, $request);

        // Log de auditoria
        \App\Services\AuditService::getInstance()->logUpdate(
            'trip',
            $id,
            $data['title'] ?? $trip['title'],
            $trip,
            $data
        );

        if ($galleryUploadFailed) {
            $this->flash('error', 'Passeio salvo, mas NÃO foi possível gravar uma ou mais imagens da galeria. Isso costuma ser permissão de escrita na pasta de uploads do servidor (defina 775 em public/uploads). As imagens que já existiam foram preservadas.');
        } else {
            $this->flash('success', 'Passeio atualizado com sucesso!');
        }
        $this->redirect('/admin/passeios/' . $id . '/editar');
    }

    public function destroy(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        
        // Buscar dados para auditoria antes de excluir
        $trip = $this->tripModel->find($id);
        
        $this->tripModel->delete($id);
        
        // Log de auditoria
        if ($trip) {
            \App\Services\AuditService::getInstance()->logDelete(
                'trip',
                $id,
                $trip['title'],
                ['title' => $trip['title'], 'slug' => $trip['slug']]
            );
        }
        $this->flash('success', 'Passeio excluído.');
        $this->redirect('/admin/passeios');
    }

    /**
     * Duplica um passeio (cria uma cópia independente).
     * Copia o passeio e todas as suas relações: pacotes, preços por categoria,
     * preços por dia, itinerário, serviços extras, datas fixas, categorias,
     * pacotes de composição e hotéis/horários. A cópia nasce como rascunho.
     */
    public function duplicate(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $orig = $this->tripModel->find($id);
        if (!$orig) {
            $this->flash('error', 'Passeio não encontrado.');
            $this->redirect('/admin/passeios');
            return;
        }

        $this->db->beginTransaction();
        try {
            // 1) Cria o novo passeio a partir do original
            $data = $orig;
            unset($data['id'], $data['created_at'], $data['updated_at']);
            $data['title'] = $orig['title'] . ' (Cópia)';
            $data['slug'] = $this->tripModel->generateSlug($data['title']);
            $data['status'] = 'draft';          // nasce como rascunho para revisão
            $data['featured'] = 0;              // não herda destaque
            $data['views_count'] = 0;
            $data['bookings_count'] = 0;
            $newTripId = $this->tripModel->create($data);

            // 2) Categorias (trip_category_relations)
            $catIds = array_column($this->tripModel->getCategories($id), 'id');
            if (!empty($catIds)) {
                $this->tripModel->syncCategories($newTripId, $catIds);
            }

            // 3) Tags (trip_tag_relations) — mantém filtros do frontend
            if ($this->tableExists('trip_tag_relations')) {
                $tagRels = $this->db->fetchAll("SELECT tag_id FROM trip_tag_relations WHERE trip_id = ?", [$id]);
                foreach ($tagRels as $tr) {
                    $this->db->insert('trip_tag_relations', [
                        'trip_id' => $newTripId,
                        'tag_id' => (int) $tr['tag_id'],
                    ]);
                }
            }

            // 4) Pacotes + preços por categoria + preços por dia (re-mapeando package_id)
            $packages = $this->db->fetchAll("SELECT * FROM trip_packages WHERE trip_id = ? ORDER BY sort_order ASC", [$id]);
            foreach ($packages as $pkg) {
                $newPackageId = $this->db->insert('trip_packages', [
                    'trip_id' => $newTripId,
                    'title' => $pkg['title'],
                    'description' => $pkg['description'] ?? null,
                    'sort_order' => (int) $pkg['sort_order'],
                    'status' => (int) $pkg['status'],
                ]);

                // Preços por categoria
                $cats = $this->db->fetchAll("SELECT * FROM trip_package_categories WHERE package_id = ?", [(int) $pkg['id']]);
                foreach ($cats as $c) {
                    $this->db->insert('trip_package_categories', [
                        'package_id' => $newPackageId,
                        'traveler_category_id' => (int) $c['traveler_category_id'],
                        'price' => $c['price'],
                        'sale_price' => $c['sale_price'],
                        'min_pax' => (int) $c['min_pax'],
                        'max_pax' => $c['max_pax'],
                    ]);
                }

                // Preços por dia
                $dayPricing = $this->db->fetchAll("SELECT * FROM trip_day_pricing WHERE package_id = ?", [(int) $pkg['id']]);
                foreach ($dayPricing as $dp) {
                    $this->db->insert('trip_day_pricing', [
                        'package_id' => $newPackageId,
                        'traveler_category_id' => (int) $dp['traveler_category_id'],
                        'rule_type' => $dp['rule_type'],
                        'day_key' => $dp['day_key'],
                        'price' => $dp['price'],
                        'sale_price' => $dp['sale_price'],
                        'label' => $dp['label'],
                        'active' => (int) $dp['active'],
                    ]);
                }
            }

            // 5) Itinerário
            foreach ($this->db->fetchAll("SELECT * FROM trip_itinerary WHERE trip_id = ? ORDER BY sort_order ASC", [$id]) as $it) {
                $this->db->insert('trip_itinerary', [
                    'trip_id' => $newTripId,
                    'day_number' => (int) $it['day_number'],
                    'title' => $it['title'],
                    'description' => $it['description'] ?? null,
                    'image' => $it['image'] ?? null,
                    'sort_order' => (int) $it['sort_order'],
                ]);
            }

            // 6) Serviços extras
            foreach ($this->db->fetchAll("SELECT * FROM trip_extra_services WHERE trip_id = ? ORDER BY sort_order ASC", [$id]) as $svc) {
                $this->db->insert('trip_extra_services', [
                    'trip_id' => $newTripId,
                    'name' => $svc['name'],
                    'description' => $svc['description'] ?? null,
                    'price' => $svc['price'],
                    'price_type' => $svc['price_type'],
                    'required' => (int) $svc['required'],
                    'sort_order' => (int) $svc['sort_order'],
                ]);
            }

            // 7) Datas fixas futuras (zera booked_pax; ignora datas vencidas)
            foreach ($this->db->fetchAll("SELECT * FROM trip_fixed_dates WHERE trip_id = ? AND date >= CURDATE()", [$id]) as $fd) {
                $this->db->insert('trip_fixed_dates', [
                    'trip_id' => $newTripId,
                    'date' => $fd['date'],
                    'time' => $fd['time'] ?? null,
                    'max_pax' => $fd['max_pax'],
                    'booked_pax' => 0,
                    'status' => $fd['status'],
                ]);
            }

            // 7b) Horários de saída e datas especiais futuras (Dias e Horários)
            if ($this->tableExists('trip_departure_times')) {
                foreach ($this->db->fetchAll("SELECT * FROM trip_departure_times WHERE trip_id = ?", [$id]) as $dt) {
                    $this->db->insert('trip_departure_times', [
                        'trip_id' => $newTripId,
                        'departure_time' => $dt['departure_time'],
                        'label' => $dt['label'] ?? null,
                        'weekdays' => $dt['weekdays'],
                        'sort_order' => (int) $dt['sort_order'],
                        'is_active' => (int) $dt['is_active'],
                    ]);
                }
            }
            if ($this->tableExists('trip_date_exceptions')) {
                foreach ($this->db->fetchAll("SELECT * FROM trip_date_exceptions WHERE trip_id = ? AND date_end >= CURDATE()", [$id]) as $ex) {
                    $this->db->insert('trip_date_exceptions', [
                        'trip_id' => $newTripId,
                        'exception_type' => $ex['exception_type'],
                        'date_start' => $ex['date_start'],
                        'date_end' => $ex['date_end'],
                        'note' => $ex['note'] ?? null,
                    ]);
                }
            }

            // 8) Pacotes de composição
            if ($this->tableExists('trip_composition_packages')) {
                $comps = $this->db->fetchAll("SELECT * FROM trip_composition_packages WHERE trip_id = ? ORDER BY sort_order ASC", [$id]);
                foreach ($comps as $cp) {
                    $this->db->insert('trip_composition_packages', [
                        'trip_id' => $newTripId,
                        'label' => $cp['label'],
                        'pax' => (int) $cp['pax'],
                        'units' => (int) $cp['units'],
                        'unit_label' => $cp['unit_label'] ?? null,
                        'pax_per_unit' => $cp['pax_per_unit'],
                        'price' => $cp['price'],
                        'sort_order' => (int) $cp['sort_order'],
                        'status' => $cp['status'],
                    ]);
                }
            }

            // 9) Hotéis + horários (re-mapeando trip_hotel_id)
            if ($this->tableExists('trip_hotels')) {
                $hotels = $this->db->fetchAll("SELECT * FROM trip_hotels WHERE trip_id = ? ORDER BY sort_order ASC", [$id]);
                foreach ($hotels as $h) {
                    $newHotelId = $this->db->insert('trip_hotels', [
                        'trip_id' => $newTripId,
                        'hotel_name' => $h['hotel_name'],
                        'sort_order' => (int) $h['sort_order'],
                        'is_active' => (int) $h['is_active'],
                    ]);
                    $schedules = $this->db->fetchAll("SELECT * FROM trip_hotel_schedules WHERE trip_hotel_id = ?", [(int) $h['id']]);
                    foreach ($schedules as $s) {
                        $this->db->insert('trip_hotel_schedules', [
                            'trip_hotel_id' => $newHotelId,
                            'pickup_time' => $s['pickup_time'],
                            'notes' => $s['notes'] ?? null,
                            'is_active' => (int) $s['is_active'],
                        ]);
                    }
                }
            }

            $this->db->commit();
            $this->flash('success', 'Passeio duplicado com sucesso! A cópia foi criada como rascunho. Ajuste os dados e publique quando quiser.');
            $this->redirect('/admin/passeios/' . $newTripId . '/editar');
        } catch (\Throwable $e) {
            $this->db->rollback();
            $this->flash('error', 'Erro ao duplicar o passeio: ' . $e->getMessage());
            $this->redirect('/admin/passeios');
        }
    }

    public function pricing(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $trip = $this->tripModel->find($id);
        if (!$trip) $this->abort(404);

        $packages = $this->packageModel->getByTrip($id);
        foreach ($packages as &$pkg) {
            $pkg['categories'] = $this->packageModel->getCategories((int) $pkg['id']);
            $rows = $this->db->fetchAll(
                "SELECT * FROM trip_day_pricing WHERE package_id = ? ORDER BY rule_type, day_key",
                [(int) $pkg['id']]
            );
            $pkg['rules'] = $this->groupPricingRulesForForm($rows);
        }
        unset($pkg);

        $travelerCategories = $this->db->fetchAll("SELECT * FROM traveler_categories ORDER BY sort_order ASC");

        $this->view('admin/trips/pricing', [
            'trip' => $trip,
            'packages' => $packages,
            'travelerCategories' => $travelerCategories,
            'pageTitle' => 'Preços por Dia: ' . $trip['title'],
        ], 'admin');
    }

    public function savePricing(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $rules = (array) $request->input('pricing_rules', []);
        $basePrices = (array) $request->input('base', []);

        $packages = $this->packageModel->getByTrip($id);
        $packageIds = array_map(static fn($p) => (int) $p['id'], $packages);

        // Guardar preços antigos (antes de mexer) para detectar mudanças
        $oldPrices = [];
        foreach ($packages as $pkg) {
            $oldPrices[(int)$pkg['id']] = $this->packageModel->getBasePrice((int)$pkg['id']);
        }

        // 1) Preço normal de cada faixa etária (aceita 0 = Cortesia).
        //    Só altera categorias já vinculadas ao pacote (o vínculo é feito no card "Pacotes").
        foreach ($basePrices as $packageId => $cats) {
            $packageId = (int) $packageId;
            if (!in_array($packageId, $packageIds, true) || !is_array($cats)) continue;
            foreach ($cats as $categoryId => $row) {
                if (!is_array($row)) continue;
                $price = $this->parseMoney($row['price'] ?? '');
                $sale = $this->parseMoney($row['sale_price'] ?? '');
                $this->db->update('trip_package_categories', [
                    'price' => $price ?? 0,
                    'sale_price' => ($sale !== null && $sale > 0) ? $sale : null,
                ], 'package_id = ? AND traveler_category_id = ?', [$packageId, (int) $categoryId]);
            }
        }

        // 2) Regras por dia/data: limpa e recria. NÃO alteram mais o preço normal.
        foreach ($packageIds as $pid) {
            $this->db->delete('trip_day_pricing', 'package_id = ?', [$pid]);
        }

        $typeAlias = ['yearly' => 'annual', 'specific_date' => 'specific'];
        $seen = [];
        foreach ($rules as $rule) {
            if (!is_array($rule)) continue;
            $packageId = (int) ($rule['package_id'] ?? 0);
            $categoryId = (int) ($rule['category_id'] ?? 0);
            if (!$packageId || !$categoryId || !in_array($packageId, $packageIds, true)) continue;

            // Preço vazio = linha incompleta (ignora). Preço 0 é válido (Cortesia).
            $price = $this->parseMoney($rule['price'] ?? '');
            if ($price === null) continue;
            $sale = $this->parseMoney($rule['sale_price'] ?? '');
            $salePrice = ($sale !== null && $sale > 0) ? $sale : null;

            $type = (string) ($rule['rule_type'] ?? 'weekday');
            $type = $typeAlias[$type] ?? $type;

            foreach ($this->pricingRuleKeys($type, $rule) as $dayKey) {
                $uniq = $packageId . '|' . $categoryId . '|' . $type . '|' . $dayKey;
                if (isset($seen[$uniq])) continue; // mesma regra duas vezes: vale a primeira
                $seen[$uniq] = true;
                $this->db->insert('trip_day_pricing', [
                    'package_id' => $packageId,
                    'traveler_category_id' => $categoryId,
                    'rule_type' => $type,
                    'day_key' => $dayKey,
                    'price' => $price,
                    'sale_price' => $salePrice,
                    'label' => trim((string) ($rule['label'] ?? '')) ?: null,
                    'active' => 1,
                ]);
            }
        }

        // Verificar se o preço mudou e notificar clientes
        $newPrices = [];
        foreach ($packages as $pkg) {
            $newPrices[(int)$pkg['id']] = $this->packageModel->getBasePrice((int)$pkg['id']);
        }

        $trip = $this->tripModel->find($id);
        $priceChanged = false;
        foreach ($oldPrices as $pkgId => $oldPrice) {
            $newPrice = $newPrices[$pkgId] ?? $oldPrice;
            if (abs($newPrice - $oldPrice) > 0.01) {
                $priceChanged = true;
                break;
            }
        }

        // Se preço mudou, notificar clientes que têm este passeio no carrinho
        if ($priceChanged && $trip) {
            $this->notifyClientsOfPriceChange($id, $trip['title'], $oldPrices, $newPrices);
        }

        $this->flash('success', 'Preços salvos! O site já está usando os novos valores.');
        $this->redirect('/admin/passeios/' . $id . '/precos');
    }

    /**
     * Notifica clientes logados que possuem o passeio no carrinho sobre mudança de preço.
     * Registra a mudança no banco para que a notificação seja enviada quando o cliente acessar o carrinho.
     */
    private function notifyClientsOfPriceChange(int $tripId, string $tripTitle, array $oldPrices, array $newPrices): void
    {
        $oldPrice = reset($oldPrices);
        $newPrice = reset($newPrices);

        // Registrar mudança de preço no banco para notificação futura
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS price_change_notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                trip_id INT NOT NULL,
                trip_title VARCHAR(255) NOT NULL,
                old_price DECIMAL(10,2) NOT NULL,
                new_price DECIMAL(10,2) NOT NULL,
                notified_emails TEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )"
        );

        $this->db->insert('price_change_notifications', [
            'trip_id' => $tripId,
            'trip_title' => $tripTitle,
            'old_price' => $oldPrice,
            'new_price' => $newPrice,
            'notified_emails' => '',
        ]);

        // Notificar o admin imediatamente
        $adminEmail = $this->setting('admin_email', '');
        if ($adminEmail) {
            try {
                $emailService = new \App\Services\EmailService();
                $html = '<h3>⚠️ Preço alterado: ' . htmlspecialchars($tripTitle) . '</h3>';
                $html .= '<p>O preço foi alterado no painel admin.</p>';
                $html .= '<div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:20px;margin-bottom:20px;">'
                    . '<p style="font-size:14px;font-weight:600;margin:0 0 8px;color:#1f2937;">' . htmlspecialchars($tripTitle) . '</p>'
                    . '<p style="font-size:13px;margin:0;color:#666;">Preço anterior: <span style="text-decoration:line-through;color:#dc2626;">$' . number_format($oldPrice, 2) . '</span>'
                    . ' &nbsp;&rarr;&nbsp; Novo preço: <strong style="color:#1B6F00;">$' . number_format($newPrice, 2) . '</strong></p></div>';
                $html .= '<p>Clientes com este passeio no carrinho serão notificados automaticamente ao acessarem o site.</p>';
                $emailService->send($adminEmail, 'Admin', 'Preço alterado: ' . $tripTitle, $html);
            } catch (\Throwable $e) {}
        }

        // Notificar admin por WhatsApp
        try {
            $evolutionApi = new \App\Services\EvolutionApi();
            $msg = "⚠️ *Preço alterado*\n\n";
            $msg .= "Passeio: *{$tripTitle}*\n";
            $msg .= "Preço anterior: \$" . number_format($oldPrice, 2) . "\n";
            $msg .= "Novo preço: \$" . number_format($newPrice, 2) . "\n\n";
            $msg .= "Clientes com este passeio no carrinho serão notificados ao acessar o site.";
            $evolutionApi->sendText('18294582170', $msg);
        } catch (\Throwable $e) {}
    }

    private function savePackages(int $tripId, Request $request): void
    {
        $packages = $request->input('packages', []);
        $existingPackages = $this->db->fetchAll("SELECT * FROM trip_packages WHERE trip_id = ? ORDER BY sort_order ASC", [$tripId]);
        $processedIds = [];

        foreach ($packages as $i => $pkg) {
            if (empty($pkg['title'])) continue;

            // Verificar se já existe um pacote com esse título
            $existingPkg = null;
            foreach ($existingPackages as $ep) {
                if ($ep['title'] === $pkg['title'] && !in_array((int)$ep['id'], $processedIds)) {
                    $existingPkg = $ep;
                    break;
                }
            }

            // Se não encontrou por título, tentar por posição (mesmo index)
            if (!$existingPkg && isset($existingPackages[$i]) && !in_array((int)$existingPackages[$i]['id'], $processedIds)) {
                $existingPkg = $existingPackages[$i];
            }

            if ($existingPkg) {
                // Atualizar pacote existente — NÃO toca nos preços
                $packageId = (int) $existingPkg['id'];
                $this->db->update('trip_packages', [
                    'title' => $pkg['title'],
                    'description' => $pkg['description'] ?? null,
                    'sort_order' => $i,
                ], 'id = ?', [$packageId]);
                $processedIds[] = $packageId;
            } else {
                // Criar novo pacote
                $packageId = $this->db->insert('trip_packages', [
                    'trip_id' => $tripId,
                    'title' => $pkg['title'],
                    'description' => $pkg['description'] ?? null,
                    'sort_order' => $i,
                    'status' => 1,
                ]);
                $processedIds[] = $packageId;
            }

            // Sincroniza as categorias de viajante marcadas no card "Pacotes".
            // Vincula/desvincula preservando os preços já cadastrados (a tela de
            // Preços é quem define os valores). O campo oculto categories_present
            // é sempre enviado pelo form, então mesmo com zero checkboxes marcados
            // conseguimos desvincular todas — só pulamos quando a seção não veio
            // no POST (ex.: request truncado), para não apagar vínculos por engano.
            if (!empty($pkg['categories_present'])) {
                $this->syncPackageCategories($packageId, $pkg['categories'] ?? []);
            }
        }

        // Remover pacotes que foram deletados pelo admin no form
        foreach ($existingPackages as $ep) {
            if (!in_array((int)$ep['id'], $processedIds)) {
                $this->db->delete('trip_package_categories', 'package_id = ?', [(int)$ep['id']]);
                $this->db->delete('trip_packages', 'id = ?', [(int)$ep['id']]);
            }
        }
    }

    /**
     * Sincroniza as categorias de viajante de um pacote a partir dos checkboxes
     * do card "Pacotes", SEM perder os preços já cadastrados.
     *
     * - Categorias recém-marcadas: cria o vínculo em trip_package_categories
     *   com preço 0 (o valor é definido depois na tela de Preços).
     * - Categorias desmarcadas: remove o vínculo (e, por consequência, seus preços).
     * - Categorias que continuam marcadas: NÃO são tocadas (preço preservado).
     *
     * @param array $categoryIds ids de traveler_categories marcados no form.
     */
    private function syncPackageCategories(int $packageId, array $categoryIds): void
    {
        // Normaliza os ids marcados (inteiros positivos, sem duplicados).
        $selected = array_values(array_unique(array_filter(
            array_map('intval', $categoryIds),
            static fn($id) => $id > 0
        )));

        // Ids já vinculados a este pacote hoje.
        $existing = array_map(
            static fn($row) => (int) $row['traveler_category_id'],
            $this->db->fetchAll(
                "SELECT traveler_category_id FROM trip_package_categories WHERE package_id = ?",
                [$packageId]
            )
        );

        // Remover os que foram desmarcados.
        $toRemove = array_diff($existing, $selected);
        foreach ($toRemove as $catId) {
            $this->db->delete(
                'trip_package_categories',
                'package_id = ? AND traveler_category_id = ?',
                [$packageId, $catId]
            );
        }

        // Inserir os novos (preço 0; será ajustado na tela de Preços).
        $toAdd = array_diff($selected, $existing);
        foreach ($toAdd as $catId) {
            $this->db->insert('trip_package_categories', [
                'package_id' => $packageId,
                'traveler_category_id' => $catId,
                'price' => 0,
                'sale_price' => null,
                'min_pax' => 0,
                'max_pax' => null,
            ]);
        }
    }

    private function saveItinerary(int $tripId, Request $request): void
    {
        // Só mexe no itinerário se o formulário realmente enviou o campo.
        // Sem isto, um save do form (que não inclui itinerário) apagaria
        // silenciosamente todos os itens já cadastrados.
        if (!array_key_exists('itinerary', $_POST)) return;

        $items = $request->input('itinerary', []);
        $this->db->delete('trip_itinerary', 'trip_id = ?', [$tripId]);
        foreach ($items as $i => $item) {
            if (!is_array($item) || empty($item['title'])) continue;
            $this->db->insert('trip_itinerary', [
                'trip_id' => $tripId,
                'day_number' => (int) ($item['day_number'] ?? ($i + 1)),
                'title' => $item['title'],
                'description' => $item['description'] ?? null,
                'step_time' => $this->normalizeTimeInput($item['step_time'] ?? null),
                'sort_order' => $i,
            ]);
        }
    }

    private function saveExtraServices(int $tripId, Request $request): void
    {
        // Só mexe nos serviços extras se o form enviou o campo (evita apagar
        // dados existentes quando o formulário não contém esses campos).
        if (!array_key_exists('extra_services', $_POST)) return;

        $services = $request->input('extra_services', []);
        $this->db->delete('trip_extra_services', 'trip_id = ?', [$tripId]);
        foreach ($services as $i => $svc) {
            if (empty($svc['name'])) continue;
            $this->db->insert('trip_extra_services', [
                'trip_id' => $tripId,
                'name' => $svc['name'],
                'description' => $svc['description'] ?? null,
                'price' => (float) ($svc['price'] ?? 0),
                'price_type' => $svc['price_type'] ?? 'per_person',
                'required' => isset($svc['required']) ? 1 : 0,
                'sort_order' => $i,
            ]);
        }
    }

    private function saveFixedDates(int $tripId, Request $request): void
    {
        // Só mexe nas datas fixas se o form enviou o campo (evita apagar
        // dados existentes quando o formulário não contém esses campos).
        if (!array_key_exists('fixed_dates', $_POST)) return;

        $dates = $request->input('fixed_dates', []);
        $this->db->delete('trip_fixed_dates', 'trip_id = ?', [$tripId]);
        foreach ($dates as $fd) {
            if (empty($fd['date'])) continue;
            $this->db->insert('trip_fixed_dates', [
                'trip_id' => $tripId,
                'date' => $fd['date'],
                'time' => $fd['time'] ?? null,
                'max_pax' => !empty($fd['max_pax']) ? (int) $fd['max_pax'] : null,
                'status' => $fd['status'] ?? 'available',
            ]);
        }
    }

    private function saveCompositionPackages(int $tripId, Request $request): void
    {
        $packages = $request->input('composition_packages', []);
        $compositionModel = new \App\Models\TripCompositionPackage();
        $compositionModel->syncForTrip($tripId, $packages);
    }

    /**
     * Posição em "Passeios em Destaque" e passeios relacionados escolhidos à mão.
     * Só grava se as colunas já existirem (migration 037).
     */
    private function applyFeaturedAndRelated(array $data, Request $request): array
    {
        if ($this->columnExists('trips', 'featured_order')) {
            $pos = trim((string) $request->input('featured_order', ''));
            $data['featured_order'] = ($pos !== '' && ctype_digit($pos)) ? (int) $pos : null;
        }
        if ($this->columnExists('trips', 'related_trip_ids') && $request->input('related_present')) {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('related_trip_ids', [])), fn($v) => $v > 0)));
            $data['related_trip_ids'] = $ids ? json_encode($ids) : null;
        }
        return $data;
    }

    private function columnExists(string $table, string $column): bool
    {
        static $cache = [];
        $k = $table . '.' . $column;
        if (!array_key_exists($k, $cache)) {
            try {
                $this->db->fetchColumn("SELECT `{$column}` FROM `{$table}` LIMIT 1");
                $cache[$k] = true;
            } catch (\Throwable $e) {
                $cache[$k] = false;
            }
        }
        return $cache[$k];
    }

    /** Tela "Ordem da listagem" (Todas as Experiências). */
    public function listOrder(Request $request, Response $response): void
    {
        $ready = $this->columnExists('trips', 'list_order');
        $trips = $this->db->fetchAll(
            "SELECT id, title, status, featured_image" . ($ready ? ", list_order" : "") . " FROM trips WHERE status = 'published' ORDER BY "
            . \App\Models\Trip::listOrderSql('')
        );
        $this->view('admin/trips/list-order', [
            'trips' => $trips,
            'ready' => $ready,
            'pageTitle' => 'Ordem da listagem',
        ], 'admin');
    }

    public function saveListOrder(Request $request, Response $response): void
    {
        if (!$this->columnExists('trips', 'list_order')) {
            $this->flash('error', 'O banco ainda não foi atualizado (migration 038).');
            $this->redirect('/admin/passeios/ordem');
            return;
        }
        // "ids" vem na ordem em que as linhas estão na tela (após arrastar)
        $pos = 1;
        foreach ((array) $request->input('ids', []) as $id) {
            $this->db->update('trips', ['list_order' => $pos++], 'id = ?', [(int) $id]);
        }
        $this->flash('success', 'Ordem salva! "Todas as Experiências" já mostra os passeios nessa ordem.');
        $this->redirect('/admin/passeios/ordem');
    }

    /** Tela "Passeios em Destaque": ordenar todos de uma vez. */
    public function featured(Request $request, Response $response): void
    {
        $ready = $this->columnExists('trips', 'featured_order');
        $trips = $this->db->fetchAll(
            "SELECT id, title, status, featured_image" . ($ready ? ", featured_order" : "") . " FROM trips WHERE featured = 1 ORDER BY "
            . ($ready ? "featured_order IS NULL, featured_order ASC, " : "") . "sort_order DESC, created_at DESC"
        );
        $others = $this->db->fetchAll("SELECT id, title FROM trips WHERE featured = 0 AND status = 'published' ORDER BY title ASC");
        $this->view('admin/trips/featured', [
            'trips' => $trips,
            'others' => $others,
            'ready' => $ready,
            'pageTitle' => 'Passeios em Destaque',
        ], 'admin');
    }

    public function saveFeatured(Request $request, Response $response): void
    {
        if (!$this->columnExists('trips', 'featured_order')) {
            $this->flash('error', 'O banco ainda não foi atualizado (migration 037).');
            $this->redirect('/admin/passeios/destaques');
            return;
        }
        foreach ((array) $request->input('order', []) as $id => $pos) {
            $pos = trim((string) $pos);
            $this->db->update('trips', ['featured_order' => ctype_digit($pos) ? (int) $pos : null], 'id = ?', [(int) $id]);
        }
        foreach ((array) $request->input('remove', []) as $id) {
            $this->db->update('trips', ['featured' => 0, 'featured_order' => null], 'id = ?', [(int) $id]);
        }
        $add = (int) $request->input('add_trip_id', 0);
        if ($add > 0) {
            $max = (int) $this->db->fetchColumn("SELECT COALESCE(MAX(featured_order), 0) FROM trips WHERE featured = 1");
            $this->db->update('trips', ['featured' => 1, 'featured_order' => $max + 1], 'id = ?', [$add]);
        }
        $this->flash('success', 'Passeios em destaque salvos! O site já mostra a nova ordem.');
        $this->redirect('/admin/passeios/destaques');
    }

    /**
     * Converte valor monetário do form ("12,50", "12.50", "0") em float.
     * Retorna null quando vazio/inválido (0 é um valor válido = Cortesia).
     */
    private function parseMoney(mixed $value): ?float
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') return null;
        $value = str_replace(',', '.', $value);
        if (!is_numeric($value) || (float) $value < 0) return null;
        return round((float) $value, 2);
    }

    /**
     * Gera as chaves (day_key) de uma regra de preço vinda do form amigável.
     *  weekday  → um registro por dia marcado (0=dom … 6=sáb)
     *  specific → data DD/MM/AAAA (input date Y-m-d)
     *  holiday  → DD/MM (todo ano)
     *  monthly  → dia do mês (1-31)
     *  annual   → mês (1-12)
     */
    private function pricingRuleKeys(string $type, array $rule): array
    {
        switch ($type) {
            case 'weekday':
                $days = (array) ($rule['weekdays'] ?? []);
                if (empty($days) && isset($rule['day_key']) && $rule['day_key'] !== '') $days = [$rule['day_key']];
                return array_map('strval', \App\Services\TripAvailabilityService::parseWeekdays(implode(',', $days)));
            case 'specific':
                $raw = trim((string) ($rule['date'] ?? $rule['day_key'] ?? ''));
                $d = \DateTime::createFromFormat('Y-m-d', $raw) ?: \DateTime::createFromFormat('d/m/Y', $raw);
                return $d ? [$d->format('d/m/Y')] : [];
            case 'holiday':
                $day = (int) ($rule['day'] ?? 0);
                $month = (int) ($rule['month'] ?? 0);
                if ((!$day || !$month) && preg_match('/^(\d{1,2})\/(\d{1,2})$/', trim((string) ($rule['day_key'] ?? '')), $m)) {
                    [$day, $month] = [(int) $m[1], (int) $m[2]];
                }
                return ($day >= 1 && $day <= 31 && $month >= 1 && $month <= 12) ? [sprintf('%02d/%02d', $day, $month)] : [];
            case 'monthly':
                $day = (int) ($rule['day'] ?? $rule['day_key'] ?? 0);
                return ($day >= 1 && $day <= 31) ? [(string) $day] : [];
            case 'annual':
                $month = (int) ($rule['month'] ?? $rule['day_key'] ?? 0);
                return ($month >= 1 && $month <= 12) ? [(string) $month] : [];
        }
        return [];
    }

    /**
     * Agrupa as regras salvas para o form: regras "dia da semana" com mesma
     * categoria/preço/promo/nome viram uma linha só com vários dias marcados.
     * Regras antigas do tipo "default" são ignoradas (já viraram o preço normal).
     */
    private function groupPricingRulesForForm(array $rows): array
    {
        $typeAlias = ['yearly' => 'annual', 'specific_date' => 'specific'];
        $out = [];
        $weekdayIdx = [];
        foreach ($rows as $r) {
            $type = $typeAlias[$r['rule_type']] ?? $r['rule_type'];
            if (!in_array($type, ['weekday', 'specific', 'holiday', 'monthly', 'annual'], true)) continue;
            $base = [
                'category_id' => (int) $r['traveler_category_id'],
                'rule_type' => $type,
                'price' => (float) $r['price'],
                'sale_price' => $r['sale_price'] !== null ? (float) $r['sale_price'] : null,
                'label' => (string) ($r['label'] ?? ''),
                'weekdays' => [], 'date' => '', 'day' => '', 'month' => '',
            ];
            $key = (string) $r['day_key'];
            if ($type === 'weekday') {
                $g = $base['category_id'] . '|' . $base['price'] . '|' . $base['sale_price'] . '|' . $base['label'];
                if (!isset($weekdayIdx[$g])) { $weekdayIdx[$g] = count($out); $out[] = $base; }
                $out[$weekdayIdx[$g]]['weekdays'][] = (int) $key;
                continue;
            }
            if ($type === 'specific') {
                $d = \DateTime::createFromFormat('d/m/Y', $key) ?: \DateTime::createFromFormat('Y-m-d', $key);
                $base['date'] = $d ? $d->format('Y-m-d') : '';
            } elseif ($type === 'holiday') {
                if (preg_match('/^(\d{1,2})\/(\d{1,2})$/', $key, $m)) { $base['day'] = (int) $m[1]; $base['month'] = (int) $m[2]; }
            } elseif ($type === 'monthly') {
                $base['day'] = (int) $key;
            } else {
                $base['month'] = (int) $key;
            }
            $out[] = $base;
        }
        return $out;
    }

    /**
     * Verifica se uma tabela existe no banco (para relações opcionais na duplicação).
     */
    private function tableExists(string $table): bool
    {
        try {
            $this->db->fetchColumn("SELECT 1 FROM `{$table}` LIMIT 1");
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Normaliza um horário recebido do form para HH:MM (ou null se vazio/inválido).
     */
    private function normalizeTimeInput(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') return null;
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $value, $m)) {
            return sprintf('%02d:%s', (int) $m[1], $m[2]);
        }
        return null;
    }

    /**
     * Aplica as faixas De/Até de saída e chegada do hotel (item 2 do cliente).
     * Também mantém os campos de texto antigos (departure_time_info/return_time_info)
     * preenchidos a partir da faixa, para compatibilidade com qualquer uso legado.
     */
    private function applyTripTimeWindows(array $data, Request $request): array
    {
        $ds = $this->normalizeTimeInput($request->input('departure_time_start'));
        $de = $this->normalizeTimeInput($request->input('departure_time_end'));
        $rs = $this->normalizeTimeInput($request->input('return_time_start'));
        $re = $this->normalizeTimeInput($request->input('return_time_end'));

        $data['departure_time_start'] = $ds;
        $data['departure_time_end'] = $de;
        $data['return_time_start'] = $rs;
        $data['return_time_end'] = $re;

        // Monta um texto legível a partir da faixa (fallback mantém o que o admin digitou).
        $format = function (?string $start, ?string $end): ?string {
            $s = $start ? substr($start, 0, 5) : '';
            $e = $end ? substr($end, 0, 5) : '';
            if ($s !== '' && $e !== '') return $s . ' às ' . $e;
            if ($s !== '') return $s;
            if ($e !== '') return $e;
            return null;
        };
        $depText = $format($ds, $de);
        $retText = $format($rs, $re);
        if ($depText !== null) $data['departure_time_info'] = $depText;
        if ($retText !== null) $data['return_time_info'] = $retText;

        return $data;
    }

    /**
     * Grava uma linha no log de diagnóstico de upload (storage/upload-debug.log).
     * Serve para descobrir POR QUE um upload falha no servidor de produção,
     * onde não dá pra depurar ao vivo. Pode ser removido depois que resolver.
     */
    private function uploadLog(string $msg): void
    {
        $dir = BASE_PATH . '/storage';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        @file_put_contents(
            $dir . '/upload-debug.log',
            '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL,
            FILE_APPEND
        );
    }

    private function uploadImage(array $file): ?string
    {
        $this->uploadLog(sprintf(
            'uploadImage: name=%s type=%s size=%s error=%s tmp=%s',
            $file['name'] ?? '(vazio)',
            $file['type'] ?? '(vazio)',
            $file['size'] ?? '(vazio)',
            $file['error'] ?? '(vazio)',
            $file['tmp_name'] ?? '(vazio)'
        ));

        // Sem arquivo válido enviado
        if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->uploadLog('  -> ABORTADO: arquivo ausente ou com erro de upload (error=' . ($file['error'] ?? 'null') . ')');
            return null;
        }
        if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
            $this->uploadLog('  -> ABORTADO: arquivo maior que 10MB');
            return null;
        }

        // Validação por EXTENSÃO (mais confiável que o MIME informado pelo
        // navegador, que às vezes chega vazio ou como application/octet-stream).
        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'bmp', 'avif'];
        if (!in_array($ext, $allowedExt, true)) {
            $this->uploadLog('  -> ABORTADO: extensão não permitida (ext=' . $ext . ')');
            return null;
        }

        // Garante que a pasta de uploads exista e seja gravável
        $uploadDir = BASE_PATH . '/public/uploads';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
            $this->uploadLog('  -> pasta de uploads não existia, tentei criar: ' . $uploadDir);
        }
        // Se a pasta existe mas não está gravável, tenta corrigir a permissão
        // antes de desistir (servidores compartilhados às vezes criam a pasta 755).
        if (!is_writable($uploadDir)) {
            @chmod($uploadDir, 0775);
            $this->uploadLog('  -> pasta não gravável, tentei chmod 0775: ' . $uploadDir);
        }
        if (!is_writable($uploadDir)) {
            $this->uploadLog('  -> ABORTADO: pasta de uploads NÃO GRAVÁVEL: ' . $uploadDir);
            return null;
        }

        $filename = 'trip-' . uniqid() . '.' . $ext;
        $destination = $uploadDir . '/' . $filename;

        // Tenta move_uploaded_file (caminho normal). Se falhar, cai para copy()
        // como fallback — em alguns ambientes (open_basedir, tmp em outro mount)
        // o move falha mas o copy funciona.
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            $this->uploadLog('  -> move_uploaded_file FALHOU, tentando copy() como fallback: ' . $destination);
            if (!@copy($file['tmp_name'], $destination)) {
                $this->uploadLog('  -> ABORTADO: copy() também FALHOU para: ' . $destination);
                return null;
            }
            $this->uploadLog('  -> OK via copy() fallback: ' . $destination);
        } else {
            $this->uploadLog('  -> OK: gravado em ' . $destination);
        }

        // Garante que o arquivo gravado seja legível pelo servidor web.
        @chmod($destination, 0644);
        return '/uploads/' . $filename;
    }

    /**
     * Processa uploads de galeria (múltiplos arquivos).
     */
    private function processGalleryUploads(Request $request): array
    {
        $urls = [];
        $attempted = 0; // arquivos que o usuário tentou enviar
        $failed = 0;    // uploads que falharam (ex.: pasta sem permissão)

        // Imagens existentes que foram mantidas pelo admin
        $existingImages = $request->input('gallery_existing', []);
        $this->uploadLog('processGalleryUploads: gallery_existing=' . json_encode($existingImages));
        foreach ($existingImages as $img) {
            $img = trim($img);
            if (!empty($img)) {
                $urls[] = $img;
            }
        }

        // Arquivos enviados por upload
        $this->uploadLog('processGalleryUploads: FILES[gallery_files] exists=' . (isset($_FILES['gallery_files']) ? 'sim' : 'nao'));
        if (isset($_FILES['gallery_files'])) {
            $files = $_FILES['gallery_files'];
            $this->uploadLog('processGalleryUploads: gallery_files=' . json_encode($files));
            $count = is_array($files['name']) ? count($files['name']) : 0;
            $this->uploadLog('processGalleryUploads: count=' . $count);
            for ($i = 0; $i < $count; $i++) {
                $this->uploadLog(sprintf(
                    'processGalleryUploads: file[%d] name=%s error=%s size=%s',
                    $i,
                    $files['name'][$i] ?? '(vazio)',
                    $files['error'][$i] ?? '(vazio)',
                    $files['size'][$i] ?? '(vazio)'
                ));
                // Ignora slots vazios (nenhum arquivo escolhido naquele índice).
                if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $attempted++;
                if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                    $failed++;
                    $this->uploadLog('  -> SKIP: error != UPLOAD_ERR_OK (error=' . $files['error'][$i] . ') no arquivo ' . ($files['name'][$i] ?? '?'));
                    continue;
                }
                $uploaded = $this->uploadImage([
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i],
                ]);
                if ($uploaded) {
                    $urls[] = $uploaded;
                    $this->uploadLog('  -> ADDED: ' . $uploaded);
                } else {
                    $failed++;
                    $this->uploadLog('  -> FAILED: uploadImage retornou null');
                }
            }
        }

        // Guarda o resumo da última execução para o controller consultar.
        $this->lastGalleryStats = ['attempted' => $attempted, 'failed' => $failed];

        $this->uploadLog('processGalleryUploads: resultado final=' . json_encode($urls));
        return $urls;
    }

    /**
     * Processa uploads de documentos extras.
     */
    private function processDocumentUploads(Request $request): array
    {
        $documents = [];

        // Documentos existentes mantidos pelo admin
        $existingDocs = $request->input('docs_existing', []);
        foreach ($existingDocs as $docJson) {
            $doc = json_decode($docJson, true);
            if ($doc && !empty($doc['path'])) {
                $documents[] = $doc;
            }
        }

        // Novos documentos enviados por upload
        if (isset($_FILES['doc_files'])) {
            $files = $_FILES['doc_files'];
            $count = is_array($files['name']) ? count($files['name']) : 0;
            $allowedTypes = [
                'application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp',
                'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ];

            for ($i = 0; $i < $count; $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                if ($files['size'][$i] > 10 * 1024 * 1024) continue;
                if (!in_array($files['type'][$i], $allowedTypes)) continue;

                $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
                $filename = 'doc-' . uniqid() . '.' . $ext;
                $destination = BASE_PATH . '/public/uploads/' . $filename;
                move_uploaded_file($files['tmp_name'][$i], $destination);

                $documents[] = [
                    'name' => $files['name'][$i],
                    'path' => '/uploads/' . $filename,
                    'type' => $ext,
                    'size' => $files['size'][$i],
                ];
            }
        }

        return $documents;
    }
}
