<?php 

$metric = 0;
$metric2 = 0;
$metric3 = 0;
$content = json_decode($module->content_module);

// echo "<pre>"; print_r($content); echo "</pre>";

$suffix = explode("_", $content->column);
$suffix = end($suffix);

$from = $_GET['from'] ?? date('Y-m-d');
$to   = $_GET['to']   ?? date('Y-m-d');

/*=============================================
Traer info de la métrica
=============================================*/
if ($_SESSION["admin"]->id_office_admin > 0) {
    $typemetric = $module->title_module;
    if ($module->id_page_module === 16) {
        
        if($typemetric === 'total de ventas'){
            $url = $content->table . "?linkTo=date_created_order&between1=".$from ."&between2=".$to."&select=total_order,method_order,status_order,date_created_order,id_office_order";
            // echo "<pre>"; echo $url; echo "</pre>";
             $url2 = '';
        }
        if($typemetric === 'efectivo'){
            $url = $content->table . "?linkTo=date_created_order&between1=".$from ."&between2=".$to."&linkTo=method_order&equalTo=efectivo&select=total_order,method_order,status_order,date_created_order,id_office_order";
            // echo "<pre>"; echo $url; echo "</pre>";
             $url2 = '';
        }
        if($typemetric === 'transferencia'){
            $url = $content->table . "?linkTo=date_created_order&between1=".$from ."&between2=".$to."&linkTo=method_order&equalTo=transferencia&select=total_order,method_order,status_order,date_created_order,id_office_order";
            // echo "<pre>"; echo $url; echo "</pre>";
             $url2 = '';
        }
        if($typemetric === 'pendiente'){
            $url = $content->table . "?linkTo=date_created_order&between1=".$from ."&between2=".$to."&linkTo=method_order&equalTo=pendiente&select=total_order,method_order,status_order,date_created_order,id_office_order";
            // echo "<pre>"; echo $url; echo "</pre>";
             $url2 = '';
        }  
        if ($typemetric == 'diferencia') {
            $url = $content->table . "?linkTo=date_created_order&between1=".$from ."&between2=".$to."&select=total_order,method_order,status_order,date_created_order,id_office_order";
            $url2 = $content->table . "?linkTo=date_created_order&between1=".$from ."&between2=".$to."&linkTo=method_order&equalTo=transferencia&select=total_order,method_order,status_order,date_created_order,id_office_order";
            $response = CurlController::request($url, $method, $fields);
            $response2 = CurlController::request($url2, $method, $fields);
        }      
    } else {
        $url = $content->table . "?linkTo=id_office_" . $suffix . "&equalTo=" . $_SESSION["admin"]->id_office_admin . "&select=" . $content->column;
    }
} 

$method = "GET";
$fields = array();
$response = CurlController::request($url, $method, $fields);
$response2 = CurlController::request($url2, $method, $fields);


// echo $url;
// echo "<pre>"; print_r ($response); echo "</pre>";    
// echo "<pre>"; print_r ($response2); echo "</pre>";
if ($response->status == 200 && $response2->status == 200) {
    /*=============================================
    Sumar valores
    =============================================*/
    if ($content->type == "add") {
        foreach (json_decode(json_encode($response->results), true) as $value) {
            $metric += $value[$content->column];
        }

        foreach (json_decode(json_encode($response2->results), true) as $value) {
            $metric2 += $value[$content->column];
        }

        $metric3 = $metric - $metric2;
    }
}elseif ($response->status == 200 || $response2->status == 200) {
    /*=============================================
    Total de valores
    =============================================*/
    if ($content->type == "total") {
        $metric = $response->total;
    }

    /*=============================================
    Sumar valores
    =============================================*/
    if ($content->type == "add") {
        // echo "<pre>";print_r ($response->results);  echo "</pre>";
        if($typemetric === 'total de ventas'){
            foreach ($response->results as $item) {
                if ($item->date_created_order >= $from &&
                    $item->date_created_order <= $to) {
                    $metric += $item->total_order;
                }
            }
        }
        if($typemetric === 'efectivo'){
            foreach ($response->results as $item) {
                if ($item->method_order === "efectivo" &&
                    $item->date_created_order >= $from &&
                    $item->date_created_order <= $to) {
                    $metric += $item->total_order;
                }
            }
        }
        if($typemetric === 'transferencia'){
            foreach ($response->results as $item) {
                if ($item->method_order === "transferencia" &&
                    $item->date_created_order >= $from &&
                    $item->date_created_order <= $to) {
                    $metric += $item->total_order;
                }
            }
        }
        if($typemetric === 'pendiente'){
            foreach ($response->results as $item) {
                if ($item->method_order === "pendiente" &&
                    $item->date_created_order >= $from &&
                    $item->date_created_order <= $to) {
                    $metric += $item->total_order;
                }
            }
        }
    }

    /*=============================================
    Promedio de valores
    =============================================*/
    if ($content->type == "average") {
        $total = $response->total;
        foreach (json_decode(json_encode($response->results), true) as $value) {
            $metric += $value[$content->column];
        }
        $metric = $metric / $total;
    }
}
if (($response->status == 404 || $response2->status == 404) && isset($_POST['from'])) {
    echo "<script>fncToastr('error', 'No hay información disponible para las fechas seleccionadas.');</script>";
}
?>
<div
    class="<?php if ($module->width_module == "100"): ?> col-lg-12 <?php endif ?><?php if ($module->width_module == "75"): ?> col-lg-9 <?php endif ?><?php if ($module->width_module == "50"): ?> col-lg-6 <?php endif ?><?php if ($module->width_module == "33"): ?> col-lg-4 <?php endif ?><?php if ($module->width_module == "25"): ?> col-lg-3 <?php endif ?> col-12 mb-3 position-relative">

    <?php if ($_SESSION["admin"]->rol_admin == "superadmin"): ?>

    <div class="position-absolute border rounded bg-white" style="top:0px; right:10px">

        <button type="button" class="btn btn-sm text-muted rounded m-0 px-1 py-0 border-0 myModule"
            item='<?php echo json_encode($module) ?>' idPage="<?php echo $page->results[0]->id_page ?>">
            <i class="bi bi-pencil-square"></i>
        </button>

        <button type="button" class="btn btn-sm text-muted rounded m-0 px-1 py-0 border-0 deleteModule"
            idModule=<?php echo base64_encode($module->id_module) ?>>
            <i class="bi bi-trash"></i>
        </button>

    </div>

    <?php endif ?>

    <div class="rounded text-white" style="background:rgba(<?php echo $content->color ?>, .55) !important">

        <div class="d-flex justify-content-between p-3">

            <div class="inner">
                <h5 class="font-weight-bold text-capitalize"><?php echo $module->title_module ?></h5>
                <?php if ($content->config == "unit"): ?>
                <h2 class="pt-2"><?php echo $metric ?></h2>
                <?php endif ?>
                <?php if ($content->config == "price" && (int) $module->id_module === 38): ?>
                <h2 class="pt-2">$<?php echo number_format($metric3, 2); ?></h2>
                <?php elseif ($content->config == "price"): ?>
                <h2 class="pt-2">$<?php echo number_format($metric, 2); ?></h2>
                <?php endif; ?>
            </div>
            <div class="display-2 text-center pt-2 pe-2" style="color:rgb(<?php echo $content->color ?>) !important">
                <i class="<?php echo $content->icon ?>"></i>
            </div>

        </div>

        <div class="text-center p-2 rounded-bottom" style="background:rgb(<?php echo $content->color ?>) !important">
        </div>

    </div>

</div>