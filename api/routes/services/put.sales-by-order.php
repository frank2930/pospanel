<?php

require_once "models/connection.php";
require_once "controllers/sales.controller.php";

if (!isset($_GET["idOrder"])) {
    $json = array(
        "status"  => 400,
        "results" => "Error: idOrder is required"
    );

    echo json_encode($json, http_response_code($json["status"]));
    return;
}

$idOrder = $_GET["idOrder"];

if (!isset($_GET["token"])) {
    $json = array(
        "status"  => 400,
        "results" => "Error: Authorization required"
    );

    echo json_encode($json, http_response_code($json["status"]));
    return;
}

$tableToken = $_GET["table"] ?? "users";
$suffix     = $_GET["suffix"] ?? "user";

$validate = Connection::tokenValidate($_GET["token"], $tableToken, $suffix);

if ($validate === "expired") {
    $json = array(
        "status"  => 303,
        "results" => "Error: The token has expired"
    );

    echo json_encode($json, http_response_code($json["status"]));
    return;
}

if ($validate === "no-auth") {
    $json = array(
        "status"  => 400,
        "results" => "Error: The user is not authorized"
    );

    echo json_encode($json, http_response_code($json["status"]));
    return;
}

$controller = new SalesController();
$controller->completeSalesByOrder($idOrder);