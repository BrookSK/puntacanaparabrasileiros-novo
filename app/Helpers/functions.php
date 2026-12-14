<?php
declare(strict_types=1);

/**
 * Funções auxiliares globais do sistema.
 */

/**
 * Retorna uma configuração do sistema.
 */
function setting(string $key, mixed $default = null): mixed
{
    return \Core\App::getInstance()->setting($key, $default);
}

/**
 * Gera URL completa.
 */
function url(string $path = '/'): string
{
    return site_base_url() . '/' . ltrim($path, '/');
}

/**
 * Gera URL para asset (CSS, JS, imagem).
 *
 * Anexa uma versão global (setting "asset_version") como query string, de modo que
 * o botão "Limpar Cache" (no admin) consiga invalidar o CSS/JS em cache no navegador
 * de todos os visitantes de uma só vez, apenas incrementando essa versão.
 * Imagens e arquivos com query própria não recebem a versão.
 */
function asset(string $path): string
{
    $url = '/assets/' . ltrim($path, '/');

    // Só versiona CSS/JS (o que fica em cache agressivo no navegador) e sem query pré-existente.
    if (!str_contains($url, '?') && preg_match('/\.(css|js)$/i', $url)) {
        $version = setting('asset_version', '1');
        $url .= '?v=' . rawurlencode((string) $version);
    }

    return $url;
}

/**
 * Retorna a URL absoluta atual (sem query string) — usada para canonical/OG.
 */
function current_url(bool $withQuery = false): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443 ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    if (!$withQuery) {
        $uri = strtok($uri, '?');
    }
    return $scheme . '://' . $host . $uri;
}

/**
 * Retorna a URL base do site a partir do endereço que está sendo acessado agora
 * (o domínio muda entre teste e produção, então nada fica fixo no código).
 * Fora de uma requisição web (cron/CLI) usa a setting site_url.
 */
function site_base_url(): string
{
    $host = (string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? '');
    $host = trim(explode(',', $host)[0]);
    if ($host !== '' && preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $host)) {
        $proto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $https = $proto !== ''
            ? $proto === 'https'
            : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443);
        return ($https ? 'https' : 'http') . '://' . $host;
    }
    $url = (string) setting('site_url', '');
    return $url !== '' ? rtrim($url, '/') : 'http://localhost';
}

/**
 * Gera todas as meta tags de SEO do <head>: description, canonical, robots,
 * Open Graph e Twitter Cards. Consome as variáveis já passadas pelas views
 * (pageTitle, metaDescription) e aceita overrides opcionais.
 *
 * @param array $opts title, description, image, type (website|article|product), noindex (bool)
 */
function seo_meta_tags(array $opts = []): string
{
    $siteName = (string) setting('site_name', 'Punta Cana para Brasileiros');
    $title = trim((string) ($opts['title'] ?? $siteName));
    $description = trim((string) ($opts['description'] ?? setting('meta_description', '')));
    $type = $opts['type'] ?? 'website';
    $canonical = $opts['canonical'] ?? current_url();
    $noindex = !empty($opts['noindex']);

    // Imagem: usa a informada, senão a logo/imagem padrão do site
    $image = trim((string) ($opts['image'] ?? ''));
    if ($image !== '' && !preg_match('#^https?://#', $image)) {
        $image = site_base_url() . '/' . ltrim($image, '/');
    }
    if ($image === '') {
        $image = site_base_url() . '/assets/images/layout/PUNTA-CANA-1.png';
    }

    // Se o chamador (ex.: layout) já montou o título completo, usa verbatim
    // para não duplicar a marca no og:title/twitter:title.
    if (!empty($opts['fullTitle'])) {
        $fullTitle = trim((string) $opts['fullTitle']);
    } else {
        $fullTitle = $title !== $siteName ? ($title . ' | ' . $siteName) : $siteName;
    }

    $out = [];
    $out[] = '<meta name="description" content="' . e($description) . '">';
    $out[] = '<link rel="canonical" href="' . e($canonical) . '">';
    $out[] = $noindex
        ? '<meta name="robots" content="noindex, nofollow">'
        : '<meta name="robots" content="index, follow, max-image-preview:large">';

    // Open Graph
    $out[] = '<meta property="og:site_name" content="' . e($siteName) . '">';
    $out[] = '<meta property="og:type" content="' . e($type) . '">';
    $out[] = '<meta property="og:title" content="' . e($fullTitle) . '">';
    $out[] = '<meta property="og:description" content="' . e($description) . '">';
    $out[] = '<meta property="og:url" content="' . e($canonical) . '">';
    $out[] = '<meta property="og:image" content="' . e($image) . '">';
    $out[] = '<meta property="og:locale" content="pt_BR">';

    // Twitter Cards
    $out[] = '<meta name="twitter:card" content="summary_large_image">';
    $out[] = '<meta name="twitter:title" content="' . e($fullTitle) . '">';
    $out[] = '<meta name="twitter:description" content="' . e($description) . '">';
    $out[] = '<meta name="twitter:image" content="' . e($image) . '">';

    return implode("\n    ", $out);
}

