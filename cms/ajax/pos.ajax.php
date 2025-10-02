<?php

require_once "../controllers/curl.controller.php";
require_once "../controllers/template.controller.php";

date_default_timezone_set("America/Mexico_City");

class PosController{

	/*=============================================
	Función para cargar productos
	=============================================*/

	public $limit;
	public $startAt;
	public $category;
	public $search;
	public $idOffice;

	public function loadProducts(){

		if($this->category == "all"){

			if($this->search == ""){

				$url = "relations?rel=products,categories&type=product,category&linkTo=id_office_product,status_product&equalTo=".$this->idOffice.",1&orderBy=id_product&orderMode=DESC&startAt=".$this->startAt."&endAt=".$this->limit;
				$method = "GET";
				$fields = array();

				$products = CurlController::request($url,$method,$fields);

				if($products->status == 200){

					$products = $products->results;	

					/*=============================================
					Traer Total de productos
					=============================================*/

					$url = "relations?rel=products,categories&type=product,category&linkTo=id_office_product,status_product&equalTo=".$this->idOffice.",1";

					$totalPageProducts = ceil(CurlController::request($url,$method,$fields)->total/$this->limit);

				}else{

					$products = array();
					$totalPageProducts = 0;
				}

			}else{

				/*=============================================
				Validar cantidad máxima de atributos (4)
				=============================================*/
				if (!empty($this->attributes)) {
					$decoded = json_decode($this->attributes, true);
					if (is_array($decoded) && count($decoded) > 4) {
						echo "attributes limit";
						return;
					}
				}

				/*=============================================
				Columnas de búsqueda
				=============================================*/

				$linkTo = ["sku_product","title_product"];

				/*=============================================
				Itineración de búsqueda
				=============================================*/

				foreach ($linkTo as $key => $value) {
					
					$url = "relations?rel=products,categories&type=product,category&linkTo=".$value.",id_office_product,status_product&search=".str_replace(" ", "_",$this->search).",".$this->idOffice.",1&orderBy=id_product&orderMode=DESC&startAt=".$this->startAt."&endAt=".$this->limit;

					$method = "GET";
					$fields = array();

					$products = CurlController::request($url,$method,$fields);

					if($products->status == 200){

						$products = $products->results;

						/*=============================================
						Traer Total de productos
						=============================================*/

						$url = "relations?rel=products,categories&type=product,category&linkTo=".$value.",id_office_product,status_product&search=".str_replace(" ", "_",$this->search).",".$this->idOffice.",1";

						$totalPageProducts = ceil(CurlController::request($url,$method,$fields)->total/$this->limit);
					
						break;
					
					}else{

						$products = array();
						$totalPageProducts = 0;

					}
				}

			}

		}else{

			$url = "relations?rel=products,categories&type=product,category&linkTo=id_office_product,status_product,id_category_product&equalTo=".$this->idOffice.",1,".$this->category."&orderBy=id_product&orderMode=DESC&startAt=".$this->startAt."&endAt=".$this->limit;
			$method = "GET";
			$fields = array();

			$products = CurlController::request($url,$method,$fields);

			if($products->status == 200){

				$products = $products->results;	

				/*=============================================
				Traer Total de productos
				=============================================*/

				$url = "relations?rel=products,categories&type=product,category&linkTo=id_office_product,status_product,id_category_product&equalTo=".$this->idOffice.",1,".$this->category;

				$totalPageProducts = ceil(CurlController::request($url,$method,$fields)->total/$this->limit);

			}else{

				$products = array();
				$totalPageProducts = 0;
			}

		}

		$htmlProducts = "";

		if (!empty($products)){
		
			foreach ($products as $key => $value){
				// echo '<pre>'; print_r($value); echo '</pre>'; 
                $hasAttributesFlag = (!empty($value->feature_product) && $value->feature_product != '0') ? '1' : '0';
				$hasToppingsFlag = (!empty($value->topping_product) && $value->topping_product != '0') ? '1' : '0';
				$hasProteinsFlag = (!empty($value->protein_product) && $value->protein_product != '0') ? '1' : '0';
				if (isset($value->feature_product) || isset($value->topping_product) || isset($value->protein_product)){
					$htmlProducts .= '<div class="col-12 col-lg-6 col-xl-4 p-2 btn addProductPos" idProduct="'.$value->id_product.'" data-has-attributes="'.$hasAttributesFlag.'" data-has-toppings="'.$hasToppingsFlag.'" data-has-proteins="'.$hasProteinsFlag.'">
					<div class="card rounded border-0 position-relative">';
				}else{
					$htmlProducts .= '<div class="col-12 col-lg-6 col-xl-4 p-2 btn addProductPos" idProduct="'.$value->id_product.'" data-has-attributes="'.$hasAttributesFlag.'">
					<div class="card rounded border-0 position-relative">';
				}
						if ($value->discount_product > 0){

							$htmlProducts .= '<div class="position-absolute small bg-red p-1 shadow-sm rounded" style="top:4px; left:4px; font-size:10px">'.$value->discount_product.'% OFF</div>';
							
						}
						
						$htmlProducts .= '<div class="position-absolute small bg-white p-1 shadow-sm rounded" style="top:4px; right:4px; font-size:10px">'.$value->sku_product.'</div>

						<img src="'.urldecode($value->img_product).'" class="card-img-top px-5 py-3 mx-auto" style="width:200px !important">

						<div class="card-body">
							
							<!--<h6 class="font-weight-bold text-gray samll">'.urldecode($value->title_category).'</h6>-->
							<h6 class="card-title pb-2 font-weight-bold">'.urldecode($value->title_product).'</h6>

							<div class="d-flex justify-content-between">';

								if($value->stock_product < 50){

									$colorStock = "bg-maroon";
								}

								if($value->stock_product >= 50 && $value->stock_product < 100){

									$colorStock = "bg-indigo";
								}

								if($value->stock_product >= 100){

									$colorStock = "bg-teal";
								}

								$htmlProducts .= '<div class="card-text small h6 badge badge-default pb-0 '.$colorStock .'" style="font-size:10px; padding-top:6px">
									
									'.$value->stock_product.'

								</div>';

								$url = "purchases?linkTo=id_product_purchase&equalTo=".$value->id_product."&select=price_purchase";

								$price = CurlController::request($url,$method,$fields);

								if($price->status == 200){

									$price = $price->results[0]->price_purchase;

									if($value->discount_product > 0){

										$discount = $price-($price*($value->discount_product/100));
									}

								}else{

									$price = 0;
								}

								if ($value->discount_product > 0){

									$htmlProducts .= '<span class="small ms-auto pe-1 h6 mt-1 text-red font-weight-bold" style="font-size:12px"><s>$ '.number_format($price,2).'</s></span>


									<div class="small h6 mt-1 textColor font-weight-bold"><strong>$ '.number_format($discount,2).'</strong></div>';

								}else{

									$htmlProducts .= '<div class="small h6 mt-1 textColor font-weight-bold"><strong>$ '.number_format($price,2).'</strong></div>
									';

								}

							$htmlProducts .= '</div>

						</div>

					</div>
				</div>'
;
				
			}

		}

		$response = array(
			"htmlProducts" => $htmlProducts,
			"totalPagesProducts" => $totalPageProducts
		);

		echo json_encode($response);

	}

