<?php
declare(strict_types=1);

namespace App\Controllers\Frontend;

use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Database;

class PageController extends Controller
{
    public function about(Request $request, Response $response): void
    {
        // Membros publicados do carrossel "Nossa equipe".
        // try/catch para não quebrar a página caso a migration ainda não tenha sido aplicada.
        $team = [];
        try {
            $team = (new \App\Models\TeamMember())->getPublished();
        } catch (\Throwable $e) {
            $team = [];
        }

        $this->view('frontend/pages/about', [
            'team' => $team,
            'pageTitle' => 'Sobre Nós - Punta Cana para Brasileiros',
            'metaDescription' => 'Conheça o casal apaixonado por Punta Cana que dedica sua vida a criar experiências únicas e memoráveis para brasileiros.',
        ], 'app');
    }

    public function contact(Request $request, Response $response): void
    {
        $this->view('frontend/pages/contact', [
            'pageTitle' => 'Contato - Punta Cana para Brasileiros',
            'metaDescription' => 'Entre em contato com nossa equipe de especialistas brasileiros em Punta Cana.',
        ], 'app');
    }

    public function sendContact(Request $request, Response $response): void
    {
        $name = trim($request->input('name', ''));
        $email = trim($request->input('email', ''));
        $subject = trim($request->input('subject', ''));
        $message = trim($request->input('message', ''));

        if (!$name || !$email || !$message) {
            $this->flash('error', 'Preencha todos os campos obrigatórios.');
            $this->redirect('/contato');
            return;
        }

        // Enviar email para o admin
        $emailService = new \App\Services\EmailService();
        $adminEmail = $this->setting('admin_email', 'contato@puntacanaparabrasileiros.com');

        $body = "<h3>Nova mensagem de contato</h3>
                 <p><strong>Nome:</strong> {$name}</p>
                 <p><strong>Email:</strong> {$email}</p>
                 <p><strong>Assunto:</strong> {$subject}</p>
                 <p><strong>Mensagem:</strong></p>
                 <p>{$message}</p>";

        $emailService->send($adminEmail, 'Admin', 'Contato: ' . ($subject ?: 'Nova mensagem'), $body);

        // Log
        $this->db->insert('activity_log', [
            'action' => 'contact_form',
            'entity_type' => 'contact',
            'details' => json_encode(['name' => $name, 'email' => $email, 'subject' => $subject]),
            'ip_address' => $request->ip(),
        ]);

        $this->flash('success', 'Mensagem enviada com sucesso! Retornaremos em breve.');
        $this->redirect('/contato');
    }

    public function affiliateTerms(Request $request, Response $response): void
    {
        $this->view('frontend/pages/affiliate-terms', [
            'pageTitle' => 'Termos e Condições do Programa de Afiliados',
            'metaDescription' => 'Termos e condições do programa de afiliados da Punta Cana para Brasileiros.',
        ], 'app');
    }

    /**
     * Se a equipe editou o texto da página em Admin → Políticas e Câmbio,
     * mostra o texto editado (view genérica). Retorna true se renderizou.
     */
    private function renderCustomPolicy(string $settingKey, string $heading, string $pageTitle, string $meta, bool $showCancelCta = false): bool
    {
        $custom = trim((string) $this->setting($settingKey, ''));
        if ($custom === '') return false;
        $this->view('frontend/pages/custom-policy', [
            'heading' => $heading,
            'contentHtml' => simple_text_to_html($custom),
            'showCancelCta' => $showCancelCta,
            'pageTitle' => $pageTitle,
            'metaDescription' => $meta,
        ], 'app');
        return true;
    }

    public function cancellationPolicy(Request $request, Response $response): void
    {
        if ($this->renderCustomPolicy('policy_cancellation_page', 'Políticas de Cancelamento', 'Políticas de Cancelamento - Punta Cana para Brasileiros', 'Política de cancelamento e reembolso da Punta Cana para Brasileiros.', true)) return;
        $this->view('frontend/pages/cancellation-policy', [
            'pageTitle' => 'Políticas de Cancelamento - Punta Cana para Brasileiros',
            'metaDescription' => 'Política de cancelamento e reembolso da Punta Cana para Brasileiros.',
        ], 'app');
    }

    public function cancellationPolicyPdf(Request $request, Response $response): void
    {
        $this->view('frontend/pages/cancellation-policy-pdf', []);
    }

