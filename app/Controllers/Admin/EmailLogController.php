<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\Setting;

/**
 * Tela "E-mails": histórico de envios (sucesso/falha com o motivo), cópia dos
 * vouchers para a equipe, teste de envio e reenvio de vouchers de uma reserva.
 */
class EmailLogController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireManager();
    }

    public function index(Request $request, Response $response): void
    {
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));
        $where = '1=1';
        $params = [];
        if (in_array($status, ['sent', 'failed'], true)) { $where .= ' AND status = ?'; $params[] = $status; }
        if ($q !== '') { $where .= ' AND (to_email LIKE ? OR subject LIKE ?)'; $params[] = "%{$q}%"; $params[] = "%{$q}%"; }
        try {
            $logs = $this->db->fetchAll("SELECT * FROM email_log WHERE {$where} ORDER BY id DESC LIMIT 200", $params);
        } catch (\Throwable $e) {
            $logs = [];
        }
        $s = new Setting();
        $this->view('admin/emails/index', [
            'logs' => $logs,
            'status' => $status,
            'q' => $q,
            'copyEnabled' => (string) $s->get('voucher_copy_enabled', '1') === '1',
            'copyEmails' => (string) $s->get('voucher_copy_emails', ''),
            'adminEmail' => (string) $s->get('admin_email', ''),
            'smtpHost' => (string) $s->get('smtp_host', ''),
            'fromEmail' => (string) $s->get('mail_from_email', ''),
            'pageTitle' => 'E-mails enviados',
        ], 'admin');
    }

    public function saveSettings(Request $request, Response $response): void
    {
        $emails = array_filter(array_map('trim', explode(',', (string) $request->input('voucher_copy_emails', ''))));
        $bad = array_filter($emails, fn($e) => !filter_var($e, FILTER_VALIDATE_EMAIL));
        if ($bad) {
            $this->flash('error', 'E-mail inválido: ' . implode(', ', $bad));
            $this->redirect('/admin/emails');
            return;
        }
        $s = new Setting();
        $s->setWithGroup('voucher_copy_enabled', $request->input('voucher_copy_enabled') ? '1' : '0', 'email');
        $s->setWithGroup('voucher_copy_emails', implode(', ', $emails), 'email');
        $this->app->reloadSettings();
        $this->flash('success', 'Configuração salva.');
        $this->redirect('/admin/emails');
    }

    public function test(Request $request, Response $response): void
    {
        $to = trim((string) $request->input('to', ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'Digite um e-mail válido.');
        } elseif ((new \App\Services\EmailService())->sendTestEmail($to)) {
            $this->flash('success', "O servidor aceitou o envio para {$to}. Se não chegar em 5 minutos, olhe o Spam/Lixo eletrônico: o bloqueio é do provedor de destino.");
        } else {
            $err = (string) $this->db->fetchColumn("SELECT error_message FROM email_log WHERE to_email = ? ORDER BY id DESC LIMIT 1", [$to]);
            $this->flash('error', 'Falhou: ' . ($err ?: 'erro desconhecido') . ' — confira Configurações → E-mail (SMTP).');
        }
        $this->redirect('/admin/emails');
    }

    public function resend(Request $request, Response $response): void
    {
        $number = trim((string) $request->input('booking_number', ''));
        $booking = $this->db->fetchOne("SELECT * FROM bookings WHERE booking_number = ?", [$number]);
        if (!$booking) {
            $this->flash('error', 'Reserva não encontrada: ' . $number);
            $this->redirect('/admin/emails');
            return;
        }
        $vs = new \App\Services\VoucherService();
        $id = (int) $booking['id'];
        if (!$this->db->fetchColumn("SELECT COUNT(*) FROM vouchers WHERE booking_id = ?", [$id])) {
            foreach ($this->db->fetchAll("SELECT id FROM booking_items WHERE booking_id = ?", [$id]) as $it) {
                try { $vs->generateTripVoucher($id, (int) $it['id']); } catch (\Throwable $e) {}
            }
            foreach ((new \App\Models\Booking())->getTransferBookings($id) as $tb) {
                try { $vs->generateTransferVoucher((int) $tb['id']); } catch (\Throwable $e) {}
            }
        }
        $ok = $vs->sendVouchersByEmail($id);
        $this->flash($ok ? 'success' : 'error', $ok ? "Vouchers da reserva {$number} reenviados para {$booking['billing_email']} (e cópia para a equipe)." : 'Não foi possível enviar. Veja o motivo na lista abaixo.');
        $this->redirect('/admin/emails');
    }
}
