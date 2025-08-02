<?php
require 'config.php';

$accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VySWQiOjI2ODQsInN0b3JlSWQiOjE5NzksImlhdCI6MTc1Mzk2MjIwOCwiZXhwIjoxNzU2Njg0Nzk5fQ.WlLjEihOHihKoznQkQLvVGIvYjJ4WmpoikSZmuTZ7oU';

$baseUri = 'https://apiinterna.ecompleto.com.br';
$endpoint = '/exams/processTransaction';

try {
    $sql = "
    SELECT 
        p.id AS pedido_id,
        p.valor_total,
        p.id_cliente,
        pp.id AS pagamento_id,
        pp.num_cartao,
        pp.nome_portador,
        pp.codigo_verificacao,
        pp.vencimento,
        c.nome AS cliente_nome,
        c.email AS cliente_email,
        c.cpf_cnpj,
        c.tipo_pessoa,
        c.data_nasc
    FROM pedidos p
    JOIN pedidos_pagamentos pp ON p.id = pp.id_pedido
    JOIN formas_pagamento fp ON pp.id_formapagto = fp.id
    JOIN lojas_gateway lg ON p.id_loja = lg.id_loja
    JOIN gateways g ON lg.id_gateway = g.id
    JOIN clientes c ON p.id_cliente = c.id
    WHERE p.id_situacao = 1
      AND fp.id = 3
      AND g.id = 1
    ";

    $stmt = $pdo->query($sql);
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Pedidos encontrados para processar: " . count($pedidos) . "\n";

    if (count($pedidos) === 0) {
        echo "Nenhum pedido para processar. Finalizando.\n";
        exit;
    }

    foreach ($pedidos as $pedido) {

        $vencimento = $pedido['vencimento'];
        if (preg_match('/^(\d{4})-(\d{2})$/', $vencimento, $matches)) {
            $vencimento = $matches[2] . substr($matches[1], 2, 2); // MMYY
        } else {
            $vencimento = '0125'; // padrão caso inválido
        }

        $dataNasc = $pedido['data_nasc'] ?: '1900-01-01';

        $payload = [
            "external_order_id" => (int)$pedido['pedido_id'],
            "amount" => (float)$pedido['valor_total'],
            "card_number" => $pedido['num_cartao'],
            "card_cvv" => (string)$pedido['codigo_verificacao'],
            "card_expiration_date" => $vencimento,
            "card_holder_name" => $pedido['nome_portador'],
            "customer" => [
                "external_id" => (int)$pedido['id_cliente'],
                "name" => $pedido['cliente_nome'],
                "type" => $pedido['tipo_pessoa'] === 'F' ? 'individual' : 'corporation',
                "email" => $pedido['cliente_email'],
                "documents" => [
                    [
                        "type" => "cpf",
                        "number" => $pedido['cpf_cnpj']
                    ]
                ],
                "birthday" => $dataNasc
            ]
        ];

        $url = $baseUri . $endpoint . '?accessToken=' . urlencode($accessToken);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

        $responseJson = curl_exec($ch);

        if ($responseJson === false) {
            echo "Erro cURL no pedido {$pedido['pedido_id']}: " . curl_error($ch) . "\n";
            curl_close($ch);
            continue;
        }

        curl_close($ch);

        $response = json_decode($responseJson, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            echo "Erro ao decodificar JSON do pedido {$pedido['pedido_id']}.\n";
            continue;
        }

        $sqlUpdate = "UPDATE pedidos_pagamentos 
                      SET retorno_intermediador = :retorno, data_processamento = NOW()
                      WHERE id = :pagamento_id";
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            ':retorno' => $responseJson,
            ':pagamento_id' => $pedido['pagamento_id']
        ]);

        $codigo = $response['Transaction_code'] ?? null;

        if ($codigo === '00') {
            $novoStatus = 2; // Pagamento Identificado
        } else {
            $novoStatus = 3; // Pedido Cancelado
        }

        $sqlStatus = "UPDATE pedidos SET id_situacao = :novo_status WHERE id = :pedido_id";
        $stmtStatus = $pdo->prepare($sqlStatus);
        $stmtStatus->execute([
            ':novo_status' => $novoStatus,
            ':pedido_id' => $pedido['pedido_id']
        ]);

        echo "Pedido {$pedido['pedido_id']} processado. Novo status: $novoStatus\n";
    }

} catch (PDOException $e) {
    echo "Erro no banco: " . $e->getMessage() . "\n";
}
