<?php
$subcategoriasFiltro = $db->query("SELECT s.id, s.categoria_id, s.nome FROM subcategorias s WHERE s.id NOT IN (14,38,39,47) OR EXISTS (SELECT 1 FROM produtos p WHERE p.subcategoria_id=s.id) ORDER BY s.nome")->fetchAll(PDO::FETCH_ASSOC);
$iconesFiltro = $db->query('SELECT id, icone FROM categorias')->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<div class="form-group mt-2">
    <label for="busca_subcategoria_produto">Subcategoria:</label>
    <select id="busca_subcategoria_produto" class="form-control form-control-sm"><option value="">Todas as Subcategorias</option></select>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dados = <?= json_encode($subcategoriasFiltro, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const categoria = document.getElementById('busca_categoria_produto');
    const subcategoria = document.getElementById('busca_subcategoria_produto');
    const icones = <?= json_encode($iconesFiltro, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    Array.from(categoria.options).forEach(opcao => {
        if (opcao.value && icones[opcao.value]) opcao.textContent = icones[opcao.value] + ' ' + opcao.textContent;
    });
    categoria.after(subcategoria.parentElement);
    function preencher() {
        subcategoria.replaceChildren(new Option('Todas as Subcategorias', ''));
        dados.filter(s => !categoria.value || String(s.categoria_id) === categoria.value)
            .forEach(s => subcategoria.add(new Option(s.nome, s.id)));
    }
    preencher();
    // Captura ocorre antes da busca existente, evitando reaproveitar a subcategoria anterior.
    categoria.addEventListener('change', preencher, true);
    subcategoria.addEventListener('change', function () {
        window.jQuery('#busca_produto').trigger('change');
    });

    // Um <select> nativo não aceita imagens nas opções. Esta camada visual
    // mantém o select original e seus eventos como fonte única do filtro.
    const capa = document.createElement('div');
    capa.className = 'categoria-visual';
    categoria.parentNode.insertBefore(capa, categoria);
    capa.appendChild(categoria);
    const botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'form-control form-control-sm categoria-visual-botao';
    botao.setAttribute('aria-label', 'Filtrar por Categoria');
    botao.setAttribute('aria-haspopup', 'listbox');
    botao.setAttribute('aria-expanded', 'false');
    const lista = document.createElement('div');
    lista.className = 'categoria-visual-lista';
    lista.setAttribute('role', 'listbox');
    lista.hidden = true;
    capa.append(botao, lista);
    categoria.hidden = true;
    const pastaIcones = <?= json_encode(rtrim(BASE_URL, '/') . '/assets/img/categorias/', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const imagensCategoria = new Map([
        ['Aparadores', 'aparador.png'],
        ['Almofadas', 'almofada.png'],
        ['Balanços', 'balanco-madeira.png'],
        ['Biombos', 'biombo-madeira.png'],
    ]);
    function conteudo(opcao) {
        const linha = document.createElement('span');
        linha.className = 'categoria-visual-conteudo';
        const prefixo = icones[opcao.value] ? icones[opcao.value] + ' ' : '';
        const nome = prefixo && opcao.textContent.startsWith(prefixo)
            ? opcao.textContent.slice(prefixo.length).trim()
            : opcao.textContent.trim();
        const imagem = imagensCategoria.get(nome);
        if (imagem) {
            const img = document.createElement('img');
            img.src = pastaIcones + imagem;
            img.alt = '';
            img.className = 'categoria-visual-imagem';
            linha.appendChild(img);
            linha.appendChild(document.createTextNode(nome));
        } else {
            linha.textContent = opcao.textContent;
        }
        return linha;
    }
    function atualizar() {
        botao.replaceChildren(conteudo(categoria.options[categoria.selectedIndex] || categoria.options[0]));
        Array.from(lista.children).forEach(item => item.setAttribute('aria-selected', item.dataset.value === categoria.value ? 'true' : 'false'));
    }
    function fechar() { lista.hidden = true; botao.setAttribute('aria-expanded', 'false'); }
    Array.from(categoria.options).forEach(opcao => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'categoria-visual-opcao';
        item.dataset.value = opcao.value;
        item.setAttribute('role', 'option');
        item.appendChild(conteudo(opcao));
        item.addEventListener('click', () => {
            categoria.value = opcao.value;
            categoria.dispatchEvent(new Event('change', {bubbles: true}));
            atualizar(); fechar(); botao.focus();
        });
        lista.appendChild(item);
    });
    botao.addEventListener('click', () => {
        lista.hidden = !lista.hidden;
        botao.setAttribute('aria-expanded', String(!lista.hidden));
        if (!lista.hidden && categoria.value) window.jQuery('#busca_produto').trigger('change');
    });
    botao.addEventListener('keydown', e => {
        if (e.key === 'Escape') { fechar(); return; }
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (lista.hidden) { lista.hidden = false; botao.setAttribute('aria-expanded', 'true'); }
            const itens = Array.from(lista.children);
            const atual = itens.findIndex(item => item.dataset.value === categoria.value);
            itens[(atual + (e.key === 'ArrowDown' ? 1 : itens.length - 1)) % itens.length].focus();
        }
    });
    lista.addEventListener('keydown', e => {
        if (e.key === 'Escape') { fechar(); botao.focus(); }
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            const itens = Array.from(lista.children);
            const atual = itens.indexOf(document.activeElement);
            itens[(atual + (e.key === 'ArrowDown' ? 1 : itens.length - 1)) % itens.length].focus();
        }
    });
    document.addEventListener('click', e => { if (!capa.contains(e.target)) fechar(); });
    categoria.addEventListener('change', atualizar);
    atualizar();
});
</script>
<style>
#sugestoes_produtos { max-height: 440px !important; }
#sugestoes_produtos .foto-produto-sugestao { width: 88px !important; height: 88px !important; object-fit: contain !important; flex-shrink: 0; }
#sugestoes_produtos .item-sugestao-produto { white-space: normal; }
.categoria-visual { position: relative; }
.categoria-visual-botao { display: flex; align-items: center; justify-content: space-between; text-align: left; background: #fff; cursor: pointer; }
.categoria-visual-botao::after { content: '▾'; margin-left: auto; padding-left: 8px; }
.categoria-visual-lista { position: absolute; z-index: 1050; top: 100%; left: 0; width: 100%; max-height: 340px; overflow-y: auto; background: #fff; border: 1px solid #ced4da; box-shadow: 0 4px 10px rgba(0,0,0,.16); }
.categoria-visual-lista[hidden] { display: none; }
.categoria-visual-opcao { display: block; width: 100%; padding: 5px 9px; border: 0; background: #fff; text-align: left; cursor: pointer; }
.categoria-visual-opcao:hover, .categoria-visual-opcao:focus, .categoria-visual-opcao[aria-selected="true"] { background: #e7f1ff; }
.categoria-visual-conteudo { display: inline-flex; align-items: center; gap: 4px; }
.categoria-visual-imagem { width: 20px; height: 20px; object-fit: contain; }
</style>
