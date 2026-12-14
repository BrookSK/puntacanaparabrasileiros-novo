<?php
declare(strict_types=1);

use App\Controllers\Frontend\HomeController;
use App\Controllers\Frontend\TripsController;
use App\Controllers\Frontend\TransferController;
use App\Controllers\Frontend\CartController;
use App\Controllers\Frontend\CheckoutController;
use App\Controllers\Frontend\AccountController;
use App\Controllers\Frontend\PageController;
use App\Controllers\Frontend\BlogController;
use App\Controllers\Frontend\VideoCallController;
use App\Controllers\Auth\LoginController;
use App\Controllers\Auth\RegisterController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\TripsController as AdminTripsController;
use App\Controllers\Admin\CategoriesController as AdminCategoriesController;
use App\Controllers\Admin\TeamController as AdminTeamController;
use App\Controllers\Admin\CouponsController as AdminCouponsController;
use App\Controllers\Admin\TransfersController as AdminTransfersController;
use App\Controllers\Admin\BookingsController as AdminBookingsController;
use App\Controllers\Admin\VouchersController as AdminVouchersController;
use App\Controllers\Admin\AffiliatesController as AdminAffiliatesController;
use App\Controllers\Admin\AgenciesController as AdminAgenciesController;
use App\Controllers\Admin\UsersController as AdminUsersController;
use App\Controllers\Admin\SuporteController as AdminSuporteController;
use App\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Controllers\Admin\AuditLogsController as AdminAuditLogsController;
use App\Controllers\Admin\NewsletterController as AdminNewsletterController;
use App\Controllers\Admin\CancellationsController as AdminCancellationsController;
use App\Controllers\Admin\SchedulesController as AdminSchedulesController;
use App\Controllers\Admin\ReportsController as AdminReportsController;
use App\Controllers\Admin\VideoCallController as AdminVideoCallController;
use App\Controllers\Api\TransferSearchController;
use App\Controllers\Api\ScheduleController as ApiScheduleController;
use App\Controllers\Api\PricingController;
use App\Controllers\Api\CartController as ApiCartController;
use App\Controllers\Api\WebhookController;
use App\Controllers\Api\LrvCallbackController;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;
use App\Middleware\CsrfMiddleware;

/**
 * Definição de todas as rotas do sistema.
 * @var \Core\Router $router
 */

// ============================================================
// FRONTEND - Páginas Públicas
// ============================================================
$router->get('/', [HomeController::class, 'index'], [], 'home');

// SEO: sitemap e robots
$router->get('/sitemap.xml', [\App\Controllers\Frontend\SeoController::class, 'sitemap'], [], 'seo.sitemap');
$router->get('/robots.txt', [\App\Controllers\Frontend\SeoController::class, 'robots'], [], 'seo.robots');

$router->get('/passeios', [TripsController::class, 'index'], [], 'trips.index');
$router->get('/comparar-passeios', [TripsController::class, 'compare'], [], 'trips.compare');
$router->get('/passeios/categoria/{slug}', [TripsController::class, 'category'], [], 'trips.category');
$router->get('/passeios/{slug}', [TripsController::class, 'show'], [], 'trips.show');
$router->post('/passeios/{slug}/agendar-chamada', [VideoCallController::class, 'schedule'], [CsrfMiddleware::class], 'trips.videocall.schedule');
$router->get('/voucher/{reference}', [App\Controllers\Frontend\AccountController::class, 'viewVoucherPublic'], [], 'voucher.public');
$router->get('/voucher/{reference}/confirmar', [App\Controllers\Frontend\AccountController::class, 'confirmVoucherPublic'], [], 'voucher.confirm');
$router->get('/transfers', [TransferController::class, 'index'], [], 'transfers.index');
$router->get('/sobre-nos', [PageController::class, 'about'], [], 'pages.about');
$router->get('/contato', [PageController::class, 'contact'], [], 'pages.contact');
$router->post('/contato', [PageController::class, 'sendContact'], [CsrfMiddleware::class], 'pages.contact.send');
$router->get('/catalogo', [PageController::class, 'catalog'], [], 'pages.catalog');
$router->get('/catalogo/pdf', [PageController::class, 'catalogPdf'], [], 'pages.catalog.pdf');
$router->get('/pesquisa', [PageController::class, 'search'], [], 'pages.search');
$router->get('/termos-e-condicoes', [PageController::class, 'terms'], [], 'pages.terms');
$router->get('/termos-e-condicoes/pdf', [PageController::class, 'termsPdf'], [], 'pages.terms.pdf');
$router->get('/termos-afiliados', [PageController::class, 'affiliateTerms'], [], 'pages.affiliate_terms');
$router->get('/politicas-de-cancelamento', [PageController::class, 'cancellationPolicy'], [], 'pages.cancellation_policy');
$router->get('/politicas-de-cancelamento/pdf', [PageController::class, 'cancellationPolicyPdf'], [], 'pages.cancellation_policy.pdf');
$router->get('/politicas-de-privacidade', [PageController::class, 'privacyPolicy'], [], 'pages.privacy_policy');
$router->get('/politicas-de-privacidade-agencia', [PageController::class, 'agencyPrivacyPolicy'], [], 'pages.agency_privacy_policy');
$router->get('/programa-de-afiliados', [PageController::class, 'affiliateProgram'], [], 'pages.affiliate_program');
$router->get('/cadastro-afiliado', [PageController::class, 'affiliateRegister'], [], 'pages.affiliate_register');
$router->post('/cadastro-afiliado', [PageController::class, 'affiliateRegisterStore'], [CsrfMiddleware::class], 'pages.affiliate_register.store');
$router->get('/login-afiliado', [PageController::class, 'affiliateLogin'], [], 'pages.affiliate_login');

// Agências — cadastro público
$router->get('/programa-de-agencias', [PageController::class, 'agencyProgram'], [], 'pages.agency_program');
$router->get('/cadastro-agencia', [PageController::class, 'agencyRegister'], [], 'pages.agency_register');
$router->post('/cadastro-agencia', [PageController::class, 'agencyRegisterStore'], [CsrfMiddleware::class], 'pages.agency_register.store');
$router->get('/login-agencia', [PageController::class, 'agencyLogin'], [], 'pages.agency_login');

