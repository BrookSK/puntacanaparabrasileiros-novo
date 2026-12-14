<?php
declare(strict_types=1);

/**
 * Conteúdo editável das páginas fixas do site (Admin → Páginas → Conteúdo das páginas do site).
 * Os valores abaixo são o texto ATUAL do site (padrão). O que for salvo no painel substitui o padrão;
 * "Restaurar padrão" volta para estes textos. O layout não muda, só o conteúdo.
 *
 * Tipos: text (uma linha), textarea (várias linhas; **negrito** e quebra de linha funcionam),
 * image, video, url, list (itens repetíveis; cada item tem os campos de "fields").
 * Chave final salva: "cms.<pagina>.<campo>" na tabela settings.
 */
$faq = [
    ['q' => 'É necessário visto para brasileiros viajarem para Punta Cana?', 'a' => 'Não. Brasileiros não precisam de visto para entrar na República Dominicana como turistas por até 30 dias. Basta apresentar o passaporte com validade mínima de 6 meses e adquirir o cartão de turista, que pode ser comprado online ou no próprio aeroporto.'],
    ['q' => 'Qual a melhor época para visitar Punta Cana?', 'a' => 'O clima em Punta Cana é agradável o ano todo, com temperatura média de 25°C a 30°C. A temporada de dezembro a abril é considerada a melhor por ter menos chuvas. De maio a novembro é a temporada de chuvas e furacões, mas os preços são mais atrativos e os dias de sol ainda são predominantes.'],
    ['q' => 'Os pacotes incluem seguro viagem?', 'a' => 'Nossos pacotes de passeios não incluem seguro viagem. Recomendamos que você contrate um seguro viagem internacional antes de embarcar. Podemos indicar parceiros confiáveis que oferecem boas condições para brasileiros.'],
    ['q' => 'Como funciona o transporte do aeroporto para o hotel?', 'a' => 'Oferecemos serviços de transfer, nas modalidades **privado** e **compartilhado**, para garantir conforto e comodidade em seu deslocamento. Um representante de nossa equipe estará presente no aeroporto, devidamente identificado, aguardando com uma placa com o seu nome. O tempo estimado de trajeto até os resorts da região varia entre **20 e 40 minutos**, conforme a localização do hotel.'],
    ['q' => 'É possível pagar em reais?', 'a' => 'Nossos preços são em dólar americano (USD). O pagamento pode ser feito via PayPal ou cartão de crédito internacional — o valor será convertido automaticamente pela sua operadora de cartão na cotação do dia.'],
    ['q' => 'Vocês oferecem atendimento em português durante toda a viagem?', 'a' => 'Sim! Esse é um dos nossos diferenciais. Temos equipe brasileira em Punta Cana, pronta para atender nossos clientes em português 24h por dia.'],
    ['q' => 'O que acontece em caso de cancelamento da viagem?', 'a' => 'Nossa política de cancelamento permite reembolso de até 100% do valor pago caso o cancelamento seja feito com mais de 24 horas de antecedência.'],
];
$homeFaq = [$faq[0], $faq[1], $faq[3], $faq[5], $faq[6]];

