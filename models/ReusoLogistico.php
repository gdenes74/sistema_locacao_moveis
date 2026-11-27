<?php

/**
 * Avisos operacionais de reuso do mesmo estoque físico entre pedidos.
 * Não cria reserva nem altera a disponibilidade calculada pelo estoque.
 */
class ReusoLogistico
{
    private PDO $conn;
    private ?array $produtos = null;
    private ?array $composicoes = null;
    private ?array $agenda = null;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    private function carregarCatalogo(): void
    {
        if ($this->produtos !== null) return;
        $this->produtos = [];
        foreach ($this->conn->query('SELECT id, nome_produto, tipo_produto, controla_estoque, quantidade_total FROM produtos') as $p) {
            $this->produtos[(int)$p['id']] = $p;
        }
        $this->composicoes = [];
        foreach ($this->conn->query('SELECT produto_pai_id, produto_filho_id, quantidade FROM produto_composicao') as $peca) {
            $this->composicoes[(int)$peca['produto_pai_id']][] = $peca;
        }
    }

    /** Retorna somente peças físicas; composto e serviço não duplicam patrimônio. */
    private function pecasFisicas(int $produtoId, float $quantidade, array $pilha = []): array
    {
        if ($produtoId <= 0 || $quantidade <= 0 || isset($pilha[$produtoId])) return [];
        $produto = $this->produtos[$produtoId] ?? null;
        if (!$produto) return [];
        $pilha[$produtoId] = true;
        $filhos = $this->composicoes[$produtoId] ?? [];
        if ($filhos) {
            $total = [];
            foreach ($filhos as $filho) {
                foreach ($this->pecasFisicas((int)$filho['produto_filho_id'], $quantidade * (float)$filho['quantidade'], $pilha) as $id => $qtd) {
                    $total[$id] = ($total[$id] ?? 0) + $qtd;
                }
            }
            return $total;
        }
        return (int)$produto['controla_estoque'] === 1 ? [$produtoId => $quantidade] : [];
    }

    private function demanda(array $itens): array
    {
        $this->carregarCatalogo();
        $demanda = [];
        foreach ($itens as $item) {
            $id = (int)($item['produto_id'] ?? 0);
            $qtd = (float)($item['quantidade'] ?? 0);
            if ($id <= 0 || $qtd <= 0) continue;
            foreach ($this->pecasFisicas($id, $qtd) as $pecaId => $consumo) {
                $demanda[$pecaId] = ($demanda[$pecaId] ?? 0) + $consumo;
            }
        }
        return $demanda;
    }

    private function carregarAgenda(): array
    {
        if ($this->agenda !== null) return $this->agenda;
        $this->carregarCatalogo();
        $pedidos = [];
        $sql = "SELECT p.id, p.numero, p.codigo, p.data_entrega, p.data_devolucao_prevista,
                       c.nome AS cliente, ip.produto_id, ip.quantidade
                FROM pedidos p
                JOIN itens_pedido ip ON ip.pedido_id = p.id
                LEFT JOIN clientes c ON c.id = p.cliente_id
                WHERE p.situacao_pedido = 'confirmado'
                  AND p.data_entrega IS NOT NULL AND p.data_devolucao_prevista IS NOT NULL
                  AND ip.tipo = 'locacao' AND ip.tipo_linha IN ('PRODUTO', 'ITEM_CONJUNTO')
                ORDER BY p.data_entrega, p.id";
        foreach ($this->conn->query($sql) as $row) {
            $id = (int)$row['id'];
            if (!isset($pedidos[$id])) {
                $pedidos[$id] = [
                    'pedido_id' => $id, 'numero' => $row['numero'], 'codigo' => $row['codigo'],
                    'cliente' => $row['cliente'], 'entrega' => $row['data_entrega'],
                    'coleta' => $row['data_devolucao_prevista'], 'itens' => [],
                ];
            }
            $pedidos[$id]['itens'][] = $row;
        }
        $this->agenda = [];
        foreach ($pedidos as $pedido) {
            $pedido['demanda'] = $this->demanda($pedido['itens']);
            unset($pedido['itens']);
            $this->agenda[] = $pedido;
        }
        return $this->agenda;
    }

