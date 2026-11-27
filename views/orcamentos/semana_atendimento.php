<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

header('Cache-Control: private, no-store');
$hoje = new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
$referencia = $_GET['data'] ?? $hoje->format('Y-m-d');
$data = is_string($referencia) ? DateTimeImmutable::createFromFormat('!Y-m-d', $referencia, $hoje->getTimezone()) : false;
if (!$data || $data->format('Y-m-d') !== $referencia) {
    http_response_code(400);
    exit('Data inválida.');
}
$inicio = $data->modify('monday this week');
$fim = $inicio->modify('+6 days');
$sql = "SELECT 'orcamento' AS tipo, o.id, o.numero, c.nome, o.status, o.data_evento, o.data_entrega, o.data_devolucao_prevista
        FROM orcamentos o LEFT JOIN clientes c ON c.id = o.cliente_id
        WHERE o.status IN ('pendente','aprovado')
          AND (o.status = 'aprovado' OR o.data_validade IS NULL OR o.data_validade >= CURDATE())
          AND NOT EXISTS (SELECT 1 FROM pedidos p WHERE p.orcamento_id = o.id)
          AND COALESCE(o.data_evento,o.data_entrega) BETWEEN ? AND ?
        UNION ALL
        SELECT 'pedido', p.id, p.numero, c.nome, p.situacao_pedido, p.data_evento, p.data_entrega, p.data_devolucao_prevista
        FROM pedidos p LEFT JOIN clientes c ON c.id = p.cliente_id
        WHERE p.situacao_pedido = 'confirmado' AND COALESCE(p.data_evento,p.data_entrega) BETWEEN ? AND ?
        ORDER BY data_evento, data_entrega, numero";
$intervalo = [$inicio->format('Y-m-d'), $fim->format('Y-m-d')];
$grupos = ['orcamento' => [], 'pedido' => []];
try {
    $consulta = (new Database())->getConnection()->prepare($sql);
    $consulta->execute(array_merge($intervalo, $intervalo));
    foreach ($consulta as $linha) {
        $grupos[$linha['tipo']][] = $linha;
    }
} catch (Throwable $erro) {
    error_log('Painel semanal MOBEL: ' . $erro->getMessage());
    http_response_code(500);
    exit('Não foi possível consultar a semana. Tente novamente.');
}
function dataCurta($valor) {
    return $valor ? date('d/m', strtotime($valor)) : 'a definir';
}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Atendimento da semana | MOBEL</title>
<style>
*{box-sizing:border-box}body{font:15px/1.45 system-ui,sans-serif;color:#173346;background:#f7f9fb;margin:0;padding:16px}
h1{font-size:1.2rem;margin:0}h2{font-size:1rem}nav{display:flex;gap:12px;flex-wrap:wrap;margin:8px 0}a{color:#075d82}
main{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,235px),1fr));gap:16px}
article{border-left:4px solid #b37917;background:#fff7df;margin:8px 0;padding:10px;border-radius:4px}
.pedido article{background:#e3f3ed;border-color:#238463}article a{display:block;font-weight:650}small{display:block}
</style></head><body>
<h1>Atendimento de <?= $inicio->format('d/m') ?> a <?= $fim->format('d/m/Y') ?></h1>
<nav aria-label="Escolher semana"><?php foreach (['Anterior' => $inicio->modify('-7 days'), 'Esta semana' => $hoje, 'Próxima' => $inicio->modify('+7 days')] as $rotulo => $dia): ?>
<a href="?data=<?= $dia->format('Y-m-d') ?>"><?= $rotulo ?></a><?php endforeach; ?></nav>
<small>Semana do evento. Quando o evento está sem data, vale a entrega.</small>
<main><?php foreach (['orcamento'=>'Orçamentos em aberto','pedido'=>'Pedidos confirmados'] as $tipo=>$titulo): ?>
<section class="<?= $tipo ?>"><h2><?= $titulo ?> (<?= count($grupos[$tipo]) ?>)</h2>
<?php if (!$grupos[$tipo]): ?><p>Nenhum nesta semana.</p><?php endif; ?>
<?php foreach ($grupos[$tipo] as $item): ?>
<article><a target="_blank" rel="noopener" href="../<?= $tipo === 'pedido' ? 'pedidos' : 'orcamentos' ?>/show.php?id=<?= (int)$item['id'] ?>">#<?= (int)$item['numero'] ?> · <?= htmlspecialchars($item['nome'] ?? 'Cliente a definir', ENT_QUOTES, 'UTF-8') ?></a>
<span>Evento <?= dataCurta($item['data_evento']) ?> · <?= htmlspecialchars(ucfirst($item['status']), ENT_QUOTES, 'UTF-8') ?></span>
<small>Entrega <?= dataCurta($item['data_entrega']) ?> · Coleta <?= dataCurta($item['data_devolucao_prevista']) ?></small></article>
<?php endforeach; ?></section><?php endforeach; ?></main></body></html>