	/*=============================================
	Crear nueva orden
	=============================================*/	

	public $token;
	public $seller;

	public function newOrder(){

		/*=============================================
		Validar primero que exista caja del día abierta
		=============================================*/

		$url = "cashs?linkTo=date_created_cash,status_cash,id_office_cash&equalTo=".date("Y-m-d").",1,".$this->idOffice."&select=status_cash";
		$method = "GET";
		$fields = array();

		$cash = CurlController::request($url,$method,$fields);
		
		if($cash->status == 404){

			echo "current cash error";
			return;
		
		}else{

			/*=============================================
			Validar que la caja del día anterior haya sido cerrada
			=============================================*/

			$yesterday = date("Y-m-d", strtotime(date("Y-m-d")."- 1 days"));
			
			$url = "cashs?linkTo=date_created_cash,status_cash,id_office_cash&equalTo=".$yesterday.",1,".$this->idOffice."&select=status_cash"; 
			$method = "GET";
			$fields = array();

			$cash = CurlController::request($url,$method,$fields);

			if($cash->status == 200){

				echo "yesterday cash error";
				return;

			}

		}

		/*=============================================
		Crear número de transacción
		=============================================*/

		$transaction_order = TemplateController::genNumCode(12);

		/*=============================================
		No repetir Número de transacción en BD
		=============================================*/

		$validate = TemplateController::transValidate($transaction_order);

		if($validate){

			/*=============================================
			Crear nueva orden
			=============================================*/

			$url = "orders?&token=".$this->token."&table=admins&suffix=admin";
			$method = "POST";
			$fields = array(
				"transaction_order" => $transaction_order,
				"id_admin_order" => $this->seller,
				"id_office_order" => $this->idOffice,
				"status_order" => "Pendiente",
				"date_created_order" => date("Y-m-d")
			);

			$createOrder = CurlController::request($url,$method,$fields);

			if($createOrder->status == 200){

				$response = array(
					"type" => "new",
					"id_order" => $createOrder->results->lastId,
					"transaction_order" => $transaction_order
				);

				echo json_encode($response);

			}else{

				echo "logout";
			}


		}else{

			/*=============================================
			Repetir proceso
			=============================================*/

			$ajax = new PosController();
			$ajax -> token = $this->token;
			$ajax -> seller = $this->seller;
			$ajax -> idOffice = $this->idOffice;
			$ajax -> newOrder();
			

		}
	}