/**
 * Renderiza um bloco JSON-LD (Schema.org) a partir de um array.
 */
function json_ld(array $data): string
{
    return '<script type="application/ld+json">'
        . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        . '</script>';
}

/**
 * JSON-LD da organização (dados da empresa) — usado no site inteiro.
 */
function json_ld_organization(): string
{
    $base = site_base_url();
    return json_ld([
        '@context' => 'https://schema.org',
        '@type' => 'TravelAgency',
        'name' => setting('site_name', 'Punta Cana para Brasileiros'),
        'url' => $base,
        'logo' => $base . '/assets/images/layout/PUNTA-CANA-1.png',
        'image' => $base . '/assets/images/layout/PUNTA-CANA-1.png',
        'telephone' => '+1 829 458 2170',
        'areaServed' => 'Punta Cana, República Dominicana',
        'sameAs' => array_values(array_unique(array_filter([
            trim((string) setting('seo_instagram_url', '')) ?: 'https://www.instagram.com/puntacanaparabrasileiros',
            trim((string) setting('seo_facebook_url', '')),
            trim((string) setting('seo_youtube_url', '')),
        ]))),
    ]);
}

/**
 * Conteúdo editável das páginas fixas (config/site_content.php + Admin → Páginas → Conteúdo do site).
 * cms_raw('home.hero_title') = valor salvo ou o texto padrão.
 */
function cms_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = BASE_PATH . '/config/site_content.php';
        $cfg = is_file($file) ? (array) require $file : [];
    }
    return $cfg;
}

function cms_field(string $key): ?array
{
    [$page, $field] = array_pad(explode('.', $key, 2), 2, '');
    foreach ((cms_config()[$page]['sections'] ?? []) as $fields) {
        if (isset($fields[$field])) return $fields[$field];
    }
    return null;
}

function cms_raw(string $key): string
{
    $saved = setting('cms.' . $key, null);
    if ($saved === '__EMPTY__') return '';
    if ($saved !== null && $saved !== '') return (string) $saved;
    $def = cms_field($key)['default'] ?? '';
    return is_array($def) ? '' : (string) $def;
}

/** Texto pronto para HTML: escapado, **negrito** e quebras de linha. */
function cms_format(string $text): string
{
    $html = e($text);
    $html = preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $html);
    return nl2br($html, false);
}

function cms(string $key): string
{
    return cms_format(cms_raw($key));
}

/** Para atributos (src, href). */
function cms_attr(string $key): string
{
    return e(cms_raw($key));
}

/** Texto com parágrafos separados por linha em branco → <p>...</p>. */
function cms_paragraphs(string $key, string $class = ''): string
{
    $out = '';
    foreach (preg_split("/\n\s*\n/", str_replace("\r", '', cms_raw($key))) as $p) {
        if (trim($p) === '') continue;
        $out .= '<p' . ($class !== '' ? ' class="' . e($class) . '"' : '') . '>' . cms_format(trim($p)) . '</p>' . "\n";
    }
    return $out;
}

/**
 * Ordem e visibilidade das seções de uma página (Admin → Páginas → Editar → Ordem das seções).
 * Retorna [['id'=>..., 'label'=>..., 'visible'=>bool], ...] na ordem salva (padrão = ordem original).
 */
function cms_block_order(string $page): array
{
    $blocks = cms_config()[$page]['blocks'] ?? [];
    $saved = json_decode((string) setting('cms.' . $page . '.__order', ''), true);
    $hidden = json_decode((string) setting('cms.' . $page . '.__hidden', ''), true);
    $hidden = is_array($hidden) ? $hidden : [];
    $ids = [];
    foreach ((is_array($saved) ? $saved : []) as $id) if (isset($blocks[$id]) && !in_array($id, $ids, true)) $ids[] = $id;
    foreach (array_keys($blocks) as $id) if (!in_array($id, $ids, true)) $ids[] = $id;
    return array_map(static fn($id) => ['id' => $id, 'label' => $blocks[$id], 'visible' => !in_array($id, $hidden, true)], $ids);
}

