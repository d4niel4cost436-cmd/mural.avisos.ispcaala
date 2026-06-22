<?php
/**
 * ============================================================
 * ADMIN.PHP - Painel Administrativo do Mural ISPCAALA
 * ============================================================
 * Funcionalidades:
 * - Proteção de acesso (só entra quem fez login)
 * - Dashboard rápido (totais)
 * - Formulário de postagem com preview ao vivo
 * - CRUD completo: Criar, Editar, Apagar avisos
 * ============================================================
 */

session_start();
require_once __DIR__ . '/config/conexao.php';

// --- Proteção de rota: só entra quem está autenticado ---
if (empty($_SESSION['admin_logado'])) {
    header('Location: login.php');
    exit;
}

$mensagemSucesso = '';
$mensagemErro = '';

// Aviso em edição (se vier ?editar=ID na URL)
$avisoEditando = null;

/**
 * ------------------------------------------------------------
 * AÇÃO: CRIAR ou ATUALIZAR AVISO (mesmo formulário serve para os dois)
 * ------------------------------------------------------------
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'salvar') {

    // REQUISITO DA PROVA: trim() em todos os inputs
    // REQUISITO DA PROVA: operador ?? para evitar valores nulos/indefinidos
    $idAviso   = trim($_POST['id'] ?? '');
    $titulo    = trim($_POST['titulo'] ?? '');
    $mensagem  = trim($_POST['mensagem'] ?? '');
    $categoria = trim($_POST['categoria'] ?? 'Geral');
    $fixado    = isset($_POST['fixado']) ? 1 : 0;

    // Validação inteligente: título e mensagem não podem ficar vazios
    $categoriasValidas = ['Urgente', 'Academico', 'Evento', 'Geral'];
    if (!in_array($categoria, $categoriasValidas, true)) {
        $categoria = 'Geral';
    }

    if ($titulo === '' || $mensagem === '') {
        $mensagemErro = 'Título e mensagem são obrigatórios.';
    } else {
        if ($idAviso !== '' && ctype_digit($idAviso)) {
            // --- ATUALIZAR aviso existente ---
            $stmt = $pdo->prepare(
                "UPDATE avisos
                 SET titulo = :titulo, mensagem = :mensagem, categoria = :categoria, fixado = :fixado
                 WHERE id = :id"
            );
            // REQUISITO DA PROVA: bindValue() explícito no UPDATE
            $stmt->bindValue(':titulo', $titulo, PDO::PARAM_STR);
            $stmt->bindValue(':mensagem', $mensagem, PDO::PARAM_STR);
            $stmt->bindValue(':categoria', $categoria, PDO::PARAM_STR);
            $stmt->bindValue(':fixado', $fixado, PDO::PARAM_INT);
            $stmt->bindValue(':id', (int) $idAviso, PDO::PARAM_INT);
            $stmt->execute();

            $mensagemSucesso = 'Aviso atualizado com sucesso!';
        } else {
            // --- CRIAR novo aviso ---
            $stmt = $pdo->prepare(
                "INSERT INTO avisos (titulo, mensagem, categoria, fixado, visualizacoes, data_postagem)
                 VALUES (:titulo, :mensagem, :categoria, :fixado, 0, NOW())"
            );
            // REQUISITO DA PROVA: bindValue() explícito no INSERT
            $stmt->bindValue(':titulo', $titulo, PDO::PARAM_STR);
            $stmt->bindValue(':mensagem', $mensagem, PDO::PARAM_STR);
            $stmt->bindValue(':categoria', $categoria, PDO::PARAM_STR);
            $stmt->bindValue(':fixado', $fixado, PDO::PARAM_INT);
            $stmt->execute();

            $mensagemSucesso = 'Aviso publicado com sucesso!';
        }
    }
}

/**
 * ------------------------------------------------------------
 * AÇÃO: APAGAR AVISO
 * ------------------------------------------------------------
 */
if (isset($_GET['apagar']) && ctype_digit($_GET['apagar'])) {
    $stmt = $pdo->prepare("DELETE FROM avisos WHERE id = :id");
    $stmt->bindValue(':id', (int) $_GET['apagar'], PDO::PARAM_INT);
    $stmt->execute();
    $mensagemSucesso = 'Aviso apagado com sucesso!';
}

/**
 * ------------------------------------------------------------
 * AÇÃO: CARREGAR AVISO PARA EDIÇÃO
 * ------------------------------------------------------------
 */