	/*=============================================
	Actualizar orden
	=============================================*/	

	public $idOrder;
	public $idClient;
	public $subtotalOrder;
	public $discountOrder;
	public $taxOrder;
	public $totalOrder;

	public function updateOrder(){

		$url = "orders?id=".$this->idOrder."&nameId=id_order&token=".$this->token."&table=admins&suffix=admin";
		$method = "PUT";
		$fields = array(
			"id_client_order" => $this->idClient,
			"subtotal_order" => $this->subtotalOrder,
			"discount_order" => $this->discountOrder,
			"tax_order" => $this->taxOrder,
			"total_order" => $this->totalOrder
		);

		$fields = http_build_query($fields);

		$updateOrder = CurlController::request($url,$method,$fields);

		if($updateOrder->status == 200){

			echo "ok";
		
		}else{

			echo "logout";
		}	

	}

	/*=============================================
	Agregar nuevo cliente
	=============================================*/	

	public $name_client;
	public $surname_client;
	public $dni_client;
	public $email_client;
	public $phone_client;
	public $address_client;
	
	public function newClient(){

		$url = "clients?token=".$this->token."&table=admins&suffix=admin";
		$method = "POST";
		$fields = array(
			"name_client" => $this->name_client,
			"surname_client" => $this->surname_client,
			"dni_client" => $this->dni_client,
			"email_client" => $this->email_client,
			"phone_client" => $this->phone_client,
			"address_client" => $this->address_client,
			"id_office_client" => $this->idOffice,
			"date_created_client" => date("Y-m-d")
		);

		$addClient = CurlController::request($url,$method,$fields);

		if($addClient->status == 200){

			echo $addClient->results->lastId;
		
		}else{

			echo "logout";
		}


	}

	/*=============================================
	Agregar producto a la lista de órdenes
	=============================================*/

    public $idProduct;
    public $attributes;
	public $toppings;
	public $proteins;

