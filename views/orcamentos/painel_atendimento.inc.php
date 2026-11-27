<details class="mb-3" id="painelSemanaAtendimento">
    <summary class="text-primary">Ver atendimento da semana</summary>
    <iframe title="Orçamentos em aberto e pedidos confirmados da semana" style="width:100%;height:340px;border:1px solid #d7e1e8;border-radius:5px"></iframe>
</details>
<script>
(function () {
    const painel = document.getElementById('painelSemanaAtendimento');
    const quadro = painel.querySelector('iframe');
    const evento = document.getElementById('data_evento');
    const entrega = document.getElementById('data_entrega');
    let ultimaData;
    function atualizar() {
        if (!painel.open) return;
        const valor = evento.value.trim() || entrega.value.trim();
        const partes = valor.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
        const data = partes ? partes[3] + '-' + partes[2] + '-' + partes[1] : '';
        if (data === ultimaData) return;
        ultimaData = data;
        quadro.src = 'semana_atendimento.php' + (data ? '?data=' + data : '');
    }
    painel.addEventListener('toggle', atualizar);
    [evento, entrega].forEach(function (campo) {
        campo.addEventListener('change', atualizar);
        campo.addEventListener('input', atualizar);
        if (window.jQuery) window.jQuery(campo).on('changeDate clearDate change', atualizar);
    });
})();
</script>