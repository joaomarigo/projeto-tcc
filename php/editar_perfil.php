<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . '/config.php'; // define $pdo, UPLOAD_PERFIS_DIR, UPLOAD_PERFIS_URL

// 0) Exige login
if (empty($_SESSION['usuario_id'])) {
  header('Location: /login.php');
  exit;
}

$userId = (int) $_SESSION['usuario_id'];
$msg    = '';
$erro   = '';

// 1) Lê dados do usuário
$stmt = $pdo->prepare('SELECT id, nome, email, escola, cargo, materias, senha_hash, foto
                         FROM usuarios
                        WHERE id = :id
                        LIMIT 1');
$stmt->execute([':id' => $userId]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$usuario) {
  $erro = 'Usuário não encontrado.';
}

// Helpers p/ exibição (antes de POST para carregar a tela)
$nomeVal   = htmlspecialchars($usuario['nome']   ?? '', ENT_QUOTES, 'UTF-8');
$emailVal  = htmlspecialchars($usuario['email']  ?? '', ENT_QUOTES, 'UTF-8');
$escolaVal = htmlspecialchars($usuario['escola'] ?? '', ENT_QUOTES, 'UTF-8');
$cargoVal  = htmlspecialchars($_SESSION['cargo'] ?? ($usuario['cargo'] ?? ''), ENT_QUOTES, 'UTF-8');
$primeiro  = htmlspecialchars(explode(' ', $usuario['nome'] ?? 'Usuário')[0], ENT_QUOTES, 'UTF-8');

$fotoRel = $usuario['foto'] ?? null;                 // ex.: "/uploads/perfis/123-abc.jpg" ou null
$fotoUrl = foto_public_url($fotoRel);                // normaliza para URL pública

// 2) Se POST, processa upload e atualiza
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($erro)) {
  $nome   = trim($_POST['nome']   ?? '');
  $escola = trim($_POST['escola'] ?? '');
  $email  = trim($_POST['email']  ?? '');

  $senhaAtual    = $_POST['senha_atual']    ?? '';
  $novaSenha     = $_POST['nova_senha']     ?? '';
  $confirmaSenha = $_POST['confirma_senha'] ?? '';
  
  // NOVO: Verificar se usuário quer remover a foto
  $removerFoto = isset($_POST['remover_foto']) && $_POST['remover_foto'] === '1';

  if ($nome === '' || $email === '') {
    $erro = 'Nome e e-mail são obrigatórios.';
  }

  // 2.1 Upload da foto (ANTES do UPDATE)
  $novoCaminhoRel = null;
  if (!$erro && !$removerFoto && isset($_FILES['foto']) && is_array($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['foto'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
      $erro = 'Falha no upload da foto (código ' . (int)$file['error'] . ').';
    } else {
      // Tamanho máx. 2 MB
      $max = 2 * 1024 * 1024;
      if ($file['size'] > $max) {
        $erro = 'A foto deve ter no máximo 2 MB.';
      }

      // Validar MIME real
      if (!$erro) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']) ?: '';
        $permitidos = [
          'image/jpeg' => 'jpg',
          'image/png'  => 'png',
          'image/webp' => 'webp'
        ];
        if (!isset($permitidos[$mime])) {
          $erro = 'Formato inválido. Use JPG, PNG ou WebP.';
        } else {
          $ext = $permitidos[$mime];
        }
      }

      // Gerar nome seguro e mover
      if (!$erro) {
        if (!is_dir(UPLOAD_PERFIS_DIR)) {
          @mkdir(UPLOAD_PERFIS_DIR, 0775, true);
        }

        $uniq    = bin2hex(random_bytes(4));
        $nomeArq = $userId . '-' . time() . '-' . $uniq . '.' . $ext;

        $destinoFisico = UPLOAD_PERFIS_DIR . DIRECTORY_SEPARATOR . $nomeArq;
        $destinoUrlDB  = rtrim(UPLOAD_PERFIS_URL, '/').'/'.$nomeArq;

        if (!move_uploaded_file($file['tmp_name'], $destinoFisico)) {
          $erro = 'Não foi possível salvar a foto.';
        } else {
          $novoCaminhoRel = $destinoUrlDB;
        }
      }
    }
  }

  // 2.2 Valida senha (se o usuário tentou trocar)
  $atualizarSenha = false;
  $novoHash = null;
  if (!$erro && ($senhaAtual !== '' || $novaSenha !== '' || $confirmaSenha !== '')) {
    if ($senhaAtual === '' || $novaSenha === '' || $confirmaSenha === '') {
      $erro = 'Para alterar a senha, preencha os três campos.';
    } elseif (!password_verify($senhaAtual, $usuario['senha_hash'])) {
      $erro = 'Senha atual incorreta.';
    } elseif ($novaSenha !== $confirmaSenha) {
      $erro = 'A confirmação não confere.';
    } elseif (strlen($novaSenha) < 6) {
      $erro = 'A nova senha deve ter pelo menos 6 caracteres.';
    } else {
      $atualizarSenha = true;
      $novoHash = password_hash($novaSenha, PASSWORD_DEFAULT);
    }
  }

  // 2.3 Monta SQL e parâmetros
  if (!$erro) {
    $paramsBase = [
      ':nome'   => $nome,
      ':email'  => $email,
      ':escola' => $escola,
      ':id'     => $userId,
    ];

    $atualizarFoto = $novoCaminhoRel || $removerFoto;
    
    if ($atualizarSenha) {
      $sql = 'UPDATE usuarios
                 SET nome=:nome, email=:email, escola=:escola, senha_hash=:senha_hash'
           . ($atualizarFoto ? ', foto=:foto' : '')
           . ' WHERE id=:id';
      $params = $paramsBase + [ ':senha_hash' => $novoHash ];
    } else {
      $sql = 'UPDATE usuarios
                 SET nome=:nome, email=:email, escola=:escola'
           . ($atualizarFoto ? ', foto=:foto' : '')
           . ' WHERE id=:id';
      $params = $paramsBase;
    }

    if ($atualizarFoto) {
      $params[':foto'] = $removerFoto ? null : $novoCaminhoRel;
    }

    try {
      $upd = $pdo->prepare($sql);
      $ok  = $upd->execute($params);
    } catch (PDOException $e) {
      $ok  = false;
      $erro = 'Erro no banco ao atualizar.';
    }

    if ($ok) {
      // Se subiu nova foto ou removeu, apaga a antiga (se existir e for da pasta)
      if (($novoCaminhoRel || $removerFoto) && !empty($usuario['foto'])) {
        $antRel = $usuario['foto'];
        $baseUrl = rtrim(UPLOAD_PERFIS_URL, '/');
        if (strpos($antRel, $baseUrl) === 0) {
          $antFis = rtrim(UPLOAD_PERFIS_DIR, '/\\') . DIRECTORY_SEPARATOR . basename($antRel);
          @unlink($antFis);
        }
      }
      
      if ($novoCaminhoRel) {
        $fotoRel = $novoCaminhoRel;
      } elseif ($removerFoto) {
        $fotoRel = null;
      }

      // Atualiza sessão e redireciona
      $_SESSION['nome']  = $nome;
      $_SESSION['email'] = $email;
      $_SESSION['foto'] = $fotoRel;

      header('Location: inicio.php');
      exit;
    } else {
      if (!$erro) $erro = 'Falha ao atualizar o perfil.';
    }
  }

  // Atualiza variáveis para re-render se houve erro
  $nomeVal  = htmlspecialchars($nome,  ENT_QUOTES, 'UTF-8');
  $emailVal = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
  $escolaVal= htmlspecialchars($escola,ENT_QUOTES, 'UTF-8');
  if ($novoCaminhoRel) {
    $fotoRel = $novoCaminhoRel;
    $fotoUrl = $novoCaminhoRel;
  } elseif ($removerFoto) {
    $fotoRel = null;
    $fotoUrl = foto_public_url(null);
  }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Perfil - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Questrial', sans-serif; }
    html,body { height:100%; width:100%; }
    .container { display:flex; height:100vh; }
    .left {
      flex:1.1; display:flex; flex-direction:column; justify-content:center; align-items:center;
      padding:40px; background:#fff; position:relative; overflow:hidden;
    }
    .flash { position:absolute; top:18px; left:40px; padding:10px 14px; border-radius:10px; font-size:14px; }
    .flash.ok { background:#ecfff1; color:#127a3a; border:1px solid #b8f0cc; }
    .flash.err{ background:#fff2f2; color:#9b1c1c; border:1px solid #f3c0c0; }
    .voltar-link { position:absolute; top:50px; left:40px; color:#12337b; text-decoration:none; font-size:19px; display:flex; gap:8px; z-index:10; }
    .voltar-link:hover { color:#0a2152; }
    
    /* Área da foto de perfil */
    .profile-pic-container { 
      position: relative; 
      margin-bottom: 20px; 
      cursor: pointer; 
    }
    .profile-pic { 
      width:125px; height:125px; border-radius:50%; 
      display:flex; align-items:center; justify-content:center;
      box-shadow:0 4px 8px rgba(0,0,0,.1); overflow:hidden; background:#12337b; 
    }
    .profile-pic img { width:100%; height:100%; object-fit:cover; }
    .profile-pic-overlay {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      border-radius: 50%;
      background: rgba(0,0,0,0.5);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      opacity: 0;
      transition: opacity 0.3s;
    }
    .profile-pic-container:hover .profile-pic-overlay {
      opacity: 1;
    }
    
    /* Menu de opções da foto */
    .photo-menu {
      position: absolute;
      top: 100%;
      left: 50%;
      transform: translateX(-50%);
      background: white;
      border-radius: 8px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
      width: 200px;
      z-index: 100;
      display: none;
      margin-top: 10px;
      overflow: hidden;
    }
    .photo-menu.show {
      display: block;
      animation: fadeIn 0.2s ease-out;
    }
    .photo-menu::before {
      content: '';
      position: absolute;
      top: -8px;
      left: 50%;
      transform: translateX(-50%);
      width: 0;
      height: 0;
      border-left: 8px solid transparent;
      border-right: 8px solid transparent;
      border-bottom: 8px solid white;
    }
    .photo-menu-item {
      padding: 12px 16px;
      display: flex;
      align-items: center;
      gap: 10px;
      cursor: pointer;
      transition: background 0.2s;
    }
    .photo-menu-item:hover {
      background: #f5f5f5;
    }
    .photo-menu-item i {
      width: 20px;
      text-align: center;
      color: #12337b;
    }
    .photo-menu-item.danger i {
      color: #dc2626;
    }
    .photo-menu-item.danger span {
      color: #dc2626;
    }
    
    form { width:100%; max-width:380px; }
    .input-container { margin-bottom:22px; }
    .label { font-size:13px; color:#6b7280; margin-bottom:6px; display:block; }
    .input_perfil { width:100%; padding:10px 5px; border:none; border-bottom:2px solid #12337b; background:transparent; outline:none; font-size:20px; color:#12337b; }
    .botoes { display:flex; gap:12px; margin-top:8px; }
    .btn { height:42px; padding:0 22px; background:transparent; color:#12337b; border:2px solid #12337b; border-radius:25px; cursor:pointer; transition:.2s; }
    .btn:hover { background:#12337b; color:#fff; }
    .right { flex:.9; background-image:url('../assets/fundo_login.png'); background-repeat:no-repeat; background-position:center;
             background-size:100% 100%; background-attachment:fixed; display:flex; flex-direction:column; justify-content:center;
             color:#fff; padding:40px; position:relative; }
    .right .capelo { position:absolute; top:30px; right:40px; width:110px; }
    .right h1 { font-size:80px; padding:0 0 0 8%; line-height:.95; font-weight:normal; }
    .overlay { position:fixed; inset:0; background:rgba(0,0,0,.3); display:none; z-index:50; }
    .overlay.show{ display:block; }
    .modal-senha { position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); width:400px; background:#fff; border-radius:15px;
                   padding:30px; box-shadow:0 4px 15px rgba(0,0,0,.3); display:none; flex-direction:column; z-index:60; }
    .modal-senha.show { display:flex; }
    .modal-senha h2 { text-align:center; margin-bottom:20px; color:#12337b; font-size:26px; }
    .modal-senha .senha-container { margin-bottom:14px; position:relative; }
    .modal-senha input { width:100%; margin-top:10px; padding:10px 35px 10px 5px; border:none; border-bottom:2px solid #12337b; background:transparent;
                         outline:none; font-size:18px; color:#12337b; }
    .modal-senha .toggle-olho { position:absolute; right:8px; bottom:8px; color:#12337b; cursor:pointer; font-size:16px; }
    .modal-senha .close-btn { position:absolute; top:8px; right:12px; font-size:28px; color:#12337b; cursor:pointer; }
    .modal-senha .salvar-btn { align-self:center; margin-top:10px; }
    
    /* Animações */
    @keyframes fadeIn {
      from { opacity: 0; transform: translateX(-50%) translateY(-10px); }
      to { opacity: 1; transform: translateX(-50%) translateY(0); }
    }

    .custom-confirm-modal {
  position: fixed;
  top: 50%; left: 50%;
  transform: translate(-50%, -50%);
  width: 340px;
  background: #222;
  color: #fff;
  border-radius: 16px;
  box-shadow: 0 4px 20px rgba(0,0,0,0.28);
  z-index: 130;
  padding: 34px 28px 26px 28px;
  display: none;
  flex-direction: column;
  align-items: center;
}
.custom-confirm-modal.show {
  display: flex;
  animation: fadeIn .18s;
}
.custom-confirm-modal h2 {
  color: #fff;
  font-size: 22px;
  text-align: center;
  margin-bottom: 12px;
}
.custom-confirm-modal p {
  color: #e5e7eb;
  font-size: 16px;
  text-align: center;
  margin-bottom: 22px;
}
.botoes-confirm {
  display: flex;
  gap: 14px;
  justify-content: center;
}
.custom-confirm-modal .btn {
  height: 40px;
  min-width: 90px;
  padding: 0 18px;
  border-radius: 24px;
  border: none;
  font-size: 16px;
  cursor: pointer;
  transition: .18s;
}
.custom-confirm-modal .confirm-btn {
  border: 2.3px solid #a5baff;
  background: #262e41;
  color: #a5baff;
}
.custom-confirm-modal .confirm-btn:hover {
  background: #a5baff;
  color: #222;
}
.custom-confirm-modal .cancel-btn {
  background: #30568d;
  color: #fff;
  border: 2.3px solid #30568d;
}
.custom-confirm-modal .cancel-btn:hover {
  background: #203a61;
  color: #fff;
}
#overlayRemover {
  position: fixed; inset: 0; background: rgba(0,0,0,.28); display: none; z-index: 120;
}
#overlayRemover.show { display: block; }

  </style>
</head>
<body>

<div class="container">

  <div class="left">
    <a href="inicio.php" class="voltar-link"><i class="fas fa-arrow-left"></i>Voltar</a>

    <?php if ($msg):  ?><div class="flash ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($erro): ?><div class="flash err"><?= htmlspecialchars($erro) ?></div><?php endif; ?>

    <div class="profile-pic-container" id="profilePicContainer">
      <div class="profile-pic">
        <img src="<?= htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Perfil" id="profileImage">
        <div class="profile-pic-overlay">
          <i class="fas fa-camera"></i>
        </div>
      </div>
      
      <!-- Menu de opções da foto -->
      <div class="photo-menu" id="photoMenu">
        <div class="photo-menu-item" id="chooseFromGallery">
          <i class="fas fa-images"></i>
          <span>Escolher da galeria</span>
        </div>
        <div class="photo-menu-item danger" id="removePhoto">
          <i class="fas fa-trash"></i>
          <span>Remover foto</span>
        </div>
      </div>
    </div>

    <form id="formPerfil" method="post" action="" enctype="multipart/form-data">
      <div class="input-container">
        <span class="label">Nome</span>
        <input class="input_perfil" type="text" name="nome" value="<?= $nomeVal ?>" required>
      </div>

      <div class="input-container">
        <span class="label">Escola</span>
        <input class="input_perfil" type="text" name="escola" value="<?= $escolaVal ?>">
      </div>

      <div class="input-container">
        <span class="label">E-mail</span>
        <input class="input_perfil" type="email" name="email" value="<?= $emailVal ?>" required>
      </div>

      <!-- Campos ocultos -->
      <input type="file" name="foto" id="foto" accept="image/*" style="display: none;">
      <input type="hidden" name="remover_foto" id="removerFoto" value="0">

      <div class="botoes">
        <button type="button" class="btn" id="abrirModalSenha">Alterar senha</button>
        <button type="submit" class="btn">Salvar</button>
      </div>

      <!-- Modal de confirmação para remover foto -->
<div class="overlay" id="overlayRemover"></div>
<div class="custom-confirm-modal" id="modalConfirmRemover">
  <h2>Remover foto de perfil</h2>
  <p>Tem certeza que deseja remover sua foto de perfil?</p>
  <div class="botoes-confirm">
    <button type="button" class="btn confirm-btn" id="btnConfirmaRemover">OK</button>
    <button class="btn cancel-btn" id="btnCancelaRemover">Cancelar</button>
  </div>
</div>

    </form>
  </div>

  <div class="right">
    <img class="capelo" src="../assets/capelo_branco.png" alt="Capelo">
    <h1>Bem-Vindo(a)</h1>
    <h1><?= $primeiro ?></h1>
  </div>

</div>

<!-- Modal de senha -->
<div class="overlay" id="overlay"></div>
<div class="modal-senha" id="modalSenha">
  <span class="close-btn" id="closeModal">&times;</span>
  <h2>Alterar Senha</h2>

  <div class="senha-container">
    <span class="label">Senha atual</span>
    <input type="password" class="input_perfil" placeholder="Senha atual" id="senhaAtual" name="senha_atual" form="formPerfil">
    <i class="fa-solid fa-eye-slash toggle-olho" data-target="senhaAtual"></i>
  </div>

  <div class="senha-container">
    <span class="label">Nova senha</span>
    <input type="password" class="input_perfil" placeholder="Nova senha" id="novaSenha" name="nova_senha" form="formPerfil">
    <i class="fa-solid fa-eye-slash toggle-olho" data-target="novaSenha"></i>
  </div>

  <div class="senha-container">
    <span class="label">Confirmar nova senha</span>
    <input type="password" class="input_perfil" placeholder="Confirmar nova senha" id="confirmaSenha" name="confirma_senha" form="formPerfil">
    <i class="fa-solid fa-eye-slash toggle-olho" data-target="confirmaSenha"></i>
  </div>

  <button type="submit" class="btn salvar-btn" form="formPerfil">Salvar</button>
</div>

<script>
  // Elementos do menu da foto
  const profilePicContainer = document.getElementById('profilePicContainer');
  const photoMenu = document.getElementById('photoMenu');
  const chooseFromGallery = document.getElementById('chooseFromGallery');
  const takePhoto = document.getElementById('takePhoto');
  const removePhoto = document.getElementById('removePhoto');
  const fileInput = document.getElementById('foto');
  const profileImage = document.getElementById('profileImage');
  const removerFotoInput = document.getElementById('removerFoto');
  const formPerfil = document.getElementById('formPerfil');
  
  // URL da imagem padrão
  const defaultImageUrl = '../assets/perfil_padrao.png';

  // Abrir/fechar menu ao clicar na foto
  profilePicContainer.addEventListener('click', (e) => {
    e.stopPropagation();
    photoMenu.classList.toggle('show');
  });

  // Fechar menu ao clicar fora
  document.addEventListener('click', () => {
    photoMenu.classList.remove('show');
  });

  // Escolher da galeria
  chooseFromGallery.addEventListener('click', () => {
    fileInput.click();
    photoMenu.classList.remove('show');
  });

  const modalConfirmRemover = document.getElementById('modalConfirmRemover');
const overlayRemover = document.getElementById('overlayRemover');
const btnConfirmaRemover = document.getElementById('btnConfirmaRemover');
const btnCancelaRemover = document.getElementById('btnCancelaRemover');

removePhoto.addEventListener('click', () => {
  photoMenu.classList.remove('show');
  overlayRemover.classList.add('show');
  modalConfirmRemover.classList.add('show');
});

btnConfirmaRemover.addEventListener('click', () => {
  removerFotoInput.value = '1';   // Sinaliza remoção para o backend no próximo submit
  fileInput.value = '';            // Limpa input do arquivo
  profileImage.src = defaultImageUrl; // Mostra imagem padrão
  overlayRemover.classList.remove('show');   // Fecha modal
  modalConfirmRemover.classList.remove('show'); // Fecha modal
  // não faz nada mais, espera o usuário clicar em "Salvar"
});


// Botão cancelar
btnCancelaRemover.addEventListener('click', () => {
  overlayRemover.classList.remove('show');
  modalConfirmRemover.classList.remove('show');
});
// Fechar ao clicar no overlay
overlayRemover.addEventListener('click', () => {
  overlayRemover.classList.remove('show');
  modalConfirmRemover.classList.remove('show');
});


  // Preview da foto selecionada
  fileInput.addEventListener('change', () => {
    const file = fileInput.files[0];
    if (file) {
      // Reseta o flag de remoção quando uma nova foto é selecionada
      removerFotoInput.value = '0';
      
      const reader = new FileReader();
      reader.onload = (e) => {
        profileImage.src = e.target.result;
      };
      reader.readAsDataURL(file);
    }
  });

  // Modal de senha
  const overlay    = document.getElementById('overlay');
  const modalSenha = document.getElementById('modalSenha');
  const abrirModal = document.getElementById('abrirModalSenha');
  const fecharX    = document.getElementById('closeModal');

  abrirModal.addEventListener('click', () => { overlay.classList.add('show'); modalSenha.classList.add('show'); });
  fecharX.addEventListener('click', () => { overlay.classList.remove('show'); modalSenha.classList.remove('show'); });
  overlay.addEventListener('click', () => { overlay.classList.remove('show'); modalSenha.classList.remove('show'); });

  document.querySelectorAll('.toggle-olho').forEach(icon => {
    icon.addEventListener('click', () => {
      const id = icon.getAttribute('data-target');
      const input = document.getElementById(id);
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
      } else {
        input.type = 'password';
        icon.classList.replace('fa-eye', 'fa-eye-eye-slash');
      }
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