// Painel do Afiliado (autenticado)
$router->group(['prefix' => '/painel-afiliado', 'middleware' => [AuthMiddleware::class]], function ($router) {
    $router->get('', [AccountController::class, 'affiliateDashboard'], [], 'affiliate.dashboard');
    $router->get('/links', [AccountController::class, 'affiliateLinks'], [], 'affiliate.links');
    $router->get('/comissoes', [AccountController::class, 'affiliateCommissions'], [], 'affiliate.commissions');
    $router->get('/visitas', [AccountController::class, 'affiliateVisits'], [], 'affiliate.visits');
    $router->get('/criativos', [AccountController::class, 'affiliateCreatives'], [], 'affiliate.creatives');
    $router->get('/pagamentos', [AccountController::class, 'affiliatePayments'], [], 'affiliate.payments');
    $router->get('/configuracoes', [AccountController::class, 'affiliateSettings'], [], 'affiliate.settings');
    $router->post('/configuracoes', [AccountController::class, 'affiliateSettingsUpdate'], [CsrfMiddleware::class], 'affiliate.settings.update');
    $router->get('/landing-page', [AccountController::class, 'affiliateLanding'], [], 'affiliate.landing');
    $router->get('/testar-notificacao', [AccountController::class, 'affiliateTestNotification'], [], 'affiliate.test_notification');
});

// Painel da Agência (autenticado)
$router->group(['prefix' => '/painel-agencia', 'middleware' => [AuthMiddleware::class]], function ($router) {
    $router->get('', [AccountController::class, 'agencyDashboard'], [], 'agency.dashboard');
    $router->get('/link', [AccountController::class, 'agencyLinks'], [], 'agency.links');
    $router->get('/comissoes', [AccountController::class, 'agencyCommissions'], [], 'agency.commissions');
    $router->get('/visitas', [AccountController::class, 'agencyVisits'], [], 'agency.visits');
    $router->get('/criativos', [AccountController::class, 'agencyCreatives'], [], 'agency.creatives');
    $router->get('/pagamentos', [AccountController::class, 'agencyPayments'], [], 'agency.payments');
    $router->get('/landing-page', [AccountController::class, 'agencyLanding'], [], 'agency.landing');
    $router->get('/configuracoes', [AccountController::class, 'agencySettings'], [], 'agency.settings');
    $router->post('/configuracoes', [AccountController::class, 'agencySettingsUpdate'], [CsrfMiddleware::class], 'agency.settings.update');
});
$router->get('/blog', [BlogController::class, 'index'], [], 'blog.index');
$router->get('/blog/categoria/{slug}', [BlogController::class, 'category'], [], 'blog.category');
$router->get('/blog/{slug}', [BlogController::class, 'show'], [], 'blog.show');
$router->get('/pagina/{slug}', [PageController::class, 'show'], [], 'pages.show');

// Carrinho
$router->get('/carrinho', [CartController::class, 'index'], [], 'cart.index');
$router->post('/carrinho/adicionar', [CartController::class, 'add'], [CsrfMiddleware::class], 'cart.add');
$router->post('/carrinho/remover', [CartController::class, 'remove'], [CsrfMiddleware::class], 'cart.remove');
$router->post('/carrinho/limpar', [CartController::class, 'clear'], [CsrfMiddleware::class], 'cart.clear');

// Checkout
$router->get('/checkout', [CheckoutController::class, 'index'], [], 'checkout.index');
$router->post('/checkout/processar', [CheckoutController::class, 'process'], [], 'checkout.process');
$router->get('/checkout/sucesso/{booking_number}', [CheckoutController::class, 'success'], [], 'checkout.success');
$router->get('/transfer-obrigado', [CheckoutController::class, 'transferSuccess'], [], 'checkout.transfer_success');

// ============================================================
// AUTENTICAÇÃO
// ============================================================
$router->get('/login', [LoginController::class, 'showLogin'], [], 'login');
$router->post('/login', [LoginController::class, 'login'], [CsrfMiddleware::class], 'login.post');
$router->get('/registrar', [RegisterController::class, 'showRegister'], [], 'register');
$router->post('/registrar', [RegisterController::class, 'register'], [CsrfMiddleware::class], 'register.post');
$router->get('/esqueci-senha', [LoginController::class, 'showForgotPassword'], [], 'password.forgot');
$router->post('/esqueci-senha', [LoginController::class, 'forgotPassword'], [CsrfMiddleware::class], 'password.forgot.post');
$router->get('/resetar-senha/{token}', [LoginController::class, 'showResetPassword'], [], 'password.reset');
$router->post('/resetar-senha', [LoginController::class, 'resetPassword'], [CsrfMiddleware::class], 'password.reset.post');
$router->get('/logout', [LoginController::class, 'logout'], [], 'logout');

// ============================================================
// ÁREA DO CLIENTE (autenticado)
// ============================================================
$router->group(['prefix' => '/minha-conta', 'middleware' => [AuthMiddleware::class]], function ($router) {
    $router->get('', [AccountController::class, 'dashboard'], [], 'account.dashboard');
    $router->get('/reservas', [AccountController::class, 'bookings'], [], 'account.bookings');
    $router->get('/reservas/{id}', [AccountController::class, 'bookingDetail'], [], 'account.booking.detail');
    $router->get('/transfers', [AccountController::class, 'transfers'], [], 'account.transfers');
    $router->get('/wishlist', [AccountController::class, 'wishlist'], [], 'account.wishlist');
    $router->post('/wishlist/toggle', [AccountController::class, 'toggleWishlist'], [CsrfMiddleware::class], 'account.wishlist.toggle');
    $router->get('/cancelamentos', [AccountController::class, 'cancellations'], [], 'account.cancellations');
    $router->post('/cancelamentos/solicitar', [AccountController::class, 'requestCancellation'], [CsrfMiddleware::class], 'account.cancellations.request');
    $router->get('/cobranca', [AccountController::class, 'billing'], [], 'account.billing');
    $router->post('/cobranca', [AccountController::class, 'updateBilling'], [CsrfMiddleware::class], 'account.billing.update');
    $router->get('/perfil', [AccountController::class, 'profile'], [], 'account.profile');
    $router->post('/perfil', [AccountController::class, 'updateProfile'], [CsrfMiddleware::class], 'account.profile.update');
    $router->post('/perfil/senha', [AccountController::class, 'updatePassword'], [CsrfMiddleware::class], 'account.password.update');
    $router->get('/voucher/{reference}', [AccountController::class, 'downloadVoucher'], [], 'account.voucher.download');
});

