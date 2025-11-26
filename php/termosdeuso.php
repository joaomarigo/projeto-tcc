<?php
session_start();
require_once __DIR__ . '/config.php'; // $pdo (PDO)

// --- Sessão / Nome exibido ---
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');

// tenta pegar o nome da sessão
$nomeUsuario = $_SESSION['nome'] ?? null;
$usuarioId   = (int)($_SESSION['usuario_id'] ?? 0);

// se não houver, busca no BD por ID ou e-mail da sessão
if (!$nomeUsuario) {
  $usuarioId    = $_SESSION['usuario_id'] ?? null;
  $usuarioEmail = $_SESSION['email']      ?? null;

  if ($usuarioId) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $usuarioId]);
  } elseif ($usuarioEmail) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $usuarioEmail]);
  }

  if (!empty($stmt) && ($row = $stmt->fetch(PDO::FETCH_ASSOC))) {
    $nomeUsuario = $row['nome'] ?? null;
    if ($nomeUsuario) {
      $_SESSION['nome'] = $nomeUsuario; // cache
    }
  }
}

$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoLabel   = ucfirst($cargoSessao);

/* ===== Foto do usuário (com cache por dono) ===== */
$FOTO_DEFAULT = ASSETS_URL . '/perfil_padrao.png';

// garante que o cache de foto pertence ao usuário logado
if (!isset($_SESSION['foto_owner_id']) || (int)$_SESSION['foto_owner_id'] !== $usuarioId) {
  $_SESSION['foto'] = null;
}

$fotoSessao = $_SESSION['foto'] ?? null;
if ($fotoSessao !== null && trim($fotoSessao) === '') $fotoSessao = null;

// busca no BD e cacheia se necessário
if (!$fotoSessao && $usuarioId) {
  try {
    $st = $pdo->prepare('SELECT foto FROM usuarios WHERE id=:id LIMIT 1');
    $st->execute([':id' => $usuarioId]);
    $fotoSessao = $st->fetchColumn() ?: null;
    $_SESSION['foto'] = $fotoSessao;
    $_SESSION['foto_owner_id'] = $usuarioId;
  } catch (PDOException $e) {
    $fotoSessao = null;
  }
}

