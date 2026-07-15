<?php
$periodoInicio = !empty($_GET['data_inicio']) ? htmlspecialchars($_GET['data_inicio']) : date('Y-m-d');
$periodoFim = !empty($_GET['data_fim']) ? htmlspecialchars($_GET['data_fim']) : date('Y-m-d');
$relatorioVendas = obterRelatorioVendas($conn, $periodoInicio, $periodoFim);
$resumo = $relatorioVendas['resumo'] ?? [];
$faturamentoPorPeriodo = $relatorioVendas['faturamento_por_periodo'] ?? [];
$itensMaisVendidos = $relatorioVendas['itens_mais_vendidos'] ?? [];
$garcomMaiorFaturamento = $relatorioVendas['garcom_maior_faturamento'] ?? [];
$historicoPedidos = $relatorioVendas['historico_pedidos'] ?? [];
?>
<div class="report-panel">
    <h3>Relatório de Vendas</h3>

    <form class="form-cadastro" action="admin.php" method="GET" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
        <input type="hidden" name="tab" value="relatorio">
        <div class="form-group">
            <label>Data inicial</label>
            <input type="date" name="data_inicio" value="<?php echo $periodoInicio; ?>" required>
        </div>
        <div class="form-group">
            <label>Data final</label>
            <input type="date" name="data_fim" value="<?php echo $periodoFim; ?>" required>
        </div>
        <div class="form-group">
            <label>&nbsp;</label>
            <button type="submit" class="btn-salvar">Filtrar relatório</button>
        </div>
    </form>

    <div class="grid-cards">
        <div class="card" style="border-left-color: #7f8c8d;">
            <h4>Total de Mesas Atendidas</h4>
            <p><?php echo (int) ($resumo['total_mesas_atendidas'] ?? 0); ?></p>
        </div>
        <div class="card" style="border-left-color: #3498db;">
            <h4>Total de Pedidos Fechados</h4>
            <p><?php echo (int) ($resumo['total_pedidos_fechados'] ?? 0); ?></p>
        </div>
        <div class="card" style="border-left-color: #27ae60;">
            <h4>Faturamento do Período</h4>
            <p>R$ <?php echo number_format((float) ($resumo['faturamento_total'] ?? 0), 2, ',', '.'); ?></p>
        </div>
        <div class="card" style="border-left-color: #e67e22;">
            <h4>Garçom com Maior Faturamento</h4>
            <p style="font-size:16px;">
                <?php echo htmlspecialchars($garcomMaiorFaturamento['garcom'] ?? 'Nenhum'); ?>
                <span style="display:block; margin-top:6px; color:#27ae60; font-size:14px;">
                    R$ <?php echo number_format((float) ($garcomMaiorFaturamento['faturamento_garcom'] ?? 0), 2, ',', '.'); ?>
                </span>
            </p>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin: 10px 0 30px;">
        <div style="background:white; padding:20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05);">
            <h4>Faturamento por Período</h4>
            <table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Pedidos</th>
                        <th>Faturamento</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($faturamentoPorPeriodo)): ?>
                        <tr><td colspan="3" style="color:#999; text-align:center;">Nenhum pedido entregue encontrado para o filtro selecionado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($faturamentoPorPeriodo as $periodo): ?>
                            <tr>
                                <td><strong><?php echo date('d/m/Y', strtotime($periodo['periodo'])); ?></strong></td>
                                <td><?php echo (int) $periodo['pedidos']; ?></td>
                                <td style="color:#27ae60; font-weight:bold;">R$ <?php echo number_format((float) $periodo['faturamento'], 2, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div style="background:white; padding:20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05);">
            <h4>Itens Mais Vendidos</h4>
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qtd.</th>
                        <th>Faturamento</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($itensMaisVendidos)): ?>
                        <tr><td colspan="3" style="color:#999; text-align:center;">Nenhum item vendido neste período.</td></tr>
                    <?php else: ?>
                        <?php foreach ($itensMaisVendidos as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['nome_prato']); ?></strong></td>
                                <td><?php echo (int) $item['quantidade_vendida']; ?></td>
                                <td style="color:#27ae60; font-weight:bold;">R$ <?php echo number_format((float) $item['faturamento_item'], 2, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <h4>Histórico de Pedidos Finalizados</h4>
    <table>
        <thead>
            <tr>
                <th>Pedido</th>
                <th>Mesa</th>
                <th>Cliente</th>
                <th>Garçom</th>
                <th>Pagamento</th>
                <th>Valor</th>
                <th>Data/Hora</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($historicoPedidos)): ?>
                <tr><td colspan="7" style="color:#999; text-align:center;">Nenhum pedido finalizado no período selecionado.</td></tr>
            <?php else: ?>
                <?php foreach ($historicoPedidos as $pedido): ?>
                    <tr>
                        <td>#<?php echo (int) $pedido['pedido_id']; ?></td>
                        <td>Mesa <?php echo (int) $pedido['numero_mesa']; ?></td>
                        <td><?php echo htmlspecialchars($pedido['cliente']); ?></td>
                        <td><?php echo htmlspecialchars($pedido['garcom']); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $pedido['forma_pagamento']))); ?></td>
                        <td style="color:#27ae60; font-weight:bold;">R$ <?php echo number_format((float) $pedido['valor_total'], 2, ',', '.'); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($pedido['data_horario'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
