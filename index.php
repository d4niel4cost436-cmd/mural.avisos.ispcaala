<?php
/**
 * ============================================================
 * INDEX.PHP - Página Pública do Mural de Avisos ISPCAALA
 * ============================================================
 * Aqui qualquer aluno/professor consegue ver os avisos publicados
 * pela direção, sem precisar de login.
 * ============================================================
 */

require_once __DIR__ . '/config/conexao.php';

/**
 * ------------------------------------------------------------
 * REQUISITO DA PROVA: Contador de visualizações
 * Quando alguém abre um aviso específico (via ?ver=ID), soma +1
 * na coluna "visualizacoes" usando Prepared Statement com PDO.
 * ------------------------------------------------------------
 */
if (isset($_GET['ver']) && ctype_digit($_GET['ver'])) {
    $idVisto = (int) $_GET['ver'];

    $stmtVisualizacao = $pdo->prepare(
        "UPDATE avisos SET visualizacoes = visualizacoes + 1 WHERE id = :id"
    );
    // REQUISITO DA PROVA: bindValue() explícito (em vez de passar array direto no execute)
    $stmtVisualizacao->bindValue(':id', $idVisto, PDO::PARAM_INT);
    $stmtVisualizacao->execute();
}

/**
 * ------------------------------------------------------------
 * Buscar todos os avisos.
 * Ordenação: primeiro os fixados (alfinete), depois do mais
 * recente para o mais antigo.
 * ------------------------------------------------------------
 */
$stmt = $pdo->query(
    "SELECT id, titulo, mensagem, categoria, fixado, visualizacoes, data_postagem
     FROM avisos
     ORDER BY fixado DESC, data_postagem DESC"
);
$avisos = $stmt->fetchAll();

$totalAvisos = count($avisos);

/**
 * ------------------------------------------------------------
 * REQUISITO DA PROVA: Data relativa inteligente usando time()
 * Converte a data de postagem em algo como "há 2 horas".
 * ------------------------------------------------------------
 */
function dataRelativa(string $dataPostagem): string
{
    $agora = time();
    $dataAviso = strtotime($dataPostagem);
    $diferenca = $agora - $dataAviso; // segundos passados desde a postagem

    if ($diferenca < 60) {
        return 'Agora mesmo';
    } elseif ($diferenca < 3600) {
        $minutos = floor($diferenca / 60);
        return 'Há ' . $minutos . ' minuto' . ($minutos > 1 ? 's' : '');
    } elseif ($diferenca < 86400) {
        $horas = floor($diferenca / 3600);
        return 'Há ' . $horas . ' hora' . ($horas > 1 ? 's' : '');
    } elseif ($diferenca < 604800) {
        $dias = floor($diferenca / 86400);
        return 'Há ' . $dias . ' dia' . ($dias > 1 ? 's' : '');
    } else {
        // Mais de uma semana: mostra a data normal
        return date('d/m/Y', $dataAviso);
    }
}

/**
 * Mapeia a categoria para a classe CSS e o nome de exibição
 */