    public function privacyPolicy(Request $request, Response $response): void
    {
        if ($this->renderCustomPolicy('policy_privacy_page', 'Políticas de Privacidade', 'Políticas de Privacidade - Punta Cana para Brasileiros', 'Política de privacidade e proteção de dados da Punta Cana para Brasileiros.')) return;
        $this->view('frontend/pages/privacy-policy', [
            'pageTitle' => 'Políticas de Privacidade - Punta Cana para Brasileiros',
            'metaDescription' => 'Política de privacidade e proteção de dados da Punta Cana para Brasileiros.',
        ], 'app');
    }

    public function agencyPrivacyPolicy(Request $request, Response $response): void
    {
        $this->view('frontend/pages/agency-privacy-policy', [
            'pageTitle' => 'Política de Privacidade da Agência - Punta Cana para Brasileiros',
            'metaDescription' => 'Política de privacidade e proteção de dados das agências parceiras da Punta Cana para Brasileiros.',
        ], 'app');
    }

    public function affiliateProgram(Request $request, Response $response): void
    {
        $this->view('frontend/pages/affiliate-program', [
            'pageTitle' => 'Programa de Afiliados - Punta Cana para Brasileiros',
            'metaDescription' => 'Ganhe comissões divulgando experiências turísticas incríveis em Punta Cana. Junte-se ao nosso programa de afiliados.',
        ], 'app');
    }

    public function affiliateRegister(Request $request, Response $response): void
    {
        $this->view('frontend/pages/affiliate-register', [
            'pageTitle' => 'Cadastre-se como Afiliado - Punta Cana para Brasileiros',
            'metaDescription' => 'Cadastre-se no programa de afiliados e comece a ganhar comissões.',
        ], 'app');
    }

    public function affiliateLogin(Request $request, Response $response): void
    {
        // Se já está logado como afiliado, redireciona direto para o painel
        if ($this->isAuthenticated()) {
            $user = $this->currentUser();
            if (($user['role'] ?? '') === 'affiliate') {
                $this->redirect('/painel-afiliado');
                return;
            }
        }

        $this->view('frontend/pages/affiliate-login', [
            'pageTitle' => 'Login Afiliado - Punta Cana para Brasileiros',
            'metaDescription' => 'Acesse sua conta de afiliado para gerenciar links e acompanhar comissões.',
        ], 'app');
    }