/** Início da página com seções reordenáveis. Cada seção começa com cms_block('id'). */
function cms_blocks_begin(string $page): void
{
    $GLOBALS['__cms_blocks'] = ['page' => $page, 'cur' => '__pre', 'parts' => []];
    ob_start();
}

function cms_block(string $id): void
{
    $st = &$GLOBALS['__cms_blocks'];
    $st['parts'][$st['cur']] = ($st['parts'][$st['cur']] ?? '') . ob_get_clean();
    $st['cur'] = $id;
    ob_start();
}

/** Fim: imprime as seções na ordem do painel. O que vem depois de cms_block('__tail') (scripts) fica sempre no fim. */
function cms_blocks_end(): void
{
    $st = &$GLOBALS['__cms_blocks'];
    $st['parts'][$st['cur']] = ($st['parts'][$st['cur']] ?? '') . ob_get_clean();
    echo $st['parts']['__pre'] ?? '';
    foreach (cms_block_order($st['page']) as $b) {
        if ($b['visible']) echo $st['parts'][$b['id']] ?? '';
    }
    echo $st['parts']['__tail'] ?? '';
    unset($GLOBALS['__cms_blocks']);
}

/** Itens de uma lista editável (depoimentos, FAQ, cards...). */
function cms_list(string $key): array
{
    $saved = setting('cms.' . $key, null);
    if ($saved !== null && $saved !== '') {
        $rows = json_decode((string) $saved, true);
        if (is_array($rows)) return array_values(array_filter($rows, 'is_array'));
    }
    $def = cms_field($key)['default'] ?? [];
    return is_array($def) ? $def : [];
}

/**
 * Escapa HTML (previne XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Converte o "texto simples" editado no painel (Políticas) em HTML seguro.
 * Regras (pensadas para quem não sabe HTML):
 *   # Título        → título de seção
 *   ## Subtítulo    → subtítulo
 *   - item          → item de lista
 *   **texto**       → negrito
 *   linha em branco → separa parágrafos
 * Todo o resto é escapado (sem HTML livre).
 */
function simple_text_to_html(?string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", (string) $text);
    $lines = explode("\n", $text);
    $html = '';
    $inList = false;
    $para = [];

    $inline = static function (string $s): string {
        $s = e($s);
        return preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s);
    };
    $flushPara = static function () use (&$para, &$html, $inline): void {
        if ($para) {
            $html .= '<p>' . implode('<br>', array_map($inline, $para)) . '</p>';
            $para = [];
        }
    };
    $closeList = static function () use (&$inList, &$html): void {
        if ($inList) { $html .= '</ul>'; $inList = false; }
    };

    foreach ($lines as $raw) {
        $line = trim($raw);
        if ($line === '') { $flushPara(); $closeList(); continue; }
        if (preg_match('/^##\s+(.+)$/u', $line, $m)) { $flushPara(); $closeList(); $html .= '<h3>' . $inline($m[1]) . '</h3>'; continue; }
        if (preg_match('/^#\s+(.+)$/u', $line, $m)) { $flushPara(); $closeList(); $html .= '<h2>' . $inline($m[1]) . '</h2>'; continue; }
        if (preg_match('/^[-•*]\s+(.+)$/u', $line, $m)) {
            $flushPara();
            if (!$inList) { $html .= '<ul>'; $inList = true; }
            $html .= '<li>' . $inline($m[1]) . '</li>';
            continue;
        }
        $closeList();
        $para[] = $line;
    }
    $flushPara();
    $closeList();
    return $html;
}

/**
 * Faz o caminho inverso (aproximado) de simple_text_to_html: transforma o HTML
 * de uma página legal em texto simples, para pré-preencher o editor do painel.
 */
