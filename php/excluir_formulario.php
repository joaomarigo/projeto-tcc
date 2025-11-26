<?php
session_start();
require_once __DIR__ . '/config.php'; // deve definir $pdo

// ==== DEBUG TEMPORÁRIO (remova em produção) ====
ini_set('display_errors', 1);
error_reporting(E_ALL);

// >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
// Ajuste o nome abaixo para o arquivo da SUA lista de provas.
// Ex.: se sua lista é este arquivo que você me mandou, coloque exatamente o nome dele.
// Ex.: "formularios.php" ou "provas.php" (o que existir de fato).
$LIST_PAGE = 'formularios.php';
// <<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<

try {
    if (!isset($_GET['id']) && !isset($_POST['id'])) {
        header("Location: {$LIST_PAGE}?deleted=0&reason=missing_id");
        exit;
    }

    $id = isset($_POST['id']) ? (int)$_POST['id'] : (int)$_GET['id'];
    if ($id <= 0) {
        header("Location: {$LIST_PAGE}?deleted=0&reason=invalid_id");
        exit;
    }

    // Garanta que o PDO lance exceção
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Se houver relacionamentos (FK) que impedem o delete, isso pode lançar exceção.
    $stmt = $pdo->prepare("DELETE FROM formularios WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        header("Location: {$LIST_PAGE}?deleted=1");
    } else {
        // Ninguém apagado: id não existe
        header("Location: {$LIST_PAGE}?deleted=0&reason=not_found");
    }
    exit;
} catch (PDOException $e) {
    // Se cair aqui, provavelmente é constraint/FK ou outro erro SQL
    // Para debug, você pode logar a mensagem:
    // error_log('DELETE formularios erro: ' . $e->getMessage());
    header("Location: {$LIST_PAGE}?deleted=0&reason=sql_error");
    exit;
} catch (Exception $e) {
    header("Location: {$LIST_PAGE}?deleted=0&reason=exception");
    exit;
}