    public function affiliateRegisterStore(Request $request, Response $response): void
    {
        $data = $request->only([
            'username', 'first_name', 'last_name', 'phone', 'email', 'password',
            'password_confirmation', 'payment_email', 'pix',
            'bank_name', 'bank_agency', 'bank_account', 'bank_account_type',
            'website', 'followers_count', 'niche', 'content_type', 'promotion_strategy',
            'how_found', 'social_links',
        ]);

        // Validação básica
        $errors = [];
        if (empty($data['first_name'])) $errors['first_name'] = 'Nome é obrigatório.';
        if (empty($data['last_name'])) $errors['last_name'] = 'Sobrenome é obrigatório.';
        if (empty($data['phone'])) $errors['phone'] = 'WhatsApp/Telefone é obrigatório.';
        if (!filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email inválido.';
        if (strlen($data['password'] ?? '') < 6) $errors['password'] = 'Senha deve ter pelo menos 6 caracteres.';
        if (($data['password'] ?? '') !== ($data['password_confirmation'] ?? '')) $errors['password_confirmation'] = 'Senhas não coincidem.';
        if (empty($data['pix'])) $errors['pix'] = 'Chave PIX é obrigatória.';
        if (empty($data['bank_name'])) $errors['bank_name'] = 'Nome do banco é obrigatório.';
        if (empty($data['bank_agency'])) $errors['bank_agency'] = 'Agência é obrigatória.';
        if (empty($data['bank_account'])) $errors['bank_account'] = 'Conta é obrigatória.';
        if (empty($data['followers_count'])) $errors['followers_count'] = 'Quantidade de seguidores é obrigatória.';
        if (empty($data['niche'])) $errors['niche'] = 'Nicho é obrigatório.';
        if (empty($data['content_type'])) $errors['content_type'] = 'Tipo de conteúdo é obrigatório.';
        if (empty($data['how_found'])) $errors['how_found'] = 'Informe como nos conheceu.';

        // Verificar se já existe solicitação PENDENTE ou APROVADA com esse email
        $requestModel = new \App\Models\AffiliateRequest();
        if (empty($errors['email'])) {
            $existingRequest = $requestModel->findByEmail($data['email']);
            if ($existingRequest && in_array($existingRequest['status'], ['pending', 'approved'])) {
                // Se está como 'approved', verificar se o afiliado realmente existe
                if ($existingRequest['status'] === 'approved') {
                    $userModel = new \App\Models\User();
                    $existingUser = $userModel->findByEmail($data['email']);
                    $hasAffiliate = false;
                    if ($existingUser) {
                        $hasAffiliate = (bool) $this->db->fetchOne(
                            "SELECT id FROM affiliates WHERE user_id = ?",
                            [(int)$existingUser['id']]
                        );
                    }
                    if (!$hasAffiliate) {
                        // O afiliado foi excluído — limpar registros residuais
                        $this->db->delete('affiliate_requests', 'id = ?', [(int)$existingRequest['id']]);
                        if ($existingUser) {
                            $this->db->delete('users', 'id = ?', [(int)$existingUser['id']]);
                        }
                        // Não adicionar erro — permitir novo cadastro
                    } else {
                        $errors['email'] = 'Este email já possui um afiliado ativo.';
                    }
                } else {
                    // Status pending — realmente tem uma solicitação em andamento
                    $errors['email'] = 'Já existe uma solicitação pendente com este email.';
                }
            } elseif ($existingRequest && !in_array($existingRequest['status'], ['pending', 'approved'])) {
                // Solicitação rejeitada/bloqueada — limpar para permitir novo cadastro
                $this->db->delete('affiliate_requests', 'id = ?', [(int)$existingRequest['id']]);
            }
        }

        // Verificar se email já é de um user existente COM afiliado ativo
        if (!isset($userModel)) $userModel = new \App\Models\User();
        if (empty($errors['email'])) {
            $existingUser = $userModel->findByEmail($data['email']);
            if ($existingUser) {
                $hasActiveAffiliate = $this->db->fetchOne(
                    "SELECT id FROM affiliates WHERE user_id = ? AND status = 'active'",
                    [(int)$existingUser['id']]
                );
                if ($hasActiveAffiliate) {
                    $errors['email'] = 'Este email já está cadastrado como afiliado ativo.';
                } else {
                    // User existe mas sem afiliado ativo — limpar registros residuais
                    $this->db->delete('affiliates', 'user_id = ?', [(int)$existingUser['id']]);
                    $this->db->delete('affiliate_requests', 'email = ?', [$existingUser['email']]);
                    $this->db->delete('users', 'id = ?', [(int)$existingUser['id']]);
                }
            }
        }

        if (!empty($errors)) {
            $this->flash('errors', $errors);
            $this->flash('old', $data);
            $this->redirect('/cadastro-afiliado');
            return;
        }

        // Salvar como solicitação de afiliação (NÃO cria user ainda)
        try {
            $requestModel->create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => strtolower(trim($data['email'])),
                'phone' => $data['phone'],
                'username' => $data['username'] ?? null,
                'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
                'pix' => $data['pix'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_agency' => $data['bank_agency'] ?? null,
                'bank_account' => $data['bank_account'] ?? null,
                'bank_account_type' => $data['bank_account_type'] ?? 'corrente',
                'payment_email' => $data['payment_email'] ?? null,
                'website' => $data['website'] ?? null,
                'followers_count' => $data['followers_count'],
                'niche' => $data['niche'],
                'content_type' => $data['content_type'],
                'promotion_strategy' => $data['promotion_strategy'] ?? null,
                'how_found' => $data['how_found'] ?? null,
                'social_links' => $data['social_links'] ?? null,
                'status' => 'pending',
            ]);
        } catch (\Exception $e) {
            $this->flash('error', 'Erro ao enviar solicitação: ' . $e->getMessage());
            $this->flash('old', $data);
            $this->redirect('/cadastro-afiliado');
            return;
        }

        // Notificar admin
        try {
            $emailService = new \App\Services\EmailService();
            $adminEmail = $this->setting('admin_email', '');
            if ($adminEmail) {
                $emailService->send($adminEmail, 'Admin', 'Nova Solicitação de Afiliação: ' . $data['first_name'] . ' ' . $data['last_name'], '<p>Uma nova solicitação de afiliação foi recebida.</p><p>Nome: ' . e($data['first_name'] . ' ' . $data['last_name']) . '</p><p>Email: ' . e($data['email']) . '</p><p>Seguidores: ' . e($data['followers_count']) . '</p><p>Acesse o painel para aprovar ou recusar.</p>');
            }
        } catch (\Exception $e) {
            // Silenciar erro de email
        }

        // Enviar email de confirmação ao solicitante
        try {
            $emailService = $emailService ?? new \App\Services\EmailService();
            $emailService->sendTemplate(
                $data['email'],
                $data['first_name'] . ' ' . $data['last_name'],
                'Recebemos sua solicitação de afiliação - Punta Cana para Brasileiros',
                'affiliate-request-confirmation',
                [
                    'firstName' => $data['first_name'],
                    'lastName' => $data['last_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'niche' => $data['niche'],
                    'siteUrl' => $this->setting('site_url', 'https://puntacananovo.lrvweb.com.br'),
                ]
            );
        } catch (\Exception $e) {
            // Silenciar erro de email - não impedir o fluxo
        }

        // Notificar solicitante por WhatsApp
        try {
            (new \App\Services\AffiliateNotifier())->notifyRegistration(
                $data['phone'],
                $data['first_name'] . ' ' . $data['last_name']
            );
        } catch (\Throwable $e) {
            // Silenciar erro de WhatsApp
        }

        $this->flash('success', 'Solicitação enviada com sucesso! Nossa equipe analisará seu perfil e entrará em contato em até 48 horas.');
        $this->redirect('/cadastro-afiliado');
    }

    // ============================================================
    // AGÊNCIAS — cadastro público (espelha o fluxo de afiliado)
    // ============================================================

    public function agencyProgram(Request $request, Response $response): void
    {
        $this->view('frontend/pages/agency-program', [
            'pageTitle' => 'Programa de Agências Parceiras - Punta Cana para Brasileiros',
            'metaDescription' => 'Torne sua agência uma parceira oficial da Punta Cana para Brasileiros e ofereça experiências turísticas aos seus clientes com comissões atrativas.',
        ], 'app');
    }

    public function agencyRegister(Request $request, Response $response): void
    {
        $this->view('frontend/pages/agency-register', [
            'pageTitle' => 'Cadastre sua Agência - Punta Cana para Brasileiros',
            'metaDescription' => 'Cadastre sua agência parceira e ofereça as experiências da Punta Cana para Brasileiros aos seus clientes.',
        ], 'app');
    }

    public function agencyLogin(Request $request, Response $response): void
    {
        // Se já está logado como agência, vai direto pro painel
        if ($this->isAuthenticated()) {
            $user = $this->currentUser();
            if (($user['role'] ?? '') === 'agency') {
                $this->redirect('/painel-agencia');
                return;
            }
        }

        $this->view('frontend/pages/agency-login', [
            'pageTitle' => 'Login Agência - Punta Cana para Brasileiros',
            'metaDescription' => 'Acesse o painel da sua agência parceira.',
        ], 'app');
    }

    public function agencyRegisterStore(Request $request, Response $response): void
    {
        $data = $request->only([
            'company_name', 'trade_name', 'cnpj', 'contact_name',
            'email', 'phone', 'city', 'country',
            'password', 'password_confirmation', 'message',
        ]);

        // Validação básica
        $errors = [];
        if (empty($data['company_name'])) $errors['company_name'] = 'A razão social é obrigatória.';
        if (empty($data['contact_name'])) $errors['contact_name'] = 'O nome do contato é obrigatório.';
        if (empty($data['phone'])) $errors['phone'] = 'WhatsApp/Telefone é obrigatório.';
        if (!filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL)) $errors['email'] = 'E-mail inválido.';
        if (strlen($data['password'] ?? '') < 6) $errors['password'] = 'A senha deve ter pelo menos 6 caracteres.';
        if (($data['password'] ?? '') !== ($data['password_confirmation'] ?? '')) $errors['password_confirmation'] = 'As senhas não coincidem.';

        $requestModel = new \App\Models\AgencyRequest();
        $userModel = new \App\Models\User();

        // Deduplicação por email (solicitação pendente/aprovada ou user existente)
        if (empty($errors['email'])) {
            $existing = $requestModel->findByEmail(strtolower(trim($data['email'])));
            if ($existing && in_array($existing['status'], ['pending', 'approved'])) {
                $errors['email'] = $existing['status'] === 'pending'
                    ? 'Já existe uma solicitação pendente com este e-mail.'
                    : 'Este e-mail já possui uma agência aprovada.';
            } elseif ($existing) {
                // Solicitação rejeitada antiga — limpa para permitir novo cadastro
                $this->db->delete('agency_requests', 'id = ?', [(int) $existing['id']]);
            }

            if (empty($errors['email']) && $userModel->findByEmail(strtolower(trim($data['email'])))) {
                $errors['email'] = 'Este e-mail já está cadastrado no sistema.';
            }
        }

        if (!empty($errors)) {
            $this->flash('errors', $errors);
            $this->flash('old', $data);
            $this->redirect('/cadastro-agencia');
            return;
        }

        // Salva a solicitação (NÃO cria o usuário ainda — só na aprovação)
        try {
            $requestModel->create([
                'company_name' => $data['company_name'],
                'trade_name' => $data['trade_name'] ?: null,
                'cnpj' => $data['cnpj'] ?: null,
                'contact_name' => $data['contact_name'],
                'email' => strtolower(trim($data['email'])),
                'phone' => $data['phone'],
                'city' => $data['city'] ?: null,
                'country' => $data['country'] ?: null,
                'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
                'message' => $data['message'] ?: null,
                'status' => 'pending',
            ]);
        } catch (\Throwable $e) {
            $this->flash('error', 'Erro ao enviar solicitação: ' . $e->getMessage());
            $this->flash('old', $data);
            $this->redirect('/cadastro-agencia');
            return;
        }

        $siteUrl = $this->setting('site_url', 'https://puntacananovo.lrvweb.com.br');

        // Notifica o admin por e-mail (template com identidade Punta Cana)
        try {
            $emailService = new \App\Services\EmailService();
            $adminEmail = $this->setting('admin_email', '');
            if ($adminEmail) {
                $emailService->sendTemplate(
                    $adminEmail,
                    'Admin',
                    'Nova Solicitação de Agência: ' . $data['company_name'],
                    'agency-request-admin',
                    [
                        'companyName' => $data['company_name'],
                        'contactName' => $data['contact_name'],
                        'email' => $data['email'],
                        'phone' => $data['phone'],
                        'siteUrl' => $siteUrl,
                    ]
                );
            }
        } catch (\Throwable $e) {
            // Silenciar erro de e-mail
        }

        // Notifica o admin por WhatsApp + confirma para a agência (WhatsApp)
        try {
            $notifier = new \App\Services\AgencyNotifier();
            $notifier->notifyAdminNewRequest($data['company_name'], $data['contact_name'], $data['email'], $data['phone']);
            $notifier->notifyRegistration($data['phone'], $data['company_name'], $data['contact_name']);
        } catch (\Throwable $e) {
            // Silenciar erro de WhatsApp
        }

        // E-mail de confirmação para a agência (template com identidade Punta Cana)
        try {
            $emailService = $emailService ?? new \App\Services\EmailService();
            $emailService->sendTemplate(
                $data['email'],
                $data['contact_name'],
                'Recebemos sua solicitação de parceria - Punta Cana para Brasileiros',
                'agency-request-confirmation',
                [
                    'contactName' => $data['contact_name'],
                    'companyName' => $data['company_name'],
                    'siteUrl' => $siteUrl,
                ]
            );
        } catch (\Throwable $e) {
            // Silenciar erro de e-mail
        }

        $this->flash('success', 'Solicitação enviada com sucesso! Nossa equipe analisará os dados e entrará em contato em breve.');
        $this->redirect('/cadastro-agencia');
    }

