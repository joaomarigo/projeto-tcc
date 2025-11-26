<?php
// ---------- BOOTSTRAP PHP ----------
include_once __DIR__ . '/config.php';

// Captura o id do formulário (se vier por GET)
$id = $_GET['id'] ?? null;

// Valores padrão do cabeçalho
$formulario_titulo = '1º SEMESTRE DE 2025';
$curso_padrao      = '';
$turma_padrao      = '';

// Se existe id, tenta buscar o título salvo no banco
if ($id) {
  $stmt = $pdo->prepare("SELECT titulo FROM formularios WHERE id = :id");
  $stmt->execute([':id' => $id]);
  if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $formulario_titulo = $row['titulo'] ?: $formulario_titulo;
  }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <title><?= htmlspecialchars($formulario_titulo) ?></title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <meta name="viewport" content="width=device-width, initial-scale=1" />

  <!-- Fonte Inter -->
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet" />

  <style>
/* =======================
   VARIÁVEIS E RESET BASE
   ======================= */
:root {
  --azul: #1c3b5a;
  --cinza: #f2f2f2;
  --tinta: #333;
  --borda: #e6e6e6;
  --realce: #eef3f8;

  --azul-btn: #1A3A7C;
  --vermelho: #d93025;
  --verde:   #1e7e34;

  --img-h: 260px;
  --img-radius: 12px;
}
* { box-sizing: border-box; max-width: 100%; }
html, body { margin: 0; padding: 0; font-family: Inter, system-ui, Arial, sans-serif; color: var(--tinta); background: var(--cinza); }