$transferCards = [
    ['image' => '/assets/images/onibus.png', 'title' => 'Transfer em Ônibus Compartilhado', 'text' => 'Viaje com conforto e economia em um **ônibus climatizado**, com embarques regulares e motoristas experientes. Ideal para quem busca praticidade em Punta Cana.', 'items' => ''],
    ['image' => '/assets/images/van.png', 'title' => 'Transfer Privativo em Van', 'text' => 'Tenha **mais conforto e privacidade** com nosso transfer exclusivo em van. Perfeito para famílias ou pequenos grupos, com ar-condicionado e horários flexíveis.', 'items' => ''],
    ['image' => '/assets/images/van_adap.png', 'title' => 'Transfer Acessível com Van Adaptada', 'text' => 'Viaje com **segurança e acessibilidade** em nossa van adaptada com rampa para cadeirantes. Espaço amplo e motorista preparado para um trajeto tranquilo.', 'items' => ''],
];
$cardFields = [
    'image' => ['label' => 'Imagem', 'type' => 'image'],
    'title' => ['label' => 'Título', 'type' => 'text'],
    'text' => ['label' => 'Descrição', 'type' => 'textarea'],
    'items' => ['label' => 'Itens do serviço (um por linha, ex.: Wi-Fi gratuito). Vazio = não mostra', 'type' => 'textarea'],
];
$features = [
    ['title' => 'Atendimento Pessoal', 'text' => 'Cuidamos pessoalmente de cada cliente'],
    ['title' => 'Paixão pelo que Fazemos', 'text' => 'Amor por Punta Cana e pelo Brasil'],
    ['title' => 'Suporte em Português', 'text' => '24/7 durante sua estadia'],
];
$featureFields = ['title' => ['label' => 'Título', 'type' => 'text'], 'text' => ['label' => 'Texto', 'type' => 'text']];
$faqFields = ['q' => ['label' => 'Pergunta', 'type' => 'text'], 'a' => ['label' => 'Resposta', 'type' => 'textarea']];
$planIntro = 'Proporcionar experiências autênticas e memoráveis para brasileiros em Punta Cana, combinando nosso conhecimento local com um atendimento personalizado e carinhoso, como se estivéssemos recebendo amigos em nossa própria casa.';

