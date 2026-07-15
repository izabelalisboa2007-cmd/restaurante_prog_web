<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['cargo'] !== 'garcom') {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_cadastro_cliente'])) {
    $nome_novo = $conn->real_escape_string(trim($_POST['novo_nome']));
    $telefone_novo = $conn->real_escape_string(trim($_POST['novo_telefone']));
    
    if (!empty($nome_novo)) {
        
        $sql_insere_cli = "INSERT INTO clientes (nome, telefone) VALUES ('$nome_novo', '$telefone_novo')";
        if ($conn->query($sql_insere_cli)) {
            echo 'sucesso';
        } else {
            echo 'erro';
        }
    } else {
        echo 'erro';
    }
    exit; 
}

$garcom_id = $_SESSION['usuario_id'];


$mesas_sql = "SELECT * FROM mesas ORDER BY numero_mesa ASC";
$mesas_resultado = $conn->query($mesas_sql);


$cardapio_sql = "SELECT id, nome_prato, descricao, preco, categoria, status, disponivel FROM cardapio WHERE status = 'ativo' ORDER BY categoria, nome_prato ASC";
$cardapio_resultado = $conn->query($cardapio_sql);
$todos_pratos = [];
while ($linha = $cardapio_resultado->fetch_assoc()) {
    $todos_pratos[] = $linha;
}

$pedidos_sql = "SELECT p.id, m.numero_mesa, c.nome as nome_cliente, p.status_pedido, p.valor_total, p.data_horario 
                FROM pedidos p
                JOIN mesas m ON p.mesa_id = m.id
                JOIN clientes c ON p.cliente_id = c.id
                WHERE p.usuario_garcom_id = $garcom_id AND DATE(p.data_horario) = CURRENT_DATE()
                ORDER BY p.data_horario DESC";
