  <?php
// Inclui configuração do banco e conexão PDO
include_once __DIR__ . '/config.php';

// Obtém o ID do formulário via URL, garantindo que seja inteiro positivo
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); die('Faltou id'); }

// Busca o título do formulário no banco
$stmt = $pdo->prepare("SELECT titulo FROM formularios WHERE id = :id");
$stmt->execute([':id'=>$id]);
$formTitulo = $stmt->fetchColumn() ?: 'Prova';

// Busca as perguntas e alternativas do formulário, ordenados
$sql = "
  SELECT p.id AS pergunta_id, p.numero,
         a.letra, a.texto, a.correta
  FROM perguntas p
  LEFT JOIN alternativas a ON a.pergunta_id = p.id
  WHERE p.formulario_id = :fid
  ORDER BY p.numero ASC, FIELD(a.letra,'A','B','C','D')
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':fid'=>$id]);

// Armazena perguntas e alternativas numa estrutura organizada
$qs = [];
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
  $n = (int)$r['numero'];
  if (!$n) continue;
  if (!isset($qs[$n])) $qs[$n] = ['alts'=>[]];
  if (!empty($r['letra'])) {
    $qs[$n]['alts'][] = [
      'letra' => $r['letra'],
      'texto' => $r['texto'],
      'correta' => (int)$r['correta'] === 1
    ];
  }
}
ksort($qs); // Ordena pelas chaves (número da pergunta)
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <title><?= htmlspecialchars($formTitulo) ?> — Gabarito</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet" />
<style>
  :root {
    --azul: #1c3b5a;
    --cinza: #f2f2f2;
    --tinta: #333;
    --borda: #e6e6e6;
    --azul-btn: #1f66ff;
  }
  html, body {
    margin: 0; padding: 0;
    font-family: Inter, system-ui, Arial, sans-serif;
    background: var(--cinza);
    color: var(--tinta);
    overflow-x: hidden;
  }
  .wrapper {
    max-width: 900px; margin: 40px auto; padding: 32px;
    background: #fff; border-radius: 12px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, .06);
    box-sizing: border-box;
  }
  header.prova {
    display: flex; align-items: center; justify-content: space-between; gap: 16px;
    margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px solid var(--borda);
  }
  .titulo {
    font-size: 24px; font-weight: 800; margin: 0;
  }
  .btns {
    display: flex; gap: 10px;
  }
  .print-btn {
    display: inline-flex; align-items: center; gap: 8px;
    border: 1px solid #d7dfeb; background: #fff; color: #0f2d4a; font-weight: 700;
    border-radius: 10px; padding: 10px 14px; cursor: pointer;
    transition: .2s; user-select: none; text-decoration: none;
  }
  .print-btn:hover {
    background: #f6f9ff; border-color: #c7d3e6;
  }
  .print-btn svg {
    width: 18px; height: 18px; display: block;
  }
  .gabarito-grid {
    display: block;
    column-width: 260px;
    column-gap: 16px;
    column-fill: balance;
    max-width: 100%;
  }
  .gab-item {
    break-inside: avoid;
    border: 1px solid #e6eaf0; border-radius: 10px;
    padding: 10px 12px; margin-bottom: 12px;
    width: 100%; min-width: 0; max-width: 100%;
    box-sizing: border-box; overflow: hidden; background: #fff;
    display: grid; grid-template-columns: 36px 1fr; align-items: center; gap: 10px;
  }
  .gab-num {
    font-weight: 800; color: #19344f; text-align: center;
  }
  .gab-bubbles {
    display: grid; grid-template-columns: repeat(4, minmax(26px, 1fr));
    gap: 8px; align-items: center; justify-items: center; min-width: 0;
  }
  .bubble {
    width: 28px; height: 28px; border: 2px solid #9fb4ca; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; box-sizing: border-box; background: #fff;
  }
  .bubble.sel {
    background: var(--azul-btn); border-color: var(--azul-btn); color: #fff;
  }
  @media (max-width: 1024px) {
    .gabarito-grid {
      column-width: 240px; column-gap: 14px;
    }
  }
  @media (max-width: 640px) {
    .gabarito-grid {
      column-width: 100%;
    }
    .gab-item {
      margin-bottom: 10px;
    }
  }
  /* Classe para simular layout de impressão e medir conteúdo */
  .preprint {
    background: #fff !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    margin: 0 auto !important;
    padding: 10mm !important;
    max-width: 210mm !important; /* largura A4 */
  }
  .preprint .gabarito-grid {
    display: block !important;
    column-count: 4 !important; /* força 4 colunas ao simular impressão */
    column-gap: 5mm !important;
    column-fill: balance !important;
    max-width: 100% !important;
  }
  .preprint .gab-item {
    break-inside: avoid; margin: 0 0 3.5mm 0; padding: 4mm;
    border: 1px solid #e6eaf0; border-radius: 6px; background: #fff;
    width: 100% !important; min-width: 0 !important; box-sizing: border-box;
    display: grid; grid-template-columns: 30px 1fr; align-items: center; gap: 6px;
  }
  .preprint .gab-bubbles {
    gap: 2.8mm;
  }
  .preprint .bubble {
    width: 7mm; height: 7mm; border-width: 0.35mm; font-size: 10pt;
  }
 @media print {
    .wrapper{box-shadow:none;border-radius:0;margin:0}
    .btns{display:none !important}
    header.prova{border-bottom:0;margin-bottom:8px;padding-bottom:0}
    .gabarito-grid{display:block;column-count:3;column-gap:12px;--gab-rows:25}
    .gab-item{break-inside:avoid;margin-bottom:10px;padding:8px 12px;min-width:200px;background:#fff}
    .gab-bubbles{grid-template-columns: repeat(4, 1fr); gap:8px}
    .bubble{width:24px;height:24px;border-width:1.8px;font-size:13px;background:#fff}
    .bubble.sel{
      background:#1f66ff !important;
      border-color:#1f66ff !important;
      color:#fff !important;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
  }xampp

</style>
</head>
<body>
  <div class="wrapper" id="wrap">
    <header class="prova">
      <h1 class="titulo"><?= htmlspecialchars($formTitulo) ?> — Gabarito</h1>
      <div class="btns">
        <a href="gabarito_prof.php?id=<?= $id ?>" class="print-btn" title="Voltar para edição do gabarito">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          Voltar
        </a>
        <button class="print-btn" id="btnPrint" type="button" title="Imprimir gabarito">
          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M7 8V4h10v4M7 20h10v-5H7v5Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M5 16H4a2 2 0 0 1-2-2v-3a2 2 0  1 2-2h16a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="18" cy="12" r="1" fill="currentColor"/>
          </svg>
          Imprimir
        </button>
      </div>
    </header>

    <div class="gabarito-grid">
      <?php if (empty($qs)): ?>
        <div class="gab-item"><span class="gab-num">–</span> <div>Sem questões cadastradas.</div></div>
      <?php else: ?>
        <?php foreach ($qs as $num => $q):
          // Determina qual alternativa está correta
          $correta = null;
          foreach ($q['alts'] as $alt) {
            if ($alt['correta']) {
              $correta = $alt['letra'];
              break;
            }
          }
        ?>
          <div class="gab-item">
            <span class="gab-num"><?= (int)$num ?></span>
            <div class="gab-bubbles">
              <?php foreach (['A','B','C','D'] as $L): ?>
                <div class="bubble <?= ($correta === $L ? 'sel' : '') ?>"><?= $L ?></div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

<script>
// Converte milímetros para pixels para cálculo do tamanho na impressão
const mm = v => v * 3.7795275591;

// Mede o tamanho do conteúdo e calcula escala para caber numa página A4
function measureAndScale() {
  const wrap = document.getElementById('wrap');
  if (!wrap) return 1;

  // Aplica classe que simula layout da impressão para medir corretamente
  wrap.classList.add('preprint');

  // Altura útil da página A4 (297mm - 20mm margem)
  const pageHeightPx = mm(297 - 20);
  const buffer = mm(6);
  const limit = pageHeightPx - buffer;

  // Remove escala anterior e classe de impressão
  document.documentElement.style.removeProperty('--print-scale');
  wrap.classList.remove('print-sheet');

  // Mede altura do conteúdo com layout simulado
  const contentHeight = wrap.scrollHeight;

  let scale = 1;
  if (contentHeight > limit) {
    scale = limit / contentHeight;
    // Limite mínimo para legibilidade
    if (scale < 0.45) scale = 0.45;
  }

  // Aplica a escala calculada para caber na página
  document.documentElement.style.setProperty('--print-scale', scale.toString());
  wrap.classList.remove('preprint');
  wrap.classList.add('print-sheet');

  return scale;
}

// Função chamada para preparar e iniciar impressão
function prepareAndPrint() {
  measureAndScale();
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      setTimeout(() => window.print(), 60);
    });
  });
}

// Configura o botão imprimir para usar a função prepareAndPrint
document.getElementById('btnPrint')?.addEventListener('click', prepareAndPrint);

// Aplica escala automática quando usar Ctrl+P ou menu imprimir do navegador
window.addEventListener('beforeprint', measureAndScale);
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