    public function terms(Request $request, Response $response): void
    {
        if ($this->renderCustomPolicy('policy_terms_page', 'Termos e Condições', 'Termos e Condições - Punta Cana para Brasileiros', 'Termos e condições de uso do site Punta Cana para Brasileiros.')) return;
        $this->view('frontend/pages/terms', [
            'pageTitle' => 'Termos e Condições - Punta Cana para Brasileiros',
            'metaDescription' => 'Termos e condições de uso do site Punta Cana para Brasileiros.',
        ], 'app');
    }

    public function termsPdf(Request $request, Response $response): void
    {
        $this->view('frontend/pages/terms-pdf', []);
    }

    public function search(Request $request, Response $response): void
    {
        $query = trim($request->query('q', ''));
        $results = ['trips' => [], 'blog' => []];

        if ($query !== '') {
            // Buscar passeios
            $tripModel = new \App\Models\Trip();
            $packageModel = new \App\Models\TripPackage();
            $tripResults = $tripModel->search($query, 1, 6);
            foreach ($tripResults['items'] as &$trip) {
                $packages = $packageModel->getByTrip((int) $trip['id']);
                $trip['min_price'] = 0;
                if (!empty($trip['group_pricing_enabled']) && !empty($trip['group_pricing'])) {
                    $gpRules = json_decode($trip['group_pricing'], true);
                    if (is_array($gpRules) && !empty($gpRules)) {
                        usort($gpRules, fn($a, $b) => (int)($a['pax'] ?? 0) - (int)($b['pax'] ?? 0));
                        $trip['min_price'] = (float) $gpRules[0]['price'];
                    }
                } elseif (!empty($packages)) {
                    $trip['min_price'] = $packageModel->getBasePrice((int) $packages[0]['id']);
                }
            }
            $results['trips'] = $tripResults['items'];

            // Buscar blog
            $blogResults = $this->db->fetchAll(
                "SELECT * FROM blog_posts WHERE status = 'published' AND (title LIKE ? OR content LIKE ?) ORDER BY published_at DESC LIMIT 4",
                ['%' . $query . '%', '%' . $query . '%']
            );
            $results['blog'] = $blogResults;
        }

        $this->view('frontend/pages/search', [
            'query' => $query,
            'results' => $results,
            'pageTitle' => $query ? 'Resultados para "' . $query . '"' : 'Pesquisar',
        ], 'app');
    }