    /**
     * O segundo pedido depende do retorno se as duas demandas somadas excedem
     * o estoque físico, mesmo quando as datas não se sobrepõem.
     */
    public function analisarCandidato(array $itens, string $entrega, string $coleta, ?int $ignorarPedidoId = null, ?int $produtoFocoId = null): array
    {
        if (!$entrega || !$coleta || $entrega > $coleta) return [];
        // Cadastros históricos antigos não representam mais uma decisão de coleta.
        if ($coleta < date('Y-m-d', strtotime('-30 days'))) return [];
        $demanda = $this->demanda($itens);
        if (!$demanda) return [];
        if ($produtoFocoId) {
            $foco = $this->pecasFisicas($produtoFocoId, 1);
            $demanda = array_intersect_key($demanda, $foco);
        }
        $atual = ['pedido_id' => $ignorarPedidoId, 'numero' => null, 'codigo' => null,
            'cliente' => null, 'entrega' => $entrega, 'coleta' => $coleta, 'demanda' => $demanda];
        if ($ignorarPedidoId) {
            foreach ($this->carregarAgenda() as $pedidoCadastrado) {
                if ($pedidoCadastrado['pedido_id'] !== $ignorarPedidoId) continue;
                $atual['numero'] = $pedidoCadastrado['numero'];
                $atual['codigo'] = $pedidoCadastrado['codigo'];
                $atual['cliente'] = $pedidoCadastrado['cliente'];
                break;
            }
        }
        $avisos = [];
        foreach ($demanda as $pecaId => $qtdAtual) {
            $peca = $this->produtos[$pecaId];
            $estoque = (float)$peca['quantidade_total'];
            $relacionados = [];
            foreach ($this->carregarAgenda() as $pedido) {
                if ($ignorarPedidoId && $pedido['pedido_id'] === $ignorarPedidoId) continue;
                // Uma coleta de ontem ainda pode não ter sido realizada. Mantém a
                // janela recente para permitir revisar pedidos lançados depois do evento,
                // sem carregar retornos de meses atrás como pendências atuais.
                if ($pedido['coleta'] < date('Y-m-d')
                    && ($pedido['coleta'] < date('Y-m-d', strtotime('-7 days'))
                        || $pedido['coleta'] < date('Y-m-d', strtotime($entrega . ' -7 days')))) continue;
                if (($pedido['demanda'][$pecaId] ?? 0) > 0) $relacionados[] = $pedido;
            }
            $relacionados[] = $atual;
            usort($relacionados, static fn($a, $b) => strcmp($a['entrega'], $b['entrega']) ?: (($a['pedido_id'] ?? PHP_INT_MAX) <=> ($b['pedido_id'] ?? PHP_INT_MAX)));
            for ($i = 1; $i < count($relacionados); $i++) {
                $proximo = $relacionados[$i];
                // Pedidos anteriores que compartilham o mesmo período formam uma saída;
                // uma lacuna entre períodos começa outra saída independente.
                $grupo = [$relacionados[$i - 1]];
                $inicioGrupo = $relacionados[$i - 1]['entrega'];
                for ($j = $i - 2; $j >= 0; $j--) {
                    if ($relacionados[$j]['coleta'] < $inicioGrupo) break;
                    $grupo[] = $relacionados[$j];
                    $inicioGrupo = $relacionados[$j]['entrega'];
                }
                if ($proximo !== $atual && !in_array($atual, $grupo, true)) continue;
                $qtdGrupo = array_sum(array_map(static fn($p) => (float)$p['demanda'][$pecaId], $grupo));
                $qtdProximo = (float)$proximo['demanda'][$pecaId];
                $necessarioRetornar = min($qtdProximo, max(0, $qtdGrupo + $qtdProximo - $estoque));
                if ($necessarioRetornar <= 0) continue;
                usort($grupo, static fn($a, $b) => strcmp($a['coleta'], $b['coleta']));
                foreach ($grupo as $anterior) {
                    if ($necessarioRetornar <= 0) break;
                    $qtdAnterior = (float)$anterior['demanda'][$pecaId];
                    $retornoDeste = min($qtdAnterior, $necessarioRetornar);
                    $necessarioRetornar -= $retornoDeste;
                    if ($proximo !== $atual && $anterior !== $atual) continue;
                    $coletaRecomendadaAte = date('Y-m-d', strtotime($proximo['entrega'] . ' -1 day'));
                    // O retorno já previsto até a véspera libera o estoque no prazo.
                    // Só há decisão logística pendente quando é preciso antecipar.
                    if ($anterior['coleta'] <= $coletaRecomendadaAte) continue;
                    $avisos[] = [
                        'componente_id' => $pecaId, 'componente_nome' => $peca['nome_produto'],
                        'estoque' => $estoque, 'quantidade_anterior' => $qtdAnterior,
                        'quantidade_proxima' => $qtdProximo,
                        'quantidade_dependente' => $retornoDeste,
                        'pedido_anterior' => $anterior, 'pedido_proximo' => $proximo,
                        'coleta_recomendada_ate' => $coletaRecomendadaAte,
                        'antecipar_coleta' => true,
                        'tipo' => $proximo === $atual ? 'COLETAR_ANTES' : 'LIBERAR_DEPOIS',
                    ];
                }
            }
        }
        return $avisos;
    }

    public function listarAlertasConfirmados(string $inicio, string $fim): array
    {
        $avisos = [];
        $vistos = [];
        foreach ($this->carregarAgenda() as $pedido) {
            if ($pedido['entrega'] > $fim || $pedido['coleta'] < $inicio) continue;
            $itens = [];
            // A demanda já está expandida; avaliar diretamente as peças físicas.
            foreach ($pedido['demanda'] as $id => $qtd) $itens[] = ['produto_id' => $id, 'quantidade' => $qtd];
            foreach ($this->analisarCandidato($itens, $pedido['entrega'], $pedido['coleta'], $pedido['pedido_id']) as $aviso) {
                // A lista operacional mostra a próxima entrega dentro do período,
                // mesmo quando a coleta planejada do pedido anterior é posterior.
                $entregaProxima = $aviso['pedido_proximo']['entrega'] ?? '';
                if ($entregaProxima < $inicio || $entregaProxima > $fim) continue;
                $anteriorId = $aviso['pedido_anterior']['pedido_id'] ?? $pedido['pedido_id'];
                $proximoId = $aviso['pedido_proximo']['pedido_id'] ?? $pedido['pedido_id'];
                if (!$anteriorId || !$proximoId) continue;
                $chave = $aviso['componente_id'] . ':' . $anteriorId . ':' . $proximoId;
                if (isset($vistos[$chave])) continue;
                $vistos[$chave] = true;
                $avisos[] = $aviso;
            }
        }
        usort($avisos, static fn($a, $b) => strcmp($a['pedido_anterior']['coleta'], $b['pedido_anterior']['coleta']));
        return $avisos;
    }
}
