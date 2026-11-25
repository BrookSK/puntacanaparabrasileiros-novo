<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * Manutenção: troca no banco os endereços de imagens do WordPress antigo
 * (https://puntacanaparabrasileiros.com/wp-content/uploads/...) pelos arquivos
 * migrados para este site (/uploads/wp/...). Abrir pelo navegador:
 * /admin/manutencao/imagens-wordpress (só superadmin).
 */
class WpImagesController extends Controller
{
    /** Formas como o endereço antigo aparece (texto normal e dentro de JSON). */
    private const PATTERNS = [
        'https://puntacanaparabrasileiros.com/wp-content/uploads/' => '/uploads/wp/',
        'https://www.puntacanaparabrasileiros.com/wp-content/uploads/' => '/uploads/wp/',
        'http://puntacanaparabrasileiros.com/wp-content/uploads/' => '/uploads/wp/',
        'http://www.puntacanaparabrasileiros.com/wp-content/uploads/' => '/uploads/wp/',
        'https:\\/\\/puntacanaparabrasileiros.com\\/wp-content\\/uploads\\/' => '\\/uploads\\/wp\\/',
        'https:\\/\\/www.puntacanaparabrasileiros.com\\/wp-content\\/uploads\\/' => '\\/uploads\\/wp\\/',
    ];

    public function __construct()
    {
        parent::__construct();
        $user = $this->currentUser();
        if (!$user || ($user['role'] ?? '') !== 'superadmin') {
            $this->flash('error', 'Apenas o superadmin pode usar esta ferramenta.');
            $this->redirect('/admin');
            exit;
        }
    }

    public function index(Request $request, Response $response): void
    {
        $this->view('admin/maintenance/wp-images', [
            'found' => $this->scan(),
            'missing' => $this->missingFiles(),
            'pageTitle' => 'Imagens do WordPress',
        ], 'admin');
    }

    public function apply(Request $request, Response $response): void
    {
        $total = 0;
        foreach ($this->scan() as $row) {
            $table = $row['table']; $col = $row['column'];
            foreach (self::PATTERNS as $old => $new) {
                $total += $this->db->getPdo()->exec(
                    "UPDATE `{$table}` SET `{$col}` = REPLACE(`{$col}`, " . $this->db->getPdo()->quote($old) . ', ' . $this->db->getPdo()->quote($new) . ") WHERE `{$col}` LIKE " . $this->db->getPdo()->quote('%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $old) . '%')
                ) ?: 0;
            }
        }
        $this->flash('success', "Pronto! {$total} registro(s) atualizado(s). As imagens agora vêm deste site.");
        $this->redirect('/admin/manutencao/imagens-wordpress');
    }

    /** Colunas de texto que ainda têm endereço do WordPress (com contagem). */
    private function scan(): array
    {
        $cols = $this->db->fetchAll(
            "SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE IN ('char','varchar','text','tinytext','mediumtext','longtext','json')"
        );
        $out = [];
        foreach ($cols as $col) {
            $t = $col['t']; $c = $col['c'];
            if (!preg_match('/^\w+$/', $t . $c)) continue;
            try {
                $n = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM `{$t}` WHERE `{$c}` LIKE '%puntacanaparabrasileiros.com%wp-content%uploads%'");
            } catch (\Throwable $e) {
                continue;
            }
            if ($n > 0) $out[] = ['table' => $t, 'column' => $c, 'rows' => $n];
        }
        return $out;
    }

    /** Imagens citadas no banco que não existem em /public/uploads/wp (para conferência). */
    private function missingFiles(): array
    {
        $missing = [];
        foreach ($this->scan() as $row) {
            $rows = $this->db->fetchAll("SELECT `{$row['column']}` AS v FROM `{$row['table']}` WHERE `{$row['column']}` LIKE '%wp-content%uploads%' LIMIT 500");
            foreach ($rows as $r) {
                $v = str_replace('\\/', '/', (string) $r['v']);
                if (!preg_match_all('#wp-content/uploads/([^"\'\s)<>,\\\\]+)#', $v, $m)) continue;
                foreach ($m[1] as $p) {
                    $p = rawurldecode($p);
                    $file = BASE_PATH . '/public/uploads/wp/' . $p;
                    $orig = preg_replace('/-(\d+x\d+|scaled)(\.\w+)$/', '$2', $file);
                    if (!is_file($file) && !is_file($orig)) $missing[$p] = true;
                }
            }
        }
        return array_keys($missing);
    }
}
