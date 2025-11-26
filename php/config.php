<?php
/* ============================
 *   DETECÇÃO AUTOMÁTICA DE AMBIENTE
 * ============================ */
// Detecta se está em localhost ou produção
$isLocalhost = (
    in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']) ||
    strpos($_SERVER['HTTP_HOST'], 'localhost') !== false ||
    strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false
);

/* ============================
 *   DB (PDO)
 * ============================ */
$DB_HOST = 'localhost';
$DB_NAME = 'avaliamais';
$DB_USER = 'root';
$DB_PASS = '';
$DB_CHAR = 'utf8mb4';

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHAR}";
$options = [
  PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
  $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
  http_response_code(500);
  echo "Erro ao conectar no banco.";
  exit;
}

/* ============================
 *   PATHS / URLs DO PROJETO
 * ============================ */
// Define BASE_URL baseado no ambiente
if ($isLocalhost) {
    define('BASE_URL', '/proj_avalia');  // localhost com subpasta
} else {
    define('BASE_URL', '');  // produção (Hostinger - raiz do site)
}

define('ASSETS_URL', rtrim(BASE_URL, '/').'/assets');

// Caminho FÍSICO (disco) para salvar fotos
if ($isLocalhost) {
    // Localhost (Windows/XAMPP)
    define(
      'UPLOAD_PERFIS_DIR',
      rtrim(dirname(__DIR__), DIRECTORY_SEPARATOR)
      . DIRECTORY_SEPARATOR . 'uploads'
      . DIRECTORY_SEPARATOR . 'perfis'
    );
} else {
    // Produção (Hostinger - Linux)
    define(
      'UPLOAD_PERFIS_DIR',
      rtrim(dirname(__DIR__), DIRECTORY_SEPARATOR)
      . DIRECTORY_SEPARATOR . 'uploads'
      . DIRECTORY_SEPARATOR . 'perfis'
    );
}

// Caminho RELATIVO que vai para o BD (e depois vira URL pública)
define('UPLOAD_PERFIS_URL', rtrim(BASE_URL, '/').'/uploads/perfis');

// Garante que a pasta exista
if (!is_dir(UPLOAD_PERFIS_DIR)) {
  @mkdir(UPLOAD_PERFIS_DIR, 0775, true);
}

/* ============================
 *   Helper de URL da foto
 * ============================ */
if (!function_exists('foto_public_url')) {
  function foto_public_url(?string $path): string {
    // Sem foto => padrão
    if (!$path || trim($path) === '') {
      return ASSETS_URL . '/perfil_padrao.png';
    }

    $path = trim($path);

    // Já é absoluta?
    if (preg_match('#^https?://#i', $path)) return $path;

    // Se já vier com a BASE_URL, devolve como está
    $base = rtrim(BASE_URL, '/').'/';
    if (BASE_URL !== '' && strpos($path, $base) === 0) return $path;

    // Só nome de arquivo? joga na pasta pública de perfis
    if (strpos($path, '/') === false) {
      $path = UPLOAD_PERFIS_URL . '/' . $path;
      return $path;
    }

    // Garante barra inicial e prefixa BASE_URL
    if ($path[0] !== '/') $path = '/'.ltrim($path, '/');
    
    // Se BASE_URL está vazio (produção), não adiciona barra duplicada
    if (BASE_URL === '') {
        return $path;
    }
    
    return rtrim(BASE_URL, '/') . $path;
  }
}