// ============================================================
// API (AJAX endpoints)
// ============================================================
$router->group(['prefix' => '/api'], function ($router) {
    $router->post('/transfers/buscar', [TransferSearchController::class, 'search'], [], 'api.transfers.search');
    $router->post('/newsletter/subscribe', [ApiCartController::class, 'newsletterSubscribe'], [], 'api.newsletter.subscribe');
    $router->post('/pricing/day-prices', [PricingController::class, 'getDayPrices'], [], 'api.pricing.day');
    $router->post('/cart/add-transfer', [ApiCartController::class, 'addTransfer'], [], 'api.cart.add_transfer');
    $router->post('/cart/remove-transfer', [ApiCartController::class, 'removeTransfer'], [], 'api.cart.remove_transfer');
    $router->get('/cart/count', [ApiCartController::class, 'count'], [], 'api.cart.count');
    $router->post('/checkout/upload-flight-voucher', [ApiCartController::class, 'uploadFlightVoucher'], [], 'api.checkout.upload_flight');
    $router->get('/wishlist/count', [ApiCartController::class, 'wishlistCount'], [], 'api.wishlist.count');
    $router->post('/coupon/validate', [ApiCartController::class, 'applyCoupon'], [], 'api.coupon.validate');
    $router->post('/coupon/remove', [ApiCartController::class, 'removeCoupon'], [], 'api.coupon.remove');
    $router->post('/webhook/payment', [WebhookController::class, 'handlePayment'], [], 'api.webhook.payment');
    $router->post('/webhook/stripe', [WebhookController::class, 'handleStripe'], [], 'api.webhook.stripe');
    $router->post('/webhook/pix-status', [WebhookController::class, 'pixStatus'], [], 'api.webhook.pix_status');
    $router->post('/webhooks/pagbank', [WebhookController::class, 'handlePagBank'], [], 'api.webhook.pagbank');

    // Callback de status do LRV (helpdeskON → Punta Cana). Token no caminho.
    $router->post('/lrv/callback/{token}', [LrvCallbackController::class, 'handle'], [], 'api.lrv.callback');
    $router->get('/videocall/slots', [VideoCallController::class, 'slots'], [], 'api.videocall.slots');
    $router->get('/cron/videocall-reminders', [WebhookController::class, 'videocallReminders'], [], 'api.cron.videocall_reminders');
    $router->get('/cron/videocall-test', [WebhookController::class, 'videocallTest'], [], 'api.cron.videocall_test');
    $router->get('/cron/videocall-email-test', [WebhookController::class, 'videocallEmailTest'], [], 'api.cron.videocall_email_test');
    $router->get('/schedules/hotel/{hotel_id}', [ApiScheduleController::class, 'getByHotel'], [], 'api.schedules.hotel');
    $router->get('/schedules/{trip_id}', [ApiScheduleController::class, 'getByTrip'], [], 'api.schedules.trip');
});

