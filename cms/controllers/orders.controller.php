
<?php 

class OrdersController{

	/*=============================================
	Gestionar ordenes
	=============================================*/

	public function manageOrder(){

		if(isset($_POST["idOrderPay"])){

			echo '<script>
				fncMatPreloader("on");
				fncSweetAlert("loading", "Procesando la orden...", "");
			</script>';
			$idOrder = $_POST["idOrderPay"];
			$tokenAdmin = isset($_SESSION["admin"]->token_admin) ? $_SESSION["admin"]->token_admin : null;

			if(!$tokenAdmin){

				echo'<div class="alert alert-danger mt-3 p-3 rounded alertPos">Error: Token de sesion no disponible</div>

				<script>

					fncMatPreloader("off");
					fncSweetAlert("close", "", "");
					fncFormatInputs();
				
				</script>

				';

				return;

			}

			$authParams = "&token=".$tokenAdmin."&table=admins&suffix=admin";
			$url = "orders?id=".$idOrder."&nameId=id_order".$authParams;
			$method = "PUT";
			$fields = array(
				"method_order" => $_POST["methodPay"],
				"transfer_order" => $_POST["transferPay"],
				"status_order" => "Completada"
			);

			$fields = http_build_query($fields);

			$updateOrder = CurlController::request($url,$method,$fields);
			if($updateOrder && $updateOrder->status == 200 && isset($updateOrder->results->order)){

				$transactionOrder = $updateOrder->results->order->transaction_order ?? $idOrder;

				echo '

				<script>

					fncMatPreloader("off");
					fncSweetAlert("success", "La orden #'.$transactionOrder.' ha sido completada con exito", "/pos");
					fncFormatInputs();

				</script>

				';

				return;

			}
			$message = "Error al procesar la orden";

			if($updateOrder){

				if(isset($updateOrder->status) && $updateOrder->status == 303){
					$message = "Error: El token ha expirado";
				}elseif(isset($updateOrder->results)){

					if(is_string($updateOrder->results)){
						$message = $updateOrder->results;
					}elseif(is_object($updateOrder->results)){

						if(isset($updateOrder->results->error) && is_string($updateOrder->results->error)){
							$message = $updateOrder->results->error;
						}elseif(isset($updateOrder->results->message) && is_string($updateOrder->results->message)){
							$message = $updateOrder->results->message;
						}

					}

				}

			}
			echo'<div class="alert alert-danger mt-3 p-3 rounded alertPos">'.$message.'</div>

			<script>

				fncMatPreloader("off");
				fncSweetAlert("close", "", "");
				fncFormatInputs();
			
			</script>

			';

		}

	}

}

