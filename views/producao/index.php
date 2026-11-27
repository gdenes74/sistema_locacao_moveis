<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/ProducaoPendente.php';
require_once __DIR__ . '/../../models/ReusoLogistico.php';
$conn = (new Database())->getConnection();
$producao = new ProducaoPendente($conn);
$page_title = 'Produção Pendente'; $page_group = 'producao'; $current_page = basename(__FILE__);
$schemaInstalado = $producao->schemaInstalado();
$filtros = ['status' => $_GET['status'] ?? '', 'busca' => $_GET['busca'] ?? '',
    'data_de'=>$_GET['data_de']??'', 'data_ate'=>$_GET['data_ate']??''];
$pendencias = $schemaInstalado ? $producao->listar($filtros) : [];
$decisoesProducao = $schemaInstalado ? array_values(array_filter($producao->listar(),
    static fn($item) => in_array($item['status'], ['PENDENTE','PROGRAMADA'], true)
        && str_starts_with((string)$item['descricao_item'], 'Produção decidida'))) : [];
$alertasReuso = [];
try {
    $inicioReuso = date('Y-m-d');
    $fimReuso = date('Y-m-d', strtotime('+30 days'));
    $alertasReuso = (new ReusoLogistico($conn))->listarAlertasConfirmados($inicioReuso, $fimReuso);
    if ($schemaInstalado && $alertasReuso) {
        $fichasReuso = [];
        $q = $conn->query("SELECT id,pedido_id,componente_id,descricao_item FROM producao_pendencias
            WHERE status IN ('PENDENTE','PROGRAMADA')
              AND (descricao_item LIKE 'Ação logística%' OR descricao_item LIKE 'Produção decidida%')
            ORDER BY id DESC");
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $ficha) {
            $chave = (int)$ficha['pedido_id'].':'.(int)$ficha['componente_id'];
            if (!isset($fichasReuso[$chave])) $fichasReuso[$chave] = $ficha;
        }
        foreach ($alertasReuso as $indice => $aviso) {
            $chave = (int)$aviso['pedido_proximo']['pedido_id'].':'.(int)$aviso['componente_id'];
            $ficha = $fichasReuso[$chave] ?? null;
            if ($ficha && str_starts_with((string)$ficha['descricao_item'], 'Produção decidida')) {
                unset($alertasReuso[$indice]);
            } else {
                $alertasReuso[$indice]['ficha_id'] = $ficha['id'] ?? null;
            }
        }
    }
} catch (Throwable $e) {
    error_log('[producao/reuso_logistico] ' . $e->getMessage());
}
$mensagem = $_SESSION['success_message'] ?? null; $erro = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message'], $_SESSION['error_message']);
require_once __DIR__ . '/../includes/header.php';
function eProducao($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function badgeProducao(string $s): string { return ['PENDENTE'=>'danger','PROGRAMADA'=>'warning','PRODUZIDA'=>'success','ENCERRADA'=>'secondary','CANCELADA'=>'secondary'][$s] ?? 'secondary'; }
function tipoFichaProducao(?string $nome, ?string $tipo): array {
    $nome=(string)$nome; $tipo=strtoupper((string)$tipo);
    if($tipo==='SERVICO') return ['TECIDO / FORRAÇÃO','info'];
    if(preg_match('/\bcapa\b/iu',$nome)) return ['TECIDO / CAPA','info'];
    if(preg_match('/colch[aã]o/iu',$nome)) return ['COLCHÃO / ENCHIMENTO','primary'];
    if(preg_match('/estrutura|base|tampo|p[eé]\b/iu',$nome)) return ['ESTRUTURA FÍSICA','dark'];
    return ['COMPONENTE FÍSICO','secondary'];
}
?>
<section class="content-header"><div class="container-fluid"><div class="row mb-2"><div class="col-sm-6"><h1>Produção pendente</h1></div><div class="col-sm-6 text-right"><a href="create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nova pendência</a></div></div></div></section>
<section class="content"><div class="container-fluid">
<?php if ($decisoesProducao): ?>
<div class="card card-danger"><div class="card-header"><strong><i class="fas fa-tools"></i> Produção decidida e ainda pendente</strong></div><div class="card-body">
<p class="mb-2">Estas faltas foram encaminhadas para produção. Continuam aqui até a produção ser concluída ou uma mudança no pedido eliminar a necessidade.</p>
<div class="table-responsive"><table class="table table-bordered table-sm mb-0"><thead><tr><th>Ficha</th><th>Peça física</th><th>Quantidade</th><th>Entrega</th><th>Status</th><th>Acompanhar</th></tr></thead><tbody>
<?php foreach ($decisoesProducao as $decisao): ?>
<tr><td>#<?= (int)$decisao['id'] ?></td><td><strong><?= eProducao($decisao['componente_nome'] ?: $decisao['produto_nome']) ?></strong><br><small><?= eProducao($decisao['cliente_nome'] ?: '—') ?> · pedido <a href="../pedidos/show.php?id=<?= (int)$decisao['pedido_id'] ?>">#<?= eProducao($decisao['pedido_numero'] ?: $decisao['pedido_id']) ?></a></small></td><td><strong><?= eProducao(rtrim(rtrim(number_format((float)$decisao['quantidade_faltante'], 2, ',', '.'), '0'), ',')) ?> un.</strong></td><td><?= eProducao($decisao['data_entrega'] ? date('d/m/Y', strtotime($decisao['data_entrega'])) : '—') ?></td><td><span class="badge badge-<?= badgeProducao($decisao['status']) ?>"><?= eProducao($decisao['status']) ?></span></td><td><a class="btn btn-sm btn-outline-danger" href="edit.php?id=<?= (int)$decisao['id'] ?>">Abrir ficha</a></td></tr>
<?php endforeach; ?>
</tbody></table></div></div></div>
<?php endif; ?>
<?php if ($alertasReuso): ?>
<div class="card card-warning">
    <div class="card-header"><strong><i class="fas fa-exclamation-triangle"></i> Atenção logística: coletar para a próxima entrega</strong></div>
    <div class="card-body">
        <p class="mb-2">A próxima entrega depende do retorno destas peças. Planeje recolher até o dia anterior para conferir e preparar o transporte. Se a coleta não for possível, verifique outra peça; produção ou reposição só quando for viável. O aviso não impede a locação.</p>
        <div class="table-responsive"><table class="table table-bordered table-sm mb-0"><thead><tr><th>Peça física</th><th>Coletar do pedido</th><th>Próxima entrega</th><th>Mínimo que precisa retornar</th><th>Decisão</th></tr></thead><tbody>
        <?php foreach ($alertasReuso as $aviso): $antes=$aviso['pedido_anterior']; $depois=$aviso['pedido_proximo']; ?>
        <tr><td><strong><?= eProducao($aviso['componente_nome']) ?></strong><br><small>Estoque <?= eProducao($aviso['estoque']) ?> · pedidos <?= eProducao($aviso['quantidade_anterior']) ?> + <?= eProducao($aviso['quantidade_proxima']) ?></small></td>
        <td><a href="../pedidos/show.php?id=<?= (int)$antes['pedido_id'] ?>">#<?= eProducao($antes['numero'] ?: $antes['pedido_id']) ?></a> · prevista <?= eProducao(date('d/m/Y', strtotime($antes['coleta']))) ?><br><small><?= eProducao($antes['cliente'] ?: '') ?></small><br><strong class="text-warning">Ideal: recolher até <?= eProducao(date('d/m/Y', strtotime($aviso['coleta_recomendada_ate']))) ?></strong><?php if ($aviso['antecipar_coleta']): ?><br><span class="badge badge-danger">Avaliar antecipação</span><?php else: ?><br><span class="badge badge-warning">Confirmar coleta</span><?php endif; ?></td>
        <td><a href="../pedidos/show.php?id=<?= (int)$depois['pedido_id'] ?>">#<?= eProducao($depois['numero'] ?: $depois['pedido_id']) ?></a> · <?= eProducao(date('d/m/Y', strtotime($depois['entrega']))) ?><br><small><?= eProducao($depois['cliente'] ?: '') ?></small></td>
        <td><strong><?= eProducao($aviso['quantidade_dependente']) ?> un.</strong><?php if ($antes['coleta'] >= $depois['entrega']): ?><br><span class="badge badge-danger">Conferir horários / antecipar coleta</span><?php endif; ?></td>
        <td><?php if (!empty($aviso['ficha_id'])): ?><a href="edit.php?id=<?= (int)$aviso['ficha_id'] ?>" class="btn btn-sm btn-warning">Decidir na ficha #<?= (int)$aviso['ficha_id'] ?></a><?php else: ?><a href="../pedidos/edit.php?id=<?= (int)$antes['pedido_id'] ?>" class="btn btn-sm btn-outline-primary">Revisar coleta</a><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
</div>
<?php endif; ?>
<?php if (!$schemaInstalado): ?>
<div class="alert alert-warning"><strong>Área pronta, aguardando instalação.</strong> Execute uma vez <code>C:\xampp\php\php.exe tests\instalar_producao_pendente.php</code>. A instalação só cria duas tabelas novas; não altera estoque, pedidos, orçamentos ou produtos.</div>
<?php else: ?>
<?php if ($mensagem): ?><div class="alert alert-success"><?= eProducao($mensagem) ?></div><?php endif; ?><?php if ($erro): ?><div class="alert alert-danger"><?= eProducao($erro) ?></div><?php endif; ?>
<div class="alert alert-info"><i class="fas fa-info-circle"></i> Esta lista organiza produção e decisões logísticas. Uma ficha de <strong>ação logística</strong> pede confirmar coleta ou decidir outra solução; não determina fabricar a peça. Alterar o status aqui <strong>não movimenta estoque</strong>.</div>
<div class="card"><div class="card-body"><form method="get" class="form-row"><div class="col-md-2 mb-2"><select class="form-control" name="status"><option value="">Todas, exceto canceladas</option><?php foreach (ProducaoPendente::STATUS_VALIDOS as $status): ?><option value="<?= $status ?>" <?= $filtros['status']===$status?'selected':'' ?>><?= $status ?></option><?php endforeach; ?></select></div><div class="col-md-3 mb-2"><input class="form-control" name="busca" value="<?= eProducao($filtros['busca']) ?>" placeholder="Cliente, produto, cor ou descrição"></div><label class="col-md-2 mb-2"><span class="sr-only">Prazo inicial</span><input type="date" class="form-control" name="data_de" value="<?=eProducao($filtros['data_de'])?>" title="Prazo inicial"></label><label class="col-md-2 mb-2"><span class="sr-only">Prazo final</span><input type="date" class="form-control" name="data_ate" value="<?=eProducao($filtros['data_ate'])?>" title="Prazo final"></label><div class="col-md-2 mb-2"><button class="btn btn-outline-primary btn-block"><i class="fas fa-search"></i> Filtrar período</button></div></form></div></div>
<form method="post" action="plano_consolidado.php" class="card">
<div class="card-header d-flex align-items-center"><strong>Fichas do período</strong><button class="btn btn-sm btn-outline-primary ml-auto"><i class="fas fa-layer-group"></i> Plano de corte das selecionadas</button></div>
<div class="card-body table-responsive p-0"><table class="table table-hover mb-0"><thead><tr><th><input type="checkbox" id="selecionar-todas" aria-label="Selecionar todas"></th><th>Status</th><th>Prazo</th><th>Produto / componente</th><th>Cor</th><th>Quantidade</th><th>Cliente / origem</th><th>Ação</th></tr></thead><tbody><?php if (!$pendencias): ?><tr><td colspan="8" class="text-center text-muted py-4">Nenhuma pendência encontrada.</td></tr><?php endif; ?><?php foreach ($pendencias as $item): ?><tr class="<?= in_array($item['status'],['ENCERRADA','PRODUZIDA'],true) ? 'table-secondary' : '' ?>"><td><input type="checkbox" name="ids[]" value="<?= (int)$item['id'] ?>" aria-label="Selecionar ficha <?= (int)$item['id'] ?>"></td><td><span class="badge badge-<?= badgeProducao($item['status']) ?>"><?= eProducao($item['status']) ?></span></td><td><?= eProducao($item['data_entrega'] ?: $item['data_evento'] ?: 'Sem data') ?></td><td><strong><?= eProducao($item['produto_nome'] ?: $item['descricao_item'] ?: 'Item não informado') ?></strong><br><small class="text-muted"><?= eProducao($item['descricao_item']) ?></small><?php if ($item['componente_nome']): ?><br><small data-componente><?= strtoupper((string)($item['componente_tipo']??''))==='SERVICO'?'Serviço':'Componente' ?>: <?= eProducao($item['componente_nome']) ?></small><?php endif; ?></td><td><?= eProducao($item['cor'] ?: '—') ?></td><td><strong><?= eProducao(rtrim(rtrim(number_format((float)$item['quantidade_faltante'],2,',','.'),'0'),',')) ?></strong></td><td><?= eProducao($item['cliente_nome'] ?: '—') ?><br><small><?= eProducao($item['origem_tipo']) ?><?= $item['origem_id'] ? ' #' . (int)$item['origem_id'] : '' ?></small></td><td><a href="edit.php?id=<?= (int)$item['id'] ?>" class="btn btn-sm btn-outline-primary">Acompanhar</a></td></tr><?php endforeach; ?></tbody></table></div></form>
<script>
document.getElementById('selecionar-todas')?.addEventListener('change',function(){document.querySelectorAll('input[name="ids[]"]').forEach(c=>c.checked=this.checked);});
// Diferencia rapidamente a frente de tecido da ficha física na listagem,
// sem alterar a descrição nem a lógica de estoque.
document.querySelectorAll('tbody tr').forEach(function(row){
    const small=row.querySelector('td:nth-child(4) small[data-componente]');
    if(!small) return;
    const texto=small.textContent.trim();
    const nome=texto.replace(/^(Serviço|Componente):\s*/i,'');
    const descricao=row.querySelector('td:nth-child(4) small.text-muted')?.textContent.trim() || '';
    const prazo=row.querySelector('td:nth-child(3)');
    if(/^Ação logística/i.test(descricao) && prazo && prazo.textContent.trim().slice(0,10) < '<?= date('Y-m-d') ?>') {
        prazo.insertAdjacentHTML('beforeend','<br><span class="badge badge-secondary">Caso histórico</span>');
    }
    let etiqueta='COMPONENTE FÍSICO', classe='secondary';
    if(/^Ação logística/i.test(descricao)) { etiqueta='AÇÃO LOGÍSTICA'; classe='warning'; }
    else if(/^serviço:/i.test(texto)) { etiqueta='TECIDO / FORRAÇÃO'; classe='info'; }
    else if(/\bcapa\b/i.test(nome)) { etiqueta='TECIDO / CAPA'; classe='info'; }
    else if(/colch[aã]o/i.test(nome)) { etiqueta='COLCHÃO / ENCHIMENTO'; classe='primary'; }
    else if(/estrutura|base|tampo|p[eé]\b/i.test(nome)) { etiqueta='ESTRUTURA FÍSICA'; classe='dark'; }
    small.innerHTML='<span class="badge badge-'+classe+' mr-1">'+etiqueta+'</span>'+nome;
});
</script>
<?php endif; ?></div></section><?php require_once __DIR__ . '/../includes/footer.php'; ?>
