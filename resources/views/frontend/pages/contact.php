<?php cms_blocks_begin('contato'); ?>
<?php cms_block('hero'); ?>
<!-- Hero Contato -->
<section class="passeios-hero">
    <div class="container">
        <div class="passeios-hero-content">
            <h1><?= cms('contato.hero_title') ?></h1>
            <p><?= cms('contato.hero_text') ?></p>
        </div>
    </div>
</section>

<?php cms_block('contact'); ?>
<!-- Contato: Info + Formulário -->
<section class="section section-contato">
    <div class="container">
        <div class="contato-grid">
            <!-- Coluna Esquerda: Informações -->
            <div class="contato-info-col">
                <!-- Card Informações -->
                <div class="contato-card">
                    <h3><?= cms('contato.info_title') ?></h3>

                    <div class="contato-item">
                        <div class="contato-item-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 010-5 2.5 2.5 0 010 5z"/></svg>
                        </div>
                        <div>
                            <strong>Endereço</strong>
                            <p><?= cms('contato.address') ?></p>
                        </div>
                    </div>

                    <div class="contato-item">
                        <div class="contato-item-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        </div>
                        <div>
                            <strong>Email</strong>
                            <?php foreach (['email_info' => 'Informações', 'email_bookings' => 'Reservas', 'email_support' => 'Suporte'] as $ek => $el): if (cms_raw('contato.' . $ek) === '') continue; ?>
                            <p><?= $el ?>:<br><a href="mailto:<?= cms_attr('contato.' . $ek) ?>"><?= cms('contato.' . $ek) ?></a></p>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="contato-item">
                        <div class="contato-item-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"/></svg>
                        </div>
                        <div>
                            <strong>Telefone</strong>
                            <p><?= cms('contato.phones') ?></p>
                        </div>
                    </div>

                    <div class="contato-horario">
                        <strong>Horário de Atendimento</strong>
                        <p><?= cms('contato.hours') ?></p>
                    </div>
                </div>

                <!-- Card Redes Sociais -->
                <div class="contato-card">
                    <h3><?= cms('contato.social_title') ?></h3>
                    <p class="contato-social-desc"><?= cms('contato.social_text') ?></p>
                    <div class="contato-social-icons">
                        <a href="<?= cms_attr('contato.instagram_url') ?>" target="_blank" class="social-icon-lg">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                        </a>
                        <?php if (cms_raw('contato.threads_url') !== ''): ?>
                        <a href="<?= cms_attr('contato.threads_url') ?>" target="_blank" class="social-icon-lg">
                            <img src="<?= asset('images/threads2.png') ?>" alt="Threads" width="20" height="20" style="object-fit:contain;">
                        </a>
                        <?php endif; ?>
                        <a href="https://api.whatsapp.com/send?phone=18294582170&text=Oi%2C%20tudo%20bem%3FPara%20ajudar%20voc%C3%AA%20da%20melhor%20forma%2C%20me%20diga%3A%C2%A0%C2%A0%C2%A0%E2%80%A2%C2%A0%C2%A0%C2%A0Seu%20nome%3A%C2%A0%C2%A0%C2%A0%E2%80%A2%C2%A0%C2%A0%C2%A0Quando%20voc%C3%AA%20vai%20chegar%3F%C2%A0%C2%A0%C2%A0%E2%80%A2%C2%A0%C2%A0%C2%A0Quantas%20pessoas%20s%C3%A3o%3F%C2%A0%C2%A0%C2%A0%E2%80%A2%C2%A0%C2%A0%C2%A0Em%20qual%20hotel%20voc%C3%AA%20vai%20ficar%3FEstou%20aqui%20para%20te%20ajudar%20com%20o%20que%20precisar!" target="_blank" class="social-icon-lg social-icon-whatsapp">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Coluna Direita: Formulário -->
            <div class="contato-form-col">
                <div class="contato-card">
                    <h3><?= cms('contato.form_title') ?></h3>

                    <form method="POST" action="/contato" class="contato-form">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <input type="text" name="name" class="form-control" placeholder="Nome Completo *" required>
                        </div>
                        <div class="form-group">
                            <input type="email" name="email" class="form-control" placeholder="Seu Melhor E-mail *" required>
                        </div>
                        <div class="form-group">
                            <select name="subject" class="form-control">
                                <option value="">Selecione o Assunto</option>
                                <option value="Informações sobre passeios">Informações sobre passeios</option>
                                <option value="Reservas e pagamentos">Reservas e pagamentos</option>
                                <option value="Transfer aeroporto/hotel">Transfer aeroporto/hotel</option>
                                <option value="Cancelamento/Reembolso">Cancelamento/Reembolso</option>
                                <option value="Programa de afiliados">Programa de afiliados</option>
                                <option value="Outro assunto">Outro assunto</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <textarea name="message" class="form-control" rows="5" placeholder="Sua Mensagem *" required></textarea>
                        </div>
                        <button type="submit" class="btn-contato-enviar"><?= cms('contato.form_button') ?></button>
                    </form>

                    <div class="contato-extra-info">
                        <strong>Outras formas de contato</strong>
                        <p>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            <a href="mailto:contato@puntacanaparabrasileiros.com">contato@puntacanaparabrasileiros.com</a>
                        </p>
                        <p>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/></svg>
                            +1 (829) 458-2170
                        </p>
                        <p>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
                            Dados da Empresa:
                        </p>
                        <p class="contato-empresa-dados"><?= cms('contato.company_info') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php cms_block('map'); ?>
<!-- Mapa -->
<section class="section-mapa">
    <div class="mapa-container">
        <iframe
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d60544.77398477498!2d-68.43!3d18.56!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8ea85cf1e8c6d9e5%3A0x4f2c6b8c8f8d6e5a!2sVer%C3%B3n%2C%20Punta%20Cana%2C%20Rep%C3%BAblica%20Dominicana!5e0!3m2!1spt-BR!2sbr!4v1700000000000!5m2!1spt-BR!2sbr"
            width="100%"
            height="380"
            style="border:0;"
            allowfullscreen=""
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade">
        </iframe>
    </div>
</section>

<?php cms_block('faq'); ?>
<!-- Seção FAQ -->
<section class="section section-faq">
    <div class="container">
        <div class="section-intro">
            <h2 class="section-title"><?= cms('contato.faq_title') ?></h2>
            <p class="section-subtitle"><?= cms('contato.faq_subtitle') ?></p>
            <div class="wave-divider">
                <svg width="60" height="20" viewBox="0 0 60 20" fill="none">
                    <path d="M2 10C7 2 12 18 17 10C22 2 27 18 32 10C37 2 42 18 47 10C52 2 57 18 58 10" stroke="#3772C0" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                </svg>
            </div>
        </div>

        <div class="faq-list">
            <?php foreach (cms_list('contato.faq') as $fq): if (trim((string) ($fq['q'] ?? '')) === '') continue; ?>
            <div class="faq-item">
                <button class="faq-question" type="button">
                    <span><?= e($fq['q']) ?></span>
                    <svg class="faq-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="faq-answer">
                    <p><?= cms_format((string) ($fq['a'] ?? '')) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="faq-footer">
            <p><?= cms('contato.faq_footer') ?></p>
            <a href="/contato" class="btn btn-accent"><?= cms('contato.faq_button') ?></a>
        </div>
    </div>
</section>
<?php cms_block('__tail'); ?>

<?php cms_blocks_end(); ?>