function html_to_simple_text(string $html): string
{
    $html = preg_replace('/<\?php.*?\?>/s', '', $html);
    $html = preg_replace('/<(script|style)\b.*?<\/\1>/is', '', $html);
    $html = preg_replace('/<div class="legal-(image|cta)".*?<\/div>/is', '', $html);
    $html = preg_replace('/<(strong|b)>(.*?)<\/\1>/is', '**$2**', $html);
    $html = preg_replace('/<h2[^>]*>(.*?)<\/h2>/is', "\n\n# $1\n\n", $html);
    $html = preg_replace('/<h3[^>]*>(.*?)<\/h3>/is', "\n\n## $1\n\n", $html);
    $html = preg_replace('/<li[^>]*>(.*?)<\/li>/is', "\n- $1", $html);
    $html = preg_replace('/<\/(p|ul|ol)>/i', "\n\n", $html);
    $html = preg_replace('/<br\s*\/?>/i', "\n", $html);
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/[ \t]+/', ' ', $text);
    $text = preg_replace('/ *\n */', "\n", $text);
    $text = preg_replace("/\n{3,}/", "\n\n", $text);
    // Itens de lista seguidos ficam juntos (sem linha em branco entre eles)
    do {
        $before = $text;
        $text = preg_replace("/(^|\n)(- [^\n]*)\n\n(?=- )/", "$1$2\n", $text);
    } while ($text !== $before);
    return trim($text);
}

/**
 * Gera um slug amigável para URL, transliterando acentos em vez de removê-los.
 * Ex.: "Saona Clássica Catamarã (cópia)" => "saona-classica-catamara-copia".
 */
function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');

    // Transliteração de caracteres acentuados comuns (pt/es) para ASCII.
    $map = [
        'à'=>'a','á'=>'a','â'=>'a','ã'=>'a','ä'=>'a','å'=>'a',
        'è'=>'e','é'=>'e','ê'=>'e','ë'=>'e',
        'ì'=>'i','í'=>'i','î'=>'i','ï'=>'i',
        'ò'=>'o','ó'=>'o','ô'=>'o','õ'=>'o','ö'=>'o',
        'ù'=>'u','ú'=>'u','û'=>'u','ü'=>'u',
        'ç'=>'c','ñ'=>'n','ý'=>'y','ÿ'=>'y',
    ];
    $text = strtr($text, $map);

    // Remove o que não for letra/número/espaço/hífen, colapsa separadores.
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);

    return trim($text, '-');
}

/**
 * Pluraliza um nome de categoria de passageiro em português.
 * Ex.: "Adulto" -> "Adultos", "Criança" -> "Crianças", "Infantil" -> "Infantis".
 */
function pluralize_category(string $name, int $qty): string
{
    $name = trim($name);
    if ($qty <= 1 || $name === '') {
        return $name;
    }
    $lower = mb_strtolower($name, 'UTF-8');
    // Palavras terminadas em -l viram -is (infantil -> infantis).
    if (mb_substr($lower, -1) === 'l') {
        return mb_substr($name, 0, -1) . 'is';
    }
    // Terminadas em vogal ou -ão simples: adiciona "s".
    return $name . 's';
}

/**
 * Monta o rótulo de passageiros de um PASSEIO com a composição por categoria.
 * Recebe o mapa { traveler_category_id: quantidade } (coluna booking_items.pax
 * já decodificada, ou o "pax" do item de carrinho) e devolve algo como:
 *   "5 passageiros (2 adultos, 2 crianças, 1 infantil)"
 * Se não houver dados por categoria, cai num fallback com o total informado.
 *
 * @param mixed $pax  array {cat_id:qtd}, JSON string, ou null
 * @param int   $fallbackTotal total a usar quando não há composição por categoria
 */
function pax_label($pax, int $fallbackTotal = 0): string
{
    // Aceita JSON string ou array.
    if (is_string($pax)) {
        $decoded = json_decode($pax, true);
        $pax = is_array($decoded) ? $decoded : [];
    }
    if (!is_array($pax)) {
        $pax = [];
    }

    // Nomes das categorias (cacheados por request).
    static $catMap = null;
    if ($catMap === null) {
        $catMap = [];
        try {
            $rows = \Core\Database::getInstance()->fetchAll(
                "SELECT id, name FROM traveler_categories ORDER BY sort_order ASC"
            );
            foreach ($rows as $r) {
                $catMap[(int) $r['id']] = $r['name'];
            }
        } catch (\Throwable $e) {
            $catMap = [];
        }
    }

    $total = 0;
    $parts = [];
    foreach ($pax as $catId => $qty) {
        $qty = (int) $qty;
        if ($qty <= 0) continue;
        $total += $qty;
        $name = $catMap[(int) $catId] ?? 'Passageiro';
        $parts[] = $qty . ' ' . mb_strtolower(pluralize_category($name, $qty), 'UTF-8');
    }

    if ($total === 0) {
        // Sem composição por categoria: usa o total informado (fallback).
        $total = max(0, $fallbackTotal);
        return $total . ' ' . ($total === 1 ? 'passageiro' : 'passageiros');
    }

    $label = $total . ' ' . ($total === 1 ? 'passageiro' : 'passageiros');
    return $label . ' (' . implode(', ', $parts) . ')';
}

