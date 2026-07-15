<?php

function obterRelatorioVendas(mysqli $conn, string $dataInicio, string $dataFim): array
{
    $dataInicio = $conn->real_escape_string($dataInicio);
    $dataFim = $conn->real_escape_string($dataFim);

    $resumoSql = "
        SELECT
            COUNT(DISTINCT p.mesa_id) AS total_mesas_atendidas,
            COUNT(*) AS total_pedidos_fechados,
            COALESCE(SUM(p.valor_total), 0) AS faturamento_total
        FROM pedidos p
        WHERE p.status_pedido = 'entregue'
          AND DATE(p.data_horario) BETWEEN '$dataInicio' AND '$dataFim'
    ";
    $resumo = $conn->query($resumoSql)->fetch_assoc();

    $periodoSql = "
        SELECT
            DATE(p.data_horario) AS periodo,
            COUNT(*) AS pedidos,
            COALESCE(SUM(p.valor_total), 0) AS faturamento
        FROM pedidos p
        WHERE p.status_pedido = 'entregue'
          AND DATE(p.data_horario) BETWEEN '$dataInicio' AND '$dataFim'
        GROUP BY DATE(p.data_horario)
        ORDER BY DATE(p.data_horario) ASC
    ";
    $periodo = $conn->query($periodoSql);
    $faturamentoPorPeriodo = [];
    while ($linha = $periodo->fetch_assoc()) {
        $faturamentoPorPeriodo[] = $linha;
    }

    $itensSql = "
        SELECT
            c.nome_prato,
            SUM(ip.quantidade) AS quantidade_vendida,
            COALESCE(SUM(ip.quantidade * ip.preco_unitario), 0) AS faturamento_item
        FROM itens_pedido ip
        JOIN cardapio c ON c.id = ip.cardapio_id
        JOIN pedidos p ON p.id = ip.pedido_id
        WHERE p.status_pedido = 'entregue'
          AND DATE(p.data_horario) BETWEEN '$dataInicio' AND '$dataFim'
        GROUP BY ip.cardapio_id, c.nome_prato
        ORDER BY quantidade_vendida DESC, faturamento_item DESC
        LIMIT 10
    ";
    $itens = $conn->query($itensSql);
    $itensMaisVendidos = [];
    while ($item = $itens->fetch_assoc()) {
        $itensMaisVendidos[] = $item;
    }

    $garcomSql = "
        SELECT
            u.nome AS garcom,
            COUNT(*) AS pedidos_atendidos,
            COALESCE(SUM(p.valor_total), 0) AS faturamento_garcom
        FROM pedidos p
        JOIN usuarios u ON u.id = p.usuario_garcom_id
        WHERE p.status_pedido = 'entregue'
          AND DATE(p.data_horario) BETWEEN '$dataInicio' AND '$dataFim'
        GROUP BY p.usuario_garcom_id, u.nome
        ORDER BY faturamento_garcom DESC, pedidos_atendidos DESC
        LIMIT 1
    ";
    $garcom = $conn->query($garcomSql)->fetch_assoc();

    $historicoSql = "
        SELECT
            p.id AS pedido_id,
            m.numero_mesa,
            c.nome AS cliente,
            u.nome AS garcom,
            p.forma_pagamento,
            p.valor_total,
            p.data_horario
        FROM pedidos p
        JOIN mesas m ON m.id = p.mesa_id
        JOIN clientes c ON c.id = p.cliente_id
        JOIN usuarios u ON u.id = p.usuario_garcom_id
        WHERE p.status_pedido = 'entregue'
          AND DATE(p.data_horario) BETWEEN '$dataInicio' AND '$dataFim'
        ORDER BY p.data_horario DESC
    ";
    $historico = $conn->query($historicoSql);
    $historicoPedidos = [];
    while ($pedido = $historico->fetch_assoc()) {
        $historicoPedidos[] = $pedido;
    }

    return [
        'resumo' => $resumo,
        'faturamento_por_periodo' => $faturamentoPorPeriodo,
        'itens_mais_vendidos' => $itensMaisVendidos,
        'garcom_maior_faturamento' => $garcom,
        'historico_pedidos' => $historicoPedidos,
    ];
}
