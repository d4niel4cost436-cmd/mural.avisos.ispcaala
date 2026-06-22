/* ============================================================
   MURAL DE AVISOS ISPCAALA - JAVASCRIPT
   ============================================================
   REQUISITO DA PROVA: JavaScript Vanilla (sem frameworks)
   Funcionalidades:
   1. Filtro de busca em tempo real (sem recarregar a página)
   2. Filtro por categoria (botões)
   3. Modo escuro com persistência em localStorage
   4. Partilhar aviso no WhatsApp
   5. Imprimir aviso individual
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    /* ------------------------------------------------------------
       1. FILTRO INTELIGENTE - BUSCA POR TÍTULO/MENSAGEM
       Não recarrega a página: percorre os cards já carregados no
       DOM e esconde os que não correspondem ao termo digitado.
    ------------------------------------------------------------ */
    const campoBusca = document.getElementById('campoBusca');
    const cards = document.querySelectorAll('.card-aviso');
    const botoesCategoria = document.querySelectorAll('.filtro-cat');
    const gridAvisos = document.getElementById('gridAvisos');
    let categoriaAtiva = 'todas';

    function aplicarFiltros() {
        const termo = campoBusca ? campoBusca.value.trim().toLowerCase() : '';
        let visiveis = 0;

        cards.forEach(function (card) {
            const titulo = card.dataset.titulo || '';
            const mensagem = card.dataset.mensagem || '';
            const categoria = card.dataset.categoria || '';

            const correspondeTexto = titulo.includes(termo) || mensagem.includes(termo);
            const correspondeCategoria = categoriaAtiva === 'todas' || categoria === categoriaAtiva;

            if (correspondeTexto && correspondeCategoria) {
                card.style.display = '';
                visiveis++;
            } else {
                card.style.display = 'none';
            }
        });

        // Mostra uma mensagem amigável se nenhum aviso corresponder à busca
        let mensagemVazia = document.getElementById('mensagemBuscaVazia');
        if (visiveis === 0) {
            if (!mensagemVazia && gridAvisos) {
                mensagemVazia = document.createElement('div');
                mensagemVazia.id = 'mensagemBuscaVazia';
                mensagemVazia.className = 'empty-state';
                mensagemVazia.innerHTML = `
                    <div class="empty-state__icone">🔍</div>
                    <div class="empty-state__titulo">Nenhum aviso encontrado</div>
                    <div class="empty-state__texto">Tenta outro termo de busca ou outra categoria.</div>
                `;
                gridAvisos.appendChild(mensagemVazia);
            }
        } else if (mensagemVazia) {
            mensagemVazia.remove();
        }
    }

    if (campoBusca) {
        campoBusca.addEventListener('input', aplicarFiltros);
    }

    /* ------------------------------------------------------------
       2. FILTRO POR CATEGORIA (botões clicáveis)
    ------------------------------------------------------------ */
    botoesCategoria.forEach(function (botao) {
        botao.addEventListener('click', function () {
            botoesCategoria.forEach(function (b) { b.classList.remove('ativo'); });
            botao.classList.add('ativo');
            categoriaAtiva = botao.dataset.categoria;
            aplicarFiltros();
        });
    });

    /* ------------------------------------------------------------
       3. MODO ESCURO - persistido em localStorage
    ------------------------------------------------------------ */
    const botaoModoEscuro = document.getElementById('botaoModoEscuro');
    const corpo = document.body;

    function aplicarTemaGuardado() {
        const temaGuardado = localStorage.getItem('ispcaala_tema');
        if (temaGuardado === 'escuro') {
            corpo.classList.add('dark');
            if (botaoModoEscuro) botaoModoEscuro.textContent = '☀️';
        } else {
            if (botaoModoEscuro) botaoModoEscuro.textContent = '🌙';
        }
    }

    if (botaoModoEscuro) {
        botaoModoEscuro.addEventListener('click', function () {
            corpo.classList.toggle('dark');
            const ativo = corpo.classList.contains('dark');
            localStorage.setItem('ispcaala_tema', ativo ? 'escuro' : 'claro');
            botaoModoEscuro.textContent = ativo ? '☀️' : '🌙';
        });
    }

    aplicarTemaGuardado();

    /* ------------------------------------------------------------
       4. PARTILHAR NO WHATSAPP
       Copia/abre um link com o título e um resumo do aviso
    ------------------------------------------------------------ */
    document.querySelectorAll('.btn-partilhar').forEach(function (botao) {
        botao.addEventListener('click', function (e) {
            e.preventDefault();
            const titulo = botao.dataset.titulo || '';
            const url = window.location.href.split('#')[0] + '#aviso-' + botao.dataset.id;
            const texto = encodeURIComponent('📌 ' + titulo + ' - Mural ISPCAALA\n' + url);
            window.open('https://wa.me/?text=' + texto, '_blank');
        });
    });

    /* ------------------------------------------------------------
       5. IMPRIMIR AVISO INDIVIDUAL
       Usa @media print do CSS para gerar uma versão limpa
    ------------------------------------------------------------ */
    document.querySelectorAll('.btn-imprimir').forEach(function (botao) {
        botao.addEventListener('click', function (e) {
            e.preventDefault();
            window.print();
        });
    });

});

/* ============================================================
   FUNÇÕES USADAS NO ADMIN.PHP (preview ao vivo do formulário)
   ============================================================ */

function atualizarPreview() {
    const titulo = document.getElementById('inputTitulo');
    const mensagem = document.getElementById('inputMensagem');
    const categoria = document.getElementById('inputCategoria');
    const fixado = document.getElementById('inputFixado');

    const previewTitulo = document.getElementById('previewTitulo');
    const previewMensagem = document.getElementById('previewMensagem');
    const previewTag = document.getElementById('previewTag');
    const previewAlfinete = document.getElementById('previewAlfinete');
    const previewCard = document.getElementById('previewCard');

    if (!previewTitulo) return; // página não tem preview (ex: login.php)

    previewTitulo.textContent = titulo.value.trim() || 'Título do aviso aparece aqui';
    previewMensagem.textContent = mensagem.value.trim() || 'A mensagem do aviso aparece aqui conforme escreves no formulário ao lado.';

    const categoriasClasses = {
        'Urgente': 'tag-categoria--urgente',
        'Academico': 'tag-categoria--academico',
        'Evento': 'tag-categoria--evento',
        'Geral': 'tag-categoria--geral'
    };

    previewTag.className = 'tag-categoria ' + (categoriasClasses[categoria.value] || 'tag-categoria--geral');
    previewTag.textContent = categoria.value === 'Academico' ? 'Acadêmico' : categoria.value;

    if (fixado.checked) {
        previewCard.classList.add('card-aviso--fixado');
        previewAlfinete.style.display = 'flex';
    } else {
        previewCard.classList.remove('card-aviso--fixado');
        previewAlfinete.style.display = 'none';
    }
}