return [
    'home' => [
        'title' => 'Página inicial (Home)',
        'url' => '/',
        'blocks' => ['hero' => 'Cabeçalho com vídeo', 'story' => 'Nossa História', 'trips' => 'Passeios em destaque', 'testimonials' => 'Depoimentos', 'transfers' => 'Transfers', 'stats' => 'Números', 'blog' => 'Blog', 'instagram' => 'Instagram', 'faq' => 'Perguntas frequentes', 'cta' => 'Última dobra (pesquisa)'],
        'sections' => [
            'Cabeçalho (vídeo)' => [
                'hero_video' => ['label' => 'Vídeo de fundo (MP4)', 'type' => 'video', 'default' => '/assets/videos/hero-bg.mp4', 'hint' => 'Envie um MP4 leve (até ~20 MB, sem som). Ele roda em loop, sem áudio.'],
                'hero_poster' => ['label' => 'Imagem enquanto o vídeo carrega (opcional)', 'type' => 'image', 'default' => ''],
                'hero_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Punta Cana espera por você!'],
                'hero_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Descubra o paraíso caribenho com os melhores pacotes exclusivos para brasileiros. Praias paradisíacas, resorts all-inclusive e uma experiência inesquecível.'],
                'hero_badge1' => ['label' => 'Selo 1', 'type' => 'text', 'default' => 'Caribe Dominicano'],
                'hero_badge2' => ['label' => 'Selo 2', 'type' => 'text', 'default' => 'Pacotes Flexíveis'],
            ],
            'Nossa História' => [
                'story_label' => ['label' => 'Etiqueta', 'type' => 'text', 'default' => 'Nossa História'],
                'story_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Nós Oferecemos Experiências De Viagem Únicas E Personalizadas Para Você.'],
                'story_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Fundada por um casal apaixonado pela beleza de Punta Cana, nossa agência se dedica a criar experiências de viagem sob medida, diferenciando-se de pacotes comuns. Nossa equipe, fluente em português, garante suporte completo para que cada visitante vivencie o melhor do Caribe de forma única e inesquecível.'],
                'story_img1' => ['label' => 'Foto de cima', 'type' => 'image', 'default' => '/assets/images/layout/praia.jpeg'],
                'story_img2' => ['label' => 'Foto de baixo', 'type' => 'image', 'default' => '/assets/images/layout/praia-com-arvore.jpeg'],
            ],
            'Passeios em destaque' => [
                'trips_label' => ['label' => 'Etiqueta', 'type' => 'text', 'default' => 'Passeios mais realizados'],
                'trips_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Explore os favoritos de Punta Cana'],
                'trips_subtitle' => ['label' => 'Subtítulo', 'type' => 'textarea', 'default' => 'Descubra os passeios mais amados por quem já viveu essa experiência paradisíaca.'],
                'trips_button' => ['label' => 'Texto do botão', 'type' => 'text', 'default' => 'Ver Todos os Passeios →'],
            ],
            'Depoimentos' => [
                'testimonials_label' => ['label' => 'Etiqueta', 'type' => 'text', 'default' => 'Depoimentos'],
                'testimonials_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'O que nossos viajantes dizem'],
                'testimonials_subtitle' => ['label' => 'Subtítulo', 'type' => 'textarea', 'default' => 'Histórias reais, experiências inesquecíveis e opiniões sinceras para ajudar você a escolher sua próxima aventura.'],
                'testimonials' => ['label' => 'Depoimentos', 'type' => 'list', 'fields' => [
                    'name' => ['label' => 'Nome', 'type' => 'text'],
                    'city' => ['label' => 'Cidade', 'type' => 'text'],
                    'stars' => ['label' => 'Estrelas (1 a 5)', 'type' => 'text'],
                    'text' => ['label' => 'Depoimento', 'type' => 'textarea'],
                ], 'default' => [
                    ['name' => 'Carlos Eduardo', 'city' => 'Rio de Janeiro, RJ', 'stars' => '5', 'text' => '"Segunda vez que viajo com a PuntaCanaBR e mais uma vez superou as expectativas. Recomendo para quem busca tranquilidade e bom preço."'],
                    ['name' => 'Mariana Silva', 'city' => 'Belo Horizonte, MG', 'stars' => '4', 'text' => '"Amei a experiência, principalmente os passeios exclusivos. O único ponto a melhorar seria o tempo de transfer do aeroporto ao hotel."'],
                    ['name' => 'Ana Beatriz', 'city' => 'São Paulo, SP', 'stars' => '5', 'text' => '"Viagem perfeita! Atendimento em português do início ao fim, hotel excelente e passeios bem organizados. Já estou planejando voltar no próximo ano."'],
                    ['name' => 'Fernanda Oliveira', 'city' => 'Curitiba, PR', 'stars' => '5', 'text' => '"Tudo perfeito do início ao fim. O passeio à Isla Saona foi inesquecível. Equipe super atenciosa e dedicada!"'],
                    ['name' => 'Roberto Santos', 'city' => 'Brasília, DF', 'stars' => '4', 'text' => '"Ótimo custo-benefício. O transfer foi pontual e o motorista muito simpático. Voltarei com certeza."'],
                ]],
            ],
            'Transfers' => [
                'transfers_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Busque seu Transfer e Reserve Agora!'],
                'transfers_subtitle' => ['label' => 'Subtítulo', 'type' => 'textarea', 'default' => 'Reserve seu transfer do aeroporto ou hotel e desfrute de uma viagem pontual, confortável e segura.'],
                'transfer_cards' => ['label' => 'Cards de transfer', 'type' => 'list', 'fields' => $cardFields, 'default' => $transferCards],
                'transfers_button' => ['label' => 'Texto do botão', 'type' => 'text', 'default' => 'Reserve seu Transfer →'],
            ],
            'Números' => [
                'stats' => ['label' => 'Números', 'type' => 'list', 'fields' => [
                    'number' => ['label' => 'Número', 'type' => 'text'],
                    'prefix' => ['label' => 'Antes do número (ex.: +)', 'type' => 'text'],
                    'suffix' => ['label' => 'Depois do número (ex.: %)', 'type' => 'text'],
                    'text' => ['label' => 'Descrição', 'type' => 'text'],
                ], 'default' => [
                    ['number' => '98', 'prefix' => '', 'suffix' => '%', 'text' => 'Avaliação de satisfação dos clientes'],
                    ['number' => '30', 'prefix' => '', 'suffix' => '+', 'text' => 'Passeios e experiências disponíveis'],
                    ['number' => '5000', 'prefix' => '+', 'suffix' => '', 'text' => 'Brasileiros atendidos com excelência'],
                    ['number' => '600', 'prefix' => '+', 'suffix' => '', 'text' => 'Lugares paradisíacos visitados'],
                ]],
            ],
            'Blog e Instagram' => [
                'blog_label' => ['label' => 'Blog: etiqueta', 'type' => 'text', 'default' => 'Nosso Blog'],
                'blog_title' => ['label' => 'Blog: título', 'type' => 'text', 'default' => 'Blog de Viagem'],
                'blog_subtitle' => ['label' => 'Blog: subtítulo', 'type' => 'textarea', 'default' => 'Descubra roteiros imperdíveis, curiosidades locais, recomendações de restaurantes e dicas práticas para aproveitar cada momento em Punta Cana.'],
                'blog_button' => ['label' => 'Blog: texto do botão', 'type' => 'text', 'default' => 'Leia nosso Blog →'],
                'instagram_title' => ['label' => 'Instagram: título', 'type' => 'text', 'default' => 'Siga nosso Instagram'],
            ],
            'Perguntas frequentes' => [
                'faq_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Perguntas Frequentes'],
                'faq_subtitle' => ['label' => 'Subtítulo', 'type' => 'textarea', 'default' => 'Tire suas principais dúvidas sobre viagens para Punta Cana. Se não encontrar o que procura, entre em contato com nossa equipe.'],
                'faq' => ['label' => 'Perguntas e respostas', 'type' => 'list', 'fields' => $faqFields, 'default' => $homeFaq],
                'faq_footer' => ['label' => 'Texto abaixo das perguntas', 'type' => 'text', 'default' => 'Não encontrou o que procurava?'],
                'faq_button' => ['label' => 'Texto do botão', 'type' => 'text', 'default' => 'Entre em contato conosco →'],
            ],
            'Última dobra (pesquisa)' => [
                'cta_image' => ['label' => 'Foto', 'type' => 'image', 'default' => '/assets/images/layout/mulher.jpg'],
                'cta_image_title' => ['label' => 'Título sobre a foto', 'type' => 'text', 'default' => 'Paraíso a sua espera'],
                'cta_image_text' => ['label' => 'Texto sobre a foto', 'type' => 'text', 'default' => 'Última chance para garantir seu verão perfeito'],
                'cta_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Pronto para viver essa experiência?'],
                'cta_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Agende sua viagem agora e garanta os melhores preços e condições exclusivas para brasileiros. Parcelamento em até 12x sem juros e atendimento personalizado em português.'],
                'cta_button' => ['label' => 'Texto do botão', 'type' => 'text', 'default' => 'Pesquisar os Passeios'],
            ],
        ],
    ],

    'transfers' => [
        'title' => 'Transfers',
        'url' => '/transfers',
        'blocks' => ['hero' => 'Cabeçalho', 'search' => 'Busca de transfer', 'services' => 'Serviços de transporte', 'features' => 'Experiências em destaque', 'cta' => 'Chamada final'],
        'sections' => [
            'Cabeçalho' => [
                'hero_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Busque seu Transfer e Reserve Agora!'],
                'hero_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Transporte seguro e confortável para seu destino.'],
            ],
            'Serviços de transporte' => [
                'services_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Serviços de transporte em Punta Cana'],
                'services_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Reserve já o seu traslado para o seu hotel em Punta Cana e evite atrasos desnecessários no aeroporto na chegada. Viaje sem preocupações com o nosso serviço profissional de transporte privativo ou compartilhado, em veículos confortáveis com **Wi-Fi gratuito** e **cadeiras para crianças** disponíveis. Sempre pontual e seguro!'],
                'service_items' => ['label' => 'Itens em destaque abaixo do texto (ex.: Wi-Fi gratuito, Cadeirinha para criança)', 'type' => 'list', 'fields' => ['text' => ['label' => 'Item', 'type' => 'text']], 'default' => []],
                'cards' => ['label' => 'Cards de serviço', 'type' => 'list', 'fields' => $cardFields, 'default' => $transferCards],
            ],
            'Experiências em destaque' => [
                'features_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Experiências em Destaque'],
                'features_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => $planIntro],
                'features' => ['label' => 'Cards', 'type' => 'list', 'fields' => $featureFields, 'default' => $features],
            ],
            'Chamada final' => [
                'cta_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Vamos Planejar sua Viagem Juntos?'],
                'cta_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => $planIntro],
                'cta_button' => ['label' => 'Texto do botão', 'type' => 'text', 'default' => 'Fale Conosco'],
                'cta_url' => ['label' => 'Link do botão', 'type' => 'url', 'default' => '/contato'],
            ],
        ],
    ],

    'sobre' => [
        'title' => 'Sobre Nós',
        'url' => '/sobre-nos',
        'blocks' => ['hero' => 'Cabeçalho', 'founders' => 'Fundadores', 'team' => 'Nossa equipe', 'features' => 'Experiências em destaque', 'cta' => 'Chamada final'],
        'sections' => [
            'Cabeçalho' => [
                'hero_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Nossa História'],
                'hero_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Conheça o casal apaixonado por Punta Cana que dedica sua vida a criar experiências únicas e memoráveis para brasileiros.'],
            ],
            'Fundadores' => [
                'photo' => ['label' => 'Foto', 'type' => 'image', 'default' => '/assets/images/layout/casal.jpg'],
                'title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Anna & Danilo'],
                'subtitle' => ['label' => 'Subtítulo', 'type' => 'text', 'default' => 'Feita por quem conhece Punta Cana e os brasileiros'],
                'text' => ['label' => 'Texto (deixe uma linha em branco entre os parágrafos)', 'type' => 'textarea', 'default' => "A PUNTA CANA PARA BRASILEIROS OLIVEIRA & RAMOS SRL, registrada na República Dominicana sob o RNC 1-33-28776-5, é a empresa responsável pelo site puntacanaparabrasileiros.com. Criada com amor por um casal — ela, uma brasileira naturalizada dominicana, com dupla nacionalidade; ele, um dominicano que viveu no Brasil por cinco anos, fala português, e se apaixonou pela nossa alegria.\n\nNasceu da vontade de transformar a experiência dos brasileiros no Caribe, após perceber que muitos voltavam da viagem insatisfeitos por contratarem passeios com agências que não conheciam tão bem o destino nem suas particularidades — o que acabava dificultando a escolha das melhores opções de passeios e excursões para cada perfil de viajante.\n\nAtendemos exclusivamente turistas brasileiros que viajam a Punta Cana, oferecendo um serviço personalizado e atendimento 100% em português.\n\nAqui, cada passeio é escolhido com cuidado e propósito. Nada de pacotes genéricos: indicamos experiências que combinam com o seu estilo de viagem, com informações claras sobre rotas, alimentação, inclusões e serviços extras — tudo explicado com transparência.\n\nViaje sem preocupações e aproveite ao máximo o seu tempo e seu orçamento, vivendo apenas o que faz sentido para você e criando lembranças que vão ficar para sempre."],
                'quote' => ['label' => 'Frase em destaque', 'type' => 'textarea', 'default' => "*Quem conhece Punta Cana e entende os brasileiros sabe:\no paraíso fica ainda melhor quando falamos a mesma língua!*"],
                'badge1' => ['label' => 'Selo 1', 'type' => 'text', 'default' => 'Casados há 7 anos'],
                'badge2' => ['label' => 'Selo 2', 'type' => 'text', 'default' => 'Morando em Punta Cana desde 2018'],
            ],
            'Nossa equipe' => [
                'team_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Nossa equipe'],
                'team_text' => ['label' => 'Texto (as pessoas ficam em Admin → Equipe)', 'type' => 'textarea', 'default' => 'Conheça as pessoas que tornam cada viagem para Punta Cana uma experiência única, com atendimento próximo, conhecimento local e muito cuidado em cada detalhe.'],
            ],
            'Experiências em destaque' => [
                'features_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Experiências em Destaque'],
                'features_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => $planIntro],
                'features' => ['label' => 'Cards', 'type' => 'list', 'fields' => $featureFields, 'default' => $features],
            ],
            'Chamada final' => [
                'cta_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Vamos Planejar sua Viagem Juntos?'],
                'cta_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => $planIntro],
                'cta_button' => ['label' => 'Texto do botão', 'type' => 'text', 'default' => 'Fale Conosco'],
                'cta_url' => ['label' => 'Link do botão', 'type' => 'url', 'default' => '/contato'],
            ],
        ],
    ],

    'contato' => [
        'title' => 'Contato',
        'url' => '/contato',
        'blocks' => ['hero' => 'Cabeçalho', 'contact' => 'Informações e formulário', 'map' => 'Mapa', 'faq' => 'Perguntas frequentes'],
        'sections' => [
            'Cabeçalho' => [
                'hero_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Fale Conosco'],
                'hero_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Estamos prontos para ajudar você a planejar a viagem dos seus sonhos para Punta Cana. Entre em contato e nossa equipe de especialistas brasileiros responderá em breve.'],
            ],
            'Informações de contato' => [
                'info_title' => ['label' => 'Título do card', 'type' => 'text', 'default' => 'Informações de Contato'],
                'address' => ['label' => 'Endereço', 'type' => 'textarea', 'default' => "Avenida Barceló, nº 01, Local 7 - Plaza Arrecife\nVerón - Punta Cana\nRepública Dominicana - Código Postal 23000"],
                'email_info' => ['label' => 'E-mail de informações', 'type' => 'text', 'default' => 'contato@puntacanaparabrasileiros.com'],
                'email_bookings' => ['label' => 'E-mail de reservas', 'type' => 'text', 'default' => 'reservas@puntacanaparabrasileiros.com'],
                'email_support' => ['label' => 'E-mail de suporte', 'type' => 'text', 'default' => 'suporte@puntacanaparabrasileiros.com'],
                'phones' => ['label' => 'Telefones', 'type' => 'textarea', 'default' => "República Dominicana: +1 (829) 458-2170\nWhatsApp: +1 (829) 458-2170"],
                'hours' => ['label' => 'Horário de atendimento', 'type' => 'textarea', 'default' => "Segunda a Sexta: 8h às 18h\nSábado: 8h às 16h\nDomingo: Apenas atendimento online"],
            ],
            'Redes sociais' => [
                'social_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Redes Sociais'],
                'social_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Siga-nos nas redes sociais para acompanhar novidades, promoções e dicas de viagem.'],
                'instagram_url' => ['label' => 'Link do Instagram', 'type' => 'url', 'default' => 'https://www.instagram.com/puntacanaparabrasileiros'],
                'threads_url' => ['label' => 'Link do Threads (apague para esconder o ícone)', 'type' => 'url', 'default' => '#'],
            ],
            'Formulário' => [
                'form_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Entre em contato'],
                'form_button' => ['label' => 'Texto do botão', 'type' => 'text', 'default' => 'Enviar'],
                'company_info' => ['label' => 'Dados da empresa', 'type' => 'textarea', 'default' => 'PUNTA CANA PARA BRASILEIROS OLIVEIRA & RAMOS SRL RNC: 1-33-28776-5 Este site é de propriedade e operado por PUNTA CANA PARA BRASILEIROS OLIVEIRA & RAMOS SRL.'],
            ],
            'Perguntas frequentes' => [
                'faq_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Perguntas Frequentes'],
                'faq_subtitle' => ['label' => 'Subtítulo', 'type' => 'textarea', 'default' => 'Tire suas principais dúvidas sobre viagens para Punta Cana. Se não encontrar o que procura, entre em contato com nossa equipe.'],
                'faq' => ['label' => 'Perguntas e respostas', 'type' => 'list', 'fields' => $faqFields, 'default' => $faq],
                'faq_footer' => ['label' => 'Texto abaixo das perguntas', 'type' => 'text', 'default' => 'Não encontrou o que procurava?'],
                'faq_button' => ['label' => 'Texto do botão', 'type' => 'text', 'default' => 'Entre em contato conosco →'],
            ],
        ],
    ],

    'passeios' => [
        'title' => 'Passeios',
        'url' => '/passeios',
        'blocks' => ['hero' => 'Cabeçalho', 'categories' => 'Tipos de experiências', 'featured' => 'Experiências em destaque', 'all' => 'Todos os passeios', 'testimonials' => 'Depoimentos'],
        'sections' => [
            'Cabeçalho' => [
                'hero_title' => ['label' => 'Título', 'type' => 'text', 'default' => 'Passeios e Experiências'],
                'hero_text' => ['label' => 'Texto', 'type' => 'textarea', 'default' => 'Descubra experiências únicas e memoráveis em Punta Cana. Do relaxamento ao aprendizado, crie memórias que durarão para sempre.'],
                'hero_button' => ['label' => 'Texto do botão', 'type' => 'text', 'default' => 'Explorar Todas as Experiências'],
            ],
            'Seções' => [
                'categories_title' => ['label' => 'Título das categorias', 'type' => 'text', 'default' => 'Todos os Tipos de Experiências'],
                'featured_title' => ['label' => 'Título dos destaques', 'type' => 'text', 'default' => 'Experiências em Destaque'],
            ],
        ],
    ],
];
