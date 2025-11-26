<?php
session_start();
require_once __DIR__ . '/config.php';   // $pdo, ASSETS_URL, foto_public_url()
require_once __DIR__ . '/guard_termos.php';

/* ===== Sessão / usuário ===== */
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');

$nomeUsuario = $_SESSION['nome'] ?? null;
$usuarioId   = (int)($_SESSION['usuario_id'] ?? 0);
$usuarioEmail= $_SESSION['email'] ?? null;

if (!$nomeUsuario) {
  if ($usuarioId) {
    $st = $pdo->prepare('SELECT nome FROM usuarios WHERE id=:id LIMIT 1');
    $st->execute([':id' => $usuarioId]);
  } elseif ($usuarioEmail) {
    $st = $pdo->prepare('SELECT nome FROM usuarios WHERE email=:email LIMIT 1');
    $st->execute([':email' => $usuarioEmail]);
  }
  if (!empty($st) && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
    $nomeUsuario = $row['nome'] ?? null;
    if ($nomeUsuario) $_SESSION['nome'] = $nomeUsuario;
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

/* ===== Termos de uso ===== */
$termos = [
  'versao'   => 'v1.0',
  'conteudo' => '
    <h3>1. Definições</h3>
    <p>Este Termo regula o uso do Avalia+ por usuários autorizados (professores e coordenadores).</p>
    <h3>2. Funcionalidades</h3>
    <ul>
      <li>Criação/edição de questões e avaliações;</li>
      <li>Organização por disciplina/turma/período;</li>
      <li>Criação/edição de redações;</li>
      <li>Impressão de provasaaa e redações.</li>
    </ul>
    <h3>3. Condições de uso</h3>
    <p>É vedada a inserção de conteúdo ofensivo/ilegal e a divulgação não autorizada de materiais.</p>
    <h3>4. Privacidade</h3>
    <p>Tratamento de dados conforme a LGPD; não há compartilhamento com terceiros sem base legal.</p>
    <h3>5. Responsabilidade</h3>
    <p>O Avalia+ não responde por indisponibilidades externas ou mau uso da plataforma.</p>
    <h3>6. Contato</h3>
    <p>E-mail de suporte: avaliaMais.etec@gmail.com</p>
  '
];

$__usuarioIdTermo = $usuarioId;
$__aceitouTermo = false;
if ($__usuarioIdTermo) {
  $st = $pdo->prepare("SELECT (termos_versao_aceita = :v) AS aceitou FROM usuarios WHERE id=:id");
  $st->execute([':v'=>$termos['versao'], ':id'=>$__usuarioIdTermo]);
  $__aceitouTermo = (bool)$st->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Início - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Questrial', sans-serif; background-color: #f2f4f8; color: #333; }

    .header {
      display: flex; justify-content: space-between; align-items: center;
      padding: 25px 60px; width: 100%; z-index: 10; position: relative;
    }
    .header-left { display: flex; align-items: center; gap: 15px; }
    .hamburger { font-size: 28px; cursor: pointer; color: #1a3a7c; }
    .capelo { width: 60px; }

    /* Avatar do topo (45x45) */
    .foto-perfil{
      width:45px; height:45px; border-radius:50%;
      object-fit:cover; object-position:center;
      display:block; flex-shrink:0; cursor:pointer;
    }

    /* Sidebar */
    .sidebar {
      position: fixed; top: 0; left: -250px; width: 250px; height: 100%;
      background-color: #1a3a7c; color: white; padding: 20px;
      display: flex; flex-direction: column; transition: left 0.3s ease;
      z-index: 1000; box-shadow: 4px 0 15px rgba(0,0,0,0.3);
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

    .content { max-width: 1000px; margin: 40px auto; padding: 0 20px; display: flex; flex-direction: column; align-items: center; transition: margin-left 0.3s ease; }
    .retangulo { background-color: white; border-radius: 16px; padding: 40px; display: flex; align-items: center; justify-content: space-between; gap: 40px; width: 100%; box-shadow: 0px 6px 18px rgba(0,0,0,0.08); }
    .retangulo .text { flex: 1; }
    .retangulo .text h1 { font-size: 35px; color: #1a3a7c; margin-bottom: 15px; line-height: 1.3; }
    .retangulo .text p { font-size: 30px; color: #444; }
    .retangulo .image { width: 280px; flex-shrink: 0; }
    .retangulo .image img { width: 100%; }

    .buttons { display: flex; justify-content: space-between; align-items: center; margin: 40px 0; width: 100%; max-width: 1000px; }
    .btn {
       flex: 0 0 300px; height: 125px; padding: 22px; font-size: 20px; color: white; font-weight: 500;
       border: none; border-radius: 12px; cursor: pointer;
       transition: transform 0.25s ease, box-shadow 0.25s ease;
       text-align: center; background-size: cover; background-position: center; background-repeat: no-repeat;
    }
    .btn.provas { background-image: url('<?= ASSETS_URL ?>/botao1.png'); }
    .btn.redacoes { background-image: url('<?= ASSETS_URL ?>/botao3.png'); }
    .btn.gabaritos { background-image: url('<?= ASSETS_URL ?>/botao4.png'); }
    .btn:hover { transform: translateY(-4px); box-shadow: 0 6px 14px rgba(0,0,0,0.12); filter: brightness(1.05); }

    .menu-perfil {
      position: fixed; top: 0; right: -400px; width: 350px; height: 100vh; background: #f8f9fb;
      box-shadow: -4px 0 15px rgba(0,0,0,0.2); display: flex; flex-direction: column; align-items: center;
      padding: 30px 20px; transition: right 0.3s ease; z-index: 2000;
    }
    .menu-perfil.active { right: 0; }
    .menu-perfil .close-btn { position: absolute; top: 15px; left: 15px; font-size: 22px; color: gray; cursor: pointer; }

    /* Avatar grande do menu (120x120) */
    .menu-perfil .foto-grande{
      width:120px; height:120px; border-radius:50%;
      object-fit:cover; object-position:center; display:block;
      margin-top:40px; background:#1a3a7c; margin-bottom:15px;
    }

    .menu-perfil .cargo { font-size: 16px; color: #444; margin-bottom: 10px; }
    .menu-perfil .btn-editar {
      border: 2px solid #1a3a7c; border-radius: 20px; padding: 6px 20px; background-color: transparent; color: #1a3a7c;
      cursor: pointer; margin-bottom: 30px; transition: 0.2s;
    }
    .menu-perfil .btn-editar:hover { background: #1a3a7c; color: white; }
    .menu-perfil .calendario { width: 100%; margin: 20px 0; text-align: center; }
    .menu-perfil .calendario table { width: 100%; border-collapse: collapse; color: #7a8ba0; }
    .menu-perfil .calendario th, .menu-perfil .calendario td { padding: 6px; font-size: 14px; }
    .menu-perfil .calendario h3 { color: #7a8ba0; margin-bottom: 10px; text-align: center; }
    .menu-perfil .logout { margin-top: auto; margin-bottom: 10px; color: #d33; font-size: 16px; text-decoration: none; display: flex; align-items: center; gap: 8px; }
    .menu-perfil .nome-usuario { font-size: 18px; color: #223; margin-bottom: 4px; }
    .menu-perfil .cargo        { font-size: 13px; color: #7a8ba0; margin-bottom: 10px; }

    .menu-perfil .calendario td.hoje {
      background-color: #1a3a7c; color: #fff; border-radius: 50%; font-weight: bold; text-align: center;
      width: 22px; height: 22px; line-height: 22px; margin: auto;
    }

    /* >>> TERMO: estilos do modal e do bloqueio */
    .termos-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,.65); display: none; z-index: 4000; }
    .termos-modal { position: fixed; inset: 0; display: none; z-index: 4001; overflow: auto; padding: 40px 16px; }
    .termos-card { max-width: 920px; margin: 0 auto; background: #fff; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,.25); border: 1px solid #e6e8ef; overflow: hidden; }
    .termos-head { padding: 22px 24px; background: #f7f9fc; border-bottom: 1px solid #e6e8ef; }
    .termos-head h4 { margin: 0; color: #1a3a7c; font-size: 20px; }
    .termos-head p { margin: 6px 0 0; color: #6b7280; font-size: 14px; }
    .termos-body { max-height: 60vh; overflow: auto; padding: 18px 24px; color: #333; }
    .termos-actions { display: flex; gap: 10px; justify-content: flex-end; padding: 16px 24px; border-top: 1px solid #e6e8ef; background: #fff; }
    .btn-termo { padding: 10px 16px; border-radius: 10px; border: 1px solid transparent; cursor: pointer; font-weight: 600; }
    .btn-sair { background: #fff; color: #555; border-color: #d1d5db; }
    .btn-aceitar { background: #1a3a7c; color: #fff; }
    body.no-interaction { overflow: hidden; }
    body.no-interaction > *:not(#termosModal):not(#termosBackdrop) {
      pointer-events: none !important; user-select: none !important; -webkit-filter: blur(1px); filter: blur(1px);
    }
    #termosBackdrop, #termosModal { pointer-events: auto !important; }
  </style>
</head>
<body class="<?php echo (!$__aceitouTermo && $termos) ? 'no-interaction' : '' ?>">

  <!-- Sidebar -->
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <i class="fas fa-bars close-btn" id="closeSidebar"></i>
      <img src="<?= ASSETS_URL ?>/logo_menu.png" alt="Avalia+">
    </div>
    <a href="inicio.php">Início</a>
    <?php if ($cargoSessao !== 'professor'): ?>
      <a href="../php/coordenador/painel.php">Painel Coordenador</a>
    <?php endif; ?>
    <a href="comousar.php">Como Usar</a>
    <a href="termosdeuso.php">Termos de Uso</a>
    <a href="logout.php" class="logout" id="logoutBtn"><i class="fas fa-door-open"></i> Logout</a>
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
    <div class="retangulo">
      <div class="text">
        <h1>Avalia+ praticidade e eficiência na avaliação escolar.</h1>
        <p>É uma plataforma que facilita a criação e organização de avaliações escolares</p>
      </div>
      <div class="image">
        <img src="<?= ASSETS_URL ?>/livros.png" alt="Ícones de livros e caderno">
      </div>
    </div>
    <div class="buttons">
      <button class="btn provas"    onclick="window.location.href='formularios.php'">Provas</button>
      <button class="btn redacoes"  onclick="window.location.href='redacoes.php'">Redações</button>
      <button class="btn gabaritos" onclick="window.location.href='gabarito_prof.php'">Gabaritos</button>
    </div>
  </div>

  <!-- Modal de Termos (se necessário) -->
  <?php if ($termos && !$__aceitouTermo): ?>
    <div class="termos-backdrop" id="termosBackdrop" style="display:block;"></div>
    <div class="termos-modal" id="termosModal" style="display:block;">
      <div class="termos-card">
        <div class="termos-head">
          <h4>Termos de Uso da Plataforma Avalia+ - <span style="color:#6b7280; font-weight:500;"><?= htmlspecialchars($termos['versao']) ?></span></h4>
          <p>Ao utilizar a plataforma Avalia+, você declara estar de acordo com os termos abaixo.</p>
        </div>
        <div class="termos-body">
          <?= $termos['conteudo'] ?>
        </div>
        <div class="termos-actions">
          <button class="btn-termo btn-sair" id="btnSair">Sair</button>
          <button class="btn-termo btn-aceitar" id="btnAceitar">Li e ACEITO os Termos</button>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <script>
    // Sidebar
    const hamburger   = document.getElementById('hamburger');
    const closeSidebar= document.getElementById('closeSidebar');
    const sidebar     = document.getElementById('sidebar');
    hamburger.addEventListener('click', () => sidebar.classList.add('active'));
    closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) sidebar.classList.remove('active');
    });

    // Menu de perfil
    const perfilBtn  = document.getElementById('perfilBtn');
    const menuPerfil = document.getElementById('menuPerfil');
    const closePerfil= document.getElementById('closePerfil');
    perfilBtn.addEventListener('click', (e) => { e.stopPropagation(); menuPerfil.classList.toggle('active'); });
    closePerfil.addEventListener('click', () => menuPerfil.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) menuPerfil.classList.remove('active');
    });

    // Calendário
    function gerarCalendario() {
      const hoje = new Date();
      const mes = hoje.getMonth();
      const ano = hoje.getFullYear();
      const diaAtual = hoje.getDate();

      const primeiroDia = new Date(ano, mes, 1).getDay();
      const ultimoDia = new Date(ano, mes + 1, 0).getDate();

      const nomesMeses = ["Janeiro","Fevereiro","Março","Abril","Maio","Junho","Julho","Agosto","Setembro","Outubro","Novembro","Dezembro"];
      const diasSemana = ["Dom","Seg","Ter","Qua","Qui","Sex","Sab"];

      let html = `<h3>${nomesMeses[mes]} ${ano}</h3>`;
      html += "<table><thead><tr>";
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

    // Termos
    (function(){
      const modal = document.getElementById('termosModal');
      const backdrop = document.getElementById('termosBackdrop');
      const btnSair = document.getElementById('btnSair');
      const btnAceitar = document.getElementById('btnAceitar');
      if (!modal || !backdrop) return;

      btnSair.addEventListener('click', () => { window.location.href = 'logout.php'; });

      btnAceitar.addEventListener('click', async () => {
        try {
          const r = await fetch('aceitar_termos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ versao: '<?= addslashes($termos['versao']) ?>' })
          });
          const js = await r.json();
          if (js.ok) {
            document.body.classList.remove('no-interaction');
            backdrop.style.display = 'none';
            modal.style.display = 'none';
            location.reload();
          } else {
            alert(js.err || 'Falha ao aceitar os termos.');
          }
        } catch (e) {
          alert('Erro de rede ao aceitar os termos.');
        }
      });
    })();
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
