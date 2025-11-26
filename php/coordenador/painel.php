<?php
// php/coordenador/painel.php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config.php'; // espera $pdo, ASSETS_URL, foto_public_url()

// -----------------------------------------------------------------------------
// Autorização
// -----------------------------------------------------------------------------
if (strtolower($_SESSION['cargo'] ?? '') !== 'coordenador') {
  http_response_code(403);
  exit('Acesso restrito a coordenadores.');
}

// -----------------------------------------------------------------------------
// CSRF
// -----------------------------------------------------------------------------
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];

// -----------------------------------------------------------------------------
// Nome/cargo (cacheando nome como no padrão do projeto)
// -----------------------------------------------------------------------------
$nomeUsuario = $_SESSION['nome'] ?? null;
if (!$nomeUsuario) {
  $usuarioId    = $_SESSION['usuario_id'] ?? null;
  $usuarioEmail = $_SESSION['email']      ?? null;
  if ($usuarioId) {
    $st = $pdo->prepare('SELECT nome FROM usuarios WHERE id=:id LIMIT 1');
    $st->execute([':id'=>$usuarioId]);
  } elseif ($usuarioEmail) {
    $st = $pdo->prepare('SELECT nome FROM usuarios WHERE email=:e LIMIT 1');
    $st->execute([':e'=>$usuarioEmail]);
  }
  if (!empty($st) && ($r=$st->fetch(PDO::FETCH_ASSOC))) {
    $nomeUsuario = $r['nome'] ?? null;
    if ($nomeUsuario) $_SESSION['nome'] = $nomeUsuario;
  }
}

$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoSessao  = strtolower($_SESSION['cargo'] ?? 'coordenador');
$cargoLabel   = ucfirst($cargoSessao);

// -----------------------------------------------------------------------------
// FOTO DO USUÁRIO (cache por dono + fallback + normalização via foto_public_url)
// -----------------------------------------------------------------------------
$usuarioId   = (int)($_SESSION['usuario_id'] ?? 0);
$ASSETS_BASE = defined('ASSETS_URL') ? ASSETS_URL : '../../assets';
$FOTO_DEFAULT = $ASSETS_BASE . '/perfil_padrao.png';

// garante que cache de foto pertence ao usuário atual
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

// normaliza para URL pública (sempre com fallback)
if (function_exists('foto_public_url')) {
  $fotoUrlTopo = foto_public_url($fotoSessao) ?: $FOTO_DEFAULT;
} else {
  $fotoUrlTopo = $fotoSessao ?: $FOTO_DEFAULT;
}
$fotoUrlMenu = $fotoUrlTopo;

