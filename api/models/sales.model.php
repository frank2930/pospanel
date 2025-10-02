<?php

require_once "connection.php";

class SalesModel
{
    public static function completeSalesByOrder($idOrder)
    {
        $pdo = Connection::connect();

        $stmt = $pdo->prepare(
            "UPDATE sales SET status_sale = 'Completada' WHERE id_order_sale = :id AND status_sale <> 'Completada'"
        );

        $stmt->bindParam(":id", $idOrder, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return $stmt->rowCount();
        }

        return false;
    }
}