	public function addProductPos(){

		// Traer producto por ID
		$url = "products?linkTo=id_product&equalTo=".$this->idProduct;
		$method = "GET";
		$fields = array();

        $getProduct = CurlController::request($url,$method,$fields);

		// echo '<pre>'; print_r($getProduct); echo '</pre>'; 

		if($getProduct->status == 200){

			$product = $getProduct->results[0];

			// echo '<pre>'; print_r($product); echo '</pre>'; 


			if($product->stock_product == 0){

				echo "error stock";

				return;
			
			}else{

                /*=============================================
                Validar duplicado solo si NO hay atributos
                =============================================*/

                $hasAttributes = isset($this->attributes) && trim($this->attributes) !== '' && trim($this->attributes) !== '[]';

                if(!$hasAttributes){
                    $url = "sales?linkTo=id_order_sale,id_product_sale&equalTo=".$this->idOrder.",".$this->idProduct."&select=id_sale";
                    $method = "GET";
                    $fields = array();

                    $getSale = CurlController::request($url,$method,$fields);

                    if($getSale->status == 200){

                        echo "product exist";
                        return;
                    }
                }

				/*=============================================
				Obtener precio de compra desde purchases
				=============================================*/
				$price_purchase = 0;
				$original_price = 0;
				$url = "purchases?linkTo=id_product_purchase&equalTo=".$this->idProduct."&select=price_purchase";
				$method = "GET";
				$fields = array();
				$purchaseReq = CurlController::request($url,$method,$fields);
				if($purchaseReq->status == 200){
					$original_price = $purchaseReq->results[0]->price_purchase;
				}

				if($product->discount_product > 0 && $original_price > 0){
					$price_purchase = $original_price - ($original_price*($product->discount_product/100));
				}else{
					$price_purchase = $original_price;
				}

				$url = "sales?token=".$this->token."&table=admins&suffix=admin";
				$method = "POST";
				$fields = array(
					"id_order_sale" => $this->idOrder,
					"id_product_sale" => $this->idProduct,
					"tax_type_sale" => explode("_",$product->tax_product)[0],
					"tax_sale" => explode("_",$product->tax_product)[0],
					"discount_sale" => $product->discount_product,
					"qty_sale" => 1,
					"subtotal_sale" => $price_purchase,
					"status_sale" => "Pendiente",
					"id_admin_sale" => $this->seller,
					"id_client_sale" => $this->idClient,
					"id_office_sale" => $this->idOffice,
					"date_created_sale" => date("Y-m-d")
					// "attributes_sale" => $this->attributes
				);

				$createSale = CurlController::request($url,$method,$fields);

                if($createSale->status == 200){

                    $saleId = $createSale->results->lastId;

					/*=============================================
					Devolver HTML
					=============================================*/

                    $html = '<tr>
				
								<td>
									<div>
										<img src="'.urldecode($product->img_product).'" class="me-auto rounded mt-2 float-start"style="width:60px !important; height:60px !important">

										<div class="ms-2 float-start">
											
											<span class="badge badge-default backColor rounded" style="font-size:10px">'.urldecode($product->sku_product).'</span>';

											if($product->discount_product > 0){

												$html .= '<span class="badge badge-default bg-red rounded ms-1" style="font-size:10px">'.$product->discount_product.'%</span>

												<h6 class="font-weight-bold  mb-0 text-muted"><strong>'.urldecode($product->title_product).'</strong></h6>
												<small>$ '.number_format($price_purchase,2).' <span class="ms-1 text-red" style="font-size:12px"><s>$ '.number_format($original_price,2).' </s></span></small>';

												$attrsText = "";
												if (!empty($this->attributes)) {
												// Si te llega JSON
												$decoded = json_decode($this->attributes, true);
												if (is_array($decoded)) {
												$attrsText = implode(", ", $decoded);
												} else {
												// Si te llega texto plano
												$attrsText = $this->attributes;
												}
												}
												if ($attrsText !== "") {
												$html .= '<div class="small text-muted mt-1 sale-attributes">'
													. '<i class="bi bi-tags me-1"></i>'
													. htmlspecialchars($attrsText, ENT_QUOTES)
													. '</div>';
												}
												// Toppings seleccionados
												$topsText = "";
												if (!empty($this->toppings)) {
													$decodedT = json_decode($this->toppings, true);
													if (is_array($decodedT)) { $topsText = implode(", ", $decodedT); }
													else { $topsText = $this->toppings; }
												}
												if ($topsText !== "") {
													$html .= '<div class="small text-muted mt-1 sale-toppings">'
														. '<i class="bi bi-collection me-1"></i>'
														. htmlspecialchars($topsText, ENT_QUOTES)
														. '</div>';
												}
												// Proteinas seleccionados
												$proteText = "";
												if (!empty($this->proteins)) {
													$decodedT = json_decode($this->proteins, true);
													if (is_array($decodedT)) { $proteText = implode(", ", $decodedT); }
													else { $proteText = $this->proteins; }
												}
												if ($proteText !== "") {
													$html .= '<div class="small text-muted mt-1 sale-toppings">'
														. '<i class="bi bi-collection me-1"></i>'
														. htmlspecialchars($proteText, ENT_QUOTES)
														. '</div>';
												}												
				}else{

								$html .= '<h6 class="font-weight-bold  mb-0 text-muted"><strong>'.urldecode($product->title_product).'</strong></h6>
								<small>$ '.number_format($price_purchase,2).'</small>';

                                // Atributos seleccionados (cuando no hay descuento)
                                $attrsText = "";
                                if (!empty($this->attributes)) {
                                    $decoded = json_decode($this->attributes, true);
                                    if (is_array($decoded)) {
                                        $attrsText = implode(", ", $decoded);
                                    } else {
                                        $attrsText = $this->attributes;
                                    }
                                }
                                if ($attrsText !== "") {
                                    $html .= '<div class="small text-muted mt-1 sale-attributes">'
                                        . '<i class="bi bi-tags me-1"></i>'
                                        . htmlspecialchars($attrsText, ENT_QUOTES)
                                        . '</div>';
                                }
                                // Toppings seleccionados
                                $topsText = "";
                                if (!empty($this->toppings)) {
                                    $decodedT = json_decode($this->toppings, true);
                                    if (is_array($decodedT)) { $topsText = implode(", ", $decodedT); }
                                    else { $topsText = $this->toppings; }
                                }
                                if ($topsText !== "") {
                                    $html .= '<div class="small text-muted mt-1 sale-toppings">'
                                          . '<i class="bi bi-collection me-1"></i>'
                                          . htmlspecialchars($topsText, ENT_QUOTES)
                                          . '</div>';
                                }
                                // Proteinas seleccionados
                                $proteText = "";
                                if (!empty($this->proteins)) {
                                    $decodedT = json_decode($this->proteins, true);
                                    if (is_array($decodedT)) { $proteText = implode(", ", $decodedT); }
                                    else { $proteText = $this->proteins; }
                                }
                                if ($proteText !== "") {
                                    $html .= '<div class="small text-muted mt-1 sale-toppings">'
                                          . '<i class="bi bi-collection me-1"></i>'
                                          . htmlspecialchars($proteText, ENT_QUOTES)
                                          . '</div>';
                                }
					}

									$html .= '</div>
									</div>
								</td>

								<td class="text-center">

									<div class="d-flex justify-content-center">
										
										<div class="input-group mb-3 mt-2" style="width:160px">
											
                                <span class="input-group-text rounded-start bg-light btnQty" type="btnMin" style="cursor:pointer" key="'.$saleId.'">
												<i class="bi bi-dash-lg"></i>
											</span>

                                <input type="number" class="form-control text-center showQuantity showQuantity_'.$saleId.'" value="1" key="'.$saleId.'" style="font-size:12px">

                                <span class="input-group-text rounded-end bg-light btnQty" type="btnMax" style="cursor:pointer" key="'.$saleId.'">
												<i class="bi bi-plus-lg"></i>
											</span>

										</div>
									</div>
									
								</td>

								<td>
                                <h6 class="text-center my-3 pricePurchase pricePurchase_'.$saleId.'" pricePurchase="'.$price_purchase.'" originalPricePurchase="'.$original_price.'">$ '.number_format($price_purchase,2).'</h6>
								</td>

								<td class="text-center">
                                <button type="button" class="btn btn-sm rounded ms-1 mt-2 py-2 px-3 bg-red deleteSale deleteSale_'.$saleId.'" idSale="'.$saleId.'" taxSale="'.explode("_",$product->tax_product)[0].'" discountSale="'.$product->discount_product.'">
										<i class="bi bi-trash"></i>
									</button>
								</td>
							</tr>';

						echo $html;


				}else{

					echo "logout";
				}

			}

		}

	}

