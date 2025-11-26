<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AVALIA+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <!-- Bootstrap 5.3.8 CSS CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">

  <style>
    @font-face {
    font-family: 'IntroRust';
    src: url('../fonts/IntroRust.otf') format('opentype');
    font-weight: normal;
    font-style: normal;
    }
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Questrial', sans-serif;
    }
    h1, h2, h3, h4, h5, h6 {
      font-family: 'IntroRust', sans-serif !important;
    }
    html, body {
  background: #ffffff;
  overflow-x: hidden;
  overflow-y: scroll;
  scrollbar-width: none; /* Firefox */
  -ms-overflow-style: none; /* IE e Edge */
}

/* Chrome, Safari, Opera */
html::-webkit-scrollbar,
body::-webkit-scrollbar,
*::-webkit-scrollbar {
  width: 0px;
  height: 0px;
  display: none;
}

    .logo { max-width: 240px; }
    .feature-card { cursor:pointer; transition:box-shadow .2s; }
    .feature-card.active { box-shadow:0 10px 28px rgba(0,0,0,.12); }
    .feature-card .extra-text { display:none; }
    .feature-card.active .extra-text { display:block; }
    .cta-bloco { background-color:#b3cdea;}
    .footer-bottom { background:#23405a; color:#fff;}

    .header {
  position: relative;      /* necessário pro z-index funcionar */
  z-index: 1030;
  background-color: #f2f2f2 !important;
  box-shadow: 0 16px 40px rgba(0,0,0,0.25) !important;
  
}

    .hero-container {
      margin-right: 0;
      padding-right: 0;
    }
    .entrar-btn {
      border: 3px solid #1f3c88;
      padding: 0.9rem 1rem;
      color: #1f3c88;
      cursor: pointer;
      border-radius: 100px;
      width: 140px;
      margin-right: 40px;
      font-size: 18px;
      font-weight: 700;
    }

    .entrar-btn:hover {
      background-color: #1f3c88;
      color: #f2f2f2;
    }
    
    .beneficios {
      width: 100% !important;
      background-color: white;
    }
    .titulo-card {
      color: #2d4d8f !important;
    }
    .titulo-features {
      font-family: 'IntroRust', sans-serif;
      color: #a3bede !important;
    }
    .subtitulo-features {
      color: #2e3c70;
    }
    .texto-titulo-features {
      color: #3f588c;
    }
    .texto-features{
      color: #444;
    }
    .div-cards h5{
      color: #23405a;
    }
    .div-cards p{
      color: #A3BEDE !important;
    }
    .meus-cards {
      color: #6D6E71;
      border: none;
      background-color: rgba(223, 227, 230, 0.45);
      transition: transform .25s ease, box-shadow .25s ease;
    }
    .meus-cards:hover {
      transform: translateY(-4px);
      box-shadow: 0 10px 28px rgba(0,0,0,.12);
    }
    .video-section {
      background-color: #3e588d !important;
      height: 80vh;
    }
    .text-info {
      font-family: 'IntroRust', sans-serif;
      color: #B3CDEA !important;
    }
    .texto-video {
      font-size: 1.30rem;
    }
    .titulo-faq {
      color: #a3bede !important;
    }
    .perguntas-title {
      color: #23405a !important;
    }
    .text-secondary {
      font-family: 'IntroRust', sans-serif;
      color: #274969 !important;
    }
    .container-cta h4 {
      color: #2e3c70 !important;
    }
    .cta-btn {
      border: solid #1f3c88;
      color: #1f3c88;
      cursor: pointer;
    }

    .cta-btn:hover {
      background-color: #1f3c88;
      border: solid #1f3c88;
      color: #f2f2f2;
    }
    .features-right {
      max-width: 45%
    }
    .itens-features-right {
      max-width: 80%
    }
    .video-style {
      border: 0.6vh dashed white;
      border-radius: 10px;
      padding: 4px;
    }
    .footer{
      padding-bottom: 0 !important;
    }
  


/* --------- VISUALIZAÇÃO NO CELULAR --------- */
@media (max-width: 768px) { .hero-banner { flex-direction: column !important; height: auto !important; padding: 2rem 1rem !important; text-align: center !important; justify-content: center !important; } .hero-banner .d-flex.flex-column { padding: 0 1rem !important; } .hero-banner h1 { font-size: 1.8rem !important; line-height: 2.2rem !important; } .hero-banner p.lead { font-size: 1rem !important; line-height: 1.5rem !important; margin-top: 1rem !important; } .hero-banner img { height: auto !important; width: 90% !important; max-width: 350px !important; margin: 2rem auto 0 auto !important; object-fit: contain !important; } .w-100[style*="height:20vh"] { height: 8vh !important; } .beneficios .row { flex-direction: column !important; text-align: center !important; } .beneficios img { max-width: 80% !important; margin: 0 auto 2rem !important; } .features-right { max-width: 100% !important; margin: 0 auto !important; text-align: center !important; } .itens-features-right { max-width: 100% !important; gap: 1.5rem !important; } .d-flex.align-items-center { flex-direction: column !important; align-items: center !important; text-align: center !important; } .d-flex.align-items-center img { margin-bottom: 0.5rem !important; } .div-cards .col-md-4 { max-width: 100% !important; flex: 0 0 100% !important; padding: 0 1rem !important; } .video-section { flex-direction: column !important; height: auto !important; padding: 3rem 1rem !important; text-align: center !important; gap: 2rem !important; } .video-section .ratio { max-width: 100% !important; margin: 0 auto !important; } .video-section .text-white { max-width: 100% !important; margin-top: 1rem !important; text-align: center !important; } .cta-bloco { flex-direction: column !important; padding: 3rem 1rem !important; text-align: center !important; gap: 2rem !important; } .cta-bloco img { max-width: 60% !important; margin: 0 auto !important; } .cta-texto { max-width: 100% !important; text-align: center !important; } .footer .d-flex.flex-column.flex-lg-row { flex-direction: column !important; text-align: center !important; gap: 2rem !important; align-items: center !important; } .footer .container-cta, .footer .container { padding: 0 1rem !important; } .footer-bottom { text-align: center !important; } .entrar-btn { margin-right: 0 !important; width: 100% !important; max-width: 200px !important; margin-top: 1rem !important; }.cta-bloco img { max-width: 90% !important; min-width: auto !important; margin: 0 auto !important; height: auto !important; } }
@media (max-width: 768px) { .hero-banner > .d-flex { flex-direction: column !important; height: auto !important; gap: 1rem; margin-bottom: 0 !important; } .hero-banner .texto-hero { order: 1 !important; padding: 0 1rem !important; text-align: center !important; margin-bottom: 0 !important; } .hero-banner .imagem-hero { order: 2 !important; width: 90% !important; max-width: 350px !important; margin: 0 auto 0 auto !important; height: auto !important; object-fit: contain !important; } .hero-banner h1 { font-size: 1.8rem !important; line-height: 2.2rem !important; } .hero-banner p.lead { font-size: 1rem !important; line-height: 1.5rem !important; } }

/* ====== PLANOS / PRECIFICAÇÃO ====== */
.pricing-wrap{
  position: relative;
  padding: 70px 0 40px;
  background:
    url('../assets/bg-comp.jpg') center top / 100% auto no-repeat;
}

.pricing-title{
  font-family: 'IntroRust', sans-serif;
  letter-spacing:.5px;
  color:#fff;
}
.pricing-subtitle{
  font-weight:700;
  color:#23405a;
  opacity:.8;
}

.plan-card{
  border:0;
  background:#ffffff;
  border-radius:24px;
  padding:28px 24px;
  box-shadow:0 18px 40px rgba(0,0,0,.12);
  transition: transform .25s ease, box-shadow .25s ease, background-color .25s ease, color .25s ease;
  height:100%;
}
.plan-card .plan-title{
  font-family:'IntroRust', sans-serif;
  color:#7a93b5;
  font-size:28px;
}
.plan-card .price{
  font-size:26px;
  font-weight:800;
  color:#23405a;
}
.plan-card .per-month{
  color:#6b86a7;
}
.plan-card ul{
  list-style:none; padding:0; margin:18px 0 0 0;
}
.plan-card li{
  display:flex; gap:10px; align-items:flex-start;
  color:#3e588d;
  margin-bottom:10px;
}
.plan-card li i{ font-size:1.1rem; }

.plan-btn{
  border-radius:18px;
  padding:.65rem 1.1rem;
  font-weight:700;
  border:2px solid #23405a;
  color:#23405a;
  background:#ffffff;
}
.plan-btn:hover{ background:#23405a; color:#fff; }

/* Destaque azul (igual ao card “Anual”) */
.plan-card.featured{
  background:#6f89b3;          /* azul do mock */
  color:#fff;
  transform:scale(1.04);
}
.plan-card.featured .plan-title,
.plan-card.featured .price,
.plan-card.featured .per-month,
.plan-card.featured li{ color:#fff; }
.plan-card.featured .plan-btn{
  background:#4b6287; color:#fff; border-color:#4b6287;
}
.plan-card.featured .plan-btn:hover{
  background:#3a4f6e; border-color:#3a4f6e;
}

/* Hover: qualquer card vira o azul e cresce */
.plan-card:hover{
  background:#6f89b3;
  color:#fff;
  transform:scale(1.06);
  box-shadow:0 24px 56px rgba(0,0,0,.18);
}
.plan-card:hover .plan-title,
.plan-card:hover .price,
.plan-card:hover .per-month,
.plan-card:hover li{ color:#fff; }
.plan-card:hover .plan-btn{
  background:#4b6287; color:#fff; border-color:#4b6287;
}

/* Badge “a partir de” para Lifetime */
.small-muted{ color:#8aa2c3; font-size:.95rem; }

/* Responsivo */
@media (max-width: 991px){
  .plan-card.featured{ transform:none; }
}

.rounded-bg {
  background-color: #23405a;
  color: #fff;
  padding: 20px 30px;
  border-radius: 50px;   /* deixa em forma de pílula */
  display: inline-block; /* para o padding funcionar corretamente */
  font-size: 25px;
  font-weight: bold;
}
  </style>
</head>
<body>
  <!-- HEADER -->
  <header class="bg-light shadow-sm py-2 px-3 d-flex flex-wrap justify-content-between align-items-center header">
    <img class="logo" src="../assets/logologin.png" alt="Logo Avalia+">
    <a href="../php/login.php" class="btn entrar-btn fw-bold px-4 py-2 rounded-pill">ENTRAR</a>
  </header>
  
<section class="hero-banner w-100 d-flex" style="background-color: #F2F2F2; height: 70vh; position: relative;">
  <div class="h-100 d-flex w-100">
    <div class="d-flex flex-column justify-content-center texto-hero" style="flex: 1; padding: 0 10vh; text-align: center;">
      <h1 style="color:#074a90; font-family: 'Arial Black', Arial, sans-serif; font-size:40px;">
        TRANSFORME O JEITO DE
      </h1>
      <h1 style="color:#074a90; font-family: 'Arial Black', Arial, sans-serif; font-size:40px;">
        CRIAR PROVAS
      </h1>
      <p class="lead" style="color:#444; font-size:1.25rem; line-height:1.6;">
        Professores e coordenadores têm um ambiente centralizado para elaborar, organizar e imprimir avaliações para diversas disciplinas, economizando tempo e aumentando a eficiência.
      </p>
    </div>
    <div class="top-0 end-0 h-100 d-flex justify-content-end align-items-center imagem-hero">
      <img src="../assets/professores.png" alt="Professores Avalia+" class="img-fluid" style="height: 70vh; object-fit: contain;">
    </div>
  </div>
</section>

  <div class="w-100" style="height:20vh; background:linear-gradient(to right, #7a93b5, #b3cdea);"></div>
  
  <section class="container py-5 beneficios">
    <div class="row align-items-center">
      <div class="col-md-6 mb-4 mb-md-0">
        <img src="../assets/pcnew.png" alt="Avalia+" class="img-fluid w-100">
      </div>
      <div class="col-md-6 ms-md-5 features-right">
        <h2 class="mb-4 texto-titulo-features">SUA <span class="text-primary titulo-features">FERRAMENTA</span> PARA A CRIAÇÃO DE AVALIAÇÕES ESCOLARES</h2>
        <div class="d-flex flex-column gap-4 itens-features-right">
          <div class="d-flex align-items-center">
            <img src="../assets/icone-questoes.png" alt="Ícone Questões" class="me-3" style="width:70px;">
            <div>
              <h4 class="mb-1 subtitulo-features">QUESTÕES PERSONALIZADAS</h4>
              <p class="mb-0 texto-features">Crie avaliações com perguntas de múltipla escolha de forma rápida e prática.</p>
            </div>
          </div>
          <div class="d-flex align-items-center">
            <img src="../assets/icone-respostas.png" alt="Ícone Respostas" class="me-3" style="width:70px;">
            <div>
              <h4 class="mb-1 subtitulo-features">RESPOSTAS CORRETAS</h4>
              <p class="mb-0 texto-features">Defina a alternativa certa com facilidade e agilidade.</p>
            </div>
          </div>
          <div class="d-flex align-items-center">
            <img src="../assets/icone-calendario.png" alt="Ícone Organização" class="me-3" style="width:70px;">
            <div>
              <h4 class="mb-1 subtitulo-features">ORGANIZAÇÃO POR DISCIPLINA E DATA</h4>
              <p class="mb-0 texto-features">Classifique provas por matéria e data para manter tudo organizado.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- FEATURE CARDS -->
    <div class="row my-5 gy-4 justify-content-center div-cards">
      <div class="col-md-4">
        <div class="card feature-card text-center h-100 meus-cards" onclick="this.classList.toggle('active')">
          <img src="../assets/monitor.png" class="card-img-top mx-auto mt-3" style="width:130px;">
          <div class="card-body">
            <h5 class="card-title titulo-card">CRIAÇÃO DE REDAÇÃO</h5>
            <p class="card-text text-primary">Layout padronizado de acordo com as redações de vestibulares.</p>
            <div class="extra-text mt-3">No Avalia+, é possível confeccionar redações, garantindo praticidade e qualidade na avaliação.</div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card feature-card text-center h-100 meus-cards" onclick="this.classList.toggle('active')">
          <img src="../assets/impressora.png" class="card-img-top mx-auto mt-3" style="width:130px;">
          <div class="card-body">
            <h5 class="card-title titulo-card">IMPRESSÃO FÁCIL</h5>
            <p class="card-text text-primary">Layout limpo e organizado para uso imediato.</p>
            <div class="extra-text mt-3">Gere provas e gabaritos prontos para impressão em poucos cliques.</div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card feature-card text-center h-100 meus-cards" onclick="this.classList.toggle('active')">
          <img src="../assets/doc.png" class="card-img-top mx-auto mt-3" style="width:130px;">
          <div class="card-body">
            <h5 class="card-title titulo-card">CORREÇÃO AUTOMÁTICA</h5>
            <p class="card-text text-primary">Corrija provas com agilidade e precisão.</p>
            <div class="extra-text mt-3">O sistema identifica respostas corretas e erradas instantaneamente.</div>
          </div>
        </div>
      </div>
    </div>
  </section>

<section class="pricing-wrap">
  <div class="container">
    <div class="text-center mb-4">
      <span class="rounded-bg">NOSSOS PACOTES</span>
    </div>

    <div class="row g-4 justify-content-center">

      <!-- Mensal -->
      <div class="col-12 col-sm-6 col-lg-3">
        <div class="plan-card d-flex flex-column h-100">
          <h3 class="plan-title text-center mb-2">Mensal</h3>
          <div class="text-center mb-3">
            <div class="price">R$ 199,90/mês</div>
          </div>
          <ul>
            <li><i class="bi bi-check2-circle"></i> Hospedagem da aplicação</li>
            <li><i class="bi bi-check2-circle"></i> Suporte técnico completo</li>
            <li><i class="bi bi-check2-circle"></i> Atualizações automáticas</li>
            <li><i class="bi bi-check2-circle"></i> Cancelamento a qualquer momento</li>
            <li><i class="bi bi-check2-circle"></i> Até 20 usuários</li>
          </ul>
          <div class="text-center mt-auto">
            <a href="#" class="btn plan-btn">Escolher plano</a>
          </div>
        </div>
      </div>

      <!-- Trimestral -->
      <div class="col-12 col-sm-6 col-lg-3">
        <div class="plan-card d-flex flex-column h-100">
          <h3 class="plan-title text-center mb-2">Trimestral</h3>
          <div class="text-center mb-3">
            <div class="price">R$ 186,63/mês</div>
          </div>
          <ul>
            <li><i class="bi bi-check2-circle"></i> Hospedagem da aplicação</li>
            <li><i class="bi bi-check2-circle"></i> Suporte técnico completo</li>
            <li><i class="bi bi-check2-circle"></i> Atualizações automáticas</li>
            <li><i class="bi bi-check2-circle"></i> Pagamentos a cada 3 meses</li>
            <li><i class="bi bi-check2-circle"></i> Até 50 usuários</li>
          </ul>
          <div class="text-center mt-auto">
            <a href="#" class="btn plan-btn">Escolher plano</a>
          </div>
        </div>
      </div>

      <!-- Anual -->
      <div class="col-12 col-sm-6 col-lg-3">
        <div class="plan-card d-flex flex-column h-100">
          <h3 class="plan-title text-center mb-2">Anual</h3>
          <div class="text-center mb-3">
            <div class="price">R$ 166,65/mês</div>
          </div>
          <ul>
            <li><i class="bi bi-check2-circle"></i> Hospedagem da aplicação</li>
            <li><i class="bi bi-check2-circle"></i> Suporte técnico completo</li>
            <li><i class="bi bi-check2-circle"></i> Atualizações automáticas</li>
            <li><i class="bi bi-check2-circle"></i> Suporte prioritário</li>
            <li><i class="bi bi-check2-circle"></i> Pagamento único no ano</li>
            <li><i class="bi bi-check2-circle"></i> Até 200 usuários</li>
          </ul>
          <div class="text-center mt-auto">
            <a href="#" class="btn plan-btn">Escolher plano</a>
          </div>
        </div>
      </div>

      <!-- Lifetime -->
      <div class="col-12 col-sm-6 col-lg-3">
        <div class="plan-card d-flex flex-column h-100">
          <h3 class="plan-title text-center mb-2">Lifetime</h3>
          <div class="text-center mb-3">
            <div class="price">ENTRE EM CONTATO</div>
          </div>
          <ul>
            <li><i class="bi bi-check2-circle"></i> Direito vitalício de uso</li>
            <li><i class="bi bi-check2-circle"></i> Hospedagem no servidor da escola</li>
            <li><i class="bi bi-check2-circle"></i> Customizações sob demanda (extra)</li>
          </ul>
          <div class="text-center mt-auto">
            <a href="#" class="btn plan-btn">Escolher plano</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CTA BLOCO -->
<section class="cta-bloco d-flex align-items-center" style="min-height: 70vh;">
  <div class="container d-flex flex-column flex-xl-row align-items-center justify-content-center gap-5 text-center text-xl-center">
    
    <!-- Imagem à esquerda -->
    <img src="../assets/cloud.png" alt="Nuvem motivacional" class="img-fluid" style="min-width:20vh;">
    
    <!-- Texto à direita -->
    <div class="cta-texto" style="max-width:500px;">
      <h4 class="fst-italic mb-3" style="color:#23405a;">
        Um sistema que transforma avaliações em praticidade:
      </h4>
      <p class="mb-4 fs-5 fw-semibold fst-italic" style="color:#ffffff;">
        Mais tempo, organização e clareza para o docente focar no que realmente importa, o aprendizado dos alunos
      </p>
      <a href="../php/login.php" class="btn btn-lg rounded-pill fw-bold cta-btn px-4 py-2">
        Comece Já
      </a>
    </div>

  </div>
</section>

<!-- FAQ -->
  <section class="container py-5 container-faq">
    <h2 class="mb-5 text-primary titulo-faq">FAQ: <span class="text-secondary">Perguntas Frequentes</span></h2>
    <div class="accordion" id="faqAccordion">
      <div class="accordion-item">
        <h2 class="accordion-header" id="faq1">
          <button class="accordion-button perguntas-title" type="button" data-bs-toggle="collapse" data-bs-target="#collapse1" aria-expanded="true">
            QUEM PODE USAR?
          </button>
        </h2>
        <div id="collapse1" class="accordion-collapse collapse show">
          <div class="accordion-body">
            O Avalia+ é voltado exclusivamente para professores e coordenadores pedagógicos que estejam devidamente cadastrados na plataforma. Para acessar, é necessário utilizar um login e uma senha individual, garantindo assim a segurança e o controle de acesso. Isso permite que apenas profissionais autorizados utilizem as funcionalidades da ferramenta em suas atividades educacionais.
          </div>
        </div>
      </div>
      <div class="accordion-item">
        <h2 class="accordion-header" id="faq2">
          <button class="accordion-button collapsed perguntas-title" type="button" data-bs-toggle="collapse" data-bs-target="#collapse2">
            QUAIS DISCIPLINAS POSSO ADICIONAR?
          </button>
        </h2>
        <div id="collapse2" class="accordion-collapse collapse">
          <div class="accordion-body">
            Não há limitações quanto às disciplinas que podem ser incluídas no Avalia+. Você tem total liberdade para criar questões e montar avaliações personalizadas para qualquer área do conhecimento, seja matemática, língua portuguesa, ciências, história, geografia, artes, educação física ou qualquer outra disciplina que faça parte do currículo escolar. A plataforma foi pensada para se adaptar às necessidades de cada escola e de cada docente.
          </div>
        </div>
      </div>
      <div class="accordion-item">
        <h2 class="accordion-header" id="faq3">
          <button class="accordion-button collapsed perguntas-title" type="button" data-bs-toggle="collapse" data-bs-target="#collapse3">
            POSSO IMPRIMIR AS PROVAS?
          </button>
        </h2>
        <div id="collapse3" class="accordion-collapse collapse">
          <div class="accordion-body">
            Sim, a plataforma Avalia+ permite que todas as provas sejam exportadas em formato pronto para impressão. Isso facilita muito o trabalho dos professores e coordenadores, que podem aplicar avaliações presenciais de forma prática, com documentos organizados e padronizados.
          </div>
        </div>
      </div>
      <div class="accordion-item">
        <h2 class="accordion-header" id="faq4">
          <button class="accordion-button collapsed perguntas-title" type="button" data-bs-toggle="collapse" data-bs-target="#collapse4">
            É SEGURO?
          </button>
        </h2>
        <div id="collapse4" class="accordion-collapse collapse">
          <div class="accordion-body">
            Sim, o Avalia+ foi desenvolvido com foco na segurança dos dados e no controle de acesso. Apenas usuários previamente cadastrados e autorizados podem utilizar a plataforma. Além disso, existem diferentes níveis de permissão, o que significa que professores, coordenadores e demais usuários têm acessos distintos, conforme suas responsabilidades. Isso garante que as informações estejam protegidas e acessíveis apenas por quem realmente precisa delas.
          </div>
        </div>
      </div>
    </div>
  </section>
<!-- FOOTER -->
<footer class="footer pt-5">
  <div class="container d-flex flex-column flex-lg-row justify-content-between align-items-start gap-5 pb-4">

    <!-- Contato -->
    <div>
      <h5 class="mb-4" style="color:#23405A;">ENTRE EM CONTATO</h5>
      <ul class="list-unstyled">
        <li class="mb-3 d-flex align-items-center">
          <i class="bi bi-telephone-fill me-2 fs-5" style="color:#23405A;"></i>
          <span style="color:#23405A;">+55 (11) 00000-0000</span>
        </li>
        <li class="mb-3 d-flex align-items-center">
          <i class="bi bi-envelope-fill me-2 fs-5" style="color:#23405A;"></i>
          <span style="color:#23405A;">AvaliaMais@gmail.com</span>
        </li>
      </ul>
    </div>

    <!-- Sobre -->
    <div>
      <img src="../assets/nw.png" alt="AVALIA+" style="width:180px;" class="mb-3">
      <p class="mb-0" style="max-width:450px; color:#23405A; line-height:1.6;">
        O Avalia+ é uma aplicação web que oferece uma solução completa para a criação de avaliações escolares.
        Com interface intuitiva e ferramentas práticas, professores e coordenadores podem elaborar questões,
        organizar provas e gerar relatórios prontos para impressão, tudo em um único lugar.
      </p>
    </div>

  </div>

  <!-- Barra inferior -->
  <div class="footer-bottom mt-4 py-2">
    <div class="container text-start fs-6">
      Copyright AVALIA+ - 0000000000 - 2025. Todos os direitos reservados
    </div>
  </div>
</footer>

<script>
  function updateFavicon() {
    const favicon = document.getElementById("favicon");
    if (window.matchMedia("(prefers-color-scheme: dark)").matches) {
      favicon.href = "../assets/logo_navegador_branco.png"; // Ícone branco para tema escuro
    } else {
      favicon.href = "../assets/logo_navegador.png"; // Ícone normal para tema claro
    }
  }

  // Atualiza no carregamento da página
  updateFavicon();

  // Atualiza quando o usuário mudar o tema do sistema/navegador
  window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", updateFavicon);
</script>
 
  <!-- Bootstrap JS CDN -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