/**
 * Monta o rótulo de passageiros de um TRANSFER a partir das colunas
 * adults/children/infants. Devolve algo como:
 *   "4 passageiros (2 adultos, 1 criança, 1 infantil)"
 */
function transfer_pax_label($adults, $children = 0, $infants = 0): string
{
    $adults = (int) $adults;
    $children = (int) $children;
    $infants = (int) $infants;
    $total = $adults + $children + $infants;

    $parts = [];
    if ($adults > 0)   $parts[] = $adults . ' ' . ($adults === 1 ? 'adulto' : 'adultos');
    if ($children > 0) $parts[] = $children . ' ' . ($children === 1 ? 'criança' : 'crianças');
    if ($infants > 0)  $parts[] = $infants . ' ' . ($infants === 1 ? 'infantil' : 'infantis');

    if ($total === 0) {
        return '0 passageiros';
    }

    $label = $total . ' ' . ($total === 1 ? 'passageiro' : 'passageiros');
    return empty($parts) ? $label : $label . ' (' . implode(', ', $parts) . ')';
}

/**
 * Gera campo hidden com CSRF token.
 */
function csrf_field(): string
{
    $token = \Core\App::getInstance()->getSession()->csrfToken();
    return '<input type="hidden" name="_token" value="' . e($token) . '">';
}

/**
 * Retorna o CSRF token.
 */
function csrf_token(): string
{
    return \Core\App::getInstance()->getSession()->csrfToken();
}

/**
 * Gera campo hidden para method override (PUT, DELETE).
 */
function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
}

/**
 * Verifica se há flash message.
 */
function has_flash(string $key): bool
{
    return \Core\App::getInstance()->getSession()->hasFlash($key);
}

/**
 * Retorna flash message.
 */
function flash(string $key, mixed $default = null): mixed
{
    return \Core\App::getInstance()->getSession()->getFlash($key, $default);
}

/**
 * Retorna dados antigos (old input) do flash.
 */
function old(string $key, string $default = ''): string
{
    $old = flash('old', []);
    return (string) ($old[$key] ?? $default);
}

/**
 * Retorna erro de validação para um campo.
 */
function error(string $key): string
{
    $errors = flash('errors', []);
    return (string) ($errors[$key] ?? '');
}

/**
 * Verifica se há erro para um campo.
 */
function has_error(string $key): bool
{
    $errors = flash('errors', []);
    return isset($errors[$key]);
}

/**
 * Formata moeda (USD).
 */
function money(float $amount, string $symbol = '$'): string
{
    return $symbol . number_format($amount, 2, '.', ',');
}

/**
 * Formata data para exibição (dd/mm/yyyy).
 */
function format_date(?string $date, string $format = 'd/m/Y'): string
{
    if (!$date) return '';
    $dt = new \DateTime($date);
    return $dt->format($format);
}

/**
 * Formata data e hora.
 */
function format_datetime(?string $datetime, string $format = 'd/m/Y H:i'): string
{
    if (!$datetime) return '';
    $dt = new \DateTime($datetime);
    return $dt->format($format);
}

/**
 * Trunca texto com "...".
 */
function truncate(?string $text, int $length = 100): string
{
    if (!$text) return '';
    if (mb_strlen($text) <= $length) return $text;
    return mb_substr($text, 0, $length) . '...';
}

/**
 * Retorna classe CSS para status de booking.
 */
function booking_status_class(string $status): string
{
    return match ($status) {
        'booked', 'completed' => 'success',
        'pending' => 'warning',
        'partially_paid' => 'info',
        'cancelled', 'refunded' => 'danger',
        default => 'secondary',
    };
}

/**
 * Retorna label em PT para status de booking.
 */
function booking_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Pendente',
        'booked' => 'Confirmado',
        'partially_paid' => 'Parcialmente Pago',
        'completed' => 'Concluído',
        'cancelled' => 'Cancelado',
        'refunded' => 'Reembolsado',
        default => ucfirst($status),
    };
}

