<?php
session_start();
require_once 'config/conexao.php';
require_once 'config/funcoes.php';

if (!usuarioLogado()) {
    echo json_encode(['erro' => 'login']);
    exit;
}

$noticia_id = (int) ($_POST['noticia_id'] ?? 0);
$usuario_id = $_SESSION['usuario_id'];

if (!$noticia_id) {
    echo json_encode(['erro' => 'invalido']);
    exit;
}

// Verifica se já curtiu
$check = $conn->query("SELECT id FROM likes_noticia WHERE noticia_id = $noticia_id AND usuario_id = $usuario_id");

if ($check->num_rows > 0) {
    // Descurtir
    $conn->query("DELETE FROM likes_noticia WHERE noticia_id = $noticia_id AND usuario_id = $usuario_id");
    $acao = 'descurtido';
} else {
    // Curtir
    $conn->query("INSERT INTO likes_noticia (noticia_id, usuario_id) VALUES ($noticia_id, $usuario_id)");
    $acao = 'curtido';
}

$total = $conn->query("SELECT COUNT(*) as total FROM likes_noticia WHERE noticia_id = $noticia_id")->fetch_assoc()['total'];

echo json_encode(['acao' => $acao, 'total' => $total]);