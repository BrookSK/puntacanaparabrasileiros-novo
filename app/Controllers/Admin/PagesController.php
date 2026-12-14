<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Setting;

/**
 * Páginas do site criadas/editadas pelo admin (ex.: "Ilha Saona") e tela de SEO geral.
 * As páginas ficam públicas em /pagina/{slug}.
 */
class PagesController extends Controller
{
    /** Campos extras da migration 039 (só gravados se a coluna existir). */
    private const EXTRA = ['subtitle', 'cover_image', 'og_image', 'focus_keyword', 'canonical_url', 'noindex', 'cta_text', 'cta_url'];

    /** Chaves da tela de SEO geral. */
    private const SEO_KEYS = [
        'seo_home_title', 'meta_description', 'seo_default_og_image', 'seo_google_verification',
        'seo_bing_verification', 'google_analytics_id', 'seo_gtm_id', 'seo_facebook_pixel_id',
        'seo_instagram_url', 'seo_facebook_url', 'seo_youtube_url', 'seo_noindex_site', 'head_scripts',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->requireManager();
    }

    public function index(Request $request, Response $response): void
    {
        $pages = $this->db->fetchAll("SELECT * FROM pages ORDER BY sort_order ASC, title ASC");
        $this->view('admin/pages/index', [
            'pages' => $pages,
            'sitePages' => cms_config(),
            'migrationReady' => $this->columnExists('pages', 'cover_image'),
            'pageTitle' => 'Páginas do site',
        ], 'admin');
    }

    public function create(Request $request, Response $response): void
    {
        $this->view('admin/pages/form', [
            'page' => ['status' => 'draft', 'sort_order' => 0],
            'migrationReady' => $this->columnExists('pages', 'cover_image'),
            'pageTitle' => 'Nova página',
        ], 'admin');
    }

    public function store(Request $request, Response $response): void
    {
        $data = $this->collect($request, null, $error);
        if ($error) {
            $this->flash('error', $error);
            $this->redirect('/admin/paginas/criar');
            return;
        }
        $id = $this->db->insert('pages', $data);
        $this->flash('success', 'Página criada.' . ($data['status'] === 'published' ? ' Endereço: /pagina/' . $data['slug'] : ' Está como rascunho: publique quando estiver pronta.'));
        $this->redirect('/admin/paginas/' . $id . '/editar');
    }

    public function edit(Request $request, Response $response): void
    {
        $page = $this->find((int) $request->param('id'));
        $this->view('admin/pages/form', [
            'page' => $page,
            'migrationReady' => $this->columnExists('pages', 'cover_image'),
            'pageTitle' => 'Editar página',
        ], 'admin');
    }

    public function update(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $this->find($id);
        $data = $this->collect($request, $id, $error);
        if ($error) {
            $this->flash('error', $error);
            $this->redirect('/admin/paginas/' . $id . '/editar');
            return;
        }
        $this->db->update('pages', $data, 'id = ?', [$id]);
        $this->flash('success', 'Página salva.');
        $this->redirect('/admin/paginas/' . $id . '/editar');
    }

    public function destroy(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $this->find($id);
        $this->db->query("DELETE FROM pages WHERE id = ?", [$id]);
        $this->flash('success', 'Página excluída.');
        $this->redirect('/admin/paginas');
    }