/**
 * Retorna label para status de transfer.
 */
function transfer_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Pendente',
        'confirmed' => 'Confirmado',
        'completed' => 'Concluído',
        'cancelled' => 'Cancelado',
        default => ucfirst($status),
    };
}

/**
 * Verifica se o usuário atual é admin.
 */
function is_admin(): bool
{
    $user = \Core\App::getInstance()->getSession()->get('user');
    return in_array($user['role'] ?? '', ['superadmin', 'admin', 'editor']);
}

/**
 * Verifica se o usuário atual é superadmin.
 */
function is_superadmin(): bool
{
    $user = \Core\App::getInstance()->getSession()->get('user');
    return ($user['role'] ?? '') === 'superadmin';
}

/**
 * Gestor = pode gerenciar áreas sensíveis (superadmin/admin/editor).
 * Alias semântico de is_admin() para uso no controle de acesso da equipe.
 */
function is_manager(): bool
{
    return is_admin();
}

/**
 * Verifica se o usuário é da equipe de atendimento (sem poder de gestão).
 */
function is_team(): bool
{
    $user = \Core\App::getInstance()->getSession()->get('user');
    return in_array($user['role'] ?? '', ['attendant', 'whatsapp_agent', 'comercial'], true);
}

/**
 * Retorna o usuário logado.
 */
function current_user(): ?array
{
    return \Core\App::getInstance()->getSession()->get('user');
}

/**
 * Renderiza um componente parcial.
 */
function partial(string $view, array $data = []): string
{
    return \Core\View::partial($view, $data);
}

/**
 * Gera string de tempo relativo (ex: "há 2 horas").
 */
function time_ago(string $datetime): string
{
    $now = new \DateTime();
    $past = new \DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return 'há ' . $diff->y . ' ano' . ($diff->y > 1 ? 's' : '');
    if ($diff->m > 0) return 'há ' . $diff->m . ' mês' . ($diff->m > 1 ? 'es' : '');
    if ($diff->d > 0) return 'há ' . $diff->d . ' dia' . ($diff->d > 1 ? 's' : '');
    if ($diff->h > 0) return 'há ' . $diff->h . ' hora' . ($diff->h > 1 ? 's' : '');
    if ($diff->i > 0) return 'há ' . $diff->i . ' minuto' . ($diff->i > 1 ? 's' : '');
    return 'agora';
}

/**
 * Exibe telefone com bandeira do país baseado no DDI.
 * Retorna HTML com <img> da bandeira + número formatado.
 */
function phone_with_flag(?string $phone): string
{
    if (!$phone) return '-';

    // Mapa de DDI para código de país (para a bandeira)
    $ddiMap = [
        '+55' => 'br', '+1' => 'us', '+351' => 'pt', '+54' => 'ar',
        '+57' => 'co', '+56' => 'cl', '+52' => 'mx', '+51' => 'pe',
        '+598' => 'uy', '+595' => 'py', '+593' => 'ec', '+591' => 'bo',
        '+58' => 've', '+507' => 'pa', '+506' => 'cr', '+502' => 'gt',
        '+53' => 'cu', '+34' => 'es', '+33' => 'fr', '+49' => 'de',
        '+39' => 'it', '+44' => 'gb', '+81' => 'jp', '+61' => 'au',
        '+972' => 'il', '+244' => 'ao', '+258' => 'mz',
    ];

    $countryCode = '';
    $cleanPhone = trim($phone);

    // Tentar detectar DDI no início do número
    if (str_starts_with($cleanPhone, '+')) {
        // Testar DDIs de 4, 3 e 2 dígitos (+ incluído)
        foreach ([4, 3, 2] as $len) {
            $prefix = substr($cleanPhone, 0, $len + 1); // +XXX
            if (isset($ddiMap[$prefix])) {
                $countryCode = $ddiMap[$prefix];
                break;
            }
        }
    }

    if (!$countryCode) {
        // Padrão: Brasil
        $countryCode = 'br';
    }

    $flagUrl = 'https://flagcdn.com/20x15/' . $countryCode . '.png';
    $flagHtml = '<img src="' . $flagUrl . '" alt="' . $countryCode . '" style="width:20px;height:15px;border-radius:2px;box-shadow:0 0 1px rgba(0,0,0,0.2);vertical-align:middle;margin-right:6px;">';

    return $flagHtml . e($cleanPhone);
}
