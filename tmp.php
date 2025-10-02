<?php
require "cms/controllers/curl.controller.php";
$url = "orders?linkTo=id_admin_order,status_order,id_office_order,date_created_order&equalTo=1,Pendiente,0," . date("Y-m-d");
var_dump(CurlController::request($url, "GET", array()));