	/*=============================================
	Actualizar Cantidad
	=============================================*/

	public $idSaleUpdate;
	public $qtySale;
	public $subtotalSale;

	public function updateSale(){

		$url = "sales?id=".$this->idSaleUpdate."&nameId=id_sale&token=".$this->token."&table=admins&suffix=admin";
		$method = "PUT";
		$fields = array(
			"qty_sale" => $this->qtySale,
			"subtotal_sale" => round($this->subtotalSale,2)
		);

		$fields = http_build_query($fields);

		$updateSale = CurlController::request($url,$method,$fields);

		if($updateSale->status == 200){

			echo "ok";
		
		}else{

			echo "logout";
		}

	}

	/*=============================================
	Remover Venta
	=============================================*/

	public $idSaleDelete;

	public function deleteSale(){

		/*=============================================
		Validar que la venta no esté finalizada
		=============================================*/

		$url = "sales?linkTo=id_sale,status_sale&equalTo=".$this->idSaleDelete.",Completada";
		$method = "GET";
		$fields = array();

		$getSale = CurlController::request($url,$method,$fields);

		if($getSale->status == 200){

			echo "error";

			return;

		}else{

			/*=============================================
			Eliminar venta
			=============================================*/
		
			$url = "sales?id=".$this->idSaleDelete."&nameId=id_sale&token=".$this->token."&table=admins&suffix=admin";
			$method = "DELETE";
			$fields = array();

			$deleteSale = CurlController::request($url,$method,$fields);

			if($deleteSale->status == 200){

				echo "ok";	
			
			}else{

				echo "logout";
			}

		}

	}

	/*=============================================
	Remover todas las Ventas
	=============================================*/

	public $idOrderSale;

	public function deleteAllSale(){

		/*=============================================
		Validar que la venta no esté finalizada
		=============================================*/

		$url = "sales?linkTo=id_order_sale,status_sale&equalTo=".$this->idOrderSale.",Pendiente";
		$method = "GET";
		$fields = array();

		$getSale = CurlController::request($url,$method,$fields);

		if($getSale->status == 200){

			$countDeleteSale = 0;

			foreach ($getSale->results as $key => $value) {


				/*=============================================
				Eliminar venta
				=============================================*/

				$url = "sales?id=".$value->id_sale."&nameId=id_sale&token=".$this->token."&table=admins&suffix=admin";
				$method = "DELETE";
				$fields = array();

				$deleteSale = CurlController::request($url,$method,$fields);

				if($deleteSale->status == 200){

					$countDeleteSale++;

					if($countDeleteSale == count($getSale->results)){

						echo "ok";
					}
				}
			}

		}else{

			echo "error";
		}
	}