    /**
     * Deduplica categorias de preço por slug.
     * - Para cada slug, mantém o registro de maior preço efetivo (sale_price ?: price).
     * - Categorias de infantil sempre aparecem, mesmo com preço zero.
     * - Categorias de adulto/criança com preço zero são removidas quando há
     *   outra entrada com preço real para o mesmo slug.
     */
    private function deduplicateCategories(array $categories): array
    {
        $bySlug = [];
        foreach ($categories as $cat) {
            $slug     = $cat['category_slug'];
            $price    = (float) ($cat['sale_price'] ?: $cat['price']);
            $isInfant = str_contains(strtolower($slug), 'infant') || str_contains(strtolower($cat['category_name'] ?? ''), 'infant');

            if (!isset($bySlug[$slug])) {
                $bySlug[$slug] = $cat;
                continue;
            }

            $existing      = $bySlug[$slug];
            $existingPrice = (float) ($existing['sale_price'] ?: $existing['price']);

            // Para infantil: não sobrescreve (qualquer entrada já é válida)
            if ($isInfant) {
                continue;
            }

            // Para as demais: mantém o de maior preço (o zero indica "grátis"
            // num pacote complementar, o preço real está no registro maior)
            if ($price > $existingPrice) {
                $bySlug[$slug] = $cat;
            }
        }

        // Remove adulto/criança com preço zero SE existir alguma categoria paga
        $hasPaid = false;
        foreach ($bySlug as $cat) {
            $p = (float) ($cat['sale_price'] ?: $cat['price']);
            $isInfant = str_contains(strtolower($cat['category_slug']), 'infant')
                     || str_contains(strtolower($cat['category_name'] ?? ''), 'infant');
            if (!$isInfant && $p > 0) {
                $hasPaid = true;
                break;
            }
        }

        if ($hasPaid) {
            $bySlug = array_filter($bySlug, function ($cat) {
                $p        = (float) ($cat['sale_price'] ?: $cat['price']);
                $isInfant = str_contains(strtolower($cat['category_slug']), 'infant')
                         || str_contains(strtolower($cat['category_name'] ?? ''), 'infant');
                // Mantém infantil sempre; remove as demais se preço for zero
                return $isInfant || $p > 0;
            });
        }

        return array_values($bySlug);
    }