if (isset($_GET['editar']) && ctype_digit($_GET['editar'])) {
    $stmt = $pdo->prepare("SELECT * FROM avisos WHERE id = :id");
    $stmt->bindValue(':id', (int) $_GET['editar'], PDO::PARAM_INT);
    $stmt->execute();
    $avisoEditando = $stmt->fetch();
}

/**
 * ------------------------------------------------------------
 * DASHBOARD: estatísticas rápidas
 * ------------------------------------------------------------
 */
$totalAvisos    = (int) $pdo->query("SELECT COUNT(*) AS total FROM avisos")->fetch()['total'];
$totalUrgentes  = (int) $pdo->query("SELECT COUNT(*) AS total FROM avisos WHERE categoria = 'Urgente'")->fetch()['total'];
$ultimoAviso    = $pdo->query("SELECT titulo, data_postagem FROM avisos ORDER BY data_postagem DESC LIMIT 1")->fetch();

/**
 * ------------------------------------------------------------
 * Lista completa de avisos para o CRUD
 * ------------------------------------------------------------
 */
$todosAvisos = $pdo->query(
    "SELECT id, titulo, categoria, fixado, visualizacoes, data_postagem
     FROM avisos
     ORDER BY fixado DESC, data_postagem DESC"
)->fetchAll();

