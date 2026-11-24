<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\TripCategory;

class CategoriesController extends Controller
{
    private TripCategory $categoryModel;

    public function __construct()
    {
        parent::__construct();
        $this->requireManager();
        $this->categoryModel = new TripCategory();
    }

    public function index(Request $request, Response $response): void
    {
        $search = $request->query('busca');
        $sortBy = $request->query('ordenar', 'sort_order');

        $orderClause = match ($sortBy) {
            'name' => 'name ASC',
            'newest' => 'id DESC',
            default => 'sort_order ASC',
        };

        if ($search) {
            $categories = $this->db->fetchAll(
                "SELECT * FROM trip_categories WHERE name LIKE ? ORDER BY $orderClause",
                ['%' . $search . '%']
            );
        } else {
            $categories = $this->db->fetchAll(
                "SELECT * FROM trip_categories ORDER BY $orderClause"
            );
        }

        $this->view('admin/categories/index', [
            'categories' => $categories,
            'currentSearch' => $search,
            'currentSort' => $sortBy,
            'pageTitle' => 'Categorias de Passeios',
        ], 'admin');
    }

    public function create(Request $request, Response $response): void
    {
        $this->view('admin/categories/form', [
            'category' => null,
            'pageTitle' => 'Nova Categoria',
        ], 'admin');
    }

    public function store(Request $request, Response $response): void
    {
        $name = trim($request->input('name', ''));
        $description = trim($request->input('description', ''));
        $sortOrder = (int) $request->input('sort_order', '0');

        if (empty($name)) {
            $this->flash('error', 'O nome da categoria é obrigatório.');
            $this->redirect('/admin/categorias/criar');
            return;
        }

        $slug = $this->generateSlug($name);

        $data = [
            'name' => $name,
            'slug' => $slug,
            'description' => $description ?: null,
            'sort_order' => $sortOrder,
        ];

        $uploadError = null;
        if (!empty($_FILES['image']['name'])) {
            $uploaded = $this->uploadImage($_FILES['image'], $uploadError);
            if ($uploaded) {
                $data['image'] = $uploaded;
            }
        }
        if ($uploadError) {
            $this->flash('error', 'Categoria criada sem imagem: ' . $uploadError);
        }

        $this->categoryModel->create($data);

        // Log de auditoria
        $newCategory = $this->categoryModel->findBySlug($slug);
        \App\Services\AuditService::getInstance()->logCreate(
            'category',
            (int) ($newCategory['id'] ?? 0),
            $name,
            ['name' => $name, 'slug' => $slug]
        );

        if (!$uploadError) $this->flash('success', 'Categoria criada com sucesso!');
        $this->redirect('/admin/categorias');
    }

    public function edit(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $category = $this->categoryModel->find($id);

        if (!$category) {
            $this->flash('error', 'Categoria não encontrada.');
            $this->redirect('/admin/categorias');
            return;
        }

        $this->view('admin/categories/form', [
            'category' => $category,
            'pageTitle' => 'Editar Categoria',
        ], 'admin');
    }

    public function update(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        $category = $this->categoryModel->find($id);

        if (!$category) {
            $this->flash('error', 'Categoria não encontrada.');
            $this->redirect('/admin/categorias');
            return;
        }

        $name = trim($request->input('name', ''));
        $description = trim($request->input('description', ''));
        $sortOrder = (int) $request->input('sort_order', '0');

        if (empty($name)) {
            $this->flash('error', 'O nome da categoria é obrigatório.');
            $this->redirect('/admin/categorias/' . $id . '/editar');
            return;
        }

        $slug = ($name !== $category['name'])
            ? $this->generateSlug($name, $id)
            : $category['slug'];

        $data = [
            'name' => $name,
            'slug' => $slug,
            'description' => $description ?: null,
            'sort_order' => $sortOrder,
        ];

        // Upload de imagem (com mensagem de erro clara, em vez de ignorar em silêncio)
        $uploadError = null;
        if (!empty($_FILES['image']['name'])) {
            $uploaded = $this->uploadImage($_FILES['image'], $uploadError);
            if ($uploaded) {
                $data['image'] = $uploaded;
            }
        }

        $this->categoryModel->update($id, $data);

        if ($uploadError) {
            $this->flash('error', 'Os dados foram salvos, mas a imagem NÃO foi trocada: ' . $uploadError);
            $this->redirect('/admin/categorias/' . $id . '/editar');
            return;
        }

        // Log de auditoria
        \App\Services\AuditService::getInstance()->logUpdate(
            'category',
            $id,
            $name,
            $category,
            $data
        );

        $this->flash('success', 'Categoria atualizada com sucesso!');
        $this->redirect('/admin/categorias');
    }

    public function destroy(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        
        // Buscar dados para auditoria antes de excluir
        $category = $this->categoryModel->find($id);
        
        $this->categoryModel->delete($id);

        // Log de auditoria
        if ($category) {
            \App\Services\AuditService::getInstance()->logDelete(
                'category',
                $id,
                $category['name'],
                ['name' => $category['name'], 'slug' => $category['slug']]
            );
        }

        $this->flash('success', 'Categoria excluída.');
        $this->redirect('/admin/categorias');
    }

    /**
     * Salva a imagem enviada. Valida pelo conteúdo real do arquivo (não pelo tipo
     * informado pelo navegador) e devolve o motivo em $error quando falha.
     */
    private function uploadImage(array $file, ?string &$error = null): ?string
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            $error = 'arquivo muito grande para o servidor (limite ' . ini_get('upload_max_filesize') . '). Reduza a imagem e tente de novo.';
            return null;
        }
        if ($err !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $error = 'falha no envio do arquivo (código ' . $err . '). Tente novamente.';
            return null;
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            $error = 'a imagem passa de 5 MB. Reduza o tamanho e tente de novo.';
            return null;
        }
        $info = @getimagesize($file['tmp_name']);
        $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($map[$info[2]])) {
            $error = 'formato não aceito. Use JPG, PNG ou WebP (fotos do iPhone em HEIC precisam ser convertidas).';
            return null;
        }
        $dir = BASE_PATH . '/public/uploads';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $filename = 'category-' . uniqid() . '.' . $map[$info[2]];
        if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            $error = 'o servidor não conseguiu gravar o arquivo (permissão da pasta uploads).';
            return null;
        }
        return '/uploads/' . $filename;
    }

    private function generateSlug(string $name, ?int $excludeId = null): string
    {
        $slug = slugify($name);

        $baseSlug = $slug;
        $counter = 1;
        while (true) {
            $existing = $this->categoryModel->findBySlug($slug);
            if (!$existing || ($excludeId && (int) $existing['id'] === $excludeId)) {
                break;
            }
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        return $slug;
    }
}