    public function catalog(Request $request, Response $response): void
    {
        // Buscar passeios publicados
        $tripModel = new \App\Models\Trip();
        $packageModel = new \App\Models\TripPackage();

        $trips = $tripModel->getPublished(1, 50, 'relevancia');
        foreach ($trips['items'] as &$trip) {
            $packages = $packageModel->getByTrip((int) $trip['id']);
            $trip['min_price'] = 0;
            if (!empty($trip['group_pricing_enabled']) && !empty($trip['group_pricing'])) {
                $gpRules = json_decode($trip['group_pricing'], true);
                if (is_array($gpRules) && !empty($gpRules)) {
                    usort($gpRules, fn($a, $b) => (int)($a['pax'] ?? 0) - (int)($b['pax'] ?? 0));
                    $trip['min_price'] = (float) $gpRules[0]['price'];
                }
            } elseif (!empty($packages)) {
                $trip['min_price'] = $packageModel->getBasePrice((int) $packages[0]['id']);
                $raw = $packageModel->getCategories((int) $packages[0]['id']);
                $trip['price_categories'] = $this->deduplicateCategories($raw);
            } else {
                $trip['price_categories'] = [];
            }
            $trip['rating'] = $tripModel->getAverageRating((int) $trip['id']);
            $trip['gallery_images'] = $trip['gallery'] ? json_decode($trip['gallery'], true) : [];
        }

        // Buscar veículos de transfer
        $vehicles = $this->db->fetchAll("SELECT * FROM transfer_vehicles WHERE status = 'active' ORDER BY sort_order ASC");

        $this->view('frontend/pages/catalog', [
            'trips' => $trips['items'],
            'vehicles' => $vehicles,
            'pageTitle' => 'Catálogo de Experiências | Punta Cana para Brasileiros',
            'metaDescription' => 'Descubra passeios exclusivos e transfers privativos em Punta Cana. Catálogo completo de experiências.',
        ], 'catalog');
    }

