<?php
session_start();
require_once __DIR__ . '/config.php'; // $pdo

// --- Sessão / Nome exibido (opcional, mantém seu padrão) ---
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');
$nomeUsuario = $_SESSION['nome'] ?? null;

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
    if ($nomeUsuario) $_SESSION['nome'] = $nomeUsuario;
  }
}

$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoLabel   = ucfirst($cargoSessao);

// --- POST: cria formulário ---
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $titulo = trim($_POST['titulo'] ?? '');

  if ($titulo === '') {
    $erro = 'O título não pode estar vazio.';
  } else {
    try {
      $stmtIns = $pdo->prepare("INSERT INTO formularios (titulo) VALUES (:titulo)");
      $stmtIns->execute([':titulo' => $titulo]);
      $novoId = (int)$pdo->lastInsertId();

      // redireciona já para editar esse formulário
      header("Location: editar_formulario.php?id={$novoId}&from=create");
      exit;
    } catch (PDOException $e) {
      $erro = 'Erro ao salvar prova.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Criar Prova - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box} body{font-family:Questrial,sans-serif;background:#f2f4f8}
    .wrap{max-width:900px;margin:40px auto;padding:24px}
    .card{background:#fff;border-radius:16px;box-shadow:0 6px 18px rgba(0,0,0,.08);padding:28px}
    h1{color:#1a3a7c;margin:0 0 18px}
    label{display:block;color:#6b7280;font-size:13px;margin-bottom:6px}
    input[type=text]{width:100%;padding:10px 6px;border:none;border-bottom:2px solid #12337b;background:transparent;font-size:20px;color:#12337b}
    .actions{display:flex;gap:12px;justify-content:flex-end;margin-top:18px}
    .btn{border:2px solid #1a3a7c;border-radius:25px;height:44px;padding:0 18px;background:transparent;color:#1a3a7c;cursor:pointer}
    .btn:hover{background:#1a3a7c;color:#fff}
    .flash{padding:10px 14px;border-radius:10px;font-size:14px;background:#fff2f2;color:#9b1c1c;border:1px solid #f3c0c0;margin-bottom:14px}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h1>Criar Nova Prova</h1>

      <?php if ($erro): ?>
        <div class="flash"><?= htmlspecialchars($erro) ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <label for="titulo">Título</label>
        <input id="titulo" type="text" name="titulo" placeholder="Ex.: Avaliação de Matemática - 2º B" required>

        <div class="actions">
          <button type="button" class="btn" onclick="location.href='formularios.php'">Voltar</button>
          <button type="submit" class="btn">Salvar</button>
        </div>
      </form>
    </div>
  </div>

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
