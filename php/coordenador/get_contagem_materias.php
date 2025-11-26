<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$search = $_GET['search'] ?? '';
$sortField = $_GET['sortField'] ?? 'nome';
$sortOrder = strtoupper($_GET['sortOrder'] ?? 'ASC');
$allowedFields = ['nome', 'quantidade_provas'];
if (!in_array($sortField, $allowedFields)) $sortField = 'nome';
if ($sortOrder !== 'DESC') $sortOrder = 'ASC';

if ($search) {
  $stmt = $pdo->prepare("SELECT id, nome AS materia, quantidade_provas AS qtd FROM materias WHERE LOWER(nome) LIKE LOWER(?) ORDER BY $sortField $sortOrder");
  $stmt->execute(["%$search%"]);
} else {
  $stmt = $pdo->prepare("SELECT id, nome AS materia, quantidade_provas AS qtd FROM materias ORDER BY $sortField $sortOrder");
  $stmt->execute();
}

$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($result);

$allowedFields = ['nome', 'quantidade_provas'];  // campos válidos
$sortField = $_GET['sortField'] ?? 'nome';  // Campo de ordenação padrão
$sortOrder = strtoupper($_GET['sortOrder'] ?? 'ASC');
if (!in_array($sortField, $allowedFields)) {
    $sortField = 'nome';  // Se o campo não for válido, usa 'nome'
}
if ($sortOrder !== 'DESC') {
    $sortOrder = 'ASC';  // Se não for DESC, define como ASC
}

$sql = "SELECT id, nome AS materia, quantidade_provas AS qtd FROM materias 
        WHERE LOWER(nome) LIKE LOWER(?) 
        ORDER BY $sortField $sortOrder";
$stmt = $pdo->prepare($sql);
$stmt->execute(["%$search%"]);