	/*=============================================
	Remover Órden
	=============================================*/

	public $idOrderDelete;

	public function deleteOrder(){

		/*=============================================
		Validar que la órden no esté finalizada
		=============================================*/

		$url = "orders?linkTo=id_order,status_order&equalTo=".$this->idOrderDelete.",Completada";
		$method = "GET";
		$fields = array();

		$getOrder = CurlController::request($url,$method,$fields);

		if($getOrder->status == 200){

			echo "error";
		
		}else{

			/*=============================================
			Eliminar orden
			=============================================*/

			$url = "orders?id=".$this->idOrderDelete."&nameId=id_order&token=".$this->token."&table=admins&suffix=admin";
			$method = "DELETE";
			$fields = array();

			$deleteOrder = CurlController::request($url,$method,$fields);

			if($deleteOrder->status == 200){

				$url = "sales?linkTo=id_order_sale&equalTo=".$this->idOrderDelete;
				$method = "GET";
				$fields = array();

				$getSales = CurlController::request($url,$method,$fields);

				if($getSales->status == 200){

					$countDeleteSales = 0;

					foreach ($getSales->results as $key => $value) {

						/*=============================================
						Eliminar venta
						=============================================*/

						$url = "sales?id=".$value->id_sale."&nameId=id_sale&token=".$this->token."&table=admins&suffix=admin";
						$method = "DELETE";
						$fields = array();

						$deleteSale = CurlController::request($url,$method,$fields);

						if($deleteSale->status == 200){

							$countDeleteSales++;

							if($countDeleteSales == count($getSales->results)){

								echo "ok";
							}
						}
					}

				}

			}

		}
	}

}

/*=============================================
Función para cargar productos
=============================================*/

if(isset($_POST["limit"])){

	$ajax = new PosController();
	$ajax -> limit = $_POST["limit"];
	$ajax -> startAt = $_POST["startAt"];
	$ajax -> category = $_POST["category"];
	$ajax -> search = $_POST["search"];
	$ajax -> idOffice = $_POST["idOffice"];
	$ajax -> loadProducts();

}

/*=============================================
Crear nueva orden
=============================================*/

if(isset($_POST["order"])){

	$ajax = new PosController();
	$ajax -> token = $_POST["token"];
	$ajax -> seller = $_POST["seller"];
	$ajax -> idOffice = $_POST["idOffice"];
	$ajax -> newOrder();
}

/*=============================================
Actualizar orden
=============================================*/	

if(isset($_POST["idOrderUpdate"])){

	$ajax = new PosController();
	$ajax -> token = $_POST["token"];
	$ajax -> idOrder = $_POST["idOrderUpdate"];
	$ajax -> idClient = $_POST["idClient"];
	$ajax -> subtotalOrder = $_POST["subtotalOrder"];
	$ajax -> discountOrder = $_POST["discountOrder"];
	$ajax -> taxOrder = $_POST["taxOrder"];
	$ajax -> totalOrder = $_POST["totalOrder"];
	$ajax -> updateOrder();
}

/*=============================================
Agregar nuevo cliente
=============================================*/	

if(isset($_POST["name_client"])){

	$ajax = new PosController();
	$ajax -> name_client = $_POST["name_client"];
	$ajax -> surname_client = $_POST["surname_client"];
	$ajax -> dni_client = $_POST["dni_client"];
	$ajax -> email_client = $_POST["email_client"];
	$ajax -> phone_client = $_POST["phone_client"];
	$ajax -> address_client = $_POST["address_client"];
	$ajax -> idOffice = $_POST["idOffice"];
    $ajax -> token = $_POST["token"];
    $ajax -> newClient();
}

/*=============================================
Agregar producto a la lista de órdenes
=============================================*/