    public function catalogPdf(Request $request, Response $response): void
    {
        // Buscar passeios publicados
        $tripModel = new \App\Models\Trip();
        $packageModel = new \App\Models\TripPackage();

        $trips = $tripModel->getPublished(1, 50, 'relevancia');
        foreach ($trips['items'] as &$trip) {
            // Usa o mesmo pacote base (sort_order ASC) que a página /catalogo
            $packages = $packageModel->getByTrip((int) $trip['id']);
            $trip['min_price'] = 0;
            if (!empty($packages)) {
                // Pacote base = primeiro por sort_order (igual ao catalog())
                $basePackageId = (int) $packages[0]['id'];
                $trip['min_price'] = $packageModel->getBasePrice($basePackageId);
                $raw = $packageModel->getCategories($basePackageId);
                $trip['price_categories'] = $this->deduplicateCategories($raw);
            } else {
                $trip['price_categories'] = [];
            }
            $trip['rating'] = $tripModel->getAverageRating((int) $trip['id']);
            $trip['gallery_images'] = $trip['gallery'] ? json_decode($trip['gallery'], true) : [];
        }

        $this->view('frontend/pages/catalog-pdf', [
            'trips' => $trips['items'],
            'pageTitle' => 'Catálogo de Experiências - Punta Cana para Brasileiros',
        ]);
    }

    public function show(Request $request, Response $response): void
    {
        $slug = $request->param('slug', '');

        $page = $this->db->fetchOne(
            "SELECT * FROM pages WHERE slug = ? AND status = 'published'",
            [$slug]
        );

        if (!$page) {
            $this->abort(404, 'Página não encontrada.');
        }

        $base = site_base_url();
        $pageUrl = $base . '/pagina/' . $page['slug'];
        $desc = trim((string) ($page['meta_description'] ?? ''));
        if ($desc === '') {
            $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $page['content']), ENT_QUOTES, 'UTF-8')));
            $desc = mb_substr($plain, 0, 160);
        }
        $image = ($page['og_image'] ?? '') ?: (($page['cover_image'] ?? '') ?: null);
        $jsonLd = json_ld([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => $base . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $page['title'], 'item' => $pageUrl],
            ],
        ]) . json_ld(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $page['title'],
            'description' => $desc,
            'url' => $pageUrl,
            'image' => $image ? (preg_match('#^https?://#', $image) ? $image : $base . $image) : null,
            'dateModified' => !empty($page['updated_at']) ? date('c', strtotime($page['updated_at'])) : null,
            'inLanguage' => 'pt-BR',
        ]));

        $this->view('frontend/pages/show', [
            'page' => $page,
            'pageTitle' => $page['meta_title'] ?: $page['title'],
            'metaDescription' => $desc,
            'ogImage' => $image,
            'ogType' => 'article',
            'noindex' => !empty($page['noindex']),
            'canonicalUrl' => ($page['canonical_url'] ?? '') ?: $pageUrl,
            'jsonLd' => $jsonLd,
        ], 'app');
    }
}