// ============================================================
// ADMIN (painel administrativo)
// ============================================================
$router->group(['prefix' => '/admin', 'middleware' => [AuthMiddleware::class, AdminMiddleware::class]], function ($router) {
    // Dashboard
    $router->get('', [DashboardController::class, 'index'], [], 'admin.dashboard');

    // Relatórios
    $router->get('/relatorios', [AdminReportsController::class, 'index'], [], 'admin.reports.index');

    // Passeios
    $router->get('/passeios', [AdminTripsController::class, 'index'], [], 'admin.trips.index');
    $router->get('/passeios/criar', [AdminTripsController::class, 'create'], [], 'admin.trips.create');
    $router->post('/passeios/criar', [AdminTripsController::class, 'store'], [CsrfMiddleware::class], 'admin.trips.store');
    $router->get('/passeios/{id}/editar', [AdminTripsController::class, 'edit'], [], 'admin.trips.edit');
    $router->post('/passeios/{id}/editar', [AdminTripsController::class, 'update'], [CsrfMiddleware::class], 'admin.trips.update');
    $router->post('/passeios/{id}/excluir', [AdminTripsController::class, 'destroy'], [CsrfMiddleware::class], 'admin.trips.destroy');
    $router->post('/passeios/{id}/duplicar', [AdminTripsController::class, 'duplicate'], [CsrfMiddleware::class], 'admin.trips.duplicate');
    $router->get('/passeios/{id}/precos', [AdminTripsController::class, 'pricing'], [], 'admin.trips.pricing');
    $router->post('/passeios/{id}/precos', [AdminTripsController::class, 'savePricing'], [CsrfMiddleware::class], 'admin.trips.pricing.save');

    // Ordem da listagem "Todas as Experiências"
    $router->get('/passeios/ordem', [AdminTripsController::class, 'listOrder'], [], 'admin.trips.list_order');
    $router->post('/passeios/ordem', [AdminTripsController::class, 'saveListOrder'], [CsrfMiddleware::class], 'admin.trips.list_order.save');

    // Passeios em Destaque (ordem)
    $router->get('/passeios/destaques', [AdminTripsController::class, 'featured'], [], 'admin.trips.featured');
    $router->post('/passeios/destaques', [AdminTripsController::class, 'saveFeatured'], [CsrfMiddleware::class], 'admin.trips.featured.save');

    // Dias e Horários (dias fechados, datas especiais, horários de saída)
    $router->get('/passeios/{id}/disponibilidade', [\App\Controllers\Admin\TripAvailabilityController::class, 'show'], [], 'admin.trips.availability');
    $router->post('/passeios/{id}/disponibilidade', [\App\Controllers\Admin\TripAvailabilityController::class, 'save'], [CsrfMiddleware::class], 'admin.trips.availability.save');

    // Faixas etárias (categorias de viajante: Adulto, Criança, Infantil...)
    $router->get('/faixas-etarias', [\App\Controllers\Admin\TravelerCategoriesController::class, 'index'], [], 'admin.traveler_categories.index');
    $router->post('/faixas-etarias', [\App\Controllers\Admin\TravelerCategoriesController::class, 'save'], [CsrfMiddleware::class], 'admin.traveler_categories.save');
    $router->post('/faixas-etarias/{id}/excluir', [\App\Controllers\Admin\TravelerCategoriesController::class, 'destroy'], [CsrfMiddleware::class], 'admin.traveler_categories.destroy');

    // Políticas comerciais e câmbio
    $router->get('/politicas', [\App\Controllers\Admin\PoliciesController::class, 'index'], [], 'admin.policies.index');
    $router->post('/politicas', [\App\Controllers\Admin\PoliciesController::class, 'save'], [CsrfMiddleware::class], 'admin.policies.save');

    // Manutenção: imagens do WordPress antigo → /uploads/wp
    $router->get('/manutencao/imagens-wordpress', [\App\Controllers\Admin\WpImagesController::class, 'index'], [], 'admin.wp_images');
    $router->post('/manutencao/imagens-wordpress', [\App\Controllers\Admin\WpImagesController::class, 'apply'], [CsrfMiddleware::class], 'admin.wp_images.apply');

    // E-mails enviados (log, cópia de vouchers, teste, reenvio)
    $router->get('/emails', [\App\Controllers\Admin\EmailLogController::class, 'index'], [], 'admin.emails');
    $router->post('/emails/configuracao', [\App\Controllers\Admin\EmailLogController::class, 'saveSettings'], [CsrfMiddleware::class], 'admin.emails.settings');
    $router->post('/emails/teste', [\App\Controllers\Admin\EmailLogController::class, 'test'], [CsrfMiddleware::class], 'admin.emails.test');
    $router->post('/emails/reenviar', [\App\Controllers\Admin\EmailLogController::class, 'resend'], [CsrfMiddleware::class], 'admin.emails.resend');

    // Páginas (CMS)
    $router->get('/paginas', [\App\Controllers\Admin\PagesController::class, 'index'], [], 'admin.pages.index');
    $router->get('/paginas/conteudo', [\App\Controllers\Admin\PagesController::class, 'contentIndex'], [], 'admin.pages.content');
    $router->get('/paginas/conteudo/{page}', [\App\Controllers\Admin\PagesController::class, 'contentEdit'], [], 'admin.pages.content.edit');
    $router->post('/paginas/conteudo/{page}', [\App\Controllers\Admin\PagesController::class, 'contentSave'], [CsrfMiddleware::class], 'admin.pages.content.save');
    $router->post('/paginas/conteudo/{page}/restaurar', [\App\Controllers\Admin\PagesController::class, 'contentReset'], [CsrfMiddleware::class], 'admin.pages.content.reset');
    $router->post('/paginas/upload-video', [\App\Controllers\Admin\PagesController::class, 'uploadVideo'], [CsrfMiddleware::class], 'admin.pages.upload_video');
    $router->get('/paginas/criar', [\App\Controllers\Admin\PagesController::class, 'create'], [], 'admin.pages.create');
    $router->post('/paginas/criar', [\App\Controllers\Admin\PagesController::class, 'store'], [CsrfMiddleware::class], 'admin.pages.store');
    $router->get('/paginas/{id}/editar', [\App\Controllers\Admin\PagesController::class, 'edit'], [], 'admin.pages.edit');
    $router->post('/paginas/{id}/editar', [\App\Controllers\Admin\PagesController::class, 'update'], [CsrfMiddleware::class], 'admin.pages.update');
    $router->post('/paginas/{id}/excluir', [\App\Controllers\Admin\PagesController::class, 'destroy'], [CsrfMiddleware::class], 'admin.pages.destroy');
    $router->post('/paginas/upload-imagem', [\App\Controllers\Admin\PagesController::class, 'uploadImage'], [CsrfMiddleware::class], 'admin.pages.upload');
    $router->get('/seo', [\App\Controllers\Admin\PagesController::class, 'seo'], [], 'admin.seo');
    $router->post('/seo', [\App\Controllers\Admin\PagesController::class, 'saveSeo'], [CsrfMiddleware::class], 'admin.seo.save');

    // Como usar (tutorial do painel)
    $router->get('/como-usar', [\App\Controllers\Admin\HelpController::class, 'index'], [], 'admin.help.index');

    // Horários por Hotel (sub-recurso do passeio)
    $router->get('/passeios/{id}/horarios', [AdminSchedulesController::class, 'show'], [], 'admin.trips.schedules');
    $router->get('/passeios/{id}/horarios/hotel/criar', [AdminSchedulesController::class, 'createHotel'], [], 'admin.trips.schedules.hotel.create');
    $router->post('/passeios/{id}/horarios/hotel/criar', [AdminSchedulesController::class, 'storeHotel'], [CsrfMiddleware::class], 'admin.trips.schedules.hotel.store');
    $router->get('/passeios/{id}/horarios/hotel/{hotel_id}/editar', [AdminSchedulesController::class, 'editHotel'], [], 'admin.trips.schedules.hotel.edit');
    $router->post('/passeios/{id}/horarios/hotel/{hotel_id}/editar', [AdminSchedulesController::class, 'updateHotel'], [CsrfMiddleware::class], 'admin.trips.schedules.hotel.update');
    $router->post('/passeios/{id}/horarios/hotel/{hotel_id}/excluir', [AdminSchedulesController::class, 'deleteHotel'], [CsrfMiddleware::class], 'admin.trips.schedules.hotel.delete');
    $router->get('/passeios/{id}/horarios/importar', [AdminSchedulesController::class, 'importForm'], [], 'admin.trips.schedules.import');
    $router->post('/passeios/{id}/horarios/importar', [AdminSchedulesController::class, 'import'], [CsrfMiddleware::class], 'admin.trips.schedules.import.post');
    $router->post('/passeios/{id}/horarios/limpar', [AdminSchedulesController::class, 'clearAll'], [CsrfMiddleware::class], 'admin.trips.schedules.clear');

    // Categorias de Passeios
    $router->get('/categorias', [AdminCategoriesController::class, 'index'], [], 'admin.categories.index');
    $router->get('/categorias/criar', [AdminCategoriesController::class, 'create'], [], 'admin.categories.create');
    $router->post('/categorias/criar', [AdminCategoriesController::class, 'store'], [CsrfMiddleware::class], 'admin.categories.store');
    $router->get('/categorias/{id}/editar', [AdminCategoriesController::class, 'edit'], [], 'admin.categories.edit');
    $router->post('/categorias/{id}/editar', [AdminCategoriesController::class, 'update'], [CsrfMiddleware::class], 'admin.categories.update');
    $router->post('/categorias/{id}/excluir', [AdminCategoriesController::class, 'destroy'], [CsrfMiddleware::class], 'admin.categories.destroy');

    // Equipe (carrossel "Nossa equipe" da página Sobre Nós)
    $router->get('/equipe', [AdminTeamController::class, 'index'], [], 'admin.team.index');
    $router->get('/equipe/criar', [AdminTeamController::class, 'create'], [], 'admin.team.create');
    $router->post('/equipe/criar', [AdminTeamController::class, 'store'], [CsrfMiddleware::class], 'admin.team.store');
    $router->get('/equipe/{id}/editar', [AdminTeamController::class, 'edit'], [], 'admin.team.edit');
    $router->post('/equipe/{id}/editar', [AdminTeamController::class, 'update'], [CsrfMiddleware::class], 'admin.team.update');
    $router->post('/equipe/{id}/excluir', [AdminTeamController::class, 'destroy'], [CsrfMiddleware::class], 'admin.team.destroy');

    // Cupons de Desconto
    $router->get('/cupons', [AdminCouponsController::class, 'index'], [], 'admin.coupons.index');
    $router->get('/cupons/criar', [AdminCouponsController::class, 'create'], [], 'admin.coupons.create');
    $router->post('/cupons/criar', [AdminCouponsController::class, 'store'], [CsrfMiddleware::class], 'admin.coupons.store');
    $router->get('/cupons/{id}/editar', [AdminCouponsController::class, 'edit'], [], 'admin.coupons.edit');
    $router->post('/cupons/{id}/editar', [AdminCouponsController::class, 'update'], [CsrfMiddleware::class], 'admin.coupons.update');
    $router->post('/cupons/{id}/excluir', [AdminCouponsController::class, 'destroy'], [CsrfMiddleware::class], 'admin.coupons.destroy');

    // Transfers
    $router->get('/transfers', [AdminTransfersController::class, 'index'], [], 'admin.transfers.index');
    $router->get('/transfers/veiculos', [AdminTransfersController::class, 'vehicles'], [], 'admin.transfers.vehicles');
    $router->get('/transfers/veiculos/criar', [AdminTransfersController::class, 'createVehicle'], [], 'admin.transfers.vehicles.create');
    $router->post('/transfers/veiculos/criar', [AdminTransfersController::class, 'storeVehicle'], [CsrfMiddleware::class], 'admin.transfers.vehicles.store');
    $router->get('/transfers/veiculos/{id}/editar', [AdminTransfersController::class, 'editVehicle'], [], 'admin.transfers.vehicles.edit');
    $router->post('/transfers/veiculos/{id}/editar', [AdminTransfersController::class, 'updateVehicle'], [CsrfMiddleware::class], 'admin.transfers.vehicles.update');
    $router->post('/transfers/veiculos/{id}/excluir', [AdminTransfersController::class, 'deleteVehicle'], [CsrfMiddleware::class], 'admin.transfers.vehicles.delete');
    $router->get('/transfers/multitransfer', [AdminTransfersController::class, 'multiIndex'], [], 'admin.transfers.multi');
    $router->get('/transfers/multitransfer/modelo', [AdminTransfersController::class, 'multiTemplate'], [], 'admin.transfers.multi.template');
    $router->post('/transfers/multitransfer/rota', [AdminTransfersController::class, 'multiStoreRoute'], [CsrfMiddleware::class], 'admin.transfers.multi.store');
    $router->post('/transfers/multitransfer/rota/{id}/excluir', [AdminTransfersController::class, 'multiDeleteRoute'], [CsrfMiddleware::class], 'admin.transfers.multi.delete');
    $router->get('/transfers/importar', [AdminTransfersController::class, 'importForm'], [], 'admin.transfers.import');
    $router->get('/transfers/importar/modelo', [AdminTransfersController::class, 'importTemplate'], [], 'admin.transfers.import.template');
    $router->post('/transfers/importar', [AdminTransfersController::class, 'import'], [CsrfMiddleware::class], 'admin.transfers.import.post');
    $router->get('/passeios/horarios-modelo', [AdminSchedulesController::class, 'template'], [], 'admin.schedules.template');
    $router->get('/transfers/locais', [AdminTransfersController::class, 'locations'], [], 'admin.transfers.locations');
    $router->post('/transfers/locais/criar', [AdminTransfersController::class, 'storeLocation'], [CsrfMiddleware::class], 'admin.transfers.locations.store');
    $router->post('/transfers/locais/{id}/editar', [AdminTransfersController::class, 'updateLocation'], [CsrfMiddleware::class], 'admin.transfers.locations.update');
    $router->post('/transfers/locais/{id}/excluir', [AdminTransfersController::class, 'deleteLocation'], [CsrfMiddleware::class], 'admin.transfers.locations.delete');
    $router->get('/transfers/reservas', [AdminTransfersController::class, 'bookings'], [], 'admin.transfers.bookings');
    $router->get('/transfers/passageiros', [AdminTransfersController::class, 'passengerCategories'], [], 'admin.transfers.passengers');
    $router->post('/transfers/passageiros/criar', [AdminTransfersController::class, 'storePassengerCategory'], [CsrfMiddleware::class], 'admin.transfers.passengers.store');
    $router->post('/transfers/passageiros/{id}/editar', [AdminTransfersController::class, 'updatePassengerCategory'], [CsrfMiddleware::class], 'admin.transfers.passengers.update');
    $router->post('/transfers/passageiros/{id}/excluir', [AdminTransfersController::class, 'deletePassengerCategory'], [CsrfMiddleware::class], 'admin.transfers.passengers.delete');

    // Bookings
    $router->get('/reservas', [AdminBookingsController::class, 'index'], [], 'admin.bookings.index');
    $router->get('/reservas/criar', [AdminBookingsController::class, 'create'], [], 'admin.bookings.create');
    $router->post('/reservas/criar', [AdminBookingsController::class, 'store'], [CsrfMiddleware::class], 'admin.bookings.store');
    $router->get('/reservas/{id}', [AdminBookingsController::class, 'show'], [], 'admin.bookings.show');
    $router->post('/reservas/{id}/status', [AdminBookingsController::class, 'updateStatus'], [CsrfMiddleware::class], 'admin.bookings.status');
    $router->post('/reservas/{id}/agencia', [AdminBookingsController::class, 'assignAgency'], [CsrfMiddleware::class], 'admin.bookings.assign_agency');
    $router->post('/reservas/{id}/pagar-restante', [AdminBookingsController::class, 'registerRemainingPayment'], [CsrfMiddleware::class], 'admin.bookings.pay_remaining');
    $router->post('/reservas/{id}/devolver-sinal', [AdminBookingsController::class, 'refundDeposit'], [CsrfMiddleware::class], 'admin.bookings.refund_deposit');

    // Vouchers
    $router->get('/vouchers', [AdminVouchersController::class, 'index'], [], 'admin.vouchers.index');
    $router->get('/vouchers/{id}/visualizar', [AdminVouchersController::class, 'show'], [], 'admin.vouchers.view');
    $router->get('/vouchers/{id}/download', [AdminVouchersController::class, 'download'], [], 'admin.vouchers.download');
    $router->post('/vouchers/{id}/enviar', [AdminVouchersController::class, 'send'], [CsrfMiddleware::class], 'admin.vouchers.send');
    $router->get('/vouchers/regenerar-qr', [AdminVouchersController::class, 'regenerateQrCodes'], [], 'admin.vouchers.regenerate_qr');

    // Afiliados
    $router->get('/afiliados', [AdminAffiliatesController::class, 'index'], [], 'admin.affiliates.index');
    $router->get('/afiliados/solicitacao/{id}', [AdminAffiliatesController::class, 'showRequest'], [], 'admin.affiliates.request.show');
    $router->post('/afiliados/solicitacao/{id}/aprovar', [AdminAffiliatesController::class, 'approveRequest'], [CsrfMiddleware::class], 'admin.affiliates.request.approve');
    $router->post('/afiliados/solicitacao/{id}/recusar', [AdminAffiliatesController::class, 'rejectRequest'], [CsrfMiddleware::class], 'admin.affiliates.request.reject');
    $router->post('/afiliados/solicitacao/{id}/excluir', [AdminAffiliatesController::class, 'deleteRequest'], [CsrfMiddleware::class], 'admin.affiliates.request.delete');
    $router->post('/afiliados/{id}/suspender', [AdminAffiliatesController::class, 'suspend'], [CsrfMiddleware::class], 'admin.affiliates.suspend');
    $router->post('/afiliados/{id}/reativar', [AdminAffiliatesController::class, 'reactivate'], [CsrfMiddleware::class], 'admin.affiliates.reactivate');
    $router->get('/afiliados/comissoes', [AdminAffiliatesController::class, 'commissions'], [], 'admin.affiliates.commissions');
    $router->post('/afiliados/comissoes/{id}/pagar', [AdminAffiliatesController::class, 'payCommission'], [CsrfMiddleware::class], 'admin.affiliates.pay');
    $router->post('/afiliados/comissoes/{id}/cancelar', [AdminAffiliatesController::class, 'cancelCommission'], [CsrfMiddleware::class], 'admin.affiliates.cancel');
    $router->get('/afiliados/criativos', [AdminAffiliatesController::class, 'creatives'], [], 'admin.affiliates.creatives');
    $router->post('/afiliados/criativos/criar', [AdminAffiliatesController::class, 'storeCreative'], [CsrfMiddleware::class], 'admin.affiliates.creatives.store');
    $router->post('/afiliados/criativos/{id}/excluir', [AdminAffiliatesController::class, 'deleteCreative'], [CsrfMiddleware::class], 'admin.affiliates.creatives.delete');

    // Agências Parceiras
    $router->get('/agencias', [AdminAgenciesController::class, 'index'], [], 'admin.agencies.index');
    $router->get('/agencias/solicitacao/{id}', [AdminAgenciesController::class, 'showRequest'], [], 'admin.agencies.request.show');
    $router->post('/agencias/solicitacao/{id}/aprovar', [AdminAgenciesController::class, 'approveRequest'], [CsrfMiddleware::class], 'admin.agencies.request.approve');
    $router->post('/agencias/solicitacao/{id}/recusar', [AdminAgenciesController::class, 'rejectRequest'], [CsrfMiddleware::class], 'admin.agencies.request.reject');
    $router->post('/agencias/solicitacao/{id}/excluir', [AdminAgenciesController::class, 'deleteRequest'], [CsrfMiddleware::class], 'admin.agencies.request.delete');
    $router->get('/agencias/comissoes', [AdminAgenciesController::class, 'commissions'], [], 'admin.agencies.commissions');
    $router->post('/agencias/comissoes/{id}/pagar', [AdminAgenciesController::class, 'payCommission'], [CsrfMiddleware::class], 'admin.agencies.pay');
    $router->post('/agencias/comissoes/{id}/cancelar', [AdminAgenciesController::class, 'cancelCommission'], [CsrfMiddleware::class], 'admin.agencies.cancel');
    $router->get('/agencias/criar', [AdminAgenciesController::class, 'create'], [], 'admin.agencies.create');
    $router->post('/agencias/criar', [AdminAgenciesController::class, 'store'], [CsrfMiddleware::class], 'admin.agencies.store');
    $router->get('/agencias/{id}', [AdminAgenciesController::class, 'show'], [], 'admin.agencies.show');
    $router->get('/agencias/{id}/editar', [AdminAgenciesController::class, 'edit'], [], 'admin.agencies.edit');
    $router->post('/agencias/{id}/editar', [AdminAgenciesController::class, 'update'], [CsrfMiddleware::class], 'admin.agencies.update');
    $router->post('/agencias/{id}/excluir', [AdminAgenciesController::class, 'destroy'], [CsrfMiddleware::class], 'admin.agencies.destroy');

    // Usuários
    $router->get('/usuarios', [AdminUsersController::class, 'index'], [], 'admin.users.index');
    $router->get('/usuarios/criar', [AdminUsersController::class, 'create'], [], 'admin.users.create');
    $router->post('/usuarios/criar', [AdminUsersController::class, 'store'], [CsrfMiddleware::class], 'admin.users.store');
    $router->get('/usuarios/{id}/editar', [AdminUsersController::class, 'edit'], [], 'admin.users.edit');
    $router->post('/usuarios/{id}/editar', [AdminUsersController::class, 'update'], [CsrfMiddleware::class], 'admin.users.update');
    $router->post('/usuarios/{id}/excluir', [AdminUsersController::class, 'destroy'], [CsrfMiddleware::class], 'admin.users.destroy');
    $router->get('/usuarios/{id}/impersonate', [AdminUsersController::class, 'impersonate'], [], 'admin.users.impersonate');

    // Suporte (demandas enviadas ao LRV)
    $router->get('/suporte', [AdminSuporteController::class, 'index'], [], 'admin.support.index');
    $router->get('/suporte/criar', [AdminSuporteController::class, 'create'], [], 'admin.support.create');
    $router->post('/suporte/criar', [AdminSuporteController::class, 'store'], [CsrfMiddleware::class], 'admin.support.store');
    $router->get('/suporte/{id}', [AdminSuporteController::class, 'show'], [], 'admin.support.show');
    $router->post('/suporte/{id}/reenviar', [AdminSuporteController::class, 'resend'], [CsrfMiddleware::class], 'admin.support.resend');
    $router->post('/suporte/{id}/excluir', [AdminSuporteController::class, 'destroy'], [CsrfMiddleware::class], 'admin.support.destroy');

    // Configurações
    $router->get('/configuracoes', [AdminSettingsController::class, 'index'], [], 'admin.settings.index');
    $router->post('/configuracoes', [AdminSettingsController::class, 'update'], [CsrfMiddleware::class], 'admin.settings.update');
    $router->post('/configuracoes/email-teste', [AdminSettingsController::class, 'testEmail'], [CsrfMiddleware::class], 'admin.settings.test_email');
    $router->post('/configuracoes/limpar-cache', [AdminSettingsController::class, 'clearCache'], [CsrfMiddleware::class], 'admin.settings.clear_cache');
    $router->post('/aurora/test', [AdminSettingsController::class, 'testAurora'], [CsrfMiddleware::class], 'admin.aurora.test');
    $router->post('/aurora/diagnose', [AdminSettingsController::class, 'diagnoseAurora'], [CsrfMiddleware::class], 'admin.aurora.diagnose');
    $router->get('/aurora/diagnostico-audio', [AdminSettingsController::class, 'diagnoseAudioWeb'], [], 'admin.aurora.audio_diag');

    // Google Meet — autorização OAuth 2.0
    $router->get('/google-meet/oauth/start', [AdminSettingsController::class, 'googleMeetOAuthStart'], [], 'admin.google_meet.oauth_start');
    $router->get('/google-meet/oauth/callback', [AdminSettingsController::class, 'googleMeetOAuthCallback'], [], 'admin.google_meet.oauth_callback');

    // Logs de Auditoria
    $router->get('/audit-logs', [AdminAuditLogsController::class, 'index'], [], 'admin.audit_logs.index');
    $router->get('/audit-logs/export', [AdminAuditLogsController::class, 'export'], [], 'admin.audit_logs.export');
    $router->get('/audit-logs/{id}', [AdminAuditLogsController::class, 'show'], [], 'admin.audit_logs.show');

    // Newsletter
    $router->get('/newsletter', [AdminNewsletterController::class, 'index'], [], 'admin.newsletter.index');
    $router->post('/newsletter/{id}/excluir', [AdminNewsletterController::class, 'destroy'], [CsrfMiddleware::class], 'admin.newsletter.destroy');
    $router->get('/newsletter/exportar', [AdminNewsletterController::class, 'export'], [], 'admin.newsletter.export');
    $router->get('/newsletter/campanhas', [AdminNewsletterController::class, 'createCampaign'], [], 'admin.newsletter.campaigns');
    $router->post('/newsletter/campanhas/enviar', [AdminNewsletterController::class, 'sendCampaign'], [CsrfMiddleware::class], 'admin.newsletter.send');

    // Cancelamentos
    $router->get('/cancelamentos', [AdminCancellationsController::class, 'index'], [], 'admin.cancellations.index');
    // Regras de cancelamento (antes de /{id} para não colidir)
    $router->get('/cancelamentos/regras', [AdminCancellationsController::class, 'rules'], [], 'admin.cancellations.rules');
    $router->post('/cancelamentos/regras/criar', [AdminCancellationsController::class, 'storeRule'], [CsrfMiddleware::class], 'admin.cancellations.rules.store');
    $router->post('/cancelamentos/regras/{id}/editar', [AdminCancellationsController::class, 'updateRule'], [CsrfMiddleware::class], 'admin.cancellations.rules.update');
    $router->post('/cancelamentos/regras/{id}/excluir', [AdminCancellationsController::class, 'deleteRule'], [CsrfMiddleware::class], 'admin.cancellations.rules.delete');
    $router->get('/cancelamentos/{id}', [AdminCancellationsController::class, 'show'], [], 'admin.cancellations.show');
    $router->post('/cancelamentos/{id}/aprovar', [AdminCancellationsController::class, 'approve'], [CsrfMiddleware::class], 'admin.cancellations.approve');
    $router->post('/cancelamentos/{id}/rejeitar', [AdminCancellationsController::class, 'reject'], [CsrfMiddleware::class], 'admin.cancellations.reject');
    $router->post('/cancelamentos/{id}/reembolsar', [AdminCancellationsController::class, 'refund'], [CsrfMiddleware::class], 'admin.cancellations.refund');

    // Agendamentos de Chamadas de Vídeo
    $router->get('/agendamentos', [AdminVideoCallController::class, 'index'], [], 'admin.videocall.index');
    $router->post('/agendamentos/{id}/status', [AdminVideoCallController::class, 'updateStatus'], [CsrfMiddleware::class], 'admin.videocall.status');
    $router->post('/agendamentos/{id}/excluir', [AdminVideoCallController::class, 'destroy'], [CsrfMiddleware::class], 'admin.videocall.destroy');

});