function infoCategoria(string $categoria): array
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
    <title>Mural de Avisos | ISPCAALA</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <header class="navbar">
        <div class="navbar__marca">
        <div class="navbar__logo">IS> </div>
            <div class="navbar__texto">
                <div class="navbar__titulo">ISPCAALA</div>
                <div class="navbar__subtitulo">Instituto Superior Politécnico da Caála</div>
            </div>
        </div>
        <div class="navbar__acoes">
            <button id="botaoModoEscuro" class="btn-icone" title="Alternar modo escuro" aria-label="Alternar modo escuro">🌙</button>
            <a href="login.php" class="btn-admin">Área Administrativa</a>
        </div>
    </header>

    <section class="hero">
        <div class="hero__conteudo">
            <span class="hero__selo">Comunicação oficial da instituição</span>
            <h1 class="hero__titulo">Mural Oficial de Avisos <br>do ISP Caála</h1>
        
            <p class="hero__descricao">Fica a par de tudo o que acontece na instituição: avisos académicos, eventos e comunicados urgentes, sempre atualizados.</p>
            <div class="hero__contador">
                <span class="hero__contador-numero"><?= $totalAvisos ?></span>
                <span class="hero__contador-texto">avisos publicados</span>
            </div>
        </div>
    </section>

    <section class="filtros">
        <div class="filtros__caixa">
            <div class="filtros__busca">
                <span class="filtros__busca-icone">🔍</span>
                <input type="text" id="campoBusca" placeholder="Buscar por título ou palavra-chave...">
            </div>
            <div class="filtros__categorias">
                <button class="filtro-cat ativo" data-categoria="todas">Todas</button>
                <button class="filtro-cat" data-categoria="Urgente"> Urgente</button>
                <button class="filtro-cat" data-categoria="Academico">Acadêmico</button>
                <button class="filtro-cat" data-categoria="Evento">Evento</button>
                <button class="filtro-cat" data-categoria="Geral">Geral</button>
            </div>
        </div>
    </section>

    <!-- ===================== GRID DE AVISOS ===================== -->
    <section class="secao-avisos">
        <div class="grid-avisos" id="gridAvisos">

            <?php if ($totalAvisos === 0): ?>
                <!-- REQUISITO: Empty State bonito -->
                <div class="empty-state">
                    <div class="empty-state__icone">🗒️</div>
                    <div class="empty-state__titulo">Nenhum aviso no momento</div>
                    <div class="empty-state__texto">Quando a direção publicar um novo comunicado, ele vai aparecer aqui.</div>
                </div>

            <?php else: ?>
                <?php foreach ($avisos as $indice => $aviso): ?>
                    <?php $cat = infoCategoria($aviso['categoria']); ?>
                    <article
                        id="aviso-<?= (int) $aviso['id'] ?>"
                        class="card-aviso <?= $aviso['fixado'] ? 'card-aviso--fixado' : '' ?>"
                        style="--i: <?= $indice ?>;"
                        data-titulo="<?= htmlspecialchars(mb_strtolower($aviso['titulo']), ENT_QUOTES, 'UTF-8') ?>"
                        data-mensagem="<?= htmlspecialchars(mb_strtolower($aviso['mensagem']), ENT_QUOTES, 'UTF-8') ?>"
                        data-categoria="<?= htmlspecialchars($aviso['categoria'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                        <?php if ($aviso['fixado']): ?>
                            <div class="card-aviso__alfinete" title="Aviso fixado">📌</div>
                        <?php endif; ?>

                        <div class="card-aviso__topo">
                            <span class="tag-categoria <?= $cat['classe'] ?>"><?= $cat['nome'] ?></span>
                            <span class="card-aviso__data"><?= dataRelativa($aviso['data_postagem']) ?></span>
                        </div>

                        <h2 class="card-aviso__titulo"><?= htmlspecialchars($aviso['titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="card-aviso__mensagem"><?= htmlspecialchars($aviso['mensagem'], ENT_QUOTES, 'UTF-8') ?></p>

                        <div class="card-aviso__rodape">
                            <span class="card-aviso__visualizacoes">
                                👁️ <?= (int) $aviso['visualizacoes'] ?> visualizações
                            </span>
                            <div class="card-aviso__acoes">
                                <a href="?ver=<?= (int) $aviso['id'] ?>#aviso-<?= (int) $aviso['id'] ?>" class="btn-mini" title="Marcar como visualizado">👁️</a>
                                <button class="btn-mini btn-partilhar" data-id="<?= (int) $aviso['id'] ?>" data-titulo="<?= htmlspecialchars($aviso['titulo'], ENT_QUOTES, 'UTF-8') ?>" title="Partilhar no WhatsApp">📤</button>
                                <button class="btn-mini btn-imprimir" title="Imprimir aviso">🖨️</button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </section>

    <!-- ===================== RODAPÉ ===================== -->
    <footer class="rodape">
        © <?= date('Y') ?> ISPCAALA — Instituto Superior Politécnico da Caála.
    </footer>

    <script src="js/script.js"></script>
</body>
</html>
