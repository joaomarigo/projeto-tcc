<?php
session_start();
require_once __DIR__ . '/config.php'; // $pdo

/* --------- CAMINHOS DAS LOGOS (ajuste conforme seu projeto) --------- */
$logoEtec   = '../assets/etec.png';
$logoAvalia = '../assets/avalia.png';

/* ---------------- Sessão / nome ---------------- */
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');
$nomeUsuario = $_SESSION['nome'] ?? null;
if (!$nomeUsuario) {
  $usuarioId    = $_SESSION['usuario_id'] ?? null;
  $usuarioEmail = $_SESSION['email']      ?? null;
  $stmt = null;
  if ($usuarioId) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $usuarioId]);
  } elseif ($usuarioEmail) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $usuarioEmail]);
  }
  if ($stmt && ($row = $stmt->fetch(PDO::FETCH_ASSOC))) {
    $nomeUsuario = $row['nome'] ?? null;
    if ($nomeUsuario) $_SESSION['nome'] = $nomeUsuario;
  }
}
$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';

/* ---------------- ID obrigatório ---------------- */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* ---------------- POST (salvar título/tema/descrição/apoios) ---------------- */
$salvou = false; $erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = isset($_POST['id']) ? (int)$_POST['id'] : $id;

  $titulo    = trim($_POST['titulo'] ?? '');
  $tema      = trim($_POST['tema'] ?? '');
  $descricao = trim($_POST['descricao'] ?? '');
  $curso     = trim($_POST['curso'] ?? '');
  $apoios    = $_POST['apoios'] ?? '';
  
  if ($titulo === '') {
    $erro = 'O título é obrigatório.';
  } else {
    try {
      // Valida se apoios é um JSON válido
      $apoiosArray = json_decode($apoios, true);
      if (json_last_error() !== JSON_ERROR_NONE) {
        $apoiosArray = [];
      }
      
      // Salva todos os campos incluindo apoios
      $stmtUp = $pdo->prepare("UPDATE redacoes
                               SET titulo=:titulo, tema=:tema, descricao=:descricao, 
                                   curso=:curso, apoios=:apoios, atualizado_em=NOW()
                               WHERE id=:id");
      $stmtUp->execute([
        ':titulo'    => $titulo,
        ':tema'      => $tema ?: null,
        ':descricao' => $descricao ?: null,
        ':curso'     => $curso ?: null,
        ':apoios'    => json_encode($apoiosArray, JSON_UNESCAPED_UNICODE),
        ':id'        => $id
      ]);
      $salvou = true;
    } catch (PDOException $e) {
      $erro = 'Erro ao salvar alterações.';
    }
  }
}

/* ---------------- Se não houver id válido -> redireciona ---------------- */
if ($id <= 0) { header('Location: redacoes.php'); exit; }