if(isset($_POST["idProduct"])){

    $ajax = new PosController();
    $ajax -> idProduct = $_POST["idProduct"];
    $ajax -> idOrder = $_POST["idOrder"];
    $ajax -> idClient = $_POST["idClient"];
    $ajax -> seller = $_POST["seller"];
    $ajax -> idOffice = $_POST["idOffice"];
    $ajax -> token = $_POST["token"];
    $ajax -> attributes = $_POST["attributes"] ?? ""; 
    $ajax -> toppings = $_POST["toppings"] ?? ""; 
	$ajax -> proteins  = $_POST["proteins"] ?? "";
    // Validación rápida de atributos: mínimo 1 y máximo 4
    if (isset($_POST["attributes"])){
        $__attrs = json_decode($_POST["attributes"], true);
        if (is_array($__attrs)){
            if (count($__attrs) < 1){ echo "attributes min"; return; }
            if (count($__attrs) > 4){ echo "attributes limit"; return; }
        }
    }
    // Validación rápida de toppings: mínimo 1 y máximo 4
    if (isset($_POST["toppings"])){
        $__tops = json_decode($_POST["toppings"], true);
        if (is_array($__tops)){
            if (count($__tops) < 1){ echo "toppings min"; return; }
            if (count($__tops) > 4){ echo "toppings limit"; return; }
        }
    }
	// Validación rápida de proteinas: mínimo 1 y máximo 4
	if (isset($_POST["proteins"])) {
    $__prot = json_decode($_POST["proteins"], true);
    if (is_array($__prot)) {
        if (count($__prot) < 1) { echo "proteins min"; return; }
        if (count($__prot) > 4) { echo "proteins limit"; return; }
    }
}

    $ajax -> addProductPos();

}

/*=============================================
Listar Atributos (Sabores)
==============================================*/

if(isset($_POST["getAttributes"])){

    $idOffice = isset($_POST["idOffice"]) ? $_POST["idOffice"] : "";

    // Filtra por oficina si viene, sino trae globales activos
    if($idOffice !== ""){
		$url = "attributes?linkTo=id_office_attribute,status_attribute&equalTo=".$idOffice.",1&orderBy=id_attribute&orderMode=ASC";
    }else{
        $url = "attributes?linkTo=status_attribute&equalTo=1&orderBy=id_attribute&orderMode=ASC";
    }
	// echo $url;
    $method = "GET";
    $fields = array();

    $attrs = CurlController::request($url,$method,$fields);
	// echo '<pre>'; print_r($attrs);echo '</pre>';

    $html = "";
    $count = 0;

    if($attrs->status == 200){
        foreach($attrs->results as $row){
            $id   = isset($row->id_attribute) ? $row->id_attribute : (isset($row->id) ? $row->id : 0);
			// echo 'Atributes'.$id;
            $name = isset($row->tittle_attribute) ? urldecode($row->tittle_attribute) : (isset($row->name) ? urldecode($row->name) : "");
			// echo 'Name'.$name;
            $html .= '<div class="col"><div class="form-check">'
                  . '<input class="form-check-input attr-option" type="checkbox" value="'.htmlspecialchars($name,ENT_QUOTES).'" data-id="'.intval($id).'" id="attr_'.intval($id).'">'
                  . '<label class="form-check-label" for="attr_'.intval($id).'"> '.htmlspecialchars($name,ENT_QUOTES).'</label>'
                  . '</div></div>';
            $count++;
        }
    }

	$response = array(
		"html" => $html,
		"count" => $count
	);

	echo json_encode($response);

    // echo json_encode(array("html"=>$html, "count"=>$count));
    return;
}

/*=============================================
Listar Toppings
==============================================*/

if(isset($_POST["getToppings"])){

    $idOffice = isset($_POST["idOffice"]) ? $_POST["idOffice"] : "";

    if($idOffice !== ""){
        $url = "toppings?linkTo=id_office_topping,status_topping&equalTo=".$idOffice.",1&orderBy=id_topping&orderMode=ASC";
    }else{
        $url = "toppings?linkTo=status_topping&equalTo=1&orderBy=id_topping&orderMode=ASC";
    }
	// echo $url;
    $method = "GET";
    $fields = array();

    $res = CurlController::request($url,$method,$fields);
	// echo '<pre>'; print_r($res);echo '</pre>';
    $html = "";
    $count = 0;

    if($res->status == 200){
        foreach($res->results as $row){
			$id   = isset($row->id_topping) ? $row->id_topping : (isset($row->id) ? $row->id : 0);
			// echo 'Toppings'.$id;
            $name = isset($row->tittle_topping) ? urldecode($row->tittle_topping) : (isset($row->name) ? urldecode($row->name) : "");
			// echo 'Name'.$name;
            $html .= '<div class="col"><div class="form-check">'
                  . '<input class="form-check-input topping-option" type="checkbox" value="'.htmlspecialchars($name,ENT_QUOTES).'" data-id="'.intval($id).'" id="topping_'.intval($id).'">'
                  . '<label class="form-check-label" for="topping_'.intval($id).'"> '.htmlspecialchars($name,ENT_QUOTES).'</label>'
                  . '</div></div>';
            $count++;
        }
    }
		$response = array(
		"html" => $html,
		"count" => $count
		);

	echo json_encode($response);
	
    // echo json_encode(array("html"=>$html, "count"=>$count));
    return;
}

/*=============================================
Listar Proteinas
==============================================*/