// ============================================================
// WHATSAPP (módulo de chat e instâncias)
// ============================================================
use App\Controllers\Admin\WhatsAppController;
use App\Controllers\Admin\CrmController;
use App\Controllers\Admin\InternalChatController;
use App\Middleware\WhatsAppMiddleware;

$router->group(['prefix' => '/whatsapp', 'middleware' => [AuthMiddleware::class, WhatsAppMiddleware::class]], function ($router) {
    // Instâncias (tela de configuração)
    $router->get('', [WhatsAppController::class, 'index'], [], 'whatsapp.index');
    $router->post('/createInstance', [WhatsAppController::class, 'createInstance'], [], 'whatsapp.instance.create');
    $router->get('/connect/{id}', [WhatsAppController::class, 'connect'], [], 'whatsapp.instance.connect');
    $router->get('/status/{id}', [WhatsAppController::class, 'status'], [], 'whatsapp.instance.status');
    $router->post('/disconnect/{id}', [WhatsAppController::class, 'disconnect'], [], 'whatsapp.instance.disconnect');
    $router->post('/setDefault/{id}', [WhatsAppController::class, 'setDefault'], [], 'whatsapp.instance.default');
    $router->post('/updateInstance/{id}', [WhatsAppController::class, 'updateInstance'], [], 'whatsapp.instance.update');
    $router->post('/deleteInstance/{id}', [WhatsAppController::class, 'deleteInstance'], [], 'whatsapp.instance.delete');
    $router->post('/registerWebhookEvents/{id}', [WhatsAppController::class, 'registerWebhook'], [], 'whatsapp.instance.webhook');

    // Chat
    $router->get('/chat', [WhatsAppController::class, 'chat'], [], 'whatsapp.chat');
    $router->get('/chat/{id}', [WhatsAppController::class, 'chat'], [], 'whatsapp.chat.contact');

    // API: Contatos e mensagens
    $router->get('/contacts', [WhatsAppController::class, 'contacts'], [], 'whatsapp.contacts');
    $router->get('/messages/{id}', [WhatsAppController::class, 'messages'], [], 'whatsapp.messages');
    $router->get('/poll/{id}', [WhatsAppController::class, 'poll'], [], 'whatsapp.poll');
    $router->get('/messageStatuses/{id}', [WhatsAppController::class, 'messageStatuses'], [], 'whatsapp.statuses');

    // API: Envio
    $router->post('/send', [WhatsAppController::class, 'send'], [], 'whatsapp.send');
    $router->post('/sendMedia', [WhatsAppController::class, 'sendMedia'], [], 'whatsapp.sendMedia');
    $router->post('/sendQuickReply', [WhatsAppController::class, 'sendQuickReply'], [], 'whatsapp.sendQuickReply');

    // API: Contatos
    $router->get('/contactDetail/{id}', [WhatsAppController::class, 'contactDetail'], [], 'whatsapp.contact.detail');
    $router->post('/updateContact/{id}', [WhatsAppController::class, 'updateContact'], [], 'whatsapp.contact.update');
    $router->post('/updateServiceStatus/{id}', [WhatsAppController::class, 'updateServiceStatus'], [], 'whatsapp.contact.status');
    $router->post('/toggleLabel', [WhatsAppController::class, 'toggleLabel'], [], 'whatsapp.label.toggle');
    $router->post('/createLabel', [WhatsAppController::class, 'createLabel'], [], 'whatsapp.label.create');
    $router->post('/startConversation', [WhatsAppController::class, 'startConversation'], [], 'whatsapp.conversation.start');
    $router->post('/deleteContact/{id}', [WhatsAppController::class, 'deleteContact'], [], 'whatsapp.contact.delete');

    // API: Briefing
    $router->get('/getBriefing/{id}', [WhatsAppController::class, 'getBriefing'], [], 'whatsapp.briefing.get');
    $router->post('/saveBriefing/{id}', [WhatsAppController::class, 'saveBriefing'], [], 'whatsapp.briefing.save');

    // API: CRM
    $router->post('/addToCrm', [WhatsAppController::class, 'addToCrm'], [], 'whatsapp.crm.add');

    // API: Respostas rápidas
    $router->get('/quickReplies', [WhatsAppController::class, 'quickReplies'], [], 'whatsapp.replies.list');
    $router->post('/saveQuickReply', [WhatsAppController::class, 'saveQuickReply'], [], 'whatsapp.replies.save');
    $router->post('/deleteQuickReply/{id}', [WhatsAppController::class, 'deleteQuickReply'], [], 'whatsapp.replies.delete');

    // API: Transcrição
    $router->post('/transcribeAudio/{id}', [WhatsAppController::class, 'transcribeAudio'], [], 'whatsapp.transcribe');

    // API: Sincronização
    $router->post('/syncGroups', [WhatsAppController::class, 'syncGroups'], [], 'whatsapp.sync.groups');
    $router->post('/syncPhotos', [WhatsAppController::class, 'syncPhotos'], [], 'whatsapp.sync.photos');
});