.wrapper { max-width: 900px; margin: 40px auto; padding: 32px; background: #fff; border-radius: 12px; box-shadow: 0 4px 16px rgba(0,0,0,.06); }

.top-cantos { position: relative; height: 0; }
.top-cantos img { position: absolute; top: -16px; width: 120px; height: auto; }
.top-cantos .esq { left: -12px; }
.top-cantos .dir { right: -12px; }

header.prova { text-align: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px solid var(--borda); }
.titulo-edit { border: 1px solid var(--borda); border-radius: 10px; padding: 10px 12px; font-size: 24px; font-weight: 800; color: #111; text-align: center; width: 100%; max-width: 560px; margin: 0 auto 8px; }

.sub { display: flex; flex-wrap: wrap; gap: 16px; justify-content: center; color: #444; font-weight: 600; }
.campo-inline { display: flex; align-items: center; gap: 8px; flex-wrap: nowrap; border: 1px solid var(--borda); border-radius: 10px; padding: 8px 12px; background: #fff; }
.campo-inline label { font-weight: 700; color: #20364f; }
.campo-inline input { border: 0; outline: 0; background: transparent; font-weight: 700; width: 100%; min-width: 0; }
.curso-bloco { width: auto; max-width: 100%; margin: 0 auto; }
.campo-inline input#curso { width: auto; min-width: 120px; font-size: 18px; }

.linha-info { display: grid; grid-template-columns: 1.2fr .8fr .8fr; gap: 12px; margin: 18px 0 6px; }
.campo { display: flex; gap: 8px; align-items: center; border: 1px solid var(--borda); border-radius: 10px; padding: 10px 12px; }
.campo label { white-space: nowrap; font-weight: 600; color: #222; }
.campo input { border: 0; outline: 0; width: 100%; font-size: 15px; padding: 6px 0; background: transparent; }

.linha-nome { margin-top: 8px; }
.campo-nome { display: flex; gap: 8px; align-items: center; border: 1px solid var(--borda); border-radius: 10px; padding: 10px 12px; }
.campo-nome input { border: 0; outline: 0; width: 100%; font-size: 16px; padding: 6px 0; }

.bloco { margin-top: 28px; border: 1px solid var(--borda); border-radius: 12px; padding: 18px 18px 8px; }
.bloco h3 { margin: 0 0 10px; font-size: 18px; color: var(--azul); font-weight: 800; letter-spacing: .3px; }
.bloco ol, .bloco ul { margin: 0 0 12px 18px; padding-left: 16px; }
.bloco li { margin: 8px 0; line-height: 1.5; }

.tags { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px; }
.tag { display: inline-flex; align-items: center; gap: 6px; background: #eef3f8; color: #19344f; border: 1px solid #d7e2ec; border-radius: 999px; padding: 6px 10px; font-weight: 600; }
.tag .tag-x { appearance: none; border: 0; background: #e6edf6; color: #1b2f49; width: 20px; height: 20px; border-radius: 50%; font-weight: 800; cursor: pointer; line-height: 20px; display: inline-flex; align-items: center; justify-content: center; padding: 0; }
.tag .tag-x:hover { background: #d7e6f5; }

.questoes { margin-top: 28px; border: 2px dashed #cfd8e3; border-radius: 12px; padding: 18px; background: linear-gradient(0deg, #fafcff, #ffffff); position: relative; break-before: page; page-break-before: always; }
.questoes .top-acoes { display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; margin: 10px 0 18px; }

#lista-questoes{ display: grid; grid-auto-flow: row; grid-template-columns: repeat(2, minmax(0, 1fr)); grid-auto-rows: auto; gap: 14px; position: relative; min-height: 1px; }
#lista-questoes::after { content: ""; position: absolute; top: 0; bottom: 0; left: 50%; width: 0; border-left: 1px solid #e6e6e6; display: none; pointer-events: none; }
#lista-questoes.tem-questoes::after { display: block; }
@media (max-width: 720px) { #lista-questoes { grid-auto-flow: row; grid-template-columns: 1fr; grid-auto-rows: auto; } }

.questao { border: 1px solid #dfe7f0; border-radius: 12px; padding: 14px 16px; background: #fff; overflow: hidden; }
.questao-head { display: flex; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.badge-num { background: var(--realce); border: 1px solid #d7e2ec; color: #19344f; font-weight: 800; border-radius: 8px; padding: 6px 10px; flex: 0 0 120px; width: 120px; text-align: center; white-space: nowrap; }

.enunciado { width: 100%; min-height: 44px; padding: 10px 12px; font-size: 15px; border: 1px solid var(--borda); border-radius: 10px; resize: none; overflow: hidden; margin: 8px 0; }

.alternativas { margin-top: 8px; }
.alternativas .alt { display: grid; grid-template-columns: auto 1fr; align-items: center; gap: 8px; margin: 8px 0; }
.alternativas .alt .letra { font-weight: 800; background: #f7fafc; border: 1px solid #e6eef6; padding: 6px 10px; border-radius: 999px; min-width: 40px; text-align: center; cursor: pointer; user-select: none; transition: background .15s, color .15s, border-color .15s; }
.alternativas .alt.sel .letra { background: var(--azul-btn); color: #fff; border-color: var(--azul-btn); }

.alternativas .alt .alt-texto { flex: 1; border: 1px solid var(--borda); border-radius: 8px; padding: 8px 10px; width: 100%; display: block; min-height: 38px; line-height: 1.4; resize: none; overflow: hidden; white-space: pre-wrap; word-break: break-word; font-family: inherit; font-size: 15px; }
.alternativas .alt input[type="radio"] { display: none; }

.controles { margin-left: auto; display: flex; gap: 8px; align-items: center; }
.btn { appearance: none; border: 1px solid #23405a; background: #23405a; color: #fff; padding: 10px 14px; border-radius: 10px; cursor: pointer; font-weight: 700; transition: transform .15s ease, box-shadow .15s ease; white-space: nowrap; }
.btn:hover { transform: translateY(-2px); box-shadow: 0 10px 18px rgba(0,0,0,.08); }
.btn-add { background: var(--azul-btn); border-color: var(--azul-btn); }
#btnSelecionarMaterias { background: var(--azul-btn); border-color: var(--azul-btn); }
.btn-remove { background: var(--vermelho); border-color: var(--vermelho); }
.btn-save   { background: var(--verde);   border-color: var(--verde); }
.btn-ghost  { background: transparent; border-color: #d7e2ec; color: #23405a; }

.btn-download { padding: 8px 10px; display: flex; align-items: center; justify-content: center; }
.btn-download .icon-download { width: 20px; height: 20px; display: block; }

footer { margin-top: 26px; text-align: center; color: #6b7785; font-size: 13px; }

.gabarito { display: grid; grid-template-columns: 1fr; gap: 12px; break-before: page; page-break-before: always; }
.gabarito h3 { margin: 0 0 12px; font-size: 18px; color: var(--azul); font-weight: 800; }
.gabarito-grid { display: grid; grid-auto-flow: column; grid-template-rows: repeat(var(--gab-rows, 35), auto); row-gap: 12px; column-gap: 16px; align-items: start; }
.gab-item { border: 1px solid #e6eaf0; border-radius: 10px; padding: 10px 12px; display: flex; align-items: center; gap: 10px; }
.gab-num { font-weight: 800; color: #19344f; }
.gab-bubbles { display: flex; gap: 8px; margin-left: 4px; }
.bubble { width: 28px; height: 28px; border: 2px solid #9fb4ca; border-radius: 50%; display: flex; align-items: center; justify-content: center; user-select: none; font-weight: 800; pointer-events: none; }

.img-tools { display: flex; align-items: center; gap: 8px; margin: 8px 0; }
.btn-clip { display: inline-flex; align-items: center; gap: 8px; }
.btn-clip .clip { font-size: 16px; }
.img-box[hidden] { display: none !important; }
.img-box { width: 100%; display: grid; justify-items: center; gap: 8px; margin: 6px 0 10px; }
.q-img { width: 100%; height: var(--img-h); object-fit: contain; border-radius: var(--img-radius); border: 1px solid #e6eaf0; background: #f9fbff; }
.img-remove { align-self: start; }

.capelo-print{ display:none; }
.print-only { display: none; }
.logo-print { height: 38px; width: auto; }

/* =========================
   ESTILOS DE IMPRESSÃO (A4)
   ========================= */
@media print {
  @page { margin: 20px 8mm 10mm 8mm; }

  html, body { margin: 0 !important; padding: 0 !important; }

  /* ocupa toda a largura útil da página */
  .wrapper{
    max-width: none !important;
    width: auto !important;
    margin: 0 !important;
    padding: 0 !important;
    box-shadow: none !important; border-radius: 0 !important;
  }

  header.prova { margin-top: 0 !important; padding: 0 0 8px 0 !important; border-bottom: 0; }
  header.prova > *:first-child { margin-top: 0 !important; }
  /* logos maiores no print */
  header.prova img.logo-print { height: 80px !important; width: auto !important; } /* CHANGE */
  .top-cantos { display: none !important; }
  .print-only { display: inline-block !important; }

  header.prova .header-line { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 0 !important; }
  header.prova .header-line .titulo-edit { flex: 1 1 auto; max-width: none; margin: 0 !important; }
  .titulo-edit { margin-bottom: 10px !important; } /* separa do curso */ /* CHANGE */
  .sub { margin-top: 8px !important; }             /* CHANGE */

  .questoes{ border: 0 !important; background: transparent !important; padding: 0 !important; margin: 0 !important; }

  /* 2 colunas cheias — SEM LINHA */
  #lista-questoes{
    display: block !important;
    position: relative !important;
    width: 100% !important;
    column-count: 2;
    column-gap: 6mm;
    column-fill: auto !important;        /* FIX: preenche a 1ª coluna até o fim da página antes de usar a 2ª */ /* CHANGE */
    column-rule: none !important;        /* garante que não haja linha divisória */ /* CHANGE */
  }
  #lista-questoes::after{ display:none !important; content:none !important; border:0 !important; } /* CHANGE */

  /* NÃO QUEBRAR QUESTÃO NO MEIO (coluna/página) */
  .questao{
    padding: 10px 8px !important;
    margin-bottom: 6px !important;
    break-inside: avoid-column !important;          /* FIX: mantém o bloco na mesma coluna */ /* CHANGE */
    page-break-inside: avoid !important;            /* FIX */ /* CHANGE */
    -webkit-column-break-inside: avoid !important;  /* FIX para WebKit */ /* CHANGE */
    orphans: 2; widows: 2;
    overflow: visible !important;
  }
  .questao-topo,
  .questao-head,
  .alternativas,
  .alternativas .alt,
  .alternativas .alt .alt-texto{
    break-inside: avoid !important; page-break-inside: avoid !important; -webkit-column-break-inside: avoid !important; /* CHANGE */
  }

  /* estilos enxutos para caber mais */
  .questao-head { margin-bottom: 6px !important; }
  .alternativas .alt { margin: 6px 0 !important; }

  /* remove bordas/fundos no print */
  .questao, .enunciado, .alternativas .alt .letra, .alternativas .alt .alt-texto { border: 0 !important; box-shadow: none !important; background: transparent !important; }
  .badge-num { border: 0 !important; background: transparent !important; }
  .alt.sel .letra, .letra { font-weight: normal !important; color: #333 !important; background: transparent !important; text-shadow: none !important; border-color: #e6eef6 !important; }

  .q-img { width: 100% !important; height: var(--img-h) !important; object-fit: contain !important; }

  /* gabarito compacto */
  .gabarito-grid { display: block !important; column-count: 4; column-gap: 8px; --gab-rows: 25; }
  .gab-item { break-inside: avoid; page-break-inside: avoid; padding: 6px 8px; gap: 6px; margin-bottom: 6px; }
  .gabarito h3 { font-size: 14px; margin-bottom: 6px; }
  .gab-num { font-size: 12px; min-width: 18px; }
  .gab-bubbles { gap: 6px; margin-left: 4px; }
  .bubble { width: 22px; height: 22px; border-width: 1.5px; font-size: 12px; }

  .top-acoes, .controles, .tag .tag-x, .img-tools, .img-remove, #btnSelecionarMaterias, .modal-materias, #appToast { display: none !important; }

  .capelo-print{ display: block !important; position: fixed !important; left: 0; bottom: 0; transform: translate(10mm, -8mm); width: 14mm !important; height: auto !important; z-index: 99999; pointer-events: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}

/* MOBILE (tela) */
@media (max-width: 560px) {
  .questao-head { flex-wrap: wrap; }
  .controles { margin-left: 0; width: 100%; justify-content: flex-end; }
}

/* MODAL / TOAST (tela) */
.exit-modal { position: fixed; inset: 0; background: rgba(17,24,39,.55); backdrop-filter: blur(2px); display: none; align-items: center; justify-content: center; z-index: 2000; padding: 16px; }
.exit-modal.is-open { display: flex; }
.exit-modal .modal-panel { width: min(520px,95vw); background: #fff; border-radius: 14px; border: 1px solid #e5e7eb; box-shadow: 0 25px 60px rgba(0,0,0,.2); overflow: hidden; font-family: Inter,system-ui,Arial,sans-serif; }
.exit-modal .modal-header { padding: 16px 20px; border-bottom: 1px solid #eef2f7; background: linear-gradient(0deg,#ffffff,#f9fbff); }
.exit-modal .modal-title { margin: 0; font-size: 18px; font-weight: 800; color: var(--azul); }
.exit-modal .modal-body { padding: 16px 20px; color: #374151; line-height: 1.5; }
.exit-modal .modal-footer { display: flex; gap: 8px; justify-content: flex-end; padding: 14px 16px; background: #fafafa; border-top: 1px solid #eef2f7; }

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

.modal-materias { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); align-items:center; justify-content:center; z-index:2500; }
.modal-materias .modal-content { background:#fff; border-radius:16px; width:720px; max-width:92vw; max-height:80vh; overflow:auto; padding:26px 24px; box-shadow:0 10px 26px rgba(0,0,0,.18); }
.modal-materias h3 { text-align:center; color:#1a3a7c; margin:0 0 14px; }
.materia-btn { display:inline-block; background:#e9eef7; color:#1a3a7c; padding:10px 18px; border-radius:20px; margin:8px; cursor:pointer; font-size:15px; user-select:none; }
.materia-btn.ativo { background:#bcd0ff; }
.modal-materias .footer { display:flex; justify-content:flex-end; gap:10px; margin-top:16px; }
.btn-outline { appearance:none; border:1px solid #d7e2ec; background:#f7f9fc; color:#1a3a7c; padding:10px 14px; border-radius:10px; cursor:pointer; font-weight:700; }
.btn-primary-blue { appearance:none; border:1px solid #1a3a7c; background:#1a3a7c; color:#fff; padding:10px 14px; border-radius:10px; cursor:pointer; font-weight:700; }
#matAddMsg.ok { color:#1e7e34; }
#matAddMsg.err{ color:#d93025; }

 .toast { 
  position: fixed; top: 20px; right: 20px; max-width: 360px; 
  display: grid; grid-template-columns: auto 1fr; align-items: center; gap: 10px; 
  padding: 12px 14px; border-radius: 12px; border: 1px solid transparent; 
  box-shadow: 0 18px 40px rgba(0,0,0,.18); background: #fff; color: #111; 
  z-index: 3000; transform: translateX(120%); opacity: 0; pointer-events: none; 
}
.toast.show { 
  animation: toast-in .35s ease forwards, toast-stay var(--stay, 2.2s) linear 0.35s, toast-out .35s ease forwards calc(var(--stay, 2.2s) + .35s);
}
@keyframes toast-in { from { transform: translateX(120%); opacity: 0; } to { transform: translateX(0%); opacity: 1; } }
@keyframes toast-out { from { transform: translateX(0%); opacity: 1; } to { transform: translateX(120%); opacity: 0; } }
.toast.success { border-color: #c9ead3; background: #f3fbf6; }
.toast.error   { border-color: #f2c6c1; background: #fff6f5; }
.toast-icon { width: 28px; height: 28px; border-radius: 50%; color: #fff; font-weight: 900; display: grid; place-items: center; flex: 0 0 28px; background: #1e7e34; }
.toast.error .toast-icon { background: #d93025; }
.toast-text { font-weight: 700; line-height: 1.25; }
.toast-sub  { font-weight: 500; font-size: 12px; color: #475569; margin-top: 2px; }

  </style>
</head>
<body data-form-id="<?= htmlspecialchars($id ?? '', ENT_QUOTES) ?>">
  <div class="wrapper">
    <div class="top-cantos">
      <img class="esq" src="../assets/etec.png" alt="Logo esquerda">
      <img class="dir" src="../assets/avalia.png" alt="Logo direita">
    </div>

    <header class="prova">
      <div class="header-line">
        <img class="logo-print print-only" src="../assets/etec.png" alt="Etec">
        <input id="titulo" class="titulo-edit" type="text" value="<?= htmlspecialchars($formulario_titulo) ?>">
        <img class="logo-print print-only" src="../assets/avalia.png" alt="AVALIA+">
      </div>

      <div class="sub">
        <div class="campo-inline curso-bloco">
          <label>CURSO:</label>
          <input id="curso" type="text" value="<?= htmlspecialchars($curso_padrao) ?>">
        </div>
      </div>

      <div class="linha-info">
        <div class="campo">
          <label for="turma">Turma:</label>
          <input id="turma" name="turma" type="text" placeholder="<?= htmlspecialchars($turma_padrao) ?>" disabled />
        </div>
        <div class="campo">
          <label for="data">Data:</label>
          <input id="data" name="data" type="text" placeholder="___/___/_____" disabled />
        </div>
        <div class="campo">
          <label for="sala">Sala:</label>
          <input id="sala" name="sala" type="text" placeholder="____________" disabled />
        </div>
      </div>

      <div class="linha-nome">
        <div class="campo-nome">
          <label for="aluno">Nome Completo do (a) Aluno (a):</label>
          <input id="aluno" name="aluno" type="text" placeholder="" disabled />
        </div>
      </div>
    </header>

    <div class="primeira-pagina">
       <section class="bloco" id="materias">
        <h3>Matérias</h3>
        <div id="tags" class="tags"></div>
        <div style="margin-top:10px;">
          <button id="btnSelecionarMaterias" type="button" class="btn btn-add">Selecionar matérias</button>
        </div>
      </section>

      <section class="bloco" id="instrucoes" contenteditable="true">
        <h3>INSTRUÇÕES GERAIS PARA A REALIZAÇÃO DA PROVA</h3>
        <ol>
          <li>Identificação: preencha seu nome completo na primeira folha de questões e no gabarito.</li>
          <li>A prova é composta por: folhas de questões (total de 70) e folha de gabarito; confira tudo antes de iniciar.</li>
          <li>Leia cuidadosamente cada pergunta e alternativas antes de responder. Não será permitida revisão em caso de uso de corretivo ou rasuras.</li>
          <li>Utilize <strong>caneta azul ou preta</strong> para marcar as respostas no gabarito. Respostas a lápis não serão aceitas.</li>
          <li>É proibido o uso de dispositivos eletrônicos durante a prova (smartwatches, celulares etc.).</li>
          <li>Cada questão objetiva possui 4 alternativas, sendo apenas uma correta.</li>
          <li>Mantenha silêncio durante toda a prova.</li>
          <li>Em caso de dúvida, chame o professor.</li>
          <li><strong>Saída permitida somente após 2 horas</strong> do início.</li>
          <li>Se terminar antes do horário mínimo, permaneça em silêncio até a liberação.</li>
          <li>Reserve tempo suficiente para preencher a folha de gabarito.</li>
          <li>Ao terminar, entregue todas as folhas (questões e gabarito) ao professor.</li>
        </ol>
      </section>
    </div>

    <section class="questoes" id="area-questoes">
      <h4 style="text-align:center;margin:0;color:#2a3a4a;font-size:18px">Questões</h4>

      <div class="top-acoes">
        <button type="button" class="btn btn-add"  onclick="adicionarQuestao()">Adicionar questão</button>
        <button type="button" class="btn btn-save" onclick="salvarAlteracoes()">Salvar alterações</button>
        <button type="button" class="btn btn-ghost" onclick="voltarParaFormularios()">Voltar</button>
        <button type="button" class="btn btn-ghost" onclick="imprimir()">Imprimir</button>
        <button type="button" class="btn btn-ghost" 
  onclick="window.location.href='gabarito.php?id=<?= urlencode($id ?? '') ?>'">
  Ver Gabarito
</button>
      </div>

      <div id="lista-questoes"></div>
    </section>

    <section class="gabarito" id="gabarito">
      <h3>GABARITO</h3>
      <div class="gabarito-grid" id="gabaritoGrid"></div>
    </section>
  </div>

  <!-- Capelo fixo (só na impressão) -->
  <img class="capelo-print" src="../assets/capelo_azul.png" alt="Capelo">

  <!-- Modal: Alterações não salvas -->
  <div id="exitModal" class="exit-modal" role="dialog" aria-modal="true" aria-labelledby="exitTitle" aria-describedby="exitDesc">
    <div class="modal-panel">
      <div class="modal-header"><h3 id="exitTitle" class="modal-title">Alterações não salvas</h3></div>
      <div class="modal-body" id="exitDesc">As alterações feitas <strong>não foram salvas</strong>. O que você deseja fazer?</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-remove" id="exitDiscard">Sair sem salvar</button>
        <button type="button" class="btn btn-save" id="exitSaveLeave">Salvar e sair</button>
        <button type="button" class="btn btn-ghost" id="exitCancel">Cancelar</button>
      </div>
    </div>
  </div>

  <!-- ========= Modal de Seleção de Matérias ========= -->
  <div class="modal-materias" id="matModal">
    <div class="modal-content">
      <h3>Matérias</h3>
      <div id="matListaMaterias"></div>
      <hr style="margin:16px 0; border:none; border-top:1px solid #e8edf5;">
      <div class="footer" style="margin-top:16px;">
        <button type="button" class="btn-outline" id="matCancelar">Cancelar</button>
        <button type="button" class="btn-primary-blue" id="matAplicar">Aplicar</button>
      </div>
    </div>
  </div>

  <div id="appToast" class="toast" aria-live="polite" aria-atomic="true" style="display:none">
  <div class="toast-icon">✓</div>
  <div>
    <div class="toast-text" id="toastTitle">Salvo</div>
    <div class="toast-sub" id="toastSub"></div>
  </div>
</div>


  <!-- ====== Storage por formulário ====== -->
  <script>
    const FORM_ID = document.body.dataset.formId || '0';
    const STORAGE_KEY = `prova_dados_${FORM_ID}`;
    try { localStorage.removeItem('prova_dados'); } catch(e) {}
  </script>

  <script>
    // 🔕 Flag global para suprimir toasts (usada em impressão)
    window.SUPPRESS_TOAST = false;

    function imprimir(){
      try { window.SUPPRESS_TOAST = true; } catch(_) {}
      window.print();
      setTimeout(() => { try { window.SUPPRESS_TOAST = false; } catch(_) {} }, 2000);
    }
    try {
      window.addEventListener('beforeprint', () => { window.SUPPRESS_TOAST = true; });
      window.addEventListener('afterprint',  () => { window.SUPPRESS_TOAST = false; });
      const mql = window.matchMedia && window.matchMedia('print');
      if (mql && typeof mql.addListener === 'function') {
        mql.addListener((mq) => { window.SUPPRESS_TOAST = mq.matches; });
      }
    } catch(_) {}

    // Botão "Baixar": gera um HTML auto-contido com os estilos desta página
    function baixarHTML(){
      const wrapper = document.querySelector('.wrapper');
      if(!wrapper) return;

      const styles = Array.from(document.querySelectorAll('style'))
        .map(s => s.innerHTML).join('\n');

      const title = document.getElementById('titulo')?.value || 'prova';

      const doc =
`<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>${title}</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>${styles}</style>
</head>
<body>${wrapper.outerHTML}</body>
</html>`;

      const blob = new Blob([doc], {type:'text/html;charset=utf-8'});
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = (title || 'prova') + '.html';
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    }
  </script>

  <script>
    const lista = document.getElementById('lista-questoes');
    const gabGrid = document.getElementById('gabaritoGrid');
    let lastSavedSnapshot = null;
    let allowSilentLeave = false;

    function coletarDadosDaTela() {
      return {
        titulo: document.getElementById('titulo').value,
        curso: document.getElementById('curso').value,
        turma: document.getElementById('turma').value,
        data: document.getElementById('data').value,
        sala: document.getElementById('sala').value,
        aluno: document.getElementById('aluno').value,
        instrucoes: document.getElementById('instrucoes').innerHTML,
        materias: Array.from(document.querySelectorAll('#tags .tag')).map(tag => tag.textContent.replace('×', '').trim() ),
        questoes: Array.from(document.querySelectorAll('.questao')).map(q => {
          const imgBox = q.querySelector('.img-box');
          const imgEl = q.querySelector('.q-img');
          const hasImg = imgBox && !imgBox.hasAttribute('hidden') && imgEl?.src;
          return {
            titulo: '', // título removido
            enunciado: q.querySelector('.enunciado').value,
            alternativas: Array.from(q.querySelectorAll('.alt-texto')).map(alt => alt.value),
            imagem: hasImg ? (imgEl.dataset.url || imgEl.src) : null
          }
        })
      };
    }

    function salvarAlteracoesLocal() {
      const dados = coletarDadosDaTela();
      localStorage.setItem(STORAGE_KEY, JSON.stringify(dados));
      lastSavedSnapshot = JSON.stringify(dados);
    }

    function carregarDadosLocal() {
      const dados = localStorage.getItem(STORAGE_KEY);
      if (!dados) return;
      const obj = JSON.parse(dados);

      if (obj.titulo) document.getElementById('titulo').value = obj.titulo;
      if (obj.curso)  document.getElementById('curso').value  = obj.curso;
      if (obj.turma)  document.getElementById('turma').value  = obj.turma;
      if (obj.data)   document.getElementById('data').value   = obj.data;
      if (obj.sala)   document.getElementById('sala').value   = obj.sala;
      if (obj.aluno)  document.getElementById('aluno').value  = obj.aluno;

      if (obj.instrucoes) document.getElementById('instrucoes').innerHTML = obj.instrucoes;

      if (obj.materias && obj.materias.length > 0) {
        const tagsContainer = document.getElementById('tags');
        tagsContainer.innerHTML = '';
        obj.materias.forEach(materia => {
          if (materia.trim()) tagsContainer.appendChild(createTag(materia));
        });
      }

      if (obj.questoes && obj.questoes.length > 0) {
        lista.innerHTML = '';
        obj.questoes.forEach(questaoData => {
          const q = criarBlocoQuestao(
            '', // titulo removido
            questaoData.enunciado || '',
            questaoData.alternativas || ['Alternativa A', 'Alternativa B', 'Alternativa C', 'Alternativa D'],
            questaoData.imagem || null
          );
          lista.appendChild(q);
        });
        renumerarQuestoes();
        construirGabarito();
        sincronizarGabarito();
        atualizarDivisoria?.();
        atualizarGridQuestoes(); // no-op
      }
    }

    function createTag(label){
      const tag = document.createElement('span');
      tag.className = 'tag';
      tag.append(document.createTextNode(label));
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'tag-x';
      btn.setAttribute('aria-label','Remover '+label);
      btn.textContent = '×';
      btn.addEventListener('click', () => tag.remove());
      tag.appendChild(btn);
      return tag;
    }

    // utilitário: auto-resize para qualquer textarea (enunciado/alternativas)
    function autosizeTextarea(el, min=38){
      const apply = () => {
        el.style.height = 'auto';
        const h = Math.max(min, el.scrollHeight);
        el.style.height = h + 'px';
      };
      el.addEventListener('input', apply);
      setTimeout(apply, 0);
    }

    // ==== Questão com imagem via upload (preview + URL do servidor) ====
    function criarBlocoQuestao(
      titulo='',
      enunciado='',
      alternativas=['Alternativa A','Alternativa B','Alternativa C','Alternativa D'],
      imagemUrl=null
    ){
      const el = document.createElement('div');
      el.className = 'questao';
      el.innerHTML = `
        <div class="questao-topo">
          <div class="questao-head">
            <span class="badge-num">Questão <span class="numero">1</span></span>
            <div class="controles">
              <button type="button" class="btn btn-add" onclick="adicionarQuestaoDepois(this)">Adicionar questão</button>
              <button type="button" class="btn btn-remove" onclick="removerQuestao(this)">Remover</button>
            </div>
          </div>
          <textarea class="enunciado" rows="3" placeholder="Descreva o enunciado aqui...">${escapeHtml(enunciado)}</textarea>
        </div>

        <div class="img-tools">
          <button type="button" class="btn btn-ghost btn-clip" onclick="this.nextElementSibling.click()">
            <span class="clip">📎</span> Anexar imagem
          </button>
          <input class="img-input" type="file" accept="image/*" hidden>
        </div>

        <div class="img-box" hidden>
          <img class="q-img" alt="Imagem da questão">
          <button type="button" class="btn btn-remove img-remove" onclick="removerImagem(this)">Remover imagem</button>
        </div>

        <div class=\"alternativas\">
  ${['A','B','C','D'].map((L,i)=>`
    <div class=\"alt\">
      <span class=\"letra\" role=\"button\" tabindex=\"0\">${L}</span>
      <input type=\"radio\" class=\"alt-radio\" name=\"tmpName\" value=\"${L}\">
      <textarea class=\"alt-texto\" rows=\"1\" placeholder=\"Alternativa ${L}\">${alternativas[i] && alternativas[i] !== 'Alternativa '+L ? escapeHtml(alternativas[i]) : ''}</textarea>
    </div>
  `).join('')}
</div>

      `;

      // Auto-resize do enunciado + alternativas
      const txt = el.querySelector('.enunciado');
      if (txt) autosizeTextarea(txt, 44);
      el.querySelectorAll('.alt-texto').forEach(t => autosizeTextarea(t, 38));

      // Upload / preview
      const input = el.querySelector('.img-input');
      const box = el.querySelector('.img-box');
      const img = el.querySelector('.q-img');

      async function setPreview(fileOrUrl){
        box.hidden = false;

        if (typeof fileOrUrl === 'string') {
          img.src = fileOrUrl;
          img.dataset.url = fileOrUrl;
          return;
        }

        const blobUrl = URL.createObjectURL(fileOrUrl);
        img.src = blobUrl;
        img.removeAttribute('data-url');

        try {
          const UPLOAD_URL = 'upload_imagem.php';
          const fd = new FormData();
          fd.append('arquivo', fileOrUrl);
          const r = await fetch(UPLOAD_URL, { method: 'POST', body: fd });
          const j = await r.json().catch(()=>({}));
          if (j && j.ok && j.url) img.dataset.url = j.url;
        } catch(e) {
          console.warn('Upload falhou (preview local mantido).', e);
        } finally {
          try { salvarAlteracoesLocal?.(); } catch(_) {}
        }
      }

      input.addEventListener('change', () => {
        const f = input.files?.[0];
        if (f) setPreview(f);
      });

      if (imagemUrl) {
        box.hidden = false;
        img.src = imagemUrl;
        img.dataset.url = imagemUrl;
      }

      return el;
    }

    function removerImagem(btn){
      const box = btn.closest('.img-box');
      const img = box?.querySelector('.q-img');
      const input = box?.previousElementSibling?.querySelector('.img-input');
      if (img) { img.src=''; img.removeAttribute('data-url'); }
      if (input) input.value = '';
      if (box) box.hidden = true;
      try { salvarAlteracoesLocal?.(); } catch(_) {}
    }

    /* Não precisamos mais calcular linhas para o grid. */
    function atualizarGridQuestoes(){
      /* no-op */
    }

    function adicionarQuestao(){
      const q=criarBlocoQuestao();
      lista.appendChild(q);
      renumerarQuestoes();
      scrollAte(q);
      construirGabarito();
      sincronizarGabarito();
      atualizarDivisoria?.();
      atualizarGridQuestoes();
    }

    function adicionarQuestaoDepois(btn){
      const atual=btn.closest('.questao');
      const nova=criarBlocoQuestao();
      if(atual.nextSibling) lista.insertBefore(nova, atual.nextSibling);
      else lista.appendChild(nova);
      renumerarQuestoes();
      scrollAte(nova);
      construirGabarito();
      sincronizarGabarito();
      atualizarDivisoria?.();
      atualizarGridQuestoes();
    }

    function removerQuestao(btn){
      btn.closest('.questao')?.remove();
      renumerarQuestoes();
      construirGabarito();
      sincronizarGabarito();
      atualizarDivisoria?.();
      atualizarGridQuestoes();
    }

    function renumerarQuestoes(){
      [...lista.querySelectorAll('.questao')].forEach((q,i)=>{
        q.querySelector('.numero').textContent=i+1;
        q.querySelectorAll('.alt-radio').forEach(r=>r.name='q'+(i+1));
      });
    }

    function construirGabarito(){
      gabGrid.innerHTML='';
      const total=lista.querySelectorAll('.questao').length;
      for(let i=1;i<=total;i++){
        const item=document.createElement('div');
        item.className='gab-item';
        item.setAttribute('data-q','q'+i);
        item.innerHTML=`
          <span class="gab-num">${i}</span>
          <div class="gab-bubbles">
            ${['A','B','C','D'].map(L=>`<div class="bubble" data-alt="${L}">${L}</div>`).join('')}
          </div>
        `;
        gabGrid.appendChild(item);
      }
    }

    function sincronizarGabarito(){
      [...gabGrid.querySelectorAll('.gab-item')].forEach(item=>{
        item.querySelectorAll('.bubble').forEach(b=>b.classList.remove('sel'));
      });

      [...gabGrid.querySelectorAll('.gab-item')].forEach(item=>{
        const qname=item.getAttribute('data-q');
        const marcado=lista.querySelector(`.alt-radio[name="${qname}"]:checked`);
        if(marcado){
          const letra=marcado.value;
          const alvo=item.querySelector(`.bubble[data-alt="${letra}"]`);
          if(alvo) alvo.classList.add('sel');
        }
      });

      lista.querySelectorAll('.questao').forEach((q,i)=>{
        const num=i+1;
        const marcado=q.querySelector(`.alt-radio[name="q${num}"]:checked`);
        q.querySelectorAll('.alt').forEach(a=>a.classList.remove('sel'));
        if(marcado) marcado.closest('.alt')?.classList.add('sel');
      });
    }

    function escapeHtml(s){
      return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }

    function scrollAte(el){
      el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    (function autoWidthCurso(){
      const cursoInput=document.getElementById('curso');
      if(!cursoInput) return;
      function medirTextoLargura(el){
        const s=document.createElement('span');
        const cs=getComputedStyle(el);
        s.style.position='fixed';
        s.style.visibility='hidden';
        s.style.whiteSpace='pre';
        s.style.font=cs.font;
        s.style.letterSpacing=cs.letterSpacing;
        s.textContent=el.value||'';
        document.body.appendChild(s);
        const w=s.getBoundingClientRect().width;
        s.remove();
        return w;
      }
      function ajustar(){
        const paddingExtra=24;
        const w=medirTextoLargura(cursoInput)+paddingExtra;
        cursoInput.style.width=Math.max(120, Math.ceil(w))+'px';
      }
      ajustar();
      cursoInput.addEventListener('input', ajustar);
    })();

function salvarAlteracoes() {
  // Aqui você pode colocar lógica real de salvamento (ex: fetch, AJAX, submit)
  // Exemplo simulado com sucesso:

  // Simulando um salvamento com sucesso
  setTimeout(() => {
    showToast('success', 'Salvo', 'Alterações gravadas com sucesso', 2.5);
  }, 500);

  // Exemplo com erro (descomente para testar):
  // setTimeout(() => {
  //   showToast('error', 'Erro', 'Não foi possível salvar os dados.', 4);
  // }, 500);
}


    function goToFormularios(){ window.location.href='formularios.php'; }

    const exitModal=document.getElementById('exitModal');
    const btnExitDiscard=document.getElementById('exitDiscard');
    const btnExitSave=document.getElementById('exitSaveLeave');
    const btnExitCancel=document.getElementById('exitCancel');

    function openExitModal(){ exitModal.classList.add('is-open'); setTimeout(()=>btnExitCancel?.focus(),0); }
    function closeExitModal(){ exitModal.classList.remove('is-open'); }
    function proceedExit(){ allowSilentLeave=true; closeExitModal(); goToFormularios(); }

    btnExitDiscard?.addEventListener('click', proceedExit);
    btnExitSave?.addEventListener('click', async ()=>{ try{ await salvarAlteracoes(); }catch(e){} proceedExit(); });
    btnExitCancel?.addEventListener('click', closeExitModal);
    exitModal?.addEventListener('click', (e)=>{ if(e.target===exitModal) closeExitModal(); });
    document.addEventListener('keydown', (e)=>{ if(e.key==='Escape' && exitModal.classList.contains('is-open')){ e.preventDefault(); closeExitModal(); } });

    function voltarParaFormularios(){
      const currentSnapshot=JSON.stringify(coletarDadosDaTela());
      if(lastSavedSnapshot===null) lastSavedSnapshot=currentSnapshot;
      if(currentSnapshot!==lastSavedSnapshot){ openExitModal(); return; }
      allowSilentLeave=true;
      goToFormularios();
    }

    // Inicialização
    carregarDadosLocal();
    if (lista.children.length === 0) { adicionarQuestao(); adicionarQuestao(); }
    atualizarGridQuestoes(); // no-op

    const obs=new MutationObserver(()=>{
      renumerarQuestoes();
      construirGabarito();
      sincronizarGabarito();
      atualizarDivisoria?.();
      atualizarGridQuestoes(); // no-op
    });
    obs.observe(lista, { childList:true, subtree:false });

    setInterval(()=>{ if(document.querySelector('.questao')) salvarAlteracoesLocal(); }, 30000);

    window.addEventListener('beforeunload', (e)=>{
      if(allowSilentLeave) return;
      const currentSnapshot=JSON.stringify(coletarDadosDaTela());
      if(lastSavedSnapshot===null) lastSavedSnapshot=currentSnapshot;
      if(currentSnapshot!==lastSavedSnapshot){ e.preventDefault(); e.returnValue=''; }
    });
  </script>

  <script>
    // ===== Persistência no servidor (cabeçalho, questões, gabarito) =====
    function coletarGabaritoDaTela(){
      const out={};
      [...document.querySelectorAll('.questao')].forEach((q,i)=>{
        const num=i+1;
        const marcado=q.querySelector(`.alt-radio[name="q${num}"]:checked`);
        out[num]=marcado?String(marcado.value).toUpperCase():null;
      });
      return out;
    }

    async function salvarQuestoesServidor(){
      const formulario_id=document.body.dataset.formId;
      if(!formulario_id){ alert('formulario_id ausente'); return; }

      const questoes=[];
      document.querySelectorAll('.questao').forEach((q,i)=>{
        const num=i+1;
        const enunciado=(q.querySelector('.enunciado')?.value||'').trim();
        const alternativas=Array.from(q.querySelectorAll('.alt-texto')).slice(0,4).map(el=>(el.value||'').trim());
        const marcado=q.querySelector(`.alt-radio[name="q${num}"]:checked`);
        const correta=marcado?String(marcado.value).toUpperCase():null;

        const imgEl=q.querySelector('.q-img');
        const imgBox=q.querySelector('.img-box');
        const imagem = (imgBox && !imgBox.hasAttribute('hidden') && imgEl?.src) ? (imgEl.dataset.url || imgEl.src) : null;

        questoes.push({ numero:num, titulo:'', enunciado, alternativas, correta, imagem });
      });

      const resp=await fetch('salvar_questoes.php',{
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({ formulario_id:Number(formulario_id), questoes })
      });
      const data=await resp.json().catch(()=>({}));
      if(!resp.ok || data.ok===false){ throw new Error(data.message||'Falha ao salvar questões'); }
      return data;
    }

    async function salvarGabaritoServidor(){
      const formulario_id=document.body.dataset.formId;
      const gabarito=coletarGabaritoDaTela();
      const resp=await fetch('salvar_gabarito.php',{
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({ formulario_id:Number(formulario_id), gabarito })
      });
      const data=await resp.json().catch(()=>({}));
      if(!resp.ok || data.ok===false){ throw new Error(data.message||'Falha ao salvar gabarito'); }
      return data;
    }

    async function carregarGabaritoServidor(){
      const formulario_id=document.body.dataset.formId;
      if(!formulario_id) return;
      try{
        const r=await fetch(`gabarito_json.php?id=${encodeURIComponent(formulario_id)}`);
        if(!r.ok) return;
        const gab=await r.json();
        Object.keys(gab).forEach(k=>{
          const letra=gab[k];
          const radio=document.querySelector(`.alt-radio[name="q${k}"][value="${letra}"]`);
          if(radio) radio.checked=true;
        });
        sincronizarGabarito?.();
      }catch(e){ console.warn(e); }
    }

    document.addEventListener('click',(e)=>{
      const letraEl=e.target.closest('.letra');
      if(!letraEl) return;
      const alt=letraEl.closest('.alt');
      const radio=alt?.querySelector('.alt-radio');
      if(radio){
        radio.checked=true;
        radio.dispatchEvent(new Event('change',{ bubbles:true }));
      }
    });

    document.addEventListener('change',(e)=>{
      if(!e.target.classList.contains('alt-radio')) return;
      sincronizarGabarito?.();
      salvarGabaritoServidor().catch(()=>{});
    });

    async function salvarCabecalhoServidor(){
      const formulario_id=document.body.dataset.formId;
      if(!formulario_id) return;
      const body={ formulario_id:Number(formulario_id), titulo:document.getElementById('titulo').value || '' };
      const r=await fetch('salvar_cabecalho.php',{ method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(body) });
      const data=await r.json().catch(()=>({}));
      if(!r.ok || data.ok===false){ throw new Error(data.message||'Falha ao salvar cabeçalho'); }
      return data;
    }
  </script>

  <!-- Toast -->
  <div id="appToast" class="toast" aria-live="polite" aria-atomic="true">
    <div class="toast-icon">✓</div>
    <div>
      <div class="toast-text" id="toastTitle">Salvo</div>
      <div class="toast-sub" id="toastSub"></div>
    </div>
  </div>

  <script>
    function showToast(type = 'success', title = 'Salvo', sub = '', staySeconds = 2.2) {
      if (window.SUPPRESS_TOAST) return;
      const el = document.getElementById('appToast');
      const t = document.getElementById('toastTitle');
      const subT = document.getElementById('toastSub');
      if (!el || !t || !subT) return;

      el.classList.remove('success','error','show');
      if (type === 'error') { el.classList.add('error'); el.querySelector('.toast-icon').textContent = '!'; }
      else { el.classList.add('success'); el.querySelector('.toast-icon').textContent = '✓'; }
      t.textContent = title || '';
      subT.textContent = sub || '';
      el.style.setProperty('--stay', `${staySeconds}s`);
      void el.offsetWidth;
      el.classList.add('show');
    }

    salvarAlteracoes = async function () {
      try {
        const currentSnapshot = JSON.stringify(coletarDadosDaTela());
        const tinhaMudanca = (lastSavedSnapshot === null) || (currentSnapshot !== lastSavedSnapshot);
        salvarAlteracoesLocal();
        await salvarCabecalhoServidor();
        await salvarQuestoesServidor();
        await salvarGabaritoServidor();
        if (tinhaMudanca && !window.SUPPRESS_TOAST) showToast('success', 'Prova salva!', 'Suas alterações foram gravadas.');
      } catch (e) {
        console.error(e);
        if (!window.SUPPRESS_TOAST) { showToast('error', 'Falha ao salvar', 'Veja o console para detalhes.'); alert('Falha ao salvar alterações. Veja o console para detalhes.'); }
      }
    };

    window.addEventListener('DOMContentLoaded', () => {
      setTimeout(() => carregarGabaritoServidor(), 300);
    });
  </script>

  <script>
    (function(){
      const btnAbrir = document.getElementById('btnSelecionarMaterias');
      const modal = document.getElementById('matModal');
      const listaDiv = document.getElementById('matListaMaterias');
      const btnCanc = document.getElementById('matCancelar');
      const btnAplic = document.getElementById('matAplicar');
      const tagsBox = document.getElementById('tags');
      const inpNovo = document.getElementById('matNovoNome');
      const btnAdd = document.getElementById('matAddBtn');
      const addMsg = document.getElementById('matAddMsg');

      const GET_MATS_URL = 'coordenador/get_materias.php';
      const ADD_MAT_URL  = 'coordenador/add_materia.php';

      let selecionadas = [];

      function getTagsAtuais(){
        return Array.from(tagsBox.querySelectorAll('.tag'))
          .map(t => t.textContent.replace('×','').trim())
          .filter(Boolean);
      }

      function createTag(label){
        const tag=document.createElement('span');
        tag.className='tag';
        tag.append(document.createTextNode(label));
        const btn=document.createElement('button');
        btn.type='button';
        btn.className='tag-x';
        btn.setAttribute('aria-label','Remover '+label);
        btn.textContent='×';
        btn.addEventListener('click',()=>tag.remove());
        tag.appendChild(btn);
        return tag;
      }

      function chipMateria(nome){
        const d=document.createElement('div');
        d.className='materia-btn';
        d.textContent=nome;
        if(selecionadas.includes(nome)) d.classList.add('ativo');
        d.addEventListener('click',()=>{
          d.classList.toggle('ativo');
          if(d.classList.contains('ativo')){ if(!selecionadas.includes(nome)) selecionadas.push(nome); }
          else { selecionadas=selecionadas.filter(x=>x!==nome); }
        });
        return d;
      }

      async function carregarMaterias(){
        listaDiv.innerHTML='Carregando...';
        try{
          const r=await fetch(GET_MATS_URL,{ cache:'no-store' });
          if(!r.ok) throw new Error('HTTP '+r.status);
          const arr=await r.json();
          const nomes=(arr||[]).map(x=>{
            if(typeof x==='string') return x;
            if(x?.materia) return x.materia;
            if(x?.nome) return x.nome;
            if(x?.nome_materia) return x.nome_materia;
            return null;
          }).filter(Boolean);

          if(!nomes.length){ listaDiv.innerHTML='<div>Nenhuma matéria encontrada.</div>'; return; }
          listaDiv.innerHTML='';
          nomes.forEach(nome=>listaDiv.appendChild(chipMateria(nome)));
        }catch(e){
          console.error(e);
          listaDiv.innerHTML='<div>Erro ao carregar matérias.</div>';
        }
      }

      btnAbrir?.addEventListener('click', () => {
        selecionadas=getTagsAtuais();
        modal.style.display='flex';
        carregarMaterias();
        limparAddMsg();
      });

      btnCanc?.addEventListener('click', () => modal.style.display='none');
      modal?.addEventListener('click', (e)=>{ if(e.target===modal) modal.style.display='none'; });

      btnAplic?.addEventListener('click', () => {
        tagsBox.innerHTML='';
        selecionadas.forEach(m=>tagsBox.appendChild(createTag(m)));
        modal.style.display='none';
        try{ salvarAlteracoesLocal?.(); }catch(_){}
      });

      function limparAddMsg(){ addMsg.textContent=''; addMsg.className=''; }

      btnAdd?.addEventListener('click', async ()=>{
        limparAddMsg();
        const nome=(inpNovo.value||'').trim();
        if(!nome){ addMsg.textContent='Informe um nome.'; addMsg.className='err'; return; }
        btnAdd.disabled=true;
        try{
          const fd=new FormData();
          fd.append('materia', nome);
          const r=await fetch(ADD_MAT_URL,{ method:'POST', body:fd });
          const j=await r.json().catch(()=>({}));
          if(j?.ok){
            addMsg.textContent='Matéria adicionada!'; addMsg.className='ok';
            if(!selecionadas.includes(nome)) selecionadas.push(nome);
            inpNovo.value='';
            await carregarMaterias();
          }else{
            addMsg.textContent=j?.msg || 'Não foi possível adicionar.'; addMsg.className='err';
          }
        }catch(err){
          console.error(err);
          addMsg.textContent='Erro de rede ao adicionar.'; addMsg.className='err';
        } finally{
          btnAdd.disabled=false;
        }
      });

      inpNovo?.addEventListener('keydown', (e)=>{
        if(e.key==='Enter'){ e.preventDefault(); btnAdd?.click(); }
      });
    })();

    function showToast(type = 'success', title = 'Salvo', sub = '', staySeconds = 2.2) {
  const el = document.getElementById('appToast');
  const t = document.getElementById('toastTitle');
  const subT = document.getElementById('toastSub');
  if (!el || !t || !subT) return;
  el.style.display = '';
  el.classList.remove('success','error','show');
  if (type === 'error') { 
    el.classList.add('error'); 
    el.querySelector('.toast-icon').textContent = '!'; 
  } else { 
    el.classList.add('success'); 
    el.querySelector('.toast-icon').textContent = '✓'; 
  }
  t.textContent = title || '';
  subT.textContent = sub || '';
  el.style.setProperty('--stay', `${staySeconds}s`);
  void el.offsetWidth;
  el.classList.add('show');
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