/* ---------------- Buscar dados atuais ---------------- */
$stmtR = $pdo->prepare("SELECT id, COALESCE(titulo,'') titulo, COALESCE(tema,'') tema,
                               COALESCE(descricao,'') descricao, COALESCE(curso,'') curso, 
                               COALESCE(apoios,'') apoios, criado_em, atualizado_em
                        FROM redacoes WHERE id=:id LIMIT 1");
$stmtR->execute([':id'=>$id]);
$red = $stmtR->fetch(PDO::FETCH_ASSOC);
if (!$red) { header('Location: redacoes.php'); exit; }

/* ---------------- Decodificar apoios salvos ---------------- */
$apoiosSalvos = [];
if (!empty($red['apoios'])) {
  $apoiosDecoded = json_decode($red['apoios'], true);
  if (json_last_error() === JSON_ERROR_NONE && is_array($apoiosDecoded)) {
    $apoiosSalvos = $apoiosDecoded;
  }
}

/* ---------------- Valores de prova ---------------- */
$formulario_titulo = $red['titulo'] ?: 'Redação';
$curso_padrao      = $red['curso'] ?: 'Técnico em SECRETARIADO';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <title><?= htmlspecialchars($formulario_titulo) ?> - Editar Redação</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet" />
<style>
    :root{
      --azul:#1c3b5a; --cinza:#f2f2f2; --tinta:#333; --borda:#e6e6e6;
      --page-content-height: 271mm;
    }
    *{box-sizing:border-box}
    html,body{margin:0;padding:0;font-family:Inter,system-ui,Arial,sans-serif;color:var(--tinta);background:var(--cinza)}
    .wrapper{max-width:900px;margin:40px auto;padding:32px;background:#fff;border-radius:12px;box-shadow:0 4px 16px rgba(0,0,0,.06)}

    header.prova{
      display:flex; align-items:center; gap:16px;
      margin-bottom:18px; padding-bottom:12px; border-bottom:2px solid var(--borda);
    }
    .logo{height:48px; width:auto; object-fit:contain; flex:0 0 auto}
    .titulo-centro{
      flex:1; text-align:center; font-weight:800; font-size:24px; color:#0f172a;
      padding:8px 18px; border:1px solid #e5e7eb; border-radius:12px;
    }

    .sub{display:flex;justify-content:center}
    .campo{display:flex;gap:8px;align-items:center;border:1px solid var(--borda);border-radius:10px;padding:10px 12px;background:#fff}
    .linha-info{display:grid;grid-template-columns:1.2fr .8fr .8fr;gap:12px;margin:14px 0 6px}
    .campo label{white-space:nowrap;font-weight:600;color:#222}
    .campo input{border:0;outline:0;width:100%;font-size:15px;padding:6px 0;background:transparent}
    .linha-nome{margin-top:8px}
    .campo-nome{display:flex;gap:8px;align-items:center;border:1px solid var(--borda);border-radius:10px;padding:10px 12px}

    .bloco{margin-top:22px;border:1px solid var(--borda);border-radius:12px;padding:18px 18px 10px}
    .bloco h3{margin:0 0 10px;font-size:18px;color:var(--azul);font-weight:800}

    .linha-editar{display:grid;grid-template-columns:1fr;gap:12px;margin:8px 0}
    .label{font-size:13px;color:#6b7280}
    .input_text{width:100%;padding:10px;border:1px solid var(--borda);border-radius:10px;font-size:15px}

    .apoios{margin-top:22px;border:2px dashed #cfd8e3;border-radius:12px;padding:18px;background:linear-gradient(0deg,#fafcff,#ffffff)}
    .apoios .head{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin:6px 0 16px}
    .apoio{border:1px solid #dfe7f0;border-radius:12px;padding:12px 12px;margin:12px 0;background:#fff}
    .apoio .row{display:flex;gap:8px;align-items:center;margin-bottom:8px;flex-wrap:wrap}
    .apoio input[type="text"]{flex:1;border:1px solid var(--borda);border-radius:8px;padding:8px 10px}
    .apoio textarea{width:100%;border:1px solid var(--borda);border-radius:8px;padding:10px;min-height:120px;resize:vertical}
    .imgs{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;margin-top:10px}
    .imgbox{position:relative;border:1px solid #e5e7eb;border-radius:10px;padding:6px;background:#fafafa}
    .imgbox img{width:100%;height:180px;object-fit:contain;display:block;background:#fff;border-radius:8px}
    .caption{width:100%;margin-top:6px;border:1px solid #e5e7eb;border-radius:8px;padding:6px 8px;font-size:12px}
    .img-actions{display:flex;gap:6px;margin-top:6px;justify-content:flex-end}
    .uphide{display:none}

    .btn{appearance:none;border:1px solid #23405a;background:#23405a;color:#fff;padding:10px 14px;border-radius:10px;cursor:pointer;font-weight:700;transition:transform .15s ease, box-shadow .15s ease; display:inline-flex; align-items:center; gap:8px}
    .btn:hover{transform:translateY(-2px);box-shadow:0 10px 18px rgba(0,0,0,.08)}
    .btn-outline{background:#fff;color:#23405a;border:1px solid #23405a}
    .btn-ghost{background:transparent;border-color:#d7e2ec;color:#23405a}
    .btn-sm{padding:6px 10px;font-size:12px;border-radius:8px}

    .btn-remove{background:#e63946;color:#fff;border:none;border-radius:8px;padding:6px 12px;font-size:13px;font-weight:600;cursor:pointer;transition:background .2s ease, transform .15s ease}
    .btn-remove:hover{background:#c92d3a;transform:translateY(-1px)}

    .actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:16px}
    .flash{padding:10px 14px;border-radius:10px;font-size:14px;margin:0 0 14px}
    .flash.err{background:#fff2f2;color:#9b1c1c;border:1px solid #f3c0c0}
    .notify{position:fixed;top:20px;right:20px;background:#4CAF50;color:#fff;padding:12px 20px;border-radius:8px;box-shadow:0 8px 20px rgba(0,0,0,.15);z-index:2500;font-size:14px}

    .modal-backdrop{position:fixed;inset:0;background:rgba(2,6,23,0.6);display:none;align-items:center;justify-content:center;z-index:4000}
    .modal-backdrop.show{display:flex}
    .modal{width:100%;max-width:520px;background:#fff;border-radius:12px;padding:18px;box-shadow:0 20px 60px rgba(2,6,23,0.4);}
    .modal h4{margin:0 0 8px;font-size:18px;color:#0f172a}
    .modal p{margin:0 0 14px;color:#475569}
    .modal .modal-actions{display:flex;gap:10px;justify-content:flex-end}
    .btn-cancel{background:#fff;color:#23405a;border:1px solid #d1d5db;padding:8px 12px;border-radius:8px}
    .btn-confirm{background:#e63946;color:#fff;border:none;padding:8px 12px;border-radius:8px}

    @page{ size:A4; margin:12mm 12mm 14mm 12mm; }

    .page{
      break-before: page;
      display:flex;
      flex-direction:column;
      min-height: auto;
      margin-top: 18px;
    }

   .logo { height: 80px !important; }

    .folha-top{display:grid;grid-template-columns:2fr 1fr;gap:12px;margin:6px 0 10px}
    .folha-top .fx{border:1px solid #bbb;border-radius:8px;padding:10px;font-size:14px}

    .linhas-wrap{ position: relative; display:block; }
    .linhas{
      list-style:none; margin:0; padding:0;
      border:1px solid #bbb; border-radius:10px; overflow:hidden;
    }
    .linhas li{
      height:22px; border-bottom:1px solid #cfcfcf; padding:0 10px;
    }
    .linhas li:last-child{ border-bottom:0; }

    .campo-preencher{ display:flex; align-items:center; gap:8px; }
    .linha-flex{ flex:1; height:1.2em; border-bottom:1px solid #cfcfcf; }
    .linha-data{ display:flex; align-items:flex-end; gap:6px; flex:1; }
    .linha-data .traco{ height:1.2em; border-bottom:1px solid #cfcfcf; flex:0 0 14mm; }
    .linha-data .dd, .linha-data .mm{ flex-basis:12mm; }
    .linha-data .aaaa{ flex-basis:22mm; }
    .linha-data .sep{ opacity:.6; transform:translateY(-1px); }

    .campo.curso{justify-content:center}
    .curso_input{border:0;outline:0;width:100%;font-weight:700;font-size:16px;color:#23405a;text-align:center;background:transparent}

    .btn-salvar{
      background:#2e7d32; border:none; color:#fff; font-weight:700;
      padding:10px 18px; border-radius:12px; cursor:pointer; font-size:15px;
    }
    .btn-salvar:hover{ background:#256528; }

    @media print{
      html,body{ margin:0 !important; padding:0 !important; background:#fff; }
      .wrapper{box-shadow:none;margin:0;padding:0;border-radius:0}

      .btn, .btn-remove, .actions, .head, .linha-editar, .controles, .controles *,
      .img-actions, input[type=file],
      .notify, [role="alert"], .toast, .snackbar, .notification,
      .iziToast, .swal2-container, .tippy-box { display:none !important }

      .apoio input[type="text"], .apoio textarea, .campo input, .campo-nome input{border:0 !important}
      .apoio, .imgbox { break-inside: avoid; page-break-inside: avoid; }
      h3, h4 { break-after:avoid; }
      a[href]:after{content:""}

      .page{ 
        min-height: var(--page-content-height);
        max-height: var(--page-content-height);
        margin-top:0 !important;
        overflow:hidden;
      }

      .folha-redacao{ break-before: page; page-break-after: always; }
      .folha-rascunho{ break-before: page; }

      .linhas-wrap{ position:relative; display:flex; flex:1; }
      .linhas{
        display:grid !important;
        grid-template-rows: repeat(30, 1fr) !important;
        width:100%;
        position:relative;
        overflow:hidden;
        border-radius:10px;
      }
      .linhas li{
        height:auto !important; min-height:0 !important; padding:0 10px !important;
        border-bottom:1px solid #cfcfcf !important;
      }
      .linhas li:last-child{ border-bottom:0 !important; }

      .folha-rascunho .linhas::before{
        content:'RASCUNHO';
        position:absolute;
        inset:8mm;
        display:flex; align-items:center; justify-content:center;
        font-weight:900; text-transform:uppercase; letter-spacing:.08em;
        transform: rotate(-53deg) scale(.95);
        font-size:45mm;
        color:#000; opacity:0.10;
        pointer-events:none; line-height:1; white-space:nowrap;
      }
    }

    .toast { position: fixed; top: 20px; right: 20px; max-width: 360px; display: grid; grid-template-columns: auto 1fr; align-items: center; gap: 10px; padding: 12px 14px; border-radius: 12px; border: 1px solid transparent; box-shadow: 0 18px 40px rgba(0,0,0,.18); background: #fff; color: #111; z-index: 3000; transform: translateX(120%); opacity: 0; pointer-events: none; }
    .toast.show { animation: toast-in .35s ease forwards, toast-stay var(--stay, 2.2s) linear 0.35s, toast-out .35s ease forwards calc(var(--stay, 2.2s) + .35s); }
    @keyframes toast-in { from { transform: translateX(120%); opacity: 0; } to { transform: translateX(0%); opacity: 1; } }
    @keyframes toast-out { from { transform: translateX(0%); opacity: 1; } to { transform: translateX(120%); opacity: 0; } }
    .toast.success { border-color: #c9ead3; background: #f3fbf6; }
    .toast.error   { border-color: #f2c6c1; background: #fff6f5; }
    .toast-icon { width: 28px; height: 28px; border-radius: 50%; color: #fff; font-weight: 900; display: grid; place-items: center; flex: 0 0 28px; background: #1e7e34; }
    .toast.error .toast-icon { background: #d93025; }
    .toast-text { font-weight: 700; line-height: 1.25; }
    .toast-sub  { font-weight: 500; font-size: 12px; color: #475569; margin-top: 2px; }
  </style>
</head>
<body>
  <div class="wrapper">

    <header class="prova">
      <img src="<?= htmlspecialchars($logoEtec) ?>" class="logo" alt="Etec">
      <div class="titulo-centro"><?= htmlspecialchars($formulario_titulo) ?></div>
      <img src="<?= htmlspecialchars($logoAvalia) ?>" class="logo" alt="Avalia+">
    </header>

    <div class="sub" style="width:100%">
      <div class="campo curso" style="width:100%;max-width:520px;margin:0 auto;">
        <label for="curso" style="white-space:nowrap">CURSO:</label>
        <input id="curso" class="curso_input" type="text" placeholder="Digite o nome do curso" value="<?= htmlspecialchars($curso_padrao) ?>" />
      </div>
    </div>

    <div class="linha-info">
      <div class="campo campo-preencher">
        <label>Turma:</label>
        <span class="linha-flex"></span>
      </div>

      <div class="campo campo-preencher">
        <label>Data:</label>
        <span class="linha-data">
          <span class="traco dd"></span><span class="sep">/</span>
          <span class="traco mm"></span><span class="sep">/</span>
          <span class="traco aaaa"></span>
        </span>
      </div>

      <div class="campo campo-preencher">
        <label>Sala:</label>
        <span class="linha-flex"></span>
      </div>
    </div>

    <div class="linha-nome">
      <div class="campo-nome"><label>Nome Completo do (a) Aluno (a):</label></div>
    </div>

    <?php if ($erro): ?><div class="flash err"><?= htmlspecialchars($erro) ?></div><?php endif; ?>

    <form id="form-redacao" method="POST" action="?id=<?= (int)$id ?>" enctype="multipart/form-data" autocomplete="off">
      <input type="hidden" name="id" value="<?= (int)$id ?>">

      <div class="bloco">
        <h3>EDITAR DADOS DA PROPOSTA</h3>
        <div class="linha-editar">
          <label class="label" for="titulo">Título</label>
          <input class="input_text" id="titulo" name="titulo" maxlength="255" required value="<?= htmlspecialchars($red['titulo']) ?>">
          <label class="label" for="tema">Tema (aparece no cabeçalho da proposta)</label>
          <input class="input_text" id="tema" name="tema" maxlength="255" value="<?= htmlspecialchars($red['tema']) ?>">
          <label class="label" for="descricao">Enunciado / Proposta ao aluno</label>
          <textarea class="input_text" id="descricao" name="descricao"><?= htmlspecialchars($red['descricao']) ?></textarea>
        </div>
      </div>
      <input type="hidden" name="curso" id="curso_hidden">
      <input type="hidden" name="apoios" id="apoios_hidden">
      <div class="actions">
        <button type="button" class="btn-salvar" id="btn-salvar">Salvar alterações</button>
        <button type="button" class="btn btn-outline" id="btn-voltar">Voltar</button>
        <button type="button" class="btn btn-outline" id="btn-imprimir" onclick="handlePrint()">Imprimir</button>
      </div>
    </form>

    <section class="bloco">
      <h3>INSTRUÇÕES GERAIS PARA A REDAÇÃO</h3>
      <ol>
        <li>Faça o rascunho no espaço apropriado (quando fornecido).</li>
        <li>Preencha seu nome completo na parte superior desta folha.</li>
        <li>Use <strong>caneta azul ou preta</strong> na folha oficial (até 30 linhas). Não serão aceitas redações a lápis.</li>
        <li>Linhas copiadas de textos motivadores não serão contadas.</li>
        <li>Zeram nota, por exemplo: até 7 linhas (insuficiente), fuga ao tema, identificação no corpo do texto, ou texto desconectado do tema.</li>
        <li>É proibido o uso de dispositivos eletrônicos durante a prova.</li>
        <li>Mantenha silêncio. Em caso de dúvida, chame o professor.</li>
        <li>Saída permitida apenas após o tempo mínimo estabelecido.</li>
        <li>Ao terminar, entregue todas as folhas (oficial e rascunho, se houver).</li>
      </ol>
    </section>

    <section class="bloco">
      <h3>PROPOSTA DE REDAÇÃO</h3>
      <p><strong>Tema:</strong> <span id="tema_print"><?= htmlspecialchars($red['tema'] ?: '—') ?></span></p>
      <p id="descricao_print" style="white-space:pre-wrap"><?= htmlspecialchars($red['descricao'] ?: '—') ?></p>
    </section>

    <section class="apoios" id="area-apoios">
      <h4 style="text-align:center;margin:0;color:#2a3a4a;font-size:18px">Textos de apoio</h4>
      <div class="head">
        <button type="button" class="btn" onclick="adicionarApoio()">Adicionar texto de apoio</button>
      </div>
      <div id="lista-apoios"></div>
    </section>

    <section class="page folha-redacao">
      <header class="prova">
        <img src="<?= htmlspecialchars($logoEtec) ?>" class="logo" alt="Etec">
        <div class="titulo-centro">FOLHA DE REDAÇÃO</div>
        <img src="<?= htmlspecialchars($logoAvalia) ?>" class="logo" alt="Avalia+">
      </header>

      <div class="folha-top" style="margin-top:6px">
        <div class="fx"><strong>Nome do(a) aluno(a):</strong></div>
        <div class="fx"><strong>Série / Turma:</strong></div>
      </div>

      <div class="linhas-wrap">
        <ol class="linhas">
          <?php for($i=1;$i<=30;$i++): ?><li></li><?php endfor; ?>
        </ol>
      </div>
    </section>

    <section class="page folha-rascunho">
      <header class="prova">
        <img src="<?= htmlspecialchars($logoEtec) ?>" class="logo" alt="Etec">
        <div class="titulo-centro">FOLHA DE RASCUNHO</div>
        <img src="<?= htmlspecialchars($logoAvalia) ?>" class="logo" alt="Avalia+">
      </header>

      <div class="folha-top" style="margin-top:6px">
        <div class="fx"><strong>Nome do(a) aluno(a):</strong></div>
        <div class="fx"><strong>Série / Turma:</strong></div>
      </div>

      <div class="linhas-wrap">
        <ol class="linhas">
          <?php for($i=1;$i<=30;$i++): ?><li></li><?php endfor; ?>
        </ol>
      </div>
    </section>

  </div>

  <div id="appToast" class="toast" aria-live="polite" aria-atomic="true" style="display:none">
    <div class="toast-icon">✓</div>
    <div>
      <div class="toast-text" id="toastTitle">Salvo</div>
      <div class="toast-sub" id="toastSub"></div>
    </div>
  </div>

  <div id="confirmBackModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" role="document">
      <h4>Você tem alterações não salvas</h4>
      <p>Existem alterações nesse formulário que não foram salvas. Deseja voltar sem salvar? Você perderá as alterações.</p>
      <div class="modal-actions">
        <button class="btn-cancel" id="modal-cancel">Cancelar</button>
        <button class="btn-confirm" id="modal-confirm">Voltar sem salvar</button>
      </div>
    </div>
  </div>

  <script>
    // Apoios salvos do banco de dados
    const apoiosSalvos = <?= json_encode($apoiosSalvos, JSON_UNESCAPED_UNICODE) ?>;

    function showToast(type = 'success', title = 'Salvo', sub = '', staySeconds = 2.2) {
      const el = document.getElementById('appToast');
      const t = document.getElementById('toastTitle');
      const subT = document.getElementById('toastSub');
      if (!el || !t || !subT) return;
      el.style.display = '';
      el.classList.remove('success','error','show');
      if (type === 'error') { el.classList.add('error'); el.querySelector('.toast-icon').textContent = '!'; }
      else { el.classList.add('success'); el.querySelector('.toast-icon').textContent = '✓'; }
      t.textContent = title || '';
      subT.textContent = sub || '';
      el.style.setProperty('--stay', `${staySeconds}s`);
      void el.offsetWidth;
      el.classList.add('show');
    }

    let formAlterado = false;
    const form = document.getElementById('form-redacao');
    const watchedSelector = 'input, textarea, select';

    function markAlterado(){ formAlterado = true; }
    document.querySelectorAll(watchedSelector).forEach(el=> el.addEventListener('input', markAlterado));
    document.querySelectorAll(watchedSelector).forEach(el=> el.addEventListener('change', markAlterado));

    function markAlteradoOnApoioChanges(){ formAlterado = true; }

    document.getElementById('btn-salvar').addEventListener('click', function(e) {
      e.preventDefault();
      if (!form.reportValidity()) return;

      var curso = document.getElementById('curso').value;
      document.getElementById('curso_hidden').value = curso;

      var apoios = [];
      document.querySelectorAll('#lista-apoios .apoio').forEach(function(card) {
        var titulo = card.querySelector('input[type="text"]').value;
        var texto = card.querySelector('textarea').value;
        var imagens = [];
        card.querySelectorAll('.imgbox').forEach(function(imgbox) {
          var src = imgbox.querySelector('img').src;
          var legenda = imgbox.querySelector('.caption').value;
          imagens.push({src: src, legenda: legenda});
        });
        apoios.push({titulo: titulo, texto: texto, imagens: imagens});
      });
      document.getElementById('apoios_hidden').value = JSON.stringify(apoios);

      formAlterado = false;
      form.submit();
    });

    const btnVoltar = document.getElementById('btn-voltar');
    const modal = document.getElementById('confirmBackModal');
    const modalCancel = document.getElementById('modal-cancel');
    const modalConfirm = document.getElementById('modal-confirm');

    function showConfirmBack(){
      modal.setAttribute('aria-hidden','false');
      modal.classList.add('show');
      modalCancel.focus();
    }
    function hideConfirmBack(){
      modal.setAttribute('aria-hidden','true');
      modal.classList.remove('show');
      btnVoltar.focus();
    }

    btnVoltar.addEventListener('click', function(e){
      e.preventDefault();
      if (formAlterado) {
        showConfirmBack();
      } else {
        window.location.href = 'redacoes.php';
      }
    });

    modalCancel.addEventListener('click', function(){ hideConfirmBack(); });
    modalConfirm.addEventListener('click', function(){
      window.location.href = 'redacoes.php';
    });

    window.addEventListener('keydown', function(e){
      if (e.key === 'Escape' && modal.classList.contains('show')) hideConfirmBack();
    });

    const inputTema = document.getElementById('tema');
    const inputDesc = document.getElementById('descricao');
    const temaPrint = document.getElementById('tema_print');
    const descPrint = document.getElementById('descricao_print');
    if (inputTema) inputTema.addEventListener('input', () => { temaPrint.textContent = inputTema.value || '—'; markAlterado(); });
    if (inputDesc) inputDesc.addEventListener('input', () => { descPrint.textContent = inputDesc.value || '—'; markAlterado(); });

    const listaApoios = document.getElementById('lista-apoios');

    function escapeHtml(s){ return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m])); }

    function readAndResizeImage(file, maxW=1000, maxH=1400){
      return new Promise((resolve, reject)=>{
        const img = new Image(), fr = new FileReader();
        fr.onload = e => { img.src = e.target.result; };
        fr.onerror = reject;
        img.onload = () => {
          let w = img.width, h = img.height, ratio = Math.min(maxW/w, maxH/h, 1);
          w = Math.round(w*ratio); h = Math.round(h*ratio);
          const cv = document.createElement('canvas'); cv.width=w; cv.height=h;
          cv.getContext('2d').drawImage(img,0,0,w,h);
          resolve(cv.toDataURL('image/jpeg', .9));
        };
        fr.readAsDataURL(file);
      });
    }

    function makeImageBox(src, legenda=''){
      const box = document.createElement('div');
      box.className = 'imgbox';
      box.innerHTML = `
        <img src="${src}" alt="Imagem de apoio">
        <input type="text" class="caption" placeholder="Legenda da imagem (opcional)" value="${escapeHtml(legenda)}">
        <div class="img-actions">
          <button type="button" class="btn-remove btn-sm" onclick="removerImagem(this)">Remover</button>
        </div>`;
      box.querySelector('.caption')?.addEventListener('input', markAlteradoOnApoioChanges);
      return box;
    }

    function removerImagem(btn){ 
      const box = btn.closest('.imgbox'); 
      if (box) { 
        box.remove(); 
        markAlteradoOnApoioChanges(); 
      } 
    }

    function blocoApoio(titulo='', texto='', imagens=[]){
      const wrap = document.createElement('div'); 
      wrap.className = 'apoio';
      const uid = 'up_' + Math.random().toString(36).slice(2);
      wrap.innerHTML = `
        <div class="row">
          <label style="font-weight:700;color:#20364f">Título:</label>
          <input type="text" placeholder="Ex.: Texto I / Artigo / Reportagem..." value="${escapeHtml(titulo)}">
          <button type="button" class="btn btn-outline" onclick="removerApoio(this)" style="border-color:#e63946;color:#e63946">Remover</button>
        </div>
        <textarea placeholder="Cole aqui o texto de apoio...">${escapeHtml(texto)}</textarea>
        <div class="row">
          <input id="${uid}" class="uphide" type="file" accept="image/*" multiple>
          <button type="button" class="btn btn-outline" onclick="document.getElementById('${uid}').click()">Adicionar imagem</button>
        </div>
        <div class="imgs"></div>`;
      
      const inputFile = wrap.querySelector('#'+uid);
      const grid = wrap.querySelector('.imgs');
      
      // Adicionar imagens salvas
      if (imagens && imagens.length > 0) {
        imagens.forEach(img => {
          grid.appendChild(makeImageBox(img.src, img.legenda || ''));
        });
      }
      
      inputFile.addEventListener('change', async (e)=>{
        const files = Array.from(e.target.files||[]);
        for (const f of files){ 
          if (!/^image\//.test(f.type)) continue;
          const dataUrl = await readAndResizeImage(f, 1000, 1400); 
          grid.appendChild(makeImageBox(dataUrl)); 
          markAlteradoOnApoioChanges(); 
        }
        inputFile.value = '';
      });

      wrap.addEventListener('dragover', ev=>{ev.preventDefault(); wrap.style.background='#f8fbff';});
      wrap.addEventListener('dragleave', ()=>{wrap.style.background='#fff';});
      wrap.addEventListener('drop', async ev=>{
        ev.preventDefault(); wrap.style.background='#fff';
        const files = Array.from(ev.dataTransfer.files||[]);
        for (const f of files){ 
          if (!/^image\//.test(f.type)) continue;
          const dataUrl = await readAndResizeImage(f, 1000, 1400); 
          wrap.querySelector('.imgs').appendChild(makeImageBox(dataUrl)); 
          markAlteradoOnApoioChanges(); 
        }
      });

      wrap.querySelector('input[type="text"]').addEventListener('input', markAlteradoOnApoioChanges);
      wrap.querySelector('textarea').addEventListener('input', markAlteradoOnApoioChanges);
      return wrap;
    }

    function adicionarApoio(){ 
      const el = blocoApoio(); 
      listaApoios.appendChild(el); 
      el.scrollIntoView({behavior:'smooth', block:'center'}); 
      markAlteradoOnApoioChanges(); 
    }

    function removerApoio(btn){ 
      const bloco = btn.closest('.apoio'); 
      if (bloco) { 
        bloco.remove(); 
        markAlteradoOnApoioChanges(); 
      } 
    }

    // Carregar apoios salvos do banco de dados
    window.addEventListener('DOMContentLoaded', function(){
      if (apoiosSalvos && apoiosSalvos.length > 0) {
        apoiosSalvos.forEach(apoio => {
          const el = blocoApoio(apoio.titulo || '', apoio.texto || '', apoio.imagens || []);
          listaApoios.appendChild(el);
        });
      }

      <?php if ($salvou): ?>
        showToast('success','Salvo','Alterações gravadas com sucesso',2.5);
      <?php endif; ?>
      <?php if ($erro): ?>
        showToast('error','Erro','<?= addslashes($erro) ?>',4.0);
      <?php endif; ?>
    });

    // Persistir curso
    (function(){
      const key = 'curso_red_' + <?= (int)$id ?>;
      const inputCurso = document.getElementById('curso');
      if (inputCurso){
        inputCurso.addEventListener('input', ()=>{
          markAlterado();
        });
      }
    })();

    let _printsBackup = null;
    function prepareApoiosForPrint(){
      _printsBackup = [];
      document.querySelectorAll('.apoio').forEach(card=>{
        const titleInput = card.querySelector('input[type="text"]');
        const txtArea    = card.querySelector('textarea');
        _printsBackup.push({card, title:titleInput?titleInput.value:'', text:txtArea?txtArea.value:''});
        if (titleInput){
          const d=document.createElement('div'); 
          d.className='print-title'; 
          d.style.cssText='font-weight:700;margin-bottom:6px;color:#0f172a'; 
          d.textContent=titleInput.value||'—'; 
          titleInput.replaceWith(d);
        }
        if (txtArea){
          const p=document.createElement('div'); 
          p.className='print-text'; 
          p.textContent=txtArea.value||'—'; 
          txtArea.replaceWith(p);
        }
      });
      document.querySelectorAll('.imgbox .caption').forEach(inp=>{
        const d=document.createElement('div'); 
        d.className='print-caption'; 
        d.textContent=inp.value||''; 
        inp.replaceWith(d);
      });
      purgeNotifications();
    }

    function restoreApoiosAfterPrint(){
      if (!_printsBackup) return;
      _printsBackup.forEach(({card,title,text})=>{
        const titleDiv = card.querySelector('.print-title');
        if (titleDiv){
          const i=document.createElement('input'); 
          i.type='text'; 
          i.value=title; 
          i.placeholder='Ex.: Texto I / Artigo / Reportagem...';
          i.style.border='1px solid var(--borda)'; 
          i.style.borderRadius='8px'; 
          i.style.padding='8px 10px'; 
          titleDiv.replaceWith(i);
          i.addEventListener('input', markAlteradoOnApoioChanges);
        }
        const textDiv = card.querySelector('.print-text');
        if (textDiv){
          const ta=document.createElement('textarea'); 
          ta.value=text; 
          ta.style.minHeight='120px';
          ta.style.border='1px solid var(--borda)'; 
          ta.style.borderRadius='8px'; 
          ta.style.padding='10px'; 
          textDiv.replaceWith(ta);
          ta.addEventListener('input', markAlteradoOnApoioChanges);
        }
      });
      document.querySelectorAll('.imgbox .print-caption').forEach(div=>{
        const i=document.createElement('input'); 
        i.type='text'; 
        i.className='caption'; 
        i.placeholder='Legenda da imagem (opcional)'; 
        i.value=div.textContent||''; 
        div.replaceWith(i);
        i.addEventListener('input', markAlteradoOnApoioChanges);
      });
      _printsBackup = null;
    }

    function purgeNotifications(){
      const sels = ['.notify','[role="alert"]','.toast','.snackbar','.notification','.iziToast','.swal2-container','.tippy-box'];
      document.querySelectorAll(sels.join(',')).forEach(el=>{ try{ el.remove(); }catch(e){} });
    }

    function handlePrint(){
      prepareApoiosForPrint();
      const poll = setInterval(()=>{ purgeNotifications(); }, 200);
      const end = ()=>{ clearInterval(poll); restoreApoiosAfterPrint(); };
      if ('onafterprint' in window){
        const once = ()=>{ window.removeEventListener('afterprint', once); end(); };
        window.addEventListener('afterprint', once);
      } else {
        setTimeout(end, 1000);
      }
      window.print();
    }

    if ('onbeforeprint' in window){
      window.onbeforeprint = ()=>{ prepareApoiosForPrint(); purgeNotifications(); };
      window.onafterprint  = restoreApoiosAfterPrint;
    } else {
      window.addEventListener('keydown', (e)=>{
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p'){
          e.preventDefault();
          handlePrint();
        }
      });
    }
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