if(isset($_POST["getProteins"])){

    $idOffice = isset($_POST["idOffice"]) ? $_POST["idOffice"] : "";

    if($idOffice !== ""){
        $url = "proteins?linkTo=id_office_protein,status_protein&equalTo=".$idOffice.",1&orderBy=id_protein&orderMode=ASC";
    }else{
        $url = "proteins?linkTo=status_protein&equalTo=1&orderBy=id_protein&orderMode=ASC";
    }
	// echo $url;
    $method = "GET";
    $fields = array();

    $res = CurlController::request($url,$method,$fields);
	// echo '<pre>'; print_r($res);echo '</pre>';
    $html = "";
    $count = 0;

    if($res->status == 200){
        foreach($res->results as $row){
			$id   = isset($row->id_protein) ? $row->id_protein : (isset($row->id) ? $row->id : 0);
            $name = isset($row->tittle_protein) ? urldecode($row->tittle_protein) : (isset($row->name) ? urldecode($row->name) : "");
            $html .= '<div class="col"><div class="form-check">'
                  . '<input class="form-check-input protein-option" type="checkbox" value="'.htmlspecialchars($name,ENT_QUOTES).'" data-id="'.intval($id).'" id="protein_'.intval($id).'">'
                  . '<label class="form-check-label" for="protein_'.intval($id).'"> '.htmlspecialchars($name,ENT_QUOTES).'</label>'
                  . '</div></div>';
            $count++;
        }
    }
		$response = array(
		"html" => $html,
		"count" => $count
		);

	echo json_encode($response);
    return;
}

/*=============================================
Actualizar Cantidad
=============================================*/

if(isset($_POST["idSaleUpdate"])){

	$ajax = new PosController();
	$ajax -> idSaleUpdate = $_POST["idSaleUpdate"];
	$ajax -> qtySale = $_POST["qtySale"];
	$ajax -> subtotalSale = $_POST["subtotalSale"];
	$ajax -> token = $_POST["token"];
	$ajax -> updateSale();

}


/*=============================================
Remover Venta
=============================================*/

if(isset($_POST["idSaleDelete"])){

	$ajax = new PosController();
	$ajax -> idSaleDelete = $_POST["idSaleDelete"];
	$ajax -> token = $_POST["token"];
	$ajax -> deleteSale();

}

/*=============================================
Remover todas las Ventas
=============================================*/

if(isset($_POST["idOrderSale"])){
	$ajax = new PosController();
	$ajax -> idOrderSale = $_POST["idOrderSale"];
	$ajax -> token = $_POST["token"];
	$ajax -> deleteAllSale();

}

/*=============================================
Completar orden (AJAX)
=============================================*/

if (isset($_POST["completeOrder"])) {

    $idOrder = $_POST["idOrderPay"] ?? null;
    $method  = $_POST["methodPay"]   ?? null;
    $transfer = $_POST["transferPay"] ?? "";
    $token   = $_POST["token"]       ?? null;

    if (!$idOrder || !$method || !$token) {
        echo json_encode(array(
            "status"  => 400,
            "message" => "Faltan datos obligatorios"
        ));
        return;
    }

    $authParams = "&token=".$token."&table=admins&suffix=admin";
    $url    = "orders?id=".$idOrder."&nameId=id_order".$authParams;
    $fields = http_build_query(array(
        "method_order"   => $method,
        "transfer_order" => $transfer,
        "status_order"   => "Completada"
    ));

    $response = CurlController::request($url, "PUT", $fields);

    if ($response && isset($response->status) && $response->status == 200) {

        $transaction = $response->results->order->transaction_order ?? $idOrder;

        echo json_encode(array(
            "status"            => 200,
            "transaction_order" => $transaction,
            "message"           => "Orden completada"
        ));
        return;
    }

    $message = "Error al procesar la orden";

    if ($response) {
        if (isset($response->status) && $response->status == 303) {
            $message = "Error: El token ha expirado";
        } elseif (isset($response->results)) {
            if (is_string($response->results)) {
                $message = $response->results;
            } elseif (is_object($response->results)) {
                if (!empty($response->results->error)) {
                    $message = $response->results->error;
                } elseif (!empty($response->results->message)) {
                    $message = $response->results->message;
                }
            }
        }
    }

    echo json_encode(array(
        "status"  => $response->status ?? 500,
        "message" => $message
    ));
    return;
}


/*=============================================
Remover Órden
=============================================*/

if(isset($_POST["idOrderDelete"])){

	$ajax = new PosController();
	$ajax -> idOrderDelete = $_POST["idOrderDelete"];
	$ajax -> token = $_POST["token"];
	$ajax -> deleteOrder();

}