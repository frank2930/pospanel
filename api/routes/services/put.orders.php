<?php

require_once "models/connection.php";
require_once "models/sales.model.php";

if (!isset($_GET["id"]) || !isset($_GET["nameId"])) {
    echo json_encode([
        "status"  => 400,
        "results" => "Error: id and nameId are required",
    ], http_response_code(400));
    return;
}

$idOrder = $_GET["id"];
$nameId  = $_GET["nameId"];

$allowedFields = ["method_order", "transfer_order", "status_order", "id_client_order", "subtotal_order", "discount_order", "tax_order", "total_order"];

$payload = [];
parse_str(file_get_contents("php://input"), $payload);
$data = array_intersect_key($payload, array_flip($allowedFields));

if (!$data) {
    echo json_encode([
        "status"  => 400,
        "results" => "Error: No fields to update",
    ], http_response_code(400));
    return;
}

if (!isset($_GET["token"])) {
    echo json_encode([
        "status"  => 400,
        "results" => "Error: Authorization required",
    ], http_response_code(400));
    return;
}
$tableToken = $_GET["table"] ?? "users";
$suffix     = $_GET["suffix"] ?? "user";

$validate = Connection::tokenValidate($_GET["token"], $tableToken, $suffix);

if ($validate === "expired") {
    echo json_encode([
        "status"  => 303,
        "results" => "Error: The token has expired",
    ], http_response_code(303));
    return;
}

if ($validate === "no-auth") {
    echo json_encode([
        "status"  => 400,
        "results" => "Error: The user is not authorized",
    ], http_response_code(400));
    return;
}

$pdo = Connection::connect();

$setFragments = [];
foreach ($data as $field => $value) {
    $setFragments[] = "{$field} = :{$field}";
}

$sql = sprintf(
    'UPDATE orders SET %s WHERE %s = :id LIMIT 1',
    implode(', ', $setFragments),
    $nameId
);

$stmt = $pdo->prepare($sql);

foreach ($data as $field => $value) {
    $stmt->bindValue(":{$field}", $value);
}

$stmt->bindValue(':id', $idOrder, PDO::PARAM_INT);

if (!$stmt->execute()) {
    echo json_encode([
        'status'  => 500,
        'results' => 'Error: Could not update order',
    ], http_response_code(500));
    return;
}

if ($stmt->rowCount() === 0) {
    echo json_encode([
        'status'  => 404,
        'results' => 'Error: Order not found',
    ], http_response_code(404));
    return;
}

$transactionStmt = $pdo->prepare('SELECT transaction_order FROM orders WHERE ' . $nameId . ' = :id');
$transactionStmt->execute([':id' => $idOrder]);
$transactionOrder = ($row = $transactionStmt->fetch(PDO::FETCH_OBJ)) ? $row->transaction_order : $idOrder;

$salesUpdated = null;
if (isset($data['status_order']) && strtolower($data['status_order']) === 'completada') {
    $salesUpdated = SalesModel::completeSalesByOrder($idOrder);

    if ($salesUpdated === false) {
        echo json_encode([
            'status'  => 500,
            'results' => [
                'order' => [
                    'id'                => $idOrder,
                    'transaction_order' => $transactionOrder,
                ],
                'error' => 'Error: Could not complete sales',
            ],
        ], http_response_code(500));
        return;
    }
}
echo json_encode([
    'status'  => 200,
    'results' => [
        'order' => [
            'id'                => $idOrder,
            'transaction_order' => $transactionOrder,
            'fields_updated'    => array_keys($data),
        ],
        'sales' => [
            'updated' => $salesUpdated,
        ],
    ],
], http_response_code(200));