// Webhook WhatsApp (público, sem autenticação)
$router->post('/whatsapp/webhook', [WhatsAppController::class, 'webhook'], [], 'whatsapp.webhook');

// ============================================================
// CRM (módulo de gestão de leads)
// ============================================================
$router->group(['prefix' => '/crm', 'middleware' => [AuthMiddleware::class, WhatsAppMiddleware::class]], function ($router) {
    // Boards
    $router->get('', [CrmController::class, 'index'], [], 'crm.index');
    $router->post('/createBoard', [CrmController::class, 'createBoard'], [], 'crm.board.create');
    $router->post('/deleteBoard/{id}', [CrmController::class, 'deleteBoard'], [], 'crm.board.delete');
    $router->get('/listBoards', [CrmController::class, 'listBoards'], [], 'crm.boards.list');

    // Kanban
    $router->get('/board/{id}', [CrmController::class, 'board'], [], 'crm.board.view');

    // Colunas
    $router->post('/createColumn', [CrmController::class, 'createColumn'], [], 'crm.column.create');
    $router->post('/updateColumn/{id}', [CrmController::class, 'updateColumn'], [], 'crm.column.update');
    $router->post('/deleteColumn/{id}', [CrmController::class, 'deleteColumn'], [], 'crm.column.delete');

    // Cards
    $router->post('/createCard', [CrmController::class, 'createCard'], [], 'crm.card.create');
    $router->post('/updateCard/{id}', [CrmController::class, 'updateCard'], [], 'crm.card.update');
    $router->post('/moveCard', [CrmController::class, 'moveCard'], [], 'crm.card.move');
    $router->post('/deleteCard/{id}', [CrmController::class, 'deleteCard'], [], 'crm.card.delete');
    $router->get('/cardDetail/{id}', [CrmController::class, 'cardDetail'], [], 'crm.card.detail');
    $router->post('/addNote/{id}', [CrmController::class, 'addNote'], [], 'crm.card.note');
    $router->post('/convertLead/{id}', [CrmController::class, 'convertLead'], [], 'crm.card.convert');
    $router->post('/lostLead/{id}', [CrmController::class, 'lostLead'], [], 'crm.card.lost');
    $router->post('/setFollowUp/{id}', [CrmController::class, 'setFollowUp'], [], 'crm.card.followup');
    $router->post('/runFollowUps', [CrmController::class, 'runFollowUps'], [], 'crm.followups.run');

    // Dashboard
    $router->get('/dashboard', [CrmController::class, 'dashboard'], [], 'crm.dashboard');

    // Comissões
    $router->get('/commissions', [CrmController::class, 'commissions'], [], 'crm.commissions');
    $router->get('/commissionLeads/{id}', [CrmController::class, 'commissionLeads'], [], 'crm.commissions.leads');
});

