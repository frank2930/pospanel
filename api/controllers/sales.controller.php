<?php

require_once "models/sales.model.php";

class SalesController
{
    public function completeSalesByOrder($idOrder)
    {
        $updated = SalesModel::completeSalesByOrder($idOrder);

        if ($updated === false) {
            $json = array(
                "status"  => 500,
                "results" => "Error: Could not complete sales"
            );
        } else {
            $json = array(
                "status"  => 200,
                "results" => array(
                    "id_order_sale" => $idOrder,
                    "updated"       => $updated,
                    "message"       => "Sales completed successfully"
                )
            );
        }

        echo json_encode($json, http_response_code($json["status"]));
    }
}