// -----------------------------------------------------------------------------
// POST: adicionar matéria (retorna JSON e encerra)
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  header('Content-Type: application/json; charset=utf-8');
  $materia = trim((string)($_POST['materia'] ?? ''));

  if ($materia !== '') {
    $stmt = $pdo->prepare("INSERT INTO materias (nome) VALUES (:nome)");
    $stmt->execute([':nome' => $materia]);
    echo json_encode(['ok' => true, 'msg' => 'Matéria adicionada com sucesso!']);
  } else {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Nome da matéria não pode ser vazio.']);
  }
  exit;
}
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <title>Painel do Coordenador - Avalia+</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link id="favicon" rel="icon" type="image/png" href="../../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    body{background:#f6f9ff}
    .chip{background:#e9f1ff;border-radius:14px;padding:2px 10px;font-size:.9rem}

    :root{--azul:#1a3a7c;}
    .modal-addprof{display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); align-items:center; justify-content:center; z-index:1500}
    .modal-addprof .box{background:#fff; border-radius:16px; width:980px; max-width:95vw; max-height:85vh; overflow:auto; padding:28px; box-shadow:0 10px 26px rgba(0,0,0,.18)}
    .modal-addprof h2{color:var(--azul); font-size:26px; margin-bottom:16px; border-bottom:2px solid #cfd6e4; padding-bottom:8px}
    .grid-add{display:grid; grid-template-columns: repeat(2, minmax(240px, 1fr)); gap:22px 28px}
    @media (max-width:860px){.grid-add{grid-template-columns:1fr}}
    .input_line,.select_line,.materias-line{width:100%; border:none; outline:none; background:transparent; border-bottom:2px solid var(--azul); padding:10px 6px; font-size:16px; color:var(--azul)}
    .input_line::placeholder{color:var(--azul); opacity:.65}
    .select_line{appearance:none; background-image:url("data:image/svg+xml,%3Csvg fill='gray' height='24' viewBox='0 0 24 24' width='24' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M7 10l5 5 5-5z'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 10px center; background-size:20px}
    .materias-wrap{grid-column:1/-1}
    .mchips{display:flex; flex-wrap:wrap; gap:8px; min-height:44px; align-items:center; color:var(--azul)}
    .chip{background:#e6edf5; color:var(--azul); padding:6px 12px; border-radius:20px; display:flex; align-items:center; font-size:14px}
    .chip span{margin-left:8px; cursor:pointer; font-weight:bold}
    .btn-cadastrar{grid-column:1/-1; justify-self:start; margin-top:6px; height:42px; width:180px; font-size:18px; background:transparent; color:var(--azul); border:2px solid var(--azul); border-radius:25px; cursor:pointer; transition:.25s}
    .btn-cadastrar:hover{background:var(--azul); color:#fff}
    .btn-fechar{position:absolute; top:10px; right:14px; font-size:22px; color:#777; background:transparent; border:none}
    .alert-inline{grid-column:1/-1; padding:10px 12px; border-radius:10px; font-size:14px; display:none}
    .alert-ok{background:#e8f7ef; border:1px solid #b5e2c5; color:#1d6b3a}
    .alert-err{background:#fdeaea; border:1px solid #f1b5b5; color:#7a1f1f}

    /* ======= Modal de Seleção de Matérias ======= */
    .modal-materias { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); align-items:center; justify-content:center; z-index:2500; }
    .modal-materias .modal-content { background:#fff; border-radius:16px; width:720px; max-width:92vw; max-height:80vh; overflow:auto; padding:26px 24px; box-shadow:0 10px 26px rgba(0,0,0,.18); }
    .modal-materias h3 { text-align:center; color:#1a3a7c; margin:0 0 14px; }
    .materia-btn { display:inline-block; background:#e9eef7; color:#1a3a7c; padding:10px 14px; border-radius:20px; margin:8px; cursor:pointer; font-size:13px; user-select:none; }
    .materia-btn.ativo { background:#bcd0ff; }
    .modal-materias .footer { display:flex; justify-content:flex-end; gap:10px; margin-top:16px; }
    .btn-outline { appearance:none; border:1px solid #d7e2ec; background:#f7f9fc; color:#1a3a7c; padding:10px 14px; border-radius:10px; cursor:pointer; font-weight:700; }
    .btn-primary-blue { appearance:none; border:1px solid #1a3a7c; background:#1a3a7c; color:#fff; padding:10px 14px; border-radius:10px; cursor:pointer; font-weight:700; font-size: 13px; font-family: Arial, sans-serif; }

    #matAddMsg.ok { color:#1e7e34; }
    #matAddMsg.err{ color:#d93025; }

    .materias-line.clickable { cursor:pointer; }

    /* Header */
    .header { display:flex; justify-content:space-between; align-items:center; padding:25px 60px; width:100%; z-index:10; position:relative; }
    .header-left { display:flex; align-items:center; gap:15px; }
    .hamburger { font-size:28px; cursor:pointer; color:#1a3a7c; }
    .capelo { width:60px; }
    .foto-perfil{
      width:45px; height:45px; border-radius:50%;
      object-fit:cover; object-position:center;
      display:block; flex-shrink:0; cursor:pointer;
    }

    /* Sidebar */
    .sidebar { position:fixed; top:0; left:-250px; width:250px; height:100%; background-color:#1a3a7c; color:#fff; padding:20px; display:flex; flex-direction:column; transition:left .3s ease; z-index:1000; box-shadow:4px 0 15px rgba(0,0,0,.3); }
    .sidebar.active { left:0; }
    .sidebar-header { display:flex; align-items:center; gap:10px; margin-bottom:40px; }
    .sidebar-header .close-btn { font-size:28px; cursor:pointer; }
    .sidebar-header img { height:28px; object-fit:contain; }
    .sidebar a { color:#fff; text-decoration:none; font-size:18px; margin:5px 0; padding:10px; border-radius:8px; transition:background .2s; }
    .sidebar a:hover { background-color:rgba(255,255,255,.2); }
    .sidebar .logout { margin-top:auto; display:flex; align-items:center; gap:10px; font-size:18px; cursor:pointer; color:#fff; padding:10px; border-radius:8px; transition:background .2s; }
    .sidebar .logout i { font-size:20px; }
    .sidebar .logout:hover { background-color:rgba(255,255,255,.2); }

    /* Tabelas / layout */
    .tabela-container { margin:20px 10% 0 10%; background:transparent; border-radius:12px; padding:20px; }
    .tabs-custom { display:flex; gap:20px; border-bottom:2px solid #ccc; margin-bottom:10px; }
    .tab-link { background:none; border:none; font-size:16px; padding:8px 0; cursor:pointer; color:#7a8ba0; position:relative; }
    .tab-link.active { color:#1a3a7c; font-weight:600; }
    .tab-link.active::after { content:''; position:absolute; bottom:-2px; left:0; width:100%; height:2px; background:#1a3a7c; }
    .tab-content { display:none; }
    .tab-content.active { display:block; }

    .tabela-dados { width:100%; border-collapse:collapse; }
    .tabela-dados th { text-align:left; padding:12px; color:#1a3a7c; font-weight:500; }
    .tabela-dados td { padding:12px; color:#333; border-top:1px solid #eee; }
    .tabela-dados tr:hover { background:#e6efff; }
    .text-end { text-align:right; }
    .text-center { text-align:center; }

    .tabela-actions { display:flex; justify-content:space-between; align-items:center; width:100%; margin-top:10px; }
    .busca-wrap { display:flex; align-items:center; background:#e6efff; border-radius:8px; padding:6px 10px; width:320px; }
    .busca-wrap i { color:#1a3a7c; margin-right:8px; }
    .busca-wrap input { border:none; outline:none; flex:1; background:transparent; font-size:15px; color:#1a3a7c; }

    .acoes-wrap { display:flex; gap:10px; }
    .btn-acao { background:#e6efff; border:none; padding:6px 12px; border-radius:6px; color:#1a3a7c; cursor:pointer; font-size:14px; display:flex; align-items:center; gap:5px; }
    .btn-acao:hover { background:#d2e0ff; }
    .btn-adicionar-prof { background:#12337b; color:#fff; border:2px solid #12337b; border-radius:6px; padding:6px 12px; font-size:14px; cursor:pointer; display:flex; align-items:center; gap:5px; transition:background .25s; }
    .btn-adicionar-prof:hover { background:#0f275b; }

    /* Menu lateral do perfil */
    .menu-perfil { position:fixed; top:0; right:-400px; width:350px; height:100vh; background:#f8f9fb; box-shadow:-4px 0 15px rgba(0,0,0,.2); display:flex; flex-direction:column; align-items:center; padding:30px 20px; transition:right .3s ease; z-index:2000; }
    .menu-perfil.active { right:0; }
    .menu-perfil .close-btn { position:absolute; top:15px; left:15px; font-size:22px; color:gray; cursor:pointer; }
    .menu-perfil .foto-grande { width:120px; height:120px; border-radius:50%; object-fit:cover; margin-bottom:15px; background:#1a3a7c; margin-top:40px; }
    .menu-perfil .nome-usuario { font-size:18px; color:#223; margin-bottom:4px; }
    .menu-perfil .cargo { font-size:13px; color:#7a8ba0; margin-bottom:10px; }
    .menu-perfil .btn-editar { border:2px solid #1a3a7c; border-radius:20px; padding:6px 20px; background-color:transparent; color:#1a3a7c; cursor:pointer; margin-bottom:30px; transition:.2s; }
    .menu-perfil .btn-editar:hover { background:#1a3a7c; color:#fff; }
    .menu-perfil .calendario { width:100%; margin:20px 0; text-align:center; }
    .menu-perfil .calendario table { width:100%; border-collapse:collapse; color:#7a8ba0; }
    .menu-perfil .calendario th, .menu-perfil .calendario td { padding:6px; font-size:14px; }
    .menu-perfil .calendario h3 { color:#7a8ba0; margin-bottom:10px; text-align:center; font-size:19px; }
    .menu-perfil .calendario td.hoje { background-color:#1a3a7c; color:#fff; border-radius:50%; font-weight:bold; text-align:center; width:22px; height:22px; line-height:22px; margin:auto; }
  </style>
</head>
<body>

  <!-- Sidebar -->
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <i class="fas fa-bars close-btn" id="closeSidebar"></i>
      <img src="<?= htmlspecialchars($ASSETS_BASE, ENT_QUOTES, 'UTF-8') ?>/logo_menu.png" alt="Avalia+">
    </div>
    <a href="../inicio.php">Início</a>
    <?php if ($cargoSessao !== 'professor'): ?>
      <a href="../coordenador/painel.php">Painel Coordenador</a>
    <?php endif; ?>
    <a href="../comousar.php">Como Usar</a>
    <a href="../termosdeuso.php">Termos de Uso</a>
    <a href="../logout.php" class="logout" id="logoutBtn"><i class="fas fa-door-open"></i> Logout</a>
  </div>

  <!-- Header -->
  <div class="header">
    <div class="header-left">
      <i class="fas fa-bars hamburger" id="hamburger"></i>
      <img class="capelo" src="<?= htmlspecialchars($ASSETS_BASE, ENT_QUOTES, 'UTF-8') ?>/capelo_azul.png" alt="Ícone formatura">
    </div>
    <!-- Avatar dinâmico com fallback -->
    <img class="foto-perfil" id="perfilBtn"
         src="<?= htmlspecialchars($fotoUrlTopo, ENT_QUOTES, 'UTF-8') ?>"
         alt="Perfil" width="45" height="45"
         onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT, ENT_QUOTES, 'UTF-8') ?>'">
  </div>

  <!-- Menu lateral do perfil -->
  <div class="menu-perfil" id="menuPerfil">
    <i class="fas fa-times close-btn" id="closePerfil"></i>
    <img class="foto-grande"
         src="<?= htmlspecialchars($fotoUrlMenu, ENT_QUOTES, 'UTF-8') ?>"
         alt="Perfil"
         onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT, ENT_QUOTES, 'UTF-8') ?>'">
    <p class="nome-usuario"><?= htmlspecialchars($primeiroNome) ?></p>
    <p class="cargo"><?= htmlspecialchars($cargoLabel) ?></p>
    <button class="btn-editar" onclick="window.location.href='../editar_perfil.php'">Editar</button>
    <div class="calendario" id="calendario"></div>
  </div>

  <!-- Conteúdo -->
  <div class="tabela-container">
    <div class="tabs-header">
      <div class="tabs-custom">
        <button class="tab-link active" data-tab="prof">Professor</button>
        <button class="tab-link" data-tab="mat">Matéria</button>
      </div>
    </div>

    <div class="tabela-actions">
      <div class="busca-wrap">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInputTab" placeholder="Pesquise por professor ou matéria">
      </div>
      <div class="acoes-wrap">
        <button class="btn-adicionar-prof" id="btnAbrirAddProf" type="button">Adicionar Professor</button>
      </div>
    </div>

    <div id="tab-prof" class="tab-content active">
      <table class="tabela-dados">
        <thead>
          <tr>
            <th>Nome</th>
            <th>Email</th>
            <th>Escola</th>
            <th class="text-end">Ações</th>
          </tr>
        </thead>
        <tbody id="tbodyGestaoProf">
          <tr><td colspan="4">Carregando...</td></tr>
        </tbody>
      </table>
    </div>

    <div id="tab-mat" class="tab-content">
      <table class="tabela-dados">
        <thead>
          <tr>
            <th>Matéria</th>
            <th class="text-center">Qtd de provas</th>
            <th class="text-end">Ações</th>
          </tr>
        </thead>
        <tbody id="tbodyMat">
          <tr><td colspan="3">Carregando...</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal: Cadastrar Professor -->
  <div class="modal-addprof" id="modalAddProf">
    <div class="box position-relative">
      <button class="btn-fechar" id="btnFecharAddProf" aria-label="Fechar">&times;</button>
      <h2>Cadastrar Professor</h2>

      <form id="formAddProf" class="grid-add">
        <input type="hidden" name="csrf" value="<?=$csrf?>">
        <input type="hidden" name="materias" id="ap_materiasHidden" value="">

        <div><input class="input_line" type="text" name="nome" placeholder="Nome Completo" required></div>
        <div><input class="input_line" type="email" name="email" placeholder="Email" required></div>
        <div><input class="input_line" type="text" name="escola" placeholder="Escola" required></div>
        <div><input class="input_line" type="password" name="senha" placeholder="Senha (mín. 6)" minlength="6" required></div>

        <div class="materias-wrap">
          <div class="materias-line mchips clickable" id="ap_materiasSelecionadas">
            Matérias (clique para selecionar)
          </div>
        </div>

        <div class="alert-inline alert-err" id="ap_alertErr"></div>
        <div class="alert-inline alert-ok"  id="ap_alertOk"></div>

        <button class="btn-cadastrar" type="submit">Cadastrar</button>
      </form>
    </div>
  </div>

  <!-- Modal: Seleção de Matérias -->
  <div class="modal-materias" id="ap_modalMaterias">
    <div class="modal-content">
      <h3>Matérias</h3>
      <div id="matListaMaterias"><!-- chips via JS --></div>
      <hr style="margin:16px 0; border:none; border-top:1px solid #e8edf5;">

      <div class="add-nova">
        <label for="matNovoNome" style="display:block; font-weight:700; color:#1a3a7c; margin-bottom:6px;">
          Adicionar nova matéria
        </label>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <input type="text" id="matNovoNome" placeholder="Ex.: Redação"
                 style="flex:1; min-width:220px; border:1px solid #d7e2ec; border-radius:10px; padding:10px;">
          <button type="button" id="matAddBtn" class="btn-primary-blue">Adicionar</button>
        </div>
        <small style="color:#6b7a90; display:block; margin-top:6px;">
          Ao adicionar, a matéria será salva e já ficará selecionada.
        </small>
        <div id="matAddMsg" style="margin-top:8px; font-weight:700;"></div>
      </div>

      <div class="footer" style="margin-top:16px;">
        <button type="button" class="btn-outline" id="matCancelar">Cancelar</button>
        <button type="button" class="btn-primary-blue" id="matAplicar">Aplicar</button>
      </div>
    </div>
  </div>

  <!-- Bootstrap -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

  <script>
  // URLs relativas simples (todos os arquivos no mesmo diretório)
  const URL_GET_PROF      = 'get_professores.php';
  const URL_ADD_PROF      = 'add_professor.php';
  const URL_DEL_PROF      = 'del_professor.php';
  const URL_GET_MATS      = 'get_contagem_materias.php';
  const URL_GET_MATERIAS  = 'get_materias.php';
  const URL_ADD_MATERIA   = 'add_materia.php';
  const URL_DEL_MATERIA   = 'del_materia.php';

  // Ordenação
  let currentSortFieldProf = 'nome';
  let currentSortOrderProf = 'ASC';
  let currentSortFieldMat = 'materia';
  let currentSortOrderMat = 'ASC';

  // Matérias selecionadas (global)
  let materiasSelecionadas = [];

  document.addEventListener('DOMContentLoaded', () => {
    const csrf = "<?= $csrf ?>";

    // q() com tratamento de erro HTTP e try/catch para facilitar debug
    async function q(url, opt){
      // helper fetch that sends cookies and returns parsed JSON or null on error
      try {
        const options = Object.assign({}, opt || {}, { credentials: 'same-origin', headers: Object.assign({'X-Requested-With':'XMLHttpRequest'}, (opt && opt.headers) ? opt.headers : {}) });
        const r = await fetch(url, options);
        if (!r.ok) {
          console.error(`HTTP error ${r.status} when accessing ${url}`);
          // try to extract JSON error message if any
          let txt = await r.text().catch(()=>null);
          try { const j = JSON.parse(txt); console.error('Server JSON error:', j); } catch{}
          return null;
        }
        const text = await r.text();
        try {
          return JSON.parse(text);
        } catch (err) {
          console.error('Failed to parse JSON from', url, 'response text:', text);
          return null;
        }
      } catch (err) {
        console.error('Network error fetching', url, err);
        return null;
      }
    }
    
    async function loadGestaoProf(){
      const searchTerm = document.getElementById('searchInputTab').value.trim();
      let url = URL_GET_PROF + '?';
      const params = new URLSearchParams();
      if (searchTerm) params.append('search', searchTerm);
      params.append('sortField', currentSortFieldProf);
      params.append('sortOrder', currentSortOrderProf);
      url += params.toString();

      const data = await q(url);
      const tb = document.getElementById('tbodyGestaoProf');
      if(!Array.isArray(data) || !data.length){
        tb.innerHTML = '<tr><td colspan="4">Nenhum professor.</td></tr>';
        return;
      }
      tb.innerHTML = data.map(p=>`
        <tr>
          <td>${p.nome ?? ''}</td>
          <td>${p.email ?? ''}</td>
          <td>${p.escola ?? ''}</td>
          <td class="text-end">
            <button class="btn btn-outline-danger btn-sm" onclick="delProf(${p.id})">Excluir</button>
          </td>
        </tr>`).join('');
    }

    async function loadMat() {
      const searchTerm = document.getElementById('searchInputTab').value.trim();
      let url = URL_GET_MATS + '?';
      const params = new URLSearchParams();
      if (searchTerm) params.append('search', searchTerm);
      params.append('sortField', currentSortFieldMat);
      params.append('sortOrder', currentSortOrderMat);
      url += params.toString();

      const data = await q(url);
      const tb = document.getElementById('tbodyMat');
      if (!Array.isArray(data) || !data.length) {
        tb.innerHTML = '<tr><td colspan="3">Sem dados.</td></tr>';
        return;
      }
      tb.innerHTML = data.map(m => `
        <tr>
          <td>${m.materia}</td>
          <td class="text-center fw-semibold">${m.qtd}</td>
          <td class="text-end">
            ${m.id ? `<button class="btn btn-outline-danger btn-sm" onclick="delMat(${m.id})">
            <i class="fas fa-trash"></i> Excluir</button>` : ''}
          </td>
        </tr>
      `).join('');
    }

    // Pesquisa
    const searchInput = document.getElementById('searchInputTab');
    searchInput.addEventListener('input', () => {
      const activeTab = document.querySelector('.tab-link.active').dataset.tab;
      if (activeTab === 'prof') loadGestaoProf(); else loadMat();
    });

    // ====== Seleção de matérias ======
    const ap_mSel   = document.getElementById('ap_materiasSelecionadas');
    const ap_hidden = document.getElementById('ap_materiasHidden');
    const ap_modal  = document.getElementById('ap_modalMaterias');
    const listaDiv  = document.getElementById('matListaMaterias');

    function renderChips(){
      ap_mSel.innerHTML = '';
      materiasSelecionadas.forEach(m => {
        const chip = document.createElement('div');
        chip.className = 'chip';
        chip.innerHTML = `${m} <span>&times;</span>`;
        chip.querySelector('span').addEventListener('click', (ev) => {
          ev.stopPropagation();
          materiasSelecionadas = materiasSelecionadas.filter(x => x !== m);
          listaDiv.querySelectorAll('.materia-btn').forEach(btn => {
            if(btn.textContent.trim() === m) btn.classList.remove('ativo');
          });
          renderChips();
        });
        ap_mSel.appendChild(chip);
      });
      if(materiasSelecionadas.length === 0) ap_mSel.textContent = 'Matérias (clique para selecionar)';
      ap_hidden.value = materiasSelecionadas.join(', ');
    }

    function chipMateria(nome){
      const d = document.createElement('div');
      d.className = 'materia-btn';
      d.textContent = nome;
      if(materiasSelecionadas.includes(nome)) d.classList.add('ativo');

      d.addEventListener('click', () => {
        d.classList.toggle('ativo');
        const materia = d.textContent.trim();
        if(d.classList.contains('ativo')){
          if(!materiasSelecionadas.includes(materia)) materiasSelecionadas.push(materia);
        } else {
          materiasSelecionadas = materiasSelecionadas.filter(x => x !== materia);
        }
        renderChips();
      });
      return d;
    }

    async function carregarMaterias(){
      listaDiv.innerHTML = 'Carregando...';
      try{
        const r = await fetch(URL_GET_MATERIAS, { cache: 'no-store' });
        if(!r.ok) throw new Error('HTTP ' + r.status);
        const arr = await r.json();
        const nomes = (arr || []).map(x => x.materia || x.nome || x.nome_materia || x).filter(Boolean);
        listaDiv.innerHTML = '';
        if(!nomes.length){ listaDiv.innerHTML = '<div>Nenhuma matéria encontrada.</div>'; return; }
        nomes.forEach(nome => listaDiv.appendChild(chipMateria(nome)));
      } catch(e){
        console.error(e);
        listaDiv.innerHTML = '<div>Erro ao carregar matérias.</div>';
      }
    }

    ap_mSel.addEventListener('click', () => { ap_modal.style.display = 'flex'; carregarMaterias(); });
    ap_modal.addEventListener('click', (e) => { if(e.target === ap_modal) ap_modal.style.display = 'none'; });
    document.getElementById('matCancelar')?.addEventListener('click', () => { ap_modal.style.display = 'none'; });
    document.getElementById('matAplicar')?.addEventListener('click', () => { renderChips(); ap_modal.style.display = 'none'; });

    // Adicionar nova matéria
    document.getElementById('matAddBtn')?.addEventListener('click', async () => {
      const addMsg = document.getElementById('matAddMsg');
      const inpNovo = document.getElementById('matNovoNome');
      addMsg.textContent = ''; addMsg.className = '';
      const nome = (inpNovo.value || '').trim();
      if(!nome){ addMsg.textContent = 'Informe um nome.'; addMsg.className = 'err'; return; }

      const btnAdd = document.getElementById('matAddBtn'); btnAdd.disabled = true;
      try{
        const fd = new FormData(); fd.append('materia', nome);
        const r = await fetch(URL_ADD_MATERIA, { method: 'POST', body: fd });
        const j = await r.json().catch(() => ({}));
        if(j?.ok){
          addMsg.textContent = 'Matéria adicionada!'; addMsg.className = 'ok';
          if(!materiasSelecionadas.includes(nome)) materiasSelecionadas.push(nome);
          inpNovo.value = '';
          await carregarMaterias();
          renderChips();
        } else {
          addMsg.textContent = j?.msg || 'Não foi possível adicionar.'; addMsg.className = 'err';
        }
      } catch(err){
        console.error(err);
        addMsg.textContent = 'Erro de rede ao adicionar.'; addMsg.className = 'err';
      } finally { btnAdd.disabled = false; }
    });

    // Form cadastro professor
    const ap_form = document.getElementById('formAddProf');
    const ap_alertErr = document.getElementById('ap_alertErr');
    const ap_alertOk = document.getElementById('ap_alertOk');

    ap_form.addEventListener('submit', async (e) => {
      e.preventDefault();
      ap_alertErr.style.display = 'none'; ap_alertOk.style.display = 'none';

      const fd = new FormData(ap_form);
      const nome  = (fd.get('nome') || '').trim();
      const email = (fd.get('email') || '').trim();
      const escola = (fd.get('escola') || '').trim();
      const senha = (fd.get('senha') || '');
      const materias = (document.getElementById('ap_materiasHidden').value || '').trim();

      let erros = [];
      if(!nome) erros.push('Informe o nome.');
      if(!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) erros.push('E-mail inválido.');
      if(!escola) erros.push('Informe a escola.');
      if(!senha || senha.length < 6) erros.push('Senha deve ter ao menos 6 caracteres.');
      if(!materias) erros.push('Selecione ao menos uma matéria.');

      if(erros.length){
        ap_alertErr.textContent = erros.join(' ');
        ap_alertErr.style.display = 'block';
        return;
      }

      fd.set('cargo', 'Professor');
      fd.set('materias', materias);

      const r = await fetch(URL_ADD_PROF, { method: 'POST', body: fd });
      let j; try{ j = await r.json(); } catch { j = { ok:false, msg:'Resposta inválida do servidor.' }; }

      if(j.ok){
        ap_alertOk.textContent = 'Professor cadastrado com sucesso!';
        ap_alertOk.style.display = 'block';
        ap_form.reset();
        materiasSelecionadas = [];
        renderChips();
        setTimeout(() => { modalAddProf.style.display = 'none'; }, 700);
        loadGestaoProf();
      } else {
        ap_alertErr.textContent = j.msg || 'Erro ao salvar.';
        ap_alertErr.style.display = 'block';
      }
    });

    // Modal add prof
    const modalAddProf = document.getElementById('modalAddProf');
    const btnAbrir = document.getElementById('btnAbrirAddProf');
    const btnFechar = document.getElementById('btnFecharAddProf');

    btnAbrir?.addEventListener('click', (e) => { e.preventDefault(); modalAddProf.style.display = 'flex'; });
    btnFechar?.addEventListener('click', (e) => { e.preventDefault(); modalAddProf.style.display = 'none'; });
    modalAddProf?.addEventListener('click', (e) => { if(e.target === modalAddProf) modalAddProf.style.display = 'none'; });

    // Tabs
    document.querySelectorAll(".tab-link").forEach(btn => {
      btn.addEventListener("click", () => {
        document.querySelectorAll(".tab-link").forEach(b => b.classList.remove("active"));
        document.querySelectorAll(".tab-content").forEach(c => c.classList.remove("active"));

        btn.classList.add("active");
        const tabId = "tab-" + btn.dataset.tab;
        document.getElementById(tabId).classList.add("active");

        if (tabId === "tab-prof") {
          document.getElementById('btnAbrirAddProf').style.display = 'inline-block';
          loadGestaoProf();
        } else {
          document.getElementById('btnAbrirAddProf').style.display = 'none';
          loadMat();
        }
      });
    });

    // Inicial
    loadGestaoProf();
    loadMat();
  });

  // Utilitários / exclusão
  async function jsonOrText(res) {
    const text = await res.text();
    try { return JSON.parse(text); } catch { return { ok:false, msg:'Resposta não-JSON do servidor', raw:text, status:res.status }; }
  }

  window.delProf = async function(id){
    if(!(await confirmDialog({
      title: 'Excluir professor',
      message: 'Confirmar exclusão do professor? Esta ação não pode ser desfeita.',
      okText: 'Excluir',
      danger: true,
    }))) return;

    const fd = new FormData();
    fd.append('id', id);
    fd.append('csrf', "<?= $csrf ?>");

    try {
      const res = await fetch(URL_DEL_PROF, { method:'POST', body: fd });
      const j = await jsonOrText(res);
      if (j.ok) {
        // recarrega a lista atual respeitando filtros
        const searchTerm = document.getElementById('searchInputTab').value.trim();
        let url = URL_GET_PROF + '?';
        const params = new URLSearchParams();
        if (searchTerm) params.append('search', searchTerm);
        params.append('sortField', currentSortFieldProf);
        params.append('sortOrder', currentSortOrderProf);
        url += params.toString();

        const data = await fetch(url).then(r => r.json());
        const tb = document.getElementById('tbodyGestaoProf');
        if(!Array.isArray(data) || !data.length){
          tb.innerHTML = '<tr><td colspan="4">Nenhum professor.</td></tr>';
          return;
        }
        tb.innerHTML = data.map(p=>`
          <tr>
            <td>${p.nome ?? ''}</td>
            <td>${p.email ?? ''}</td>
            <td>${p.escola ?? ''}</td>
            <td class="text-end">
              <button class="btn btn-outline-danger btn-sm" onclick="delProf(${p.id})">Excluir</button>
            </td>
          </tr>`).join('');
        return;
      }
      if (j.raw) {
        console.error('Resposta não-JSON de del_professor.php:', j.raw);
        alert(`Falha ao excluir (HTTP ${j.status}). Verifique se a sessão está ativa e se você tem permissão.`);
        return;
      }
      alert(j.msg || 'Não foi possível excluir.');
    } catch (err) {
      alert('Falha na requisição: ' + err.message);
    }
  };

  window.delMat = async function(id) {
    if(!(await confirmDialog({
      title: 'Excluir matéria',
      message: 'Tem certeza que deseja excluir esta matéria?',
      okText: 'Excluir',
      danger: true
    }))) return;

    const fd = new FormData();
    fd.append("id", id);
    fd.append("csrf", "<?= $csrf ?>");
    try {
      const res = await fetch(URL_DEL_MATERIA, { method: "POST", body: fd });
      const j = await res.json();
      if (j.ok) {
        const searchTerm = document.getElementById('searchInputTab').value.trim();
        let url = URL_GET_MATS + '?';
        const params = new URLSearchParams();
        if (searchTerm) params.append('search', searchTerm);
        params.append('sortField', currentSortFieldMat);
        params.append('sortOrder', currentSortOrderMat);
        url += params.toString();

        const data = await fetch(url).then(r => r.json());
        const tb = document.getElementById('tbodyMat');
        if (!Array.isArray(data) || !data.length) {
          tb.innerHTML = '<tr><td colspan="3">Sem dados.</td></tr>';
          return;
        }
        tb.innerHTML = data.map(m => `
          <tr>
            <td>${m.materia}</td>
            <td class="text-center fw-semibold">${m.qtd}</td>
            <td class="text-end">
              ${m.id ? `<button class="btn btn-outline-danger btn-sm" onclick="delMat(${m.id})">
              <i class="fas fa-trash"></i> Excluir</button>` : ''}
            </td>
          </tr>
        `).join('');
        return;
      }
      alert(j.msg || "Não foi possível excluir.");
    } catch (err) {
      alert("Falha na requisição: " + err.message);
    }
  };

  // Sidebar & perfil
  const hamburger = document.getElementById('hamburger');
  const closeSidebar = document.getElementById('closeSidebar');
  const sidebar = document.getElementById('sidebar');
  hamburger.addEventListener('click', () => sidebar.classList.add('active'));
  closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));
  document.addEventListener('click', (e) => { if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) sidebar.classList.remove('active'); });

  const perfilBtn = document.getElementById('perfilBtn');
  const menuPerfil = document.getElementById('menuPerfil');
  const closePerfil = document.getElementById('closePerfil');
  perfilBtn.addEventListener('click', (e) => { e.stopPropagation(); menuPerfil.classList.toggle('active'); });
  closePerfil.addEventListener('click', () => { menuPerfil.classList.remove('active'); });
  document.addEventListener('click', (e) => { if (!menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) menuPerfil.classList.remove('active'); });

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

  /**
   * Modal de confirmação estilizado (Promise-based) com Bootstrap
   */
  function confirmDialog({
    title = 'Confirmação',
    message = 'Deseja continuar?',
    okText = 'OK',
    danger = false,
    rememberKey = null,
    backdrop = true,
    keyboard = true
  } = {}) {
    return new Promise((resolve) => {
      const el = document.getElementById('confirmModal');
      const modal = new bootstrap.Modal(el, { backdrop, keyboard });

      const titleEl      = document.getElementById('confirmTitle');
      const msgEl        = document.getElementById('confirmMessage');
      const okBtn        = document.getElementById('confirmOkBtn');
      const rememberWrap = document.getElementById('confirmRememberWrap');
      const dontAsk      = document.getElementById('confirmDontAsk');

      rememberWrap.style.display = rememberKey ? '' : 'none';
      dontAsk.checked = false;

      if (rememberKey && localStorage.getItem(rememberKey) === '1') {
        resolve(true); return;
      }

      titleEl.textContent = title;
      msgEl.textContent   = message;

      okBtn.className = 'btn ' + (danger ? 'btn-danger' : 'btn-primary');
      okBtn.innerHTML = (danger ? '<i class="fas fa-trash"></i> ' : '') + (okText || 'OK');

      const onHide = () => { cleanup(); resolve(false); };
      const onOk   = () => { cleanup(); resolve(true); modal.hide(); };

      function cleanup() {
        el.removeEventListener('hidden.bs.modal', onHide);
        okBtn.removeEventListener('click', onOk);
      }

      el.addEventListener('hidden.bs.modal', onHide, { once: true });
      okBtn.addEventListener('click', onOk, { once: true });

      modal.show();
      setTimeout(() => okBtn.focus(), 150);
    });
  }
  </script>

  <!-- Modal de Confirmação Genérico -->
  <div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title" id="confirmTitle">Confirmar exclusão</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>

        <div class="modal-body">
          <p id="confirmMessage" class="mb-3">Tem certeza que deseja excluir?</p>
          <div class="form-check" id="confirmRememberWrap" style="display:none;">
            <input class="form-check-input" type="checkbox" id="confirmDontAsk">
            <label class="form-check-label" for="confirmDontAsk">Não perguntar novamente hoje</label>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="button" id="confirmOkBtn" class="btn btn-danger"><i class="fas fa-trash"></i> Excluir</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    function updateFavicon() {
      const favicon = document.getElementById("favicon");
      if (window.matchMedia("(prefers-color-scheme: dark)").matches) {
        favicon.href = "../../assets/logo_navegador_branco.png"; // Ícone branco para tema escuro
      } else {
        favicon.href = "../../assets/logo_navegador.png"; // Ícone normal para tema claro
      }
    }

    // Atualiza no carregamento da página
    updateFavicon();

    // Atualiza quando o usuário mudar o tema do sistema/navegador
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", updateFavicon);
  </script>
</body>
</html>