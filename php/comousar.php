<?php
session_start();
require_once __DIR__ . '/config.php'; // $pdo (PDO), ASSETS_URL, foto_public_url()

// --- Sessão / Nome exibido ---
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');

// tenta pegar o nome da sessão
$nomeUsuario = $_SESSION['nome'] ?? null;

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

// -----------------------------------------------------------------------------
// FOTO DO USUÁRIO (cache por dono + fallback + normalização via foto_public_url)
// -----------------------------------------------------------------------------
$usuarioId    = (int)($_SESSION['usuario_id'] ?? 0);
$ASSETS_BASE  = defined('ASSETS_URL') ? ASSETS_URL : '../assets';
$FOTO_DEFAULT = $ASSETS_BASE . '/perfil_padrao.png';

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
if (function_exists('foto_public_url')) {
  $fotoUrlTopo = foto_public_url($fotoSessao) ?: $FOTO_DEFAULT;
} else {
  $fotoUrlTopo = $fotoSessao ?: $FOTO_DEFAULT;
}
$fotoUrlMenu = $fotoUrlTopo;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Como Usar - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Questrial', sans-serif; background-color: #f2f4f8; color: #333; }

    /* Header */
    .header {
      display: flex; justify-content: space-between; align-items: center;
      padding: 25px 60px; width: 100%; z-index: 10; position: relative;
    }
    .header-left { display: flex; align-items: center; gap: 15px; }
    .hamburger { font-size: 28px; cursor: pointer; color: #1a3a7c; }
    .capelo { width: 60px; }
    .foto-perfil { width: 45px; cursor: pointer; border-radius: 50%; object-fit: cover; object-position: center; }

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
      max-width: 1000px; margin: 40px auto; padding: 0 20px;
      display: flex; flex-direction: column; gap: 24px; transition: margin-left 0.3s ease;
    }

    /* Card principal (mesma estética do retângulo) */
    .card {
      background-color: #fff; border-radius: 16px; padding: 28px;
      box-shadow: 0px 6px 18px rgba(0,0,0,0.08);
    }
    .card h1 { font-size: 28px; color: #1a3a7c; margin-bottom: 10px; }
    .card p  { font-size: 18px; color: #444; }

    .grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }
    .step {
      background: #fff; border-radius: 14px; padding: 20px;
      box-shadow: 0 6px 18px rgba(0,0,0,.06);
    }
    .step h3 { color:#1a3a7c; font-size: 18px; margin-bottom: 8px; }
    .step p  { color:#444; font-size: 15px; line-height: 1.5; }

    /* Menu lateral do perfil */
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
    .menu-perfil .foto-grande {
      width: 120px; height: 120px;
      border-radius: 50%;
      object-fit: cover;
      margin-bottom: 15px;
      background: #1a3a7c;
      margin-top: 40px;
    }
    .menu-perfil .cargo { font-size: 16px; color: #444; margin-bottom: 10px; }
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
    .menu-perfil .logout { margin-top: auto; margin-bottom: 10px; color: #d33; font-size: 16px; text-decoration: none; display: flex; align-items: center; gap: 8px; }

    .menu-perfil .nome-usuario { font-size: 18px; color: #223; margin-bottom: 4px; }
    .menu-perfil .cargo        { font-size: 13px; color: #7a8ba0; margin-bottom: 10px; }

    .menu-perfil .calendario td.hoje {
      background-color: #1a3a7c; color: #fff; border-radius: 50%;
      font-weight: bold; text-align: center; width: 22px; height: 22px; line-height: 22px; margin: auto;
    }
  </style>
</head>
<body>

  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <i class="fas fa-bars close-btn" id="closeSidebar"></i>
      <img src="<?= htmlspecialchars($ASSETS_BASE, ENT_QUOTES, 'UTF-8') ?>/logo_menu.png" alt="Avalia+">
    </div>
    <a href="inicio.php">Início</a>
    <?php if ($cargoSessao !== 'professor'): ?>
      <a href="../php/coordenador/painel.php">Painel Coordenador</a>
    <?php endif; ?>
    <a href="comousar.php">Como Usar</a>
    <a href="termosdeuso.php">Termos de Uso</a>
    <a href="logout.php" class="logout" id="logoutBtn"><i class="fas fa-door-open"></i> Logout</a>
  </div>

  <div class="header">
    <div class="header-left">
      <i class="fas fa-bars hamburger" id="hamburger"></i>
      <img class="capelo" src="<?= htmlspecialchars($ASSETS_BASE, ENT_QUOTES, 'UTF-8') ?>/capelo_azul.png" alt="Ícone formatura">
    </div>
    <!-- Avatar do topo (45x45) com fallback -->
    <img class="foto-perfil" id="perfilBtn"
         src="<?= htmlspecialchars($fotoUrlTopo, ENT_QUOTES, 'UTF-8') ?>"
         alt="Perfil" width="45" height="45"
         onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT, ENT_QUOTES, 'UTF-8') ?>'">
  </div>

  <div class="menu-perfil" id="menuPerfil">
    <i class="fas fa-times close-btn" id="closePerfil"></i>
    <!-- Avatar grande (120x120) com fallback -->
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
      <h1>Como usar o Avalia+</h1>
      <p>Guia rápido para começar a criar, organizar e imprimir provas com praticidade.</p>
    </div>

    <div class="grid">
      <div class="step">
        <h3>1) Criar uma prova</h3>
        <p>Acesse <strong>Provas</strong> &rarr; clique em <em>Nova prova</em> e adicione questões. Você pode duplicar, reordenar e remover questões.</p>
      </div>
      <div class="step">
        <h3>2) Editar cabeçalho</h3>
        <p>Defina título, curso, turma e data. O cabeçalho é impresso automaticamente no topo do documento.</p>
      </div>
      <div class="step">
        <h3>3) Alternativas e gabarito</h3>
        <p>Em questões objetivas, adicione alternativas. O gabarito pode ser gerado/baixado separadamente se preferir.</p>
      </div>
      <div class="step">
        <h3>4) Impressão</h3>
        <p>Use o botão <strong>Imprimir</strong> para visualizar e gerar o PDF. As linhas, margens e quebras de página já estão otimizadas.</p>
      </div>
      <div class="step">
        <h3>5) Cadastro de usuários</h3>
        <p>Se você é <em>Coordenador</em>, use o menu <strong>Painel Coordenador</strong> para criar contas de professores e gerenciar permissões.</p>
      </div>
      <div class="step">
        <h3>6) Dicas</h3>
        <p>Use os modelos prontos para acelerar o processo. Salve alterações com frequência e organize provas por disciplina/turma.</p>
      </div>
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