// normaliza p/ URL pública (sempre com fallback)
$fotoUrlTopo = foto_public_url($fotoSessao);
$fotoUrlMenu = $fotoUrlTopo;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Termos de Uso - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html, body { height: 100%; }
    body { font-family: 'Questrial', sans-serif; background-color: #f2f4f8; color: #333; }

    /* Header */
    .header {
      display: flex; justify-content: space-between; align-items: center;
      padding: 25px 60px; width: 100%; z-index: 10; position: relative;
      background: transparent;
    }
    .header-left { display: flex; align-items: center; gap: 15px; }
    .hamburger { font-size: 28px; cursor: pointer; color: #1a3a7c; }
    .capelo { width: 60px; }
    .foto-perfil{
      width:45px; height:45px; border-radius:50%;
      object-fit:cover; object-position:center;
      display:block; flex-shrink:0; cursor:pointer;
    }

    /* Sidebar */
    .sidebar {
      position: fixed;
      top: 0;
      left: -250px;
      width: 250px;
      height: 100%;
      background-color: #1a3a7c;
      color: white;
      padding: 20px;
      display: flex;
      flex-direction: column;
      transition: left 0.3s ease;
      z-index: 1000;
      box-shadow: 4px 0 15px rgba(0, 0, 0, 0.3);
    }
    .sidebar.active { left: 0; }
    .sidebar-header { display: flex; align-items: center; gap: 10px; margin-bottom: 40px; }
    .sidebar-header .close-btn { font-size: 28px; cursor: pointer; }
    .sidebar-header img { height: 28px; object-fit: contain; }
    .sidebar a { color: white; text-decoration: none; font-size: 18px; margin: 5px 0; padding: 10px; border-radius: 8px; transition: background 0.2s; }
    .sidebar a:hover { background-color: rgba(255, 255, 255, 0.2); }
    .sidebar .logout { margin-top: auto; display: flex; align-items: center; gap: 10px; font-size: 18px; cursor: pointer; color: white; padding: 10px; border-radius: 8px; transition: background 0.2s; }
    .sidebar .logout i { font-size: 20px; }
    .sidebar .logout:hover { background-color: rgba(255,255,255,0.2); }

    /* Conteúdo principal */
    .content {
      max-width: 1100px; margin: 20px auto 60px; padding: 0 20px 24px;
      display: grid; grid-template-columns: 1fr; gap: 24px; transition: margin-left 0.3s ease;
    }

    /* Card de título */
    .card {
      background-color: #fff; border-radius: 16px; padding: 28px;
      box-shadow: 0px 6px 18px rgba(0,0,0,0.08);
    }
    .card h1 { font-size: 28px; color: #1a3a7c; margin-bottom: 10px; }
    .card p  { font-size: 16px; color: #444; }

    /* Layout de termos: TOC + conteúdo */
    .terms-layout {
      display: grid;
      grid-template-columns: 280px 1fr;
      gap: 20px;
      align-items: start;
    }
    @media (max-width: 980px) {
      .terms-layout { grid-template-columns: 1fr; }
    }

    /* TOC */
    .toc {
      position: sticky; top: 20px;
      background: #fff; border-radius: 14px; padding: 18px;
      box-shadow: 0 6px 18px rgba(0,0,0,.06);
    }
    .toc h3 { color:#1a3a7c; font-size: 18px; margin-bottom: 10px; }
    .toc ul { list-style: none; }
    .toc li { margin: 8px 0; }
    .toc a { text-decoration: none; color: #1a3a7c; font-size: 15px; }
    .toc a:hover { text-decoration: underline; }

    /* Bloco de termos */
    .terms {
      background: #fff; border-radius: 14px; padding: 22px;
      box-shadow: 0 6px 18px rgba(0,0,0,.06);
    }
    .terms h2 {
      color:#1a3a7c; font-size: 22px; margin: 14px 0 6px;
      scroll-margin-top: 90px;
    }
    .terms h4 { color:#1a3a7c; font-size: 18px; margin: 12px 0 6px; }
    .terms p  { color:#444; font-size: 15px; line-height: 1.6; margin: 6px 0 12px; }
    .terms ul { padding-left: 18px; margin: 4px 0 12px; }
    .terms li { margin: 6px 0; font-size: 15px; color: #444; }
    .terms .muted { color:#6b7a90; font-size: 14px; }
    .badge {
      display: inline-block; background: #e8eefb; color: #1a3a7c; border-radius: 999px; padding: 6px 12px;
      font-size: 12px; letter-spacing: .3px; margin-left: 8px;
    }

    .menu-perfil {
      position: fixed;
      top: 0;
      right: -400px;
      width: 350px;
      height: 100vh;
      background: #f8f9fb;
      box-shadow: -4px 0 15px rgba(0,0,0,0.2);
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 30px 20px;
      transition: right 0.3s ease;
      z-index: 2000;
    }
    .menu-perfil.active { right: 0; }
    .menu-perfil .close-btn {
      position: absolute;
      top: 15px;
      left: 15px;
      font-size: 22px;
      color: gray;
      cursor: pointer;
    }
    .menu-perfil .foto-grande{
      width:120px; height:120px; border-radius:50%;
      object-fit:cover; object-position:center; display:block;
      margin-top:40px; background:#1a3a7c; margin-bottom:15px;
    }
    .menu-perfil .cargo {
      font-size: 16px;
      color: #444;
      margin-bottom: 10px;
    }
    .menu-perfil .btn-editar {
      border: 2px solid #1a3a7c;
      border-radius: 20px;
      padding: 6px 20px;
      background-color: transparent;
      color: #1a3a7c;
      cursor: pointer;
      margin-bottom: 30px;
      transition: 0.2s;
    }
    .menu-perfil .btn-editar:hover { background: #1a3a7c; color: white; }
    .menu-perfil .close-btn { font-size: 30px;}
    .menu-perfil .calendario { width: 100%; margin: 20px 0; text-align: center; }
    .menu-perfil .calendario table { width: 100%; border-collapse: collapse; color: #7a8ba0; }
    .menu-perfil .calendario th, .menu-perfil .calendario td { padding: 6px; font-size: 14px; }
    .menu-perfil .calendario h3 { color: #7a8ba0; margin-bottom: 10px; text-align: center; }
    .menu-perfil .logout {
      margin-top: auto;
      margin-bottom: 10px;
      color: #d33;
      font-size: 16px;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .menu-perfil .nome-usuario { font-size: 18px; color: #223; margin-bottom: 4px; }
    .menu-perfil .cargo        { font-size: 13px; color: #7a8ba0; margin-bottom: 10px; }

    .menu-perfil .calendario td.hoje {
  background-color: #1a3a7c;   /* azul principal */
  color: #fff;
  border-radius: 50%;          /* deixa redondo */
  font-weight: bold;
  text-align: center;
  width: 22px;                 /* tamanho fixo */
  height: 22px;
  line-height: 22px;           /* centraliza o número */
  margin: auto;                /* centraliza na célula */
}

    /* Footer leve (opcional) */
    .footer-note {
      text-align: center; font-size: 13px; color:#6b7a90; margin-top: -6px;
    }

    /* Esconde a barra de rolagem, mantendo a rolagem ativa */

/* Firefox */
html, body { scrollbar-width: none; }

/* IE/Edge legacy */
html, body { -ms-overflow-style: none; }

/* Chrome, Safari, Opera */
html::-webkit-scrollbar,
body::-webkit-scrollbar { width: 0; height: 0; display: none; }

  </style>
</head>
<body>

  <!-- Sidebar -->
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <i class="fas fa-bars close-btn" id="closeSidebar"></i>
      <img src="../assets/logo_menu.png" alt="Avalia+">
    </div>
    <a href="inicio.php">Início</a>
    <?php if ($cargoSessao !== 'professor'): ?>
      <a href="../php/coordenador/painel.php">Painel Coordenador</a>
    <?php endif; ?>
    <a href="comousar.php">Como Usar</a>
    <a href="termosdeuso.php" class="active">Termos de Uso</a>
    <a href="logout.php" class="logout"><i class="fas fa-door-open"></i> Logout</a>
  </div>

  <!-- Header -->
  <div class="header">
    <div class="header-left">
      <i class="fas fa-bars hamburger" id="hamburger"></i>
      <img class="capelo" src="<?= ASSETS_URL ?>/capelo_azul.png" alt="Ícone formatura">
    </div>

    <!-- Avatar do topo (45x45) -->
    <img class="foto-perfil" id="perfilBtn"
         src="<?= htmlspecialchars($fotoUrlTopo, ENT_QUOTES, 'UTF-8') ?>"
         alt="Perfil" width="45" height="45"
         onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT, ENT_QUOTES, 'UTF-8') ?>'">
  </div>

   <!-- Menu lateral do perfil -->
  <div class="menu-perfil" id="menuPerfil">
    <i class="fas fa-times close-btn" id="closePerfil"></i>

    <!-- Avatar grande (120x120) -->
    <img class="foto-grande"
         src="<?= htmlspecialchars($fotoUrlMenu, ENT_QUOTES, 'UTF-8') ?>"
         alt="Perfil"
         onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT, ENT_QUOTES, 'UTF-8') ?>'">

    <p class="nome-usuario"><?= htmlspecialchars($primeiroNome) ?></p>
    <p class="cargo"><?= htmlspecialchars($cargoLabel) ?></p>

    <button class="btn-editar" onclick="window.location.href='editar_perfil.php'">Editar</button>

    <div class="calendario" id="calendario"></div>
  </div>

  <!-- Conteúdo -->
  <div class="content" id="mainContent">
    <div class="card">
      <h1>Termos de Uso da Plataforma Avalia+</h1>
      <p>Data da última atualização: <strong>11 de setembro de 2025</strong> </p>
      <p>Ao acessar ou utilizar a plataforma, você declara que leu e concorda com as condições abaixo.</p>
    </div>

    <div class="terms-layout">
      <!-- TOC -->
      <nav class="toc" aria-label="Sumário dos termos">
        <h3>Sumário</h3>
        <ul>
          <li><a href="#definicoes">1. Definições</a></li>
          <li><a href="#objeto">2. Objeto</a></li>
          <li><a href="#funcionalidades">3. Funcionalidades da Plataforma</a></li>
          <li><a href="#acesso-cadastro">4. Requisitos de Acesso e Cadastro</a></li>
          <li><a href="#condicoes-uso">5. Condições de Uso</a></li>
          <li><a href="#propriedade-intelectual">6. Propriedade Intelectual</a></li>
          <li><a href="#privacidade">7. Privacidade e Proteção de Dados</a></li>
          <li><a href="#suspensao">8. Suspensão, Cancelamento e Restrição</a></li>
          <li><a href="#atualizacoes">9. Atualizações dos Termos</a></li>
          <li><a href="#limitacoes">10. Limitações de Responsabilidade</a></li>
          <li><a href="#disposicoes">11. Disposições Gerais</a></li>
          <li><a href="#contato">12. Contato e Suporte</a></li>
        </ul>
      </nav>

      <!-- Termos -->
      <section class="terms" id="termos">
        <h2 id="definicoes">1. Definições</h2>
        <ul>
          <li><strong>Avalia+</strong>: Plataforma digital destinada ao gerenciamento de questões e avaliações escolares, desenvolvida e mantida por equipe própria.</li>
          <li><strong>Usuário</strong>: Pessoa física regularmente cadastrada e autorizada a utilizar a plataforma, podendo ser classificada como Professor ou Coordenador, conforme as permissões de acesso.</li>
          <li><strong>Instituição</strong>: Pessoa jurídica de direito público ou privado, mantenedora de unidade(s) de ensino, contratante e responsável pela adesão institucional ao Avalia+.</li>
          <li><strong>Conta de Acesso</strong>: Conjunto de credenciais (login e senha) utilizadas pelo usuário para acessar a plataforma.</li>
        </ul>

        <h2 id="objeto">2. Objeto</h2>
        <p>O presente Termo de Uso regula as condições gerais para acesso e uso da plataforma Avalia+, incluindo funcionalidades, limitações, obrigações e responsabilidades das partes envolvidas.</p>

        <h2 id="funcionalidades">3. Funcionalidades da Plataforma</h2>
        <p>O Avalia+ oferece, de forma não exclusiva e intransferível, os seguintes recursos aos usuários autorizados:</p>
        <ul>
          <li>Criação e edição de questões com alternativas;</li>
          <li>Organização de avaliações por disciplina, turma ou período;</li>
          <li>Registro de data e autor das avaliações;</li>
          <li>Criação e edição de redações;</li>
          <li>Impressão de provas e redações em formatos padronizados.</li>
        </ul>
        <p class="muted">As funcionalidades poderão ser atualizadas, modificadas ou descontinuadas a critério da equipe responsável, mediante aviso prévio à instituição contratante.</p>

        <h2 id="acesso-cadastro">4. Requisitos de Acesso e Cadastro</h2>
        <p>O uso da plataforma é restrito a usuários previamente cadastrados e autorizados pela instituição de ensino parceira.</p>

        <h4>4.1. Tipos de Usuário</h4>
        <ul>
          <li><strong>Professor(a)</strong>: Pode criar e organizar questões e avaliações, vincular conteúdos às disciplinas e turmas atribuídas.</li>
          <li><strong>Coordenador(a)</strong>: Possui acesso a todas as funcionalidades dos professores, além de painéis gerenciais e supervisão das avaliações.</li>
        </ul>

        <h4>4.2. Responsabilidades no Cadastro</h4>
        <p>Ao realizar o cadastro ou receber acesso pela instituição, o usuário compromete-se a:</p>
        <ul>
          <li>Fornecer dados verídicos, completos e atualizados;</li>
          <li>Manter a confidencialidade de suas credenciais de acesso;</li>
          <li>Utilizar a plataforma de forma ética, responsável e exclusivamente para fins educacionais.</li>
        </ul>

        <h2 id="condicoes-uso">5. Condições de Uso</h2>
        <p>Ao utilizar a plataforma Avalia+, o usuário declara estar ciente de que:</p>
        <ul>
          <li>É expressamente vedada a inserção de conteúdo ofensivo, difamatório, obsceno, ilegal, plagiado ou incompatível com o contexto educacional;</li>
          <li>É proibido divulgar, compartilhar ou reproduzir questões, provas ou relatórios gerados pela plataforma sem autorização expressa da instituição ou do Avalia+;</li>
          <li>O uso da plataforma deve observar os princípios da boa-fé, ética profissional e finalidade pedagógica.</li>
        </ul>
        <p>O descumprimento de quaisquer dessas diretrizes poderá acarretar suspensão imediata da conta e, em casos graves, responsabilização administrativa, cível e/ou penal.</p>

        <h2 id="propriedade-intelectual">6. Propriedade Intelectual</h2>
        <h4>6.1. Conteúdo Gerado</h4>
        <p>Todo o conteúdo criado dentro da plataforma, tais como questões, avaliações, e demais materiais pedagógicos, será considerado:</p>
        <ul>
          <li><strong>Propriedade da Instituição</strong>, quando elaborado por seus docentes e colaboradores no exercício de suas funções;</li>
          <li><strong>Propriedade do Avalia+</strong>, no que se refere ao sistema, layout, código-fonte, banco de dados, funcionalidades, design e demais elementos estruturais da aplicação.</li>
        </ul>
        <h4>6.2. Direitos Autorais</h4>
        <p>É vedada a reprodução, adaptação, engenharia reversa, comercialização ou redistribuição de qualquer parte da plataforma sem autorização prévia e expressa, sob pena de responsabilização conforme a Lei de Direitos Autorais (Lei nº 9.610/1998) e demais legislações aplicáveis.</p>

        <h2 id="privacidade">7. Privacidade e Proteção de Dados</h2>
        <p>O Avalia+ compromete-se a proteger os dados pessoais dos usuários, em conformidade com a Lei Geral de Proteção de Dados Pessoais (LGPD – Lei nº 13.709/2018).</p>
        <h4>7.1. Tratamento de Dados</h4>
        <ul>
          <li>Os dados pessoais e acadêmicos fornecidos pelos usuários ou inseridos pela instituição são utilizados exclusivamente para o funcionamento adequado da plataforma;</li>
          <li>Nenhuma informação é vendida ou compartilhada com terceiros sem o consentimento do titular, exceto nos casos previstos em lei.</li>
        </ul>
        <h4>7.2. Medidas de Segurança</h4>
        <p>Adotamos medidas técnicas e administrativas adequadas para proteger os dados contra acessos não autorizados, perda, vazamento, alteração ou qualquer forma de tratamento inadequado. Em caso de incidente de segurança com dados pessoais, os usuários e a autoridade competente serão informados conforme exigido pela legislação vigente.</p>

        <h2 id="suspensao">8. Suspensão, Cancelamento e Restrição de Acesso</h2>
        <p>O Avalia+ reserva-se o direito de, a seu critério exclusivo ou mediante solicitação da instituição, suspender, restringir ou cancelar o acesso de qualquer usuário que:</p>
        <ul>
          <li>Descumpra este Termo de Uso ou a legislação aplicável;</li>
          <li>Faça uso indevido da plataforma;</li>
          <li>Atue de forma prejudicial à integridade, segurança ou reputação da aplicação ou da instituição.</li>
        </ul>
        <p>Em caso de encerramento da parceria com a instituição, o acesso dos usuários vinculados será descontinuado, e os dados armazenados poderão ser excluídos, conforme cláusulas contratuais específicas.</p>

        <h2 id="atualizacoes">9. Atualizações dos Termos de Uso</h2>
        <p>Estes Termos de Uso poderão ser modificados a qualquer tempo, a critério do Avalia+, visando adequações legais, tecnológicas ou operacionais. As alterações serão comunicadas por e-mail ou via plataforma. A continuidade do uso após a publicação das atualizações será considerada como aceitação integral das novas condições.</p>

        <h2 id="limitacoes">10. Limitações de Responsabilidade</h2>
        <p>O Avalia+ não se responsabiliza por:</p>
        <ul>
          <li>Interrupções ou falhas decorrentes de fatores alheios à sua atuação, tais como instabilidades na conexão com a internet, indisponibilidade de servidores de terceiros, ou força maior;</li>
          <li>Danos decorrentes do uso inadequado da plataforma por parte do usuário;</li>
          <li>Conteúdo inserido pelos próprios usuários, incluindo eventuais erros, plágios ou uso de informações indevidas.</li>
        </ul>

        <h2 id="disposicoes">11. Disposições Gerais</h2>
        <ul>
          <li>Este Termo de Uso é regido pelas leis da República Federativa do Brasil, especialmente a Lei nº 12.965/2014 (Marco Civil da Internet), a Lei nº 13.709/2018 (LGPD) e a Lei nº 9.610/1998 (Direitos Autorais).</li>
          <li>Fica eleito o foro da comarca da sede da instituição contratante como competente para dirimir eventuais controvérsias oriundas da utilização da plataforma.</li>
          <li>A nulidade de qualquer cláusula deste instrumento não implicará na nulidade das demais disposições, que permanecerão válidas e eficazes.</li>
        </ul>

        <h2 id="contato">12. Contato e Suporte</h2>
        <p>Para esclarecimento de dúvidas, envio de sugestões ou comunicação de qualquer ocorrência relacionada à utilização da plataforma, o usuário poderá entrar em contato pelos canais oficiais:</p>
        <p><strong>E-mail de suporte:</strong> <a href="mailto:avaliaMais.etec@gmail.com">avaliaMais.etec@gmail.com</a></p>
        <p class="muted">Nosso atendimento funciona em horário comercial e buscará responder a todas as solicitações com a maior brevidade possível.</p>

        <p class="muted">Ao utilizar a plataforma Avalia+, você declara estar ciente e de pleno acordo com todos os termos e condições aqui dispostos.</p>
      </section>
    </div>
  </div>

  <script>
    // Sidebar toggle
    const hamburger = document.getElementById('hamburger');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebar = document.getElementById('sidebar');
    hamburger.addEventListener('click', () => sidebar.classList.add('active'));
    closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) {
        sidebar.classList.remove('active');
      }
    });

    // Menu perfil toggle
    const perfilBtn = document.getElementById('perfilBtn');
    const menuPerfil = document.getElementById('menuPerfil');
    const closePerfil = document.getElementById('closePerfil');
    perfilBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      menuPerfil.classList.toggle('active');
    });
    if (closePerfil) closePerfil.addEventListener('click', () => menuPerfil.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) {
        menuPerfil.classList.remove('active');
      }
    });

    // Calendário
    function gerarCalendario() {
      const hoje = new Date();
      const mes = hoje.getMonth();
      const ano = hoje.getFullYear();
      const diaAtual = hoje.getDate();

      const primeiroDia = new Date(ano, mes, 1).getDay();
      const ultimoDia = new Date(ano, mes + 1, 0).getDate();

      const nomesMeses = ["Janeiro","Fevereiro","Março","Abril","Maio","Junho",
                          "Julho","Agosto","Setembro","Outubro","Novembro","Dezembro"];

      let html = `<h3>${nomesMeses[mes]} ${ano}</h3>`;
      html += "<table><thead><tr>";
      const diasSemana = ["Dom","Seg","Ter","Qua","Qui","Sex","Sab"];
      diasSemana.forEach(d => html += `<th>${d}</th>`);
      html += "</tr></thead><tbody><tr>";

      for (let i = 0; i < primeiroDia; i++) html += "<td></td>";
      for (let dia = 1; dia <= ultimoDia; dia++) {
        if ((primeiroDia + dia - 1) % 7 === 0 && dia > 1) html += "</tr><tr>";
        const classeHoje = (dia === diaAtual) ? 'hoje' : '';
        html += `<td class="${classeHoje}">${dia}</td>`;
      }
      html += "</tr></tbody></table>";
      document.getElementById("calendario").innerHTML = html;
    }
    gerarCalendario();

    // Scroll suave para âncoras
    document.querySelectorAll('.toc a[href^="#"]').forEach(link => {
      link.addEventListener('click', function(e) {
        e.preventDefault();
        const alvo = document.querySelector(this.getAttribute('href'));
        if (!alvo) return;
        window.scrollTo({
          top: alvo.getBoundingClientRect().top + window.pageYOffset - 12,
          behavior: 'smooth'
        });
      });
    });
  </script>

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
</body>
</html>
