<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

try {
  $payload = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);

  $formulario_id = (int)($payload['formulario_id'] ?? 0);
  $gabarito      = $payload['gabarito'] ?? []; // {"1":"B","2":"D",...}
  if ($formulario_id <= 0) { http_response_code(400); echo json_encode(['ok'=>false,'message'=>'formulario_id inválido']); exit; }

  $pdo->beginTransaction();

  // map numero->pergunta_id
  $stmt = $pdo->prepare('SELECT id, numero FROM perguntas WHERE formulario_id = :fid');
  $stmt->execute([':fid'=>$formulario_id]);
  $map = [];
  while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) $map[(int)$r['numero']] = (int)$r['id'];

  // zera
  $pdo->prepare('
    UPDATE alternativas a
    INNER JOIN perguntas p ON p.id = a.pergunta_id
    SET a.correta = 0
    WHERE p.formulario_id = :fid
  ')->execute([':fid'=>$formulario_id]);

  // marca corretas
  $upd = $pdo->prepare('UPDATE alternativas SET correta = 1 WHERE pergunta_id = :pid AND letra = :letra');
  foreach ($gabarito as $nStr => $L) {
    $pid = $map[(int)$nStr] ?? 0;
    $letra = strtoupper(trim((string)$L));
    if ($pid && in_array($letra,['A','B','C','D'],true)) $upd->execute([':pid'=>$pid, ':letra'=>$letra]);
  }

  $pdo->commit();
  echo json_encode(['ok'=>true]);

} catch (Throwable $e) {
  if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
  http_response_code(500);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}