$pedidos_resultado = $conn->query($pedidos_sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Garçom - Restaurante das Chefinhas</title>
    <link rel="stylesheet" href="assets/css/chefinhas.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        body { background: #f4f6f9; color: #333; display: flex; flex-direction: column; min-height: 100vh; }
        
        header { background: #d479b1; color: #000000; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #75aff5; }
        header h1 { color: #000000; font-size: 22px; }
        .btn-sair { background: #e74c3c; color: white; padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; font-weight: bold; }
        
        .container { display: grid; grid-template-columns: 1fr 1.5fr; gap: 20px; padding: 20px; max-width: 1400px; margin: 0 auto; width: 100%; flex: 1; }
        .painel { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 20px; }
        h3 { margin-bottom: 15px; color: #000000; border-bottom: 2px solid #eee; padding-bottom: 5px; }

        .form-group { margin-bottom: 15px; }
        .form-row-duplo { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px; }
        input[type="text"], input[type="search"], select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; }
        
        .btn-cadastrar-btn { background: #357ed6; color: white; border: none; padding: 10px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 14px; width: 100%; margin-top: 23px; }
        .btn-cadastrar-btn:hover { background: #c4ddfc; }

        .busca-container { margin-bottom: 15px; }
        .grid-pratos { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; max-height: 430px; overflow-y: auto; padding-right: 5px; }
        
        .card-prato { background: #f8f9fa; border: 1px solid #e9ecef; padding: 10px; border-radius: 6px; display: flex; flex-direction: column; justify-content: space-between; cursor: pointer; transition: background 0.2s; }
        .card-prato:hover { background: #f1f3f5; border-color: #ba43df; }
        .card-prato h4 { font-size: 14px; color: #000000; }
        .card-prato p { font-size: 12px; color: #666; margin: 4px 0; }
        .card-prato .preco { color: #27ae60; font-weight: bold; font-size: 14px; margin-top: 5px; }
        
        
        .card-prato.sem-estoque { background: #fce8e6 !important; border-color: #f4c7c3 !important; cursor: not-allowed !important; opacity: 0.7; }
        .card-prato.sem-estoque h4 { color: #c0392b !important; }
        .card-prato .estoque-aviso { font-size: 11px; font-weight: bold; display: block; margin-top: 3px; }

        .tabela-pedido { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .tabela-pedido th, .tabela-pedido td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
        .tabela-pedido th { background: #f1f1f1; }
        .btn-remover { background: #ff4d4d; color: white; border: none; padding: 2px 8px; border-radius: 4px; cursor: pointer; }
        
        .total-container { margin-top: 20px; padding-top: 15px; border-top: 2px dashed #ddd; text-align: right; font-size: 18px; font-weight: bold; }
        .btn-finalizar { width: 100%; background: #27ae60; color: white; padding: 14px; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 15px; }
        
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; color: white; text-transform: uppercase; }
        .badge-pendente { background: #e67e22; }
        .badge-preparo { background: #3498db; }
        .badge-finalizado { background: #2ecc71; }
        .badge-entregue { background: #7f8c8d; }
    </style>
</head>
<body class="app-shell">

<header class="app-header">
    <h1>Restaurante das Chefinhas - Módulo Garçom</h1>
    <div>
        <span class="icon-chip" style="margin-right: 15px;"><strong><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></strong></span>
        <a href="logout.php" class="btn-sair">Sair do Sistema</a>
    </div>
</header>

<div class="container">
    
    <div>
        <div class="painel">
            <h3>Cadastrar Novo Cliente</h3>
            <div id="msg_cliente_ajax"></div>
            <div class="form-row-duplo">
                <div class="form-group">
                    <label for="novo_nome">Nome Completo:</label>
                    <input type="text" id="novo_nome" placeholder="Ex: João Silva">
                </div>
                <div class="form-group">
                    <label for="novo_telefone">Telefone:</label>
                    <input type="text" id="novo_telefone" placeholder="(00) 99999-0000">
                </div>
            </div>
            <button type="button" class="btn-cadastrar-btn" onclick="cadastrarClienteModoDireto()">Cadastrar</button>
        </div>

        <div class="painel">
            <form id="formPedido" action="enviar_pedido.php" method="POST">
                <h3>1. Identificação</h3>
                <div class="form-group">
                    <label for="nome_cliente">Nome do Cliente:</label>
                    <input type="text" id="nome_cliente" name="nome_cliente" required placeholder="Digite o nome ou use o cadastro acima">
                </div>
                
                <div class="form-group">
                    <label for="mesa">Número da Mesa:</label>
                    <select id="mesa" name="mesa_id" required>
                        <option value="" disabled selected>Selecione a mesa (1 a 20)</option>
                        <?php while($mesa = $mesas_resultado->fetch_assoc()): ?>
                            <option value="<?php echo $mesa['id']; ?>">Mesa <?php echo $mesa['numero_mesa']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <h3>2. Cardápio (Clique no Item)</h3>
                <div class="busca-container">
                    <input type="search" id="busca_prato" placeholder="Digite o nome do prato para filtrar..." onkeyup="filtrarCardapio()">
                </div>

                <div class="grid-pratos" id="lista_pratos">
                    <?php foreach ($todos_pratos as $prato): 
                        $disponivel = intval($prato['disponivel'] ?? 1) === 1;
                        $is_esgotado = !$disponivel;
                        $estoqueMaximo = $disponivel ? 999 : 0;
                    ?>
                        <div class="card-prato <?php echo $is_esgotado ? 'sem-estoque' : ''; ?>" 
                             data-nome="<?php echo strtolower(htmlspecialchars($prato['nome_prato'])); ?>" 
                             onclick="if(!this.classList.contains('sem-estoque')) { adicionarItem(<?php echo $prato['id']; ?>, '<?php echo htmlspecialchars($prato['nome_prato'], ENT_QUOTES); ?>', <?php echo $prato['preco']; ?>, <?php echo $estoqueMaximo; ?>); }">
                            <div>
                                <h4><?php echo htmlspecialchars($prato['nome_prato']); ?></h4>
                                <p><?php echo htmlspecialchars($prato['descricao']); ?></p>
                            </div>
                            <div>
                                <span class="preco">R$ <?php echo number_format($prato['preco'], 2, ',', '.'); ?></span>
                                <?php if($is_esgotado): ?>
                                    <span class="estoque-aviso" style="color: #c0392b;">❌ INDISPONÍVEL</span>
                                <?php else: ?>
                                    <span class="estoque-aviso" style="color: #27ae60;">✅ Disponível no cardápio</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
        </div>
    </div>

    <div>
        <div class="painel">
            <h3>3. Itens do Pedido Atual</h3>
            <table class="tabela-pedido">
                <thead>
                    <tr>
                        <th>Prato</th>
                        <th>Qtd</th>
                        <th>Preço Unit.</th>
                        <th>Subtotal</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody id="itens_selecionados"></tbody>
            </table>
            <input type="hidden" id="dados_itens" name="dados_itens" required>

            <div class="form-group" style="margin-top:15px;">
                <label for="forma_pagamento">Forma de Pagamento:</label>
                <select id="forma_pagamento" name="forma_pagamento" required>
                    <option value="" disabled selected>Escolha a forma de pagamento</option>
                    <option value="dinheiro">Dinheiro</option>
                    <option value="cartao_credito">Cartão de Crédito</option>
                    <option value="cartao_debito">Cartão de Débito</option>
                    <option value="pix">PIX</option>
                </select>
            </div>

            <div class="total-container">
                Total do Pedido: <span id="valor_total_exibido" style="color: #27ae60;">R$ 0,00</span>
            </div>
            <button type="submit" class="btn-finalizar">Finalizar Pedido (Enviar para Cozinha)</button>
            </form>
        </div>

        <div class="painel">
            <h3>4. Acompanhamento de Pedidos (Hoje)</h3>
            <table class="tabela-pedido" style="font-size: 14px;">
                <thead>
                    <tr>
                        <th>Mesa</th>
                        <th>Cliente</th>
                        <th>Horário</th>
                        <th>Status Atual na Cozinha</th>
                    </tr>
                </thead>
                <tbody id="pedidos_reais">
                    <?php if($pedidos_resultado->num_rows === 0): ?>
                        <tr><td colspan="4" style="color:#999; text-align:center;">Nenhum pedido feito hoje.</td></tr>
                    <?php endif; ?>
                    <?php while($ped = $pedidos_resultado->fetch_assoc()): 
                        $classe_badge = 'badge-pendente';
                        if($ped['status_pedido'] == 'em preparo') $classe_badge = 'badge-preparo';
                        if($ped['status_pedido'] == 'finalizado') $classe_badge = 'badge-finalizado';
                        if($ped['status_pedido'] == 'entregue') $classe_badge = 'badge-entregue';
                    ?>
                        <tr>
                            <td><strong>Mesa <?php echo $ped['numero_mesa']; ?></strong></td>
                            <td><?php echo htmlspecialchars($ped['nome_cliente']); ?></td>
                            <td><?php echo date('H:i', strtotime($ped['data_horario'])); ?></td>
                            <td>
                                <span class="badge <?php echo $classe_badge; ?>">
                                    <?php echo $ped['status_pedido']; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
let carrinho = [];


function cadastrarClienteModoDireto() {
    let nome = document.getElementById('novo_nome').value.trim();
    let telefone = document.getElementById('novo_telefone').value.trim();
    let msgDiv = document.getElementById('msg_cliente_ajax');
    
    if(nome === "") {
        alert("Por favor, digite o nome do cliente.");
        return;
    }
    
    let formData = new FormData();
    formData.append('ajax_cadastro_cliente', '1');
    formData.append('novo_nome', nome);
    formData.append('novo_telefone', telefone);
    
    fetch('garcom.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        if(data.trim() === 'sucesso') {
            msgDiv.innerHTML = "<p style='color:#27ae60; font-weight:bold; margin-bottom:10px;'>Cliente registrado! Nome enviado para o pedido.</p>";
           
            document.getElementById('nome_cliente').value = nome;
            
            document.getElementById('novo_nome').value = '';
            document.getElementById('novo_telefone').value = '';
        } else {
            msgDiv.innerHTML = "<p style='color:#e74c3c; font-weight:bold; margin-bottom:10px;'>Erro ao registrar cliente no banco. Verifique se a coluna telefone existe.</p>";
        }
    })
    .catch(err => {
        msgDiv.innerHTML = "<p style='color:#e74c3c; font-weight:bold; margin-bottom:10px;'>Erro de conexão.</p>";
    });
}

function filtrarCardapio() {
    let termo = document.getElementById('busca_prato').value.toLowerCase();
    let cards = document.querySelectorAll('.card-prato');
    cards.forEach(card => {
        if (card.getAttribute('data-nome').includes(termo)) card.style.display = "flex";
        else card.style.display = "none";
    });
}


function adicionarItem(id, nome, preco, estoqueMaximo) {
    let itemExistente = carrinho.find(item => item.id === id);
    if (itemExistente) {
        if (itemExistente.quantidade >= estoqueMaximo) {
            alert(`Atenção: Não é possível adicionar mais unidades. Limite de estoque (${estoqueMaximo} un) atingido!`);
            return;
        }
        itemExistente.quantidade += 1;
    } else {
        if (estoqueMaximo <= 0) {
            alert("Este produto está esgotado!");
            return;
        }
        carrinho.push({ id: id, nome: nome, preco: preco, grandmother: 1, quantidade: 1 });
    }
    atualizarInterfacePedido();
}

function removerItem(id) {
    carrinho = carrinho.filter(item => item.id !== id);
    atualizarInterfacePedido();
}

function atualizarInterfacePedido() {
    let tbody = document.getElementById('itens_selecionados');
    tbody.innerHTML = "";
    let total = 0;
    carrinho.forEach(item => {
        let subtotal = item.preco * item.quantidade;
        total += subtotal;
        tbody.innerHTML += `<tr>
            <td>${item.nome}</td>
            <td>${item.quantidade}</td>
            <td>R$ ${item.preco.toFixed(2).replace('.', ',')}</td>
            <td>R$ ${subtotal.toFixed(2).replace('.', ',')}</td>
            <td><button type="button" class="btn-remover" onclick="event.stopPropagation(); removerItem(${item.id})">X</button></td>
        </tr>`;
    });
    document.getElementById('valor_total_exibido').innerText = `R$ ${total.toFixed(2).replace('.', ',')}`;
    document.getElementById('dados_itens').value = JSON.stringify(carrinho);
}

document.getElementById('formPedido').addEventListener('submit', function(e) {
    if (carrinho.length === 0) {
        e.preventDefault();
        alert('Por favor, adicione pelo menos um prato!');
    }
});
</script>
<script src="assets/js/chefinhas.js"></script>
</body>
</html>