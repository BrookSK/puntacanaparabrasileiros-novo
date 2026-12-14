<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Layout único de todos os e-mails do site (logo, faixa amarela, corpo branco e rodapé da empresa).
 * Chamado pelo EmailService::send, então vale para qualquer e-mail, inclusive os montados no código
 * (preço alterado, contato, reembolso etc.) que antes chegavam só com texto solto.
 */
final class EmailLayout
{
    public static function wrap(string $body, string $subject): string
    {
        $branded = str_contains($body, 'PUNTA-CANA-1.png');
        if ($branded) {
            // Template já tem o visual do site: só garante o fundo e o documento completo
            if (stripos(ltrim($body), '<!DOCTYPE') === 0 || stripos($body, '<html') !== false) return $body;
            return self::document($body, $subject);
        }

        // Remove <html>/<head>/<body> de corpos antigos
        if (preg_match('#<body[^>]*>(.*)</body>#is', $body, $m)) $body = $m[1];
        $body = preg_replace('#<(!DOCTYPE|/?html|head|/head|meta|title)[^>]*>(.*?</title>)?#is', '', $body);

        // Primeiro título vira o título do cabeçalho
        $title = $subject;
        if (preg_match('#<h[1-3][^>]*>(.*?)</h[1-3]>#is', $body, $m)) {
            $t = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
            if ($t !== '') {
                $title = $t;
                $body = preg_replace('#<h[1-3][^>]*>.*?</h[1-3]>#is', '', $body, 1);
            }
        }
        $title = trim(preg_replace('/^[\x{2600}-\x{27BF}\x{1F300}-\x{1FAFF}\x{FE0F}\s]+/u', '', $title)) ?: $subject;

        $content = self::styleTags(trim($body));
        $logo = htmlspecialchars(site_base_url(), ENT_QUOTES) . '/assets/images/layout/PUNTA-CANA-1.png';
        $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<div style="max-width:600px;margin:0 auto;font-family:'Segoe UI',Arial,sans-serif;color:#1a1a1a;">
    <div style="background:#f5f5f5;padding:30px;text-align:center;border-radius:10px 10px 0 0;border-bottom:2px solid #E4B505;">
        <img src="{$logo}" alt="Punta Cana para Brasileiros" style="max-height:60px;margin-bottom:12px;">
        <h1 style="color:#1C2011;font-size:22px;margin:0;">{$t}</h1>
    </div>
    <div style="background:#fff;padding:30px 40px;border:1px solid #e5e7eb;border-top:none;font-size:14px;line-height:1.7;color:#333;">
        {$content}
        <p style="font-size:13px;color:#666;line-height:1.7;margin:24px 0 0;">Dúvidas? Fale conosco pelo WhatsApp: <a href="https://api.whatsapp.com/send?phone=18294582170" style="color:#1B6F00;font-weight:600;">+1 (829) 458-2170</a></p>
    </div>
HTML;
        $html .= self::footer() . "\n</div>";
        return self::document($html, $subject);
    }

    public static function footer(): string
    {
        return <<<HTML
    <div style="background:#f8f8f8;padding:20px 40px;text-align:center;border:1px solid #e5e7eb;border-top:none;border-radius:0 0 10px 10px;">
        <p style="font-size:11px;color:#888;margin:2px 0;"><strong>Punta Cana para Brasileiros Oliveira &amp; Ramos SRL</strong></p>
        <p style="font-size:11px;color:#888;margin:2px 0;">Av. Barceló, nº 91, Local 7 - Plaza Arrecife, Verón, Punta Cana</p>
        <p style="font-size:11px;color:#888;margin:2px 0;">RNC: 1-33-28776-5 | República Dominicana</p>
        <p style="font-size:11px;color:#888;margin:2px 0;">contato@puntacanaparabrasileiros.com | +1 (829) 458-2170</p>
    </div>
HTML;
    }

    private static function document(string $inner, string $subject): string
    {
        $s = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
        return '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $s . '</title></head>'
            . '<body style="margin:0;padding:24px 12px;background:#eef1ee;">' . $inner . '</body></html>';
    }

    /** Estilo inline nas tags sem estilo (Gmail/Outlook ignoram CSS em <style>). */
    private static function styleTags(string $html): string
    {
        $map = [
            'p' => 'margin:0 0 14px;font-size:14px;line-height:1.7;color:#333;',
            'h2' => 'font-size:18px;color:#1B6F00;margin:20px 0 10px;',
            'h3' => 'font-size:14px;color:#1B6F00;margin:18px 0 10px;text-transform:uppercase;letter-spacing:.5px;',
            'h4' => 'font-size:14px;color:#1f2937;margin:16px 0 8px;',
            'table' => 'width:100%;border-collapse:collapse;font-size:14px;margin:0 0 18px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;',
            'th' => 'text-align:left;padding:8px 12px;border-bottom:1px solid #e5e7eb;color:#666;font-weight:600;',
            'td' => 'padding:8px 12px;border-bottom:1px solid #eee;vertical-align:top;',
            'ul' => 'margin:0 0 14px;padding-left:20px;',
            'ol' => 'margin:0 0 14px;padding-left:20px;',
            'li' => 'margin:0 0 6px;',
            'a' => 'color:#1B6F00;font-weight:600;',
            'blockquote' => 'margin:0 0 14px;padding:12px 16px;background:#f9fafb;border-left:3px solid #E4B505;color:#444;',
            'hr' => 'border:0;border-top:1px solid #e5e7eb;margin:20px 0;',
        ];
        foreach ($map as $tag => $style) {
            $html = preg_replace_callback('#<' . $tag . '(\s[^>]*)?>#i', static function ($m) use ($style) {
                $attrs = $m[1] ?? '';
                if (preg_match('/\sstyle\s*=/i', $attrs)) return $m[0];
                return '<' . strtolower(substr($m[0], 1, strcspn(substr($m[0], 1), " >/"))) . $attrs . ' style="' . $style . '">';
            }, $html);
        }
        return $html;
    }
}
