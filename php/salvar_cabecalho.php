<?php
// salvar_cabecalho.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';

try {
  $raw = file_get_contents('php://input');
  if ($raw === false) { throw new RuntimeException('Input vazio.'); }

  $in = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

  $id     = (int)($in['formulario_id'] ?? 0);
  $titulo = trim((string)($in['titulo'] ?? ''));

  if ($id <= 0) throw new RuntimeException('formulario_id inválido.');
  // Atualiza somente título (expanda aqui se tiver colunas curso/turma/etc)
  $stmt = $pdo->prepare("UPDATE formularios SET titulo = :titulo WHERE id = :id");
  $stmt->execute([':titulo'=>$titulo !== '' ? $titulo : null, ':id'=>$id]);

  echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