    /** Upload de imagem do editor/capa. Responde JSON {url} ou {error}. */
    public function uploadImage(Request $request, Response $response): void
    {
        $file = $_FILES['image'] ?? null;
        $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!$file || $err === UPLOAD_ERR_NO_FILE) { $this->json(['error' => 'Nenhuma imagem enviada.'], 422); return; }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) { $this->json(['error' => 'Imagem muito grande (limite ' . ini_get('upload_max_filesize') . ').'], 422); return; }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) { $this->json(['error' => 'Falha no envio (código ' . $err . ').'], 422); return; }
        if ($file['size'] > 8 * 1024 * 1024) { $this->json(['error' => 'A imagem passa de 8 MB.'], 422); return; }
        $info = @getimagesize($file['tmp_name']);
        $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
        if (!$info || !isset($map[$info[2]])) { $this->json(['error' => 'Formato não aceito. Use JPG, PNG, WebP ou GIF.'], 422); return; }
        $dir = BASE_PATH . '/public/uploads/pages';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $name = 'page-' . date('Ymd') . '-' . bin2hex(random_bytes(5)) . '.' . $map[$info[2]];
        if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) { $this->json(['error' => 'O servidor não conseguiu gravar o arquivo (permissão da pasta uploads).'], 500); return; }
        $this->json(['url' => '/uploads/pages/' . $name]);
    }

    // ===== Conteúdo das páginas fixas (Home, Transfers, Sobre, Contato, Passeios) =====

    public function contentIndex(Request $request, Response $response): void
    {
        // A lista das páginas do site agora fica direto em Admin → Páginas
        $this->redirect('/admin/paginas');
    }

    public function contentEdit(Request $request, Response $response): void
    {
        $slug = (string) $request->param('page');
        $cfg = cms_config()[$slug] ?? null;
        if (!$cfg) $this->abort(404, 'Página não encontrada.');
        $this->view('admin/pages/content-edit', ['slug' => $slug, 'cfg' => $cfg, 'pageTitle' => 'Editar ' . $cfg['title']], 'admin');
    }

    public function contentSave(Request $request, Response $response): void
    {
        $slug = (string) $request->param('page');
        $cfg = cms_config()[$slug] ?? null;
        if (!$cfg) $this->abort(404, 'Página não encontrada.');
        $s = new Setting();
        // Ordem e visibilidade das seções
        if (!empty($cfg['blocks'])) {
            $order = array_values(array_filter((array) $request->input('__order', []), fn($id) => isset($cfg['blocks'][$id])));
            $visible = (array) $request->input('__visible', []);
            $hidden = array_values(array_filter(array_keys($cfg['blocks']), fn($id) => !in_array($id, $visible, true)));
            $s->setWithGroup('cms.' . $slug . '.__order', $order === array_keys($cfg['blocks']) ? '' : json_encode($order), 'cms');
            $s->setWithGroup('cms.' . $slug . '.__hidden', $hidden ? json_encode($hidden) : '', 'cms');
        }
        $input = (array) $request->input('cms', []);
        foreach ($cfg['sections'] as $fields) {
            foreach ($fields as $name => $f) {
                $key = 'cms.' . $slug . '.' . $name;
                $raw = $input[$name] ?? null;
                if (($f['type'] ?? '') === 'list') {
                    $rows = [];
                    foreach ((array) $raw as $row) {
                        if (!is_array($row)) continue;
                        $clean = [];
                        foreach ($f['fields'] as $sub => $sf) $clean[$sub] = $this->cleanValue((string) ($row[$sub] ?? ''), $sf['type']);
                        if (implode('', $clean) !== '') $rows[] = $clean;
                    }
                    $value = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    // Igual ao padrão = não grava (continua acompanhando o padrão)
                    if ($rows == ($f['default'] ?? [])) $value = '';
                } else {
                    $value = $this->cleanValue((string) $raw, $f['type']);
                    $def = (string) ($f['default'] ?? '');
                    if ($value === $def) $value = '';
                    // Apagou um campo que tem texto padrão = quer esconder (ex.: tirar um selo)
                    elseif ($value === '' && $def !== '') $value = '__EMPTY__';
                }
                $s->setWithGroup($key, $value, 'cms');
            }
        }
        $this->app->reloadSettings();
        $this->flash('success', 'Conteúdo salvo. Já está no site.');
        $this->redirect('/admin/paginas/conteudo/' . $slug);
    }

    public function contentReset(Request $request, Response $response): void
    {
        $slug = (string) $request->param('page');
        if (!isset(cms_config()[$slug])) $this->abort(404, 'Página não encontrada.');
        $what = (string) $request->input('what', 'texts');
        $layoutKeys = ['cms.' . $slug . '.__order', 'cms.' . $slug . '.__hidden'];
        if ($what === 'order') {
            $this->db->query("DELETE FROM settings WHERE setting_key IN (?, ?)", $layoutKeys);
            $msg = 'Ordem original das seções restaurada (todas visíveis).';
        } elseif ($what === 'all') {
            $this->db->query("DELETE FROM settings WHERE setting_key LIKE ?", ['cms.' . $slug . '.%']);
            $msg = 'Página restaurada: textos, fotos e ordem originais.';
        } else {
            $this->db->query("DELETE FROM settings WHERE setting_key LIKE ? AND setting_key NOT IN (?, ?)", array_merge(['cms.' . $slug . '.%'], $layoutKeys));
            $msg = 'Textos e fotos originais restaurados (a ordem das seções não mudou).';
        }
        $this->app->reloadSettings();
        $this->flash('success', $msg);
        $this->redirect('/admin/paginas/conteudo/' . $slug);
    }

    /** Upload de vídeo do cabeçalho (MP4/WebM). Responde JSON {url} ou {error}. */
    public function uploadVideo(Request $request, Response $response): void
    {
        $file = $_FILES['video'] ?? null;
        $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!$file || $err === UPLOAD_ERR_NO_FILE) { $this->json(['error' => 'Nenhum vídeo enviado.'], 422); return; }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) { $this->json(['error' => 'Vídeo maior que o limite do servidor (' . ini_get('upload_max_filesize') . '). Comprima o vídeo ou cole um link.'], 422); return; }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) { $this->json(['error' => 'Falha no envio (código ' . $err . ').'], 422); return; }
        $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 64);
        $ext = null;
        if (substr($head, 4, 4) === 'ftyp') $ext = 'mp4';
        elseif (substr($head, 0, 4) === "\x1A\x45\xDF\xA3") $ext = 'webm';
        if (!$ext) { $this->json(['error' => 'Formato não aceito. Use MP4 (ou WebM).'], 422); return; }
        $dir = BASE_PATH . '/public/uploads/pages';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $name = 'video-' . date('Ymd') . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
        if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) { $this->json(['error' => 'O servidor não conseguiu gravar o arquivo.'], 500); return; }
        $this->json(['url' => '/uploads/pages/' . $name]);
    }

    private function cleanValue(string $v, string $type): string
    {
        $v = trim(str_replace("\r\n", "\n", $v));
        if (in_array($type, ['image', 'video', 'url'], true) && $v !== '' && $v !== '#') {
            if (preg_match('#^\s*(javascript|data|vbscript):#i', $v)) return '';
            if (!preg_match('#^(https?://|/|mailto:|tel:|\#)#i', $v)) $v = 'https://' . $v;
        }
        if ($type === 'text' || $type === 'url' || $type === 'image' || $type === 'video') $v = str_replace("\n", ' ', $v);
        return mb_substr($v, 0, 20000);
    }

    public function seo(Request $request, Response $response): void
    {
        $s = new Setting();
        $values = [];
        foreach (self::SEO_KEYS as $k) $values[$k] = (string) $s->get($k, '');
        $this->view('admin/seo/index', ['v' => $values, 'pageTitle' => 'SEO do site'], 'admin');
    }

    public function saveSeo(Request $request, Response $response): void
    {
        $s = new Setting();
        foreach (self::SEO_KEYS as $k) {
            if ($k === 'seo_noindex_site') {
                $s->setWithGroup($k, $request->input($k) ? '1' : '0', 'seo');
                continue;
            }
            $val = trim((string) $request->input($k, ''));
            if ($k === 'seo_google_verification' || $k === 'seo_bing_verification') {
                // Aceita a tag inteira colada: extrai só o content="..."
                if (preg_match('/content=["\']([^"\']+)["\']/i', $val, $m)) $val = $m[1];
                $val = preg_replace('/[^A-Za-z0-9_\-]/', '', $val);
            }
            if (in_array($k, ['google_analytics_id', 'seo_gtm_id', 'seo_facebook_pixel_id'], true)) {
                $val = preg_replace('/[^A-Za-z0-9\-]/', '', $val);
            }
            if (in_array($k, ['seo_instagram_url', 'seo_facebook_url', 'seo_youtube_url'], true) && $val !== '' && !preg_match('#^https?://#i', $val)) {
                $val = 'https://' . $val;
            }
            $s->setWithGroup($k, $val, $k === 'google_analytics_id' || $k === 'head_scripts' || $k === 'meta_description' ? null : 'seo');
        }
        if ($request->hasFile('seo_default_og_image_file')) {
            $url = $this->storeSimpleImage($_FILES['seo_default_og_image_file']);
            if ($url) $s->setWithGroup('seo_default_og_image', $url, 'seo');
        }
        $this->app->reloadSettings();
        $this->flash('success', 'SEO salvo.');
        $this->redirect('/admin/seo');
    }

    // ------------------------------------------------------------------

    private function find(int $id): array
    {
        $page = $this->db->fetchOne("SELECT * FROM pages WHERE id = ?", [$id]);
        if (!$page) $this->abort(404, 'Página não encontrada.');
        return $page;
    }

    private function collect(Request $request, ?int $id, ?string &$error): array
    {
        $error = null;
        $title = trim((string) $request->input('title', ''));
        if ($title === '') { $error = 'Digite o título da página.'; return []; }
        $slugIn = trim((string) $request->input('slug', ''));
        $slug = slugify($slugIn !== '' ? $slugIn : $title);
        if ($slug === '') { $error = 'Endereço (slug) inválido.'; return []; }
        $slug = $this->uniqueSlug($slug, $id);

        $data = [
            'title' => mb_substr($title, 0, 255),
            'slug' => $slug,
            'content' => self::sanitizeHtml((string) $request->input('content', '')),
            'meta_title' => mb_substr(trim((string) $request->input('meta_title', '')), 0, 255) ?: null,
            'meta_description' => trim((string) $request->input('meta_description', '')) ?: null,
            'status' => $request->input('status') === 'published' ? 'published' : 'draft',
            'sort_order' => (int) $request->input('sort_order', 0),
        ];
        if ($this->columnExists('pages', 'cover_image')) {
            foreach (self::EXTRA as $f) {
                if ($f === 'noindex') { $data[$f] = $request->input('noindex') ? 1 : 0; continue; }
                $v = trim((string) $request->input($f, ''));
                if (in_array($f, ['cover_image', 'og_image', 'canonical_url', 'cta_url'], true) && $v !== ''
                    && !preg_match('#^(https?://|/)#i', $v)) {
                    $v = 'https://' . $v;
                }
                $data[$f] = $v !== '' ? mb_substr($v, 0, 500) : null;
            }
        }
        return $data;
    }

    private function uniqueSlug(string $slug, ?int $id): string
    {
        $base = $slug;
        $i = 2;
        while ((int) $this->db->fetchColumn("SELECT COUNT(*) FROM pages WHERE slug = ? AND id <> ?", [$slug, $id ?? 0]) > 0) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    /**
     * Remove o que é perigoso do HTML do editor: scripts, eventos on*, javascript:,
     * e iframes que não sejam YouTube, Vimeo ou Google Maps.
     */
    public static function sanitizeHtml(string $html): string
    {
        $html = preg_replace('#<(script|style|object|embed|form|input|button|textarea|select|meta|link|base)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = preg_replace('#<(script|style|object|embed|form|input|button|textarea|select|meta|link|base)\b[^>]*/?>#is', '', $html);
        $html = preg_replace('#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
        $html = preg_replace('#(href|src)\s*=\s*(["\'])\s*(javascript|vbscript|data):[^"\']*\2#i', '$1="#"', $html);
        $html = preg_replace_callback('#<iframe\b[^>]*>.*?</iframe>|<iframe\b[^>]*/?>#is', static function ($m) {
            if (preg_match('#src=["\']https://(www\.)?(youtube\.com|youtube-nocookie\.com|player\.vimeo\.com|google\.com/maps)/#i', $m[0])) {
                return $m[0];
            }
            return '';
        }, $html);
        return trim((string) $html);
    }

    private function storeSimpleImage(array $file): ?string
    {
        if (($file['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return null;
        $info = @getimagesize($file['tmp_name']);
        $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($map[$info[2]]) || $file['size'] > 8 * 1024 * 1024) {
            $this->flash('error', 'Imagem padrão não aceita (use JPG, PNG ou WebP até 8 MB).');
            return null;
        }
        $dir = BASE_PATH . '/public/uploads/pages';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $name = 'og-' . bin2hex(random_bytes(5)) . '.' . $map[$info[2]];
        return @move_uploaded_file($file['tmp_name'], $dir . '/' . $name) ? '/uploads/pages/' . $name : null;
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
}
