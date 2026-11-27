<?php
require_once __DIR__ . '/../models/ReusoLogistico.php';

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE produtos (id INTEGER PRIMARY KEY, nome_produto TEXT, tipo_produto TEXT, controla_estoque INTEGER, quantidade_total REAL);
    CREATE TABLE produto_composicao (produto_pai_id INTEGER, produto_filho_id INTEGER, quantidade REAL);
    CREATE TABLE clientes (id INTEGER PRIMARY KEY, nome TEXT);
    CREATE TABLE pedidos (id INTEGER PRIMARY KEY, numero INTEGER, codigo TEXT, cliente_id INTEGER, data_entrega TEXT, data_devolucao_prevista TEXT, situacao_pedido TEXT);
    CREATE TABLE itens_pedido (id INTEGER PRIMARY KEY, pedido_id INTEGER, produto_id INTEGER, quantidade REAL, tipo TEXT, tipo_linha TEXT);
    INSERT INTO produtos VALUES (1, 'Bistrô físico', 'SIMPLES', 1, 14), (2, 'Bistrô montado', 'COMPOSTO', 0, 0), (3, 'Serviço', 'SERVICO', 0, 0);
    INSERT INTO produto_composicao VALUES (2, 1, 1), (2, 3, 1);
    INSERT INTO clientes VALUES (1, 'Cliente anterior'), (2, 'Cliente seguinte');
    INSERT INTO pedidos VALUES (10, 110, 'PED-110', 1, '2026-12-04', '2026-12-06', 'confirmado'),
                              (11, 111, 'PED-111', 2, '2026-12-07', '2026-12-09', 'confirmado');
    INSERT INTO itens_pedido VALUES (1, 10, 1, 9, 'locacao', 'PRODUTO'),
                                   (2, 11, 2, 12, 'locacao', 'PRODUTO');");

$reuso = new ReusoLogistico($db);
$avisos = $reuso->analisarCandidato([['produto_id' => 2, 'quantidade' => 12]], '2026-12-07', '2026-12-09', 11, 2);
if ($avisos) {
    throw new RuntimeException('Coleta já prevista no domingo libera os 7 necessários para segunda, sem alerta operacional.');
}
if ($reuso->analisarCandidato([['produto_id' => 2, 'quantidade' => 5]], '2026-12-07', '2026-12-09', 11, 2)) {
    throw new RuntimeException('9 + 5 = 14 não depende do retorno para montar 5.');
}
$lista = $reuso->listarAlertasConfirmados('2026-12-04', '2026-12-09');
if ($lista) {
    throw new RuntimeException('A produção não deve cobrar antecipação quando a coleta já está no domingo.');
}
$db->exec("UPDATE pedidos SET data_devolucao_prevista='2026-12-07' WHERE id=10");
$reuso = new ReusoLogistico($db);
$avisos = $reuso->analisarCandidato([['produto_id' => 2, 'quantidade' => 12]], '2026-12-07', '2026-12-09', 11, 2);
if (count($avisos) !== 1 || (int)$avisos[0]['quantidade_dependente'] !== 7 || $avisos[0]['pedido_anterior']['pedido_id'] !== 10 || $avisos[0]['coleta_recomendada_ate'] !== '2026-12-06' || !$avisos[0]['antecipar_coleta']) {
    throw new RuntimeException('Coleta marcada na segunda deve recomendar antecipar 7 unidades para domingo.');
}
$lista = $reuso->listarAlertasConfirmados('2026-12-04', '2026-12-09');
if (count($lista) !== 1 || (int)$lista[0]['quantidade_dependente'] !== 7) {
    throw new RuntimeException('A produção deve mostrar o alerta confirmado quando a coleta está tarde.');
}
$db->exec("UPDATE itens_pedido SET quantidade=4 WHERE id=1;
    INSERT INTO pedidos VALUES (12, 112, 'PED-112', 1, '2026-12-04', '2026-12-06', 'confirmado');
    INSERT INTO itens_pedido VALUES (3, 12, 1, 4, 'locacao', 'PRODUTO');");
$reuso = new ReusoLogistico($db);
$avisos = $reuso->analisarCandidato([['produto_id' => 2, 'quantidade' => 12]], '2026-12-07', '2026-12-09', 11, 2);
if (count($avisos) !== 1 || array_sum(array_column($avisos, 'quantidade_dependente')) !== 2.0) {
    throw new RuntimeException('A coleta de domingo libera 4; apenas 2 dependem da antecipação da outra coleta.');
}
$db->exec("UPDATE pedidos SET data_devolucao_prevista='2026-12-07' WHERE id IN (10,12)");
$reuso = new ReusoLogistico($db);
$avisos = $reuso->analisarCandidato([['produto_id' => 2, 'quantidade' => 12]], '2026-12-07', '2026-12-09', 11, 2);
if (count($avisos) !== 2 || array_sum(array_column($avisos, 'quantidade_dependente')) !== 6.0 || !$avisos[0]['antecipar_coleta'] || $avisos[0]['coleta_recomendada_ate'] !== '2026-12-06') {
    throw new RuntimeException('Duas coletas previstas no dia da entrega devem recomendar 6 retornos até a véspera.');
}
$db->exec('DELETE FROM itens_pedido; DELETE FROM pedidos;');
$entregaPrimeiro = date('Y-m-d', strtotime('-6 days'));
$entregaSeguinte = date('Y-m-d', strtotime('-3 days'));
$coletaSeguinte = date('Y-m-d', strtotime('-1 day'));
$coletaPlanejada = date('Y-m-d', strtotime('+3 days'));
$stmt = $db->prepare("INSERT INTO pedidos VALUES (20, 120, 'PED-120', 1, ?, ?, 'confirmado')");
$stmt->execute([$entregaSeguinte, $coletaSeguinte]);
$db->exec("INSERT INTO itens_pedido VALUES (20, 20, 1, 12, 'locacao', 'PRODUTO')");
$reuso = new ReusoLogistico($db);
$avisos = $reuso->analisarCandidato([['produto_id' => 1, 'quantidade' => 9]], $entregaPrimeiro, $coletaPlanejada, null, 1);
if (count($avisos) !== 1 || (int)$avisos[0]['quantidade_dependente'] !== 7 || !$avisos[0]['antecipar_coleta']) {
    throw new RuntimeException('Cadastro retroativo da primeira saída deve orientar a coleta antes do pedido seguinte.');
}
$stmtAnterior = $db->prepare("INSERT INTO pedidos VALUES (21, 121, 'PED-121', 1, ?, ?, 'confirmado')");
$stmtAnterior->execute([$entregaPrimeiro, $coletaPlanejada]);
$db->exec("INSERT INTO itens_pedido VALUES (21, 21, 1, 9, 'locacao', 'PRODUTO')");
$reuso = new ReusoLogistico($db);
$lista = $reuso->listarAlertasConfirmados(date('Y-m-d'), date('Y-m-d', strtotime('+30 days')));
if ($lista) {
    throw new RuntimeException('Um caso histórico não deve aparecer como coleta pendente na produção atual.');
}
$listaHistorica = $reuso->listarAlertasConfirmados($entregaPrimeiro, $coletaPlanejada);
if (count($listaHistorica) !== 1 || (int)$listaHistorica[0]['quantidade_dependente'] !== 7) {
    throw new RuntimeException('O caso retroativo deve continuar consultável no seu período original.');
}
echo "Reuso logístico: OK\n";