function infoCategoriaAdmin(string $categoria): array
{
    $mapa = [
        'Urgente'   => ['classe' => 'tag-categoria--urgente', 'nome' => 'Urgente'],
        'Academico' => ['classe' => 'tag-categoria--academico', 'nome' => 'Acadêmico'],
        'Evento'    => ['classe' => 'tag-categoria--evento', 'nome' => 'Evento'],
        'Geral'     => ['classe' => 'tag-categoria--geral', 'nome' => 'Geral'],
    ];
    return $mapa[$categoria] ?? $mapa['Geral'];
}
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo | ISPCAALA</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <header class="admin-topo">
        <div class="navbar__marca">
            <div class="navbar__logo">IS</div>
            <div class="navbar__texto">
                <div class="navbar__titulo">Painel Administrativo</div>
                <div class="navbar__subtitulo">Bem-vindo(a), <?= htmlspecialchars($_SESSION['admin_usuario'], ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </div>
        <div class="navbar__acoes">
            <a href="index.php" class="btn-icone">Mural</a><br>
            <a href="logout.php" class="btn-admin">Sair</a>
        </div>
    </header>

    <div class="admin-container">

        <?php if ($mensagemSucesso): ?>
            <div class="alerta alerta--sucesso"><?= htmlspecialchars($mensagemSucesso, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($mensagemErro): ?>
            <div class="alerta alerta--erro"><?= htmlspecialchars($mensagemErro, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="dashboard">
            <div class="dashboard-card">
                <div class="dashboard-card__numero"><?= $totalAvisos ?></div>
                <div class="dashboard-card__label">Total de avisos</div>
            </div>
            <div class="dashboard-card">
                <div class="dashboard-card__numero dashboard-card__numero--destaque"><?= $totalUrgentes ?></div>
                <div class="dashboard-card__label">Avisos urgentes</div>
            </div>
            <div class="dashboard-card">
                <div class="dashboard-card__numero" style="font-size:16px;">
                    <?= $ultimoAviso ? htmlspecialchars($ultimoAviso['titulo'], ENT_QUOTES, 'UTF-8') : '—' ?>
                </div>
                <div class="dashboard-card__label">Último aviso postado</div>
            </div>
        </div>

        <div class="admin-grid">

            <div class="painel">
                <h2 class="painel__titulo">
                    <?= $avisoEditando ? '✏️ Editar Aviso' : 'Novo Aviso' ?>
                </h2>

                <form method="POST" action="admin.php" id="formAviso">
                    <input type="hidden" name="acao" value="salvar">
                    <input type="hidden" name="id" value="<?= $avisoEditando ? (int) $avisoEditando['id'] : '' ?>">

                    <div class="campo">
                        <label for="inputTitulo">Título</label>
                        <input
                            type="text" id="inputTitulo" name="titulo" maxlength="150" required
                            placeholder="Ex: Início das Matrículas 2026/2027"
                            value="<?= $avisoEditando ? htmlspecialchars($avisoEditando['titulo'], ENT_QUOTES, 'UTF-8') : '' ?>"
                            oninput="atualizarPreview()"
                        >
                    </div>

                    <div class="campo">
                        <label for="inputMensagem">Mensagem</label>
                        <textarea
                            id="inputMensagem" name="mensagem" required
                            placeholder="Escreve aqui o conteúdo completo do aviso..."
                            oninput="atualizarPreview()"
                        ><?= $avisoEditando ? htmlspecialchars($avisoEditando['mensagem'], ENT_QUOTES, 'UTF-8') : '' ?></textarea>
                    </div>

                    <div class="campo">
                        <label for="inputCategoria">Categoria</label>
                        <select id="inputCategoria" name="categoria" onchange="atualizarPreview()">
                            <?php
                            $categorias = ['Urgente' => 'Urgente', 'Academico' => 'Acadêmico', 'Evento' => 'Evento', 'Geral' => 'Geral'];
                            $categoriaAtual = $avisoEditando['categoria'] ?? 'Geral';
                            foreach ($categorias as $valor => $rotulo):
                            ?>
                                <option value="<?= $valor ?>" <?= $categoriaAtual === $valor ? 'selected' : '' ?>><?= $rotulo ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo campo-checkbox">
                        <input
                            type="checkbox" id="inputFixado" name="fixado"
                            <?= !empty($avisoEditando['fixado']) ? 'checked' : '' ?>
                            onchange="atualizarPreview()"
                        >
                        <label for="inputFixado" style="margin-bottom:0;">📌 Fixar este aviso no topo</label>
                    </div>

                    <button type="submit" class="btn-primario btn-destaque">
                        <?= $avisoEditando ? 'Atualizar Aviso' : 'Publicar Aviso' ?>
                    </button>

                    <?php if ($avisoEditando): ?>
                        <a href="admin.php" style="display:block; text-align:center; margin-top:12px; font-size:13px; color: var(--cor-texto-suave);">Cancelar edição</a>
                    <?php endif; ?>
                </form>

                <div class="preview-label">👁️ Pré-visualização ao vivo</div>
                <article class="card-aviso <?= !empty($avisoEditando['fixado']) ? 'card-aviso--fixado' : '' ?>" id="previewCard" style="animation:none; opacity:1; transform:none;">
                    <div class="card-aviso__alfinete" id="previewAlfinete" style="<?= !empty($avisoEditando['fixado']) ? '' : 'display:none;' ?>">📌</div>
                    <div class="card-aviso__topo">
                        <?php $catPreview = infoCategoriaAdmin($categoriaAtual ?? 'Geral'); ?>
                        <span class="tag-categoria <?= $catPreview['classe'] ?>" id="previewTag"><?= $catPreview['nome'] ?></span>
                        <span class="card-aviso__data">Agora mesmo</span>
                    </div>
                    <h2 class="card-aviso__titulo" id="previewTitulo"><?= $avisoEditando ? htmlspecialchars($avisoEditando['titulo'], ENT_QUOTES, 'UTF-8') : 'Título do aviso aparece aqui' ?></h2>
                    <p class="card-aviso__mensagem" id="previewMensagem"><?= $avisoEditando ? htmlspecialchars($avisoEditando['mensagem'], ENT_QUOTES, 'UTF-8') : 'A mensagem do aviso aparece aqui conforme escreves no formulário ao lado.' ?></p>
                    <div class="card-aviso__rodape">
                        <span class="card-aviso__visualizacoes">👁️ 0 visualizações</span>
                    </div>
                </article>
            </div>

            <div class="painel">
                <h2 class="painel__titulo">Avisos Publicados (<?= count($todosAvisos) ?>)</h2>

                <div class="lista-admin">
                    <?php if (empty($todosAvisos)): ?>
                        <div class="empty-state">
                            <div class="empty-state__icone">🗒️</div>
                            <div class="empty-state__titulo">Nenhum aviso publicado ainda</div>
                            <div class="empty-state__texto">Usa o formulário ao lado para criar o primeiro aviso.</div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($todosAvisos as $item): ?>
                            <?php $catItem = infoCategoriaAdmin($item['categoria']); ?>
                            <div class="item-admin">
                                <div class="item-admin__info">
                                    <div class="item-admin__titulo">
                                        <?= $item['fixado'] ? '📌 ' : '' ?><?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div class="item-admin__meta">
                                        <span class="tag-categoria <?= $catItem['classe'] ?>"><?= $catItem['nome'] ?></span>
                                        <span><?= (int) $item['visualizacoes'] ?> visualizações</span>
                                        <span>Data:<?= date('d/m/Y H:i', strtotime($item['data_postagem'])) ?></span>
                                    </div>
                                </div>
                                <div class="item-admin__acoes">
                                    <a href="admin.php?editar=<?= (int) $item['id'] ?>" class="btn-editar">Editar</a>
                                    <a href="admin.php?apagar=<?= (int) $item['id'] ?>" class="btn-apagar" onclick="return confirm('Tens a certeza que queres apagar este aviso? Esta ação não pode ser desfeita.');">Apagar</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>
