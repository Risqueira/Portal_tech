<?php
session_start();
require_once '../config/conexao.php';
require_once '../config/funcoes.php';

if (!usuarioLogado()) {
    header('Location: ../login.php?aviso=acesso_restrito');
    exit;
}

$uid = $_SESSION['usuario_id'];
$u = $conn->query("SELECT * FROM usuarios WHERE id = $uid")->fetch_assoc();

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = sanitize($conn, $_POST['nome'] ?? '');
    $email = sanitize($conn, $_POST['email'] ?? '');
    $perfil = sanitize($conn, $_POST['perfil'] ?? '');
    if ($perfil === '') {
        $perfil = $u['perfil'] ?? '';
    }
    $sexo = sanitize($conn, $_POST['sexo'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $conf = $_POST['confirmar'] ?? '';

    if (!$nome || !$email) {
        $erro = 'Nome e e-mail são obrigatórios.';
    } elseif ($senha && strlen($senha) < 6) {
        $erro = 'A senha deve ter ao menos 6 caracteres.';
    } elseif ($senha && $senha !== $conf) {
        $erro = 'As senhas não coincidem.';
    } else {
        if ($senha) {
            $hash = password_hash($senha, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE usuarios SET nome=?, email=?, senha=?, sexo=?, perfil=? WHERE id=?");
            $stmt->bind_param('sssssi', $nome, $email, $hash, $sexo, $perfil, $uid);
        } else {
            $stmt = $conn->prepare("UPDATE usuarios SET nome=?, email=?, sexo=?, perfil=? WHERE id=?");
            $stmt->bind_param('ssssi', $nome, $email, $sexo, $perfil, $uid);
        }
        if ($stmt->execute()) {
            $_SESSION['usuario_nome'] = $nome;
            $_SESSION['usuario_perfil'] = $perfil;
            $u = $conn->query("SELECT * FROM usuarios WHERE id = $uid")->fetch_assoc();
            $u['nome'] = $nome;
            $u['email'] = $email;
            $u['perfil'] = $perfil;
            $u['sexo'] = $sexo;
            $sucesso = 'Dados atualizados com sucesso!';
        } else {
            $erro = 'Erro ao atualizar. Tente novamente.' . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minha conta — Portal Tech</title>
    <link rel="stylesheet" href="../assets/styles/style.css">
</head>

<body>

    <header>
        <div class="header-inner">
            <div class="logo"><a href="../index.php">&lt;<span>portal</span>_tech/&gt;</a></div>
            <nav>
                <a href="../index.php">Início</a>
                <a href="dashboard.php">Painel</a>
            </nav>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-ghost btn-sm">← Painel</a>
                <a href="../logout.php" class="btn btn-ghost btn-sm">Sair</a>
            </div>
        </div>
    </header>

    <div class="dash-wrapper" style="max-width:600px;">

        <div class="form-page-header">
            <div class="auth-eyebrow">// editar perfil</div>
            <h1>Minha conta</h1>
        </div>

        <div class="perfil-preview">
            <div id="avatar-wrap">
                <?php if (!empty($u['perfil'])): ?>
                    <img id="avatar-img" src="<?= htmlspecialchars($u['perfil']) ?>" alt="Foto">
                <?php else: ?>
                    <div class="avatar-placeholder">
                        <?= strtoupper(mb_substr($u['nome'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <strong><?= htmlspecialchars($u['nome']) ?></strong>
                <p><?= htmlspecialchars($u['email']) ?></p>
            </div>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-erro"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
        <?php if ($sucesso): ?>
            <div class="alert alert-sucesso"><?= htmlspecialchars($sucesso) ?></div><?php endif; ?>

        <form method="POST" class="news-form">
            <div class="form-group">
                <label for="perfil">URL da foto de perfil</label>
                <input type="url" id="perfil" name="perfil" placeholder="https://exemplo.com/sua-foto.jpg"
                    value="<?= htmlspecialchars($u['perfil'] ?? '') ?>">
                <small class="form-hint">Cole o link de uma imagem da internet</small>
            </div>
            <div class="form-group">
                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome" required value="<?= htmlspecialchars($u['nome']) ?>">
            </div>
            <div class="form-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars($u['email']) ?>">
            </div>
            <div class="form-group">
                <label for="sexo">Sexo</label>
                <div class="select-wrap">
                    <select id="sexo" name="sexo">
                        <option value="">Prefiro não informar</option>
                        <option value="masculino" <?= ($u['sexo'] ?? '') === 'masculino' ? 'selected' : '' ?>>Masculino
                        </option>
                        <option value="feminino" <?= ($u['sexo'] ?? '') === 'feminino' ? 'selected' : '' ?>>Feminino
                        </option>
                        <option value="outro" <?= ($u['sexo'] ?? '') === 'outro' ? 'selected' : '' ?>>Outro</option>
                        <option value="prefiro_nao_dizer" <?= ($u['sexo'] ?? '') === 'prefiro_nao_dizer' ? 'selected' : '' ?>>Prefiro não dizer</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="senha">Nova senha <span class="form-hint">(opcional)</span></label>
                <input type="password" id="senha" name="senha" placeholder="Deixe em branco para manter">
            </div>
            <div class="form-group">
                <label for="confirmar">Confirmar nova senha</label>
                <input type="password" id="confirmar" name="confirmar" placeholder="Repita a nova senha">
            </div>
            <div class="form-actions">
                <a href="excluir_usuario.php" onclick="return confirm('Excluir sua conta permanentemente?')"
                    class="btn btn-danger" style="margin-right:auto">Excluir conta</a>
                <a href="dashboard.php" class="btn btn-ghost">Cancelar</a>
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>

    <footer>
        &lt;<span>portal_tech</span>/&gt; &mdash; <?= date('Y') ?>
    </footer>
</body>

</html>