// ============================================================
// CHAT INTERNO (comunicação entre atendentes/equipe)
// ============================================================
$router->group(['prefix' => '/chat-interno', 'middleware' => [AuthMiddleware::class, WhatsAppMiddleware::class]], function ($router) {
    $router->get('', [InternalChatController::class, 'index'], [], 'internal_chat.index');
    $router->get('/c/{id}', [InternalChatController::class, 'index'], [], 'internal_chat.open');

    // API (JSON) — CSRF validado via header, seguindo o padrão do /whatsapp
    $router->get('/conversations', [InternalChatController::class, 'conversations'], [], 'internal_chat.conversations');
    $router->get('/messages/{id}', [InternalChatController::class, 'messages'], [], 'internal_chat.messages');
    $router->get('/poll/{id}', [InternalChatController::class, 'poll'], [], 'internal_chat.poll');
    $router->get('/unread', [InternalChatController::class, 'unreadCount'], [], 'internal_chat.unread');
    $router->post('/send', [InternalChatController::class, 'send'], [], 'internal_chat.send');
    $router->post('/createConversation', [InternalChatController::class, 'createConversation'], [], 'internal_chat.create');
    $router->post('/addParticipant', [InternalChatController::class, 'addParticipant'], [], 'internal_chat.add_participant');
    $router->post('/openForContact', [InternalChatController::class, 'openForContact'], [], 'internal_chat.open_for_contact');
});
