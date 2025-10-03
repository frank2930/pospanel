/*=============================================
JD SLIDER
=============================================*/

$('.jd-slider').jdSlider({
  wrap: '.slide-inner',
  slideShow: 4,
  slideToScroll: 2,
  isLoop: true,
  responsive: [
    {
      viewSize: 768,
      settings: {
        slideShow: 1,
        slideToScroll: 1,
      },
    },
  ],
});

/*=============================================
Auto-seleccionar primer cliente al cargar
=============================================*/

$(function () {
  var $client = $('#clientList');
  if ($client.length && (!$client.val() || $client.val() === '')) {
    var $first = $client.find('option[value!=""]').first();
    if ($first.length) {
      $client.val($first.val()).trigger('change');
    }
  }
});

/*=============================================
CARGAR MÁS PRODUCTOS
=============================================*/

$(document).on('click', '#loadPageProducts', function () {
  if (
    Number($('#currentPageProducts').val()) <
    Number($('#totalPagesProducts').val())
  ) {
    var nextPage = Number($('#currentPageProducts').val()) + 1;

    if (Number($('#totalPagesProducts').val()) == nextPage) {
      $('#loadPageProducts').addClass('d-none');
      $('#loadPageProducts').removeClass('d-block');
    }

    $('#currentPageProducts').val(nextPage);

    var limit = Number($('#limitProduct').val());
    var startAt = nextPage * limit - limit;
    var category = $('#filterByCategory').val();
    var search = $('#searchProduct').val();

    loadMoreProducts(limit, startAt, category, search);
  } else {
    $('#loadPageProducts').addClass('d-none');
    $('#loadPageProducts').removeClass('d-block');
  }
});

/*=============================================
FILTRAR PRODUCTOS POR CATEGORÍAS
=============================================*/

$(document).on('click', '.loadCategory', function () {
  var category = $(this).attr('idCategory');
  $('#filterByCategory').val(category);

  var limit = Number($('#limitProduct').val());
  var startAt = 0;
  $('#currentPageProducts').val(1);
  var search = $('#searchProduct').val();

  loadMoreProducts(limit, startAt, category, search);
});

/*=============================================
FILTRAR PRODUCTOS POR BÚSQUEDA
=============================================*/

$(document).on('keyup', '#searchProduct', function () {
  var search = $(this).val();

  var limit = Number($('#limitProduct').val());
  var startAt = 0;
  $('#currentPageProducts').val(1);
  var category = $('#filterByCategory').val();

  loadMoreProducts(limit, startAt, category, search);
});

/*=============================================
FUNCIÓN PARA CARGAR MÁS PRODUCTOS
=============================================*/

function loadMoreProducts(limit, startAt, category, search) {
  if (search == '') {
    fncSweetAlert('loading', 'Cargando productos...', '');
  }

  var data = new FormData();
  data.append('limit', limit);
  data.append('startAt', startAt);
  data.append('category', category);
  data.append('search', search);
  data.append('idOffice', $('#idOffice').val());

  $.ajax({
    url: '/ajax/pos.ajax.php',
    method: 'POST',
    data: data,
    contentType: false,
    cache: false,
    processData: false,
    dataType: 'json',
    success: function (response) {
      // Asegurar objeto JSON aunque el servidor no envíe header JSON
      let resp = response;
      if (typeof resp === 'string') {
        try {
          resp = JSON.parse(resp);
        } catch (e) {
          resp = { htmlProducts: resp, totalPagesProducts: 0 };
        }
      }

      if (resp && resp.htmlProducts !== undefined) {
        if (startAt == 0) {
          $('.viewProducts').html(resp.htmlProducts);
        } else {
          $('.viewProducts').append(resp.htmlProducts);
        }

        if (
          resp.totalPagesProducts > 1 &&
          $('#currentPageProducts').val() < resp.totalPagesProducts
        ) {
          $('#loadPageProducts').removeClass('d-none');
          $('#loadPageProducts').addClass('d-block');
        }

        if (
          resp.totalPagesProducts <= 1 &&
          $('#currentPageProducts').val() == 1
        ) {
          $('#loadPageProducts').addClass('d-none');
          $('#loadPageProducts').removeClass('d-block');
        }
      }

      fncSweetAlert('close', '', '');
    },
  });
}

/*=============================================
CREAR NUEVA ÓRDEN
=============================================*/

$(document).on('click', '.newOrder', function () {
  if ($('#orderHeader').attr('mode') == 'on') {
    if ($('#clientList').val() == '') {
      fncToastr(
        'error',
        'Antes de crear otra orden, agregue cliente a la orden actual'
      );

      return;
    }
  }

  if ($('#idOffice').val() > 0) {
    var data = new FormData();
    data.append('order', 'new');
    data.append('idOffice', $('#idOffice').val());
    data.append('seller', $('#seller').attr('idAdmin'));
    data.append('token', localStorage.getItem('tokenAdmin'));

    $.ajax({
      url: '/ajax/pos.ajax.php',
      method: 'POST',
      data: data,
      contentType: false,
      cache: false,
      processData: false,
      success: function (response) {
        if (response == 'current cash error') {
          fncToastr('error', 'No hay caja abierta el día de hoy');

          return;
        } else if (response == 'yesterday cash error') {
          fncToastr('error', 'No ha cerrado caja del día anterior');

          return;
        } else if (response == 'logout') {
          fncSweetAlert(
            'error'
            // 'Token vencido, debe iniciar sesión nuevamente',
            // setTimeout(() => {
            //   window.location = '/logout';
            // }, 1250)
          );
        } else {
          if (JSON.parse(response).type == 'new') {
            fncToastr('success', 'Orden creada con éxito');
          }

          $('.removeOrder').attr(
            'idOrder',
            JSON.parse(response).transaction_order
          );

          /*=============================================
	   				Organizamos cabecera de la orden
	   				=============================================*/

          $('#orderHeader').attr('mode', 'on');
          $('#orderHeader').attr('idOrder', JSON.parse(response).id_order);
          $('#orderHeader').removeClass('bg-light');
          $('#orderHeader').addClass('backColor');
          $('#orderHeader h6').html(
            'Orden # ' + JSON.parse(response).transaction_order
          );

          /*=============================================
	   				Seleccionar automáticamente el primer cliente
	   				=============================================*/

          // Usar setTimeout para asegurar que Select2 esté listo
          setTimeout(function() {
            var firstClientValue = $('#clientList option:eq(1)').val();
            if (firstClientValue) {
              $('#clientList').val(firstClientValue).trigger('change').prop('disabled', true);
            } else {
              $('#clientList').val(null).trigger('change').prop('disabled', true);
            }
          }, 100);

          $('#addClient').removeClass('d-none');

          /*=============================================
	   				Habilitar módulo de productos añadidos
	   				=============================================*/

          $('#countProduct').removeClass('bg-light');
          $('#countProduct').addClass('backColor');
          $('#cleanListProduct').removeClass('d-none');
          $('#cleanListProduct').attr('idOrder', JSON.parse(response).id_order);
          $('#addProduct').html('');

          /*=============================================
	   				Habilitar módulo de totales
	   				=============================================*/

          $('#granTotal').removeClass('bg-light');
          $('#granTotal').addClass('bg-blue');

          /*=============================================
	   				Habilitar métodos de pago
	   				=============================================*/

          $('#payMethods').show();
        }
      },
    });
  } else {
    fncToastr('error', 'Asignar sucursal a esta orden');
  }
});

/*=============================================
Elegir Cliente
=============================================*/

$(document).on('change', '#clientList', function () {
  updateOrder();
});

/*=============================================
Agregar nuevo Cliente
=============================================*/

$(document).on('click', '#addClient', function () {
  $('#modalClient').modal('show');

  $('#modalClient').on('shown.bs.modal', function () {
    $('.alertClient').remove();

    /*=============================================
    	variables formulario de cliente
    	=============================================*/

    var name_client = '';
    var surname_client = '';
    var dni_client = '';
    var email_client = '';
    var phone_client = '';
    var address_client = '';

    /*=============================================
    	Capturamos cambios en el formulario de cliente
    	=============================================*/

    $('.changeFormClient').change(function () {
      name_client = $('#name_client').val();
      surname_client = $('#surname_client').val();
      dni_client = $('#dni_client').val();
      email_client = $('#email_client').val();
      phone_client = $('#phone_client').val();
      address_client = $('#address_client').val();
    });

    /*=============================================
    	guardar formulario de cliente
    	=============================================*/

    $('#btnAddClient').click(function () {
      if (
        name_client != '' &&
        surname_client != '' &&
        dni_client != '' &&
        email_client != '' &&
        phone_client != '' &&
        address_client != ''
      ) {
        var data = new FormData();
        data.append('name_client', name_client);
        data.append('surname_client', surname_client);
        data.append('dni_client', dni_client);
        data.append('email_client', email_client);
        data.append('phone_client', phone_client);
        data.append('address_client', address_client);
        data.append('idOffice', $('#idOffice').val());
        data.append('token', localStorage.getItem('tokenAdmin'));

        $.ajax({
          url: '/ajax/pos.ajax.php',
          method: 'POST',
          data: data,
          contentType: false,
          cache: false,
          processData: false,
          success: function (response) {
            if (response == 'logout') {
              fncSweetAlert(
                'error',
                'Token vencido, debe iniciar sesión nuevamente'
                // setTimeout(() => {
                //   window.location = '/logout';
                // }, 1250)
              );
            } else {
              $('#clientList').append(`

		    					<option value="${response}" selected>${name_client} ${surname_client} ${dni_client}</option>

		    				 `);

              $('#modalClient').modal('hide');

              fncToastr('success', 'El cliente se ha agregado con éxito');

              updateOrder();
            }
          },
        });
      } else {
        $(this)
          .parent()
          .parent()
          .before(
            `<div class="alert alert-danger rounded mx-3 alertClient">No pueden ir campos vacíos </div>`
          );
      }
    });
  });

  // $("#modalPayMethod").modal("show");
});

/*=============================================
Toppings: cargar, validar, guardar
=============================================*/

// Cargar toppings al abrir
$(document).on('shown.bs.modal', '#modalTopping', function () {
  $('#toppingList').html(
    '<div class="col"><div class="d-flex align-items-center text-muted small"><div class="spinner-border spinner-border-sm me-2" role="status"></div><span>Cargando toppings...</span></div></div>'
  );
  const idOffice = $('#idOffice').val() || '';
  // console.log(idOffice);
  $.ajax({
    url: '/ajax/pos.ajax.php',
    method: 'POST',
    data: { getToppings: 1, idOffice: idOffice },
    dataType: 'json',
    success: function (res) {
      let html = '';
      if (res && typeof res === 'object' && 'html' in res) {
        html = res.html;
      } else if (typeof res === 'string') {
        try {
          const j = JSON.parse(res);
          html = j.html || '';
        } catch (e) {
          html = res;
        }
      }
      $('#toppingList').html(
        html ||
          '<div class="col"><div class="text-muted small">No hay toppings disponibles</div></div>'
      );
    },
    error: function () {
      $('#toppingList').html(
        '<div class="col"><div class="text-muted small">No se pudo cargar toppings</div></div>'
      );
    },
  });
});

// Límite min/max
$(document).on('change', '#modalTopping .topping-option', function () {
  const checked = $('#modalTopping .topping-option:checked');
  if (checked.length > 4) {
    this.checked = false;
    fncToastr('error', 'Máximo 4 toppings (4)');
    return;
  }
  if (checked.length === 0) {
    this.checked = true;
    fncToastr('error', 'Seleccione al menos 1 topping');
  }
});

// Guardar toppings
$(document).on('click', '#saveToppings', function () {
  const idProduct = $('#modalTopping').data('idProduct');
  if (!idProduct) {
    fncToastr('error', 'No se pudo identificar el producto');
    return;
  }

  const tops = $('#modalTopping .topping-option:checked')
    .map(function () {
      return $(this).val();
    })
    .get();
  const topIds = $('#modalTopping .topping-option:checked')
    .map(function () {
      return $(this).data('id');
    })
    .get();

  if (tops.length < 1) {
    fncToastr('error', 'Seleccione al menos 1 topping');
    return;
  }
  if (tops.length > 4) {
    fncToastr('error', 'Máximo 4 toppings (4)');
    return;
  }

  const data = new FormData();
  data.append('idProduct', idProduct);
  data.append('idOrder', $('#orderHeader').attr('idOrder'));
  data.append('idClient', $('#clientList').val());
  data.append('seller', $('#seller').attr('idAdmin'));
  data.append('idOffice', $('#idOffice').val());
  data.append('token', localStorage.getItem('tokenAdmin'));
  data.append('toppings', JSON.stringify(tops));
  data.append('toppings_ids', JSON.stringify(topIds));
  data.append('toppings_ids', JSON.stringify(proteIds));

  fncSweetAlert('loading', 'Agregando producto con toppings...', '');
  $.ajax({
    url: '/ajax/pos.ajax.php',
    method: 'POST',
    data: data,
    contentType: false,
    cache: false,
    processData: false,
    success: function (response) {
      fncSweetAlert('close', '', '');
      if (response == 'error stock')
        return fncToastr('error', 'El producto no posee stock');
      if (response == 'logout')
        return fncSweetAlert(
          'error',
          'Token vencido, debe iniciar sesión nuevamente Toop'
          //   setTimeout(() => {
          //     window.location = '/logout';
          //   }, 1250)
        );
      if (response == 'product exist')
        return fncToastr('error', 'El producto ya está agregado a la orden');
      if (response == 'toppings min')
        return fncToastr('error', 'Seleccione al menos 1 topping');
      if (response == 'toppings limit')
        return fncToastr('error', 'Máximo 4 toppings (4)');
      $('#addProduct').append(response);
      $('#modalTopping').modal('hide');
      calculateProducts();
    },
  });
});

// Resetear modal toppings
$(document).on('hidden.bs.modal', '#modalTopping', function () {
  $(this).removeData('idProduct');
  $('#toppingList').empty();
  $(this).find('.topping-option').prop('checked', false);
});

/*=============================================
Opciones de producto (sabores y toppings)
==============================================*/

const attrLoadingHtml =
  '<div class="col"><div class="d-flex align-items-center text-muted small"><div class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></div><span>Cargando Sabores...</span></div></div>';
const toppingLoadingHtml =
  '<div class="col"><div class="d-flex align-items-center text-muted small"><div class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></div><span>Cargando toppings...</span></div></div>';
const proteinLoadingHtml =
  '<div class="col"><div class="d-flex align-items-center text-muted small"><div class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></div><span>Cargando Proteinas...</span></div></div>';

$(document).on('show.bs.modal', '#modalOptions', function () {
  const $modal = $(this);
  const requiresAttr = String($modal.data('requiresAttr')) === '1';
  const requiresTopping = String($modal.data('requiresTopping')) === '1';
  const requiresProtein = String($modal.data('requiresProtein')) === '1';
  const idOffice = $('#idOffice').val() || '';
  const $title = $modal.find('.modal-title');

  if (requiresAttr && requiresTopping) {
    $title.text('Seleccionar sabores y toppings');
  } else if (requiresAttr) {
    $title.text('Seleccionar sabores');
  } else if (requiresTopping) {
    $title.text('Seleccionar toppings');
  } else {
    $title.text('Seleccionar opciones');
  }

  const $attrSection = $modal.find('#attrSection');
  const $attrList = $modal.find('#attrList');
  const $toppingSection = $modal.find('#toppingSection');
  const $toppingList = $modal.find('#toppingList');
  const $proteinSection = $modal.find('#proteinSection');
  const $proteinList = $modal.find('#proteinList');

  if (requiresAttr) {
    $attrSection.removeClass('d-none');
    $attrList.html(attrLoadingHtml);
    $.ajax({
      url: '/ajax/pos.ajax.php',
      method: 'POST',
      data: { getAttributes: 1, idOffice: idOffice },
      dataType: 'json',
      success: function (res) {
        let html = '';
        if (res && typeof res === 'object' && 'html' in res) {
          html = res.html;
        } else if (typeof res === 'string') {
          try {
            const j = JSON.parse(res);
            html = j.html || '';
          } catch (e) {
            html = res;
          }
        }
        $attrList.html(
          html ||
            '<div class="col"><div class="text-muted small">No hay sabores disponibles</div></div>'
        );
      },
      error: function () {
        $attrList.html(
          '<div class="col"><div class="text-muted small">No se pudo cargar sabores</div></div>'
        );
      },
    });
  } else {
    $attrSection.addClass('d-none');
    $attrList.empty();
  }

  if (requiresTopping) {
    $toppingSection.removeClass('d-none');
    $toppingList.html(toppingLoadingHtml);
    $.ajax({
      url: '/ajax/pos.ajax.php',
      method: 'POST',
      data: { getToppings: 1, idOffice: idOffice },
      dataType: 'json',
      success: function (res) {
        let html = '';
        if (res && typeof res === 'object' && 'html' in res) {
          html = res.html;
        } else if (typeof res === 'string') {
          try {
            const j = JSON.parse(res);
            html = j.html || '';
          } catch (e) {
            html = res;
          }
        }
        $toppingList.html(
          html ||
            '<div class="col"><div class="text-muted small">No hay toppings disponibles</div></div>'
        );
      },
      error: function () {
        $toppingList.html(
          '<div class="col"><div class="text-muted small">No se pudo cargar toppings</div></div>'
        );
      },
    });
  } else {
    $toppingSection.addClass('d-none');
    $toppingList.empty();
  }

  if (requiresProtein) {
    $proteinSection.removeClass('d-none');
    $proteinList.html(proteinLoadingHtml);
    $.ajax({
      url: '/ajax/pos.ajax.php',
      method: 'POST',
      data: { getProteins: 1, idOffice: idOffice },
      dataType: 'json',
      success: function (res) {
        let html = '';
        if (res && typeof res === 'object' && 'html' in res) {
          html = res.html;
        } else if (typeof res === 'string') {
          try {
            const j = JSON.parse(res);
            html = j.html || '';
          } catch (e) {
            html = res;
          }
        }
        $proteinList.html(
          html ||
            '<div class="col"><div class="text-muted small">No hay toppings disponibles</div></div>'
        );
      },
      error: function () {
        $proteinList.html(
          '<div class="col"><div class="text-muted small">No se pudo cargar toppings</div></div>'
        );
      },
    });
  } else {
    $proteinSection.addClass('d-none');
    $proteinList.empty();
  }
});

$(document).on('change', '#modalOptions .attr-option', function () {
  const checked = $('#modalOptions .attr-option:checked');
  if (checked.length > 2) {
    this.checked = false;
    fncToastr('error', 'Maximo 2 sabores (2)');
  } else if (checked.length === 0) {
    this.checked = true;
    fncToastr('error', 'Seleccione al menos 1 sabor');
  }
});

$(document).on('change', '#modalOptions .topping-option', function () {
  const checked = $('#modalOptions .topping-option:checked');
  if (checked.length > 4) {
    this.checked = false;
    fncToastr('error', 'Maximo 4 toppings (4)');
  } else if (checked.length === 0) {
    this.checked = true;
    fncToastr('error', 'Seleccione al menos 1 topping');
  }
});

$(document).on('change', '#modalOptions .protein-option', function () {
  const checked = $('#modalOptions .protein-option:checked');
  if (checked.length > 4) {
    this.checked = false;
    fncToastr('error', 'Maximo 4 toppings (4)');
  } else if (checked.length === 0) {
    this.checked = true;
    fncToastr('error', 'Seleccione al menos 1 proteina');
  }
});

$(document).on('click', '#saveOptions', function () {
  const $modal = $('#modalOptions');
  const requiresAttr = String($modal.data('requiresAttr')) === '1';
  const requiresTopping = String($modal.data('requiresTopping')) === '1';
  const requiresProtein = String($modal.data('requiresProtein')) === '1';
  const idProduct = $modal.data('idProduct');

  if (!idProduct) {
    fncToastr('error', 'No se pudo identificar el producto');
    return;
  }

  const attrs = $modal
    .find('.attr-option:checked')
    .map(function () {
      return $(this).val();
    })
    .get();
  const attrIds = $modal
    .find('.attr-option:checked')
    .map(function () {
      return $(this).data('id');
    })
    .get();

  const tops = $modal
    .find('.topping-option:checked')
    .map(function () {
      return $(this).val();
    })
    .get();
  const topIds = $modal
    .find('.topping-option:checked')
    .map(function () {
      return $(this).data('id');
    })
    .get();

  const prote = $modal
    .find('.protein-option:checked')
    .map(function () {
      return $(this).val();
    })
    .get();
  const proteIds = $modal
    .find('.protein-option:checked')
    .map(function () {
      return $(this).data('id');
    })
    .get();

  if (requiresAttr) {
    if (attrs.length < 1) {
      fncToastr('error', 'Seleccione al menos 1 sabor');
      return;
    }
    if (attrs.length > 4) {
      fncToastr('error', 'Maximo 4 sabores (4)');
      return;
    }
  }

  if (requiresTopping) {
    if (tops.length < 1) {
      fncToastr('error', 'Seleccione al menos 1 topping');
      return;
    }
    if (tops.length > 4) {
      fncToastr('error', 'Maximo 4 toppings (4)');
      return;
    }
  }
  if (requiresProtein) {
    if (prote.length < 1) {
      fncToastr('error', 'Seleccione al menos 1 topping');
      return;
    }
    if (prote.length > 4) {
      fncToastr('error', 'Maximo 4 toppings (4)');
      return;
    }
  }

  const data = new FormData();
  data.append('idProduct', idProduct);
  data.append('idOrder', $('#orderHeader').attr('idOrder'));
  data.append('idClient', $('#clientList').val());
  data.append('seller', $('#seller').attr('idAdmin'));
  data.append('idOffice', $('#idOffice').val());
  data.append('token', localStorage.getItem('tokenAdmin'));

  if (attrs.length) {
    data.append('attributes', JSON.stringify(attrs));
    if (attrIds.length) {
      data.append('attributes_ids', JSON.stringify(attrIds));
    }
  }

  if (tops.length) {
    data.append('toppings', JSON.stringify(tops));
    if (topIds.length) {
      data.append('toppings_ids', JSON.stringify(topIds));
    }
  }
  if (prote.length) {
    data.append('proteins', JSON.stringify(prote));
    if (proteIds.length) {
      data.append('proteins_ids', JSON.stringify(proteIds));
    }
  }

  let loadingMessage = 'Agregando producto...';
  if (requiresAttr && requiresTopping && requiresProtein) {
    loadingMessage = 'Agregando producto con opciones...';
  } else if (requiresAttr) {
    loadingMessage = 'Agregando producto con sabores...';
  } else if (requiresTopping) {
    loadingMessage = 'Agregando producto con toppings...';
  } else if (requiresProtein) {
    loadingMessage = 'Agregando producto con toppings...';
  }

  fncSweetAlert('loading', loadingMessage, '');

  $.ajax({
    url: '/ajax/pos.ajax.php',
    method: 'POST',
    data: data,
    contentType: false,
    cache: false,
    processData: false,
    success: function (response) {
      fncSweetAlert('close', '', '');
      if (response == 'error stock')
        return fncToastr('error', 'El producto no posee stock');
      if (response == 'logout')
        return fncSweetAlert(
          'error',
          'Token vencido, debe iniciar sesion nuevamente 2'
          //   setTimeout(() => {
          //     window.location = '/logout';
          //   }, 1250)
        );
      if (response == 'product exist')
        return fncToastr('error', 'El producto ya esta agregado a la orden');
      if (response == 'attributes min')
        return fncToastr('error', 'Seleccione al menos 1 sabor');
      if (response == 'attributes limit')
        return fncToastr('error', 'Maximo 4 sabores (4)');
      if (response == 'toppings min')
        return fncToastr('error', 'Seleccione al menos 1 topping');
      if (response == 'toppings limit')
        return fncToastr('error', 'Maximo 4 toppings (4)');
      $('#addProduct').append(response);
      $modal.modal('hide');
      calculateProducts();
    },
  });
});

$(document).on('hidden.bs.modal', '#modalOptions', function () {
  const $modal = $(this);
  $modal.removeData('idProduct');
  $modal.removeData('requiresAttr');
  $modal.removeData('requiresTopping');
  $modal.removeData('requiresProtein');
  $modal.find('#attrList, #toppingList,#proteinList').empty();
  $modal
    .find('.attr-option, .topping-option .protein-option')
    .prop('checked', false);
});

/*=============================================
Agregar Producto
=============================================*/

$(document).on('click', '.addProductPos', function () {
  const idProduct = $(this).attr('idProduct');
  const requiresAttr = String($(this).data('has-attributes')) === '1';
  const requiresTopping = String($(this).data('has-toppings')) === '1';
  const requiresProtein = String($(this).data('has-proteins')) === '1';

  /*=============================================
	Subir el scroll a la parte superior

	=============================================*/

  $('html, body').animate(
    {
      scrollTop: 0,
    },
    100
  );

  if ($('#orderHeader').attr('mode') == 'on') {
    if ($('#clientList').val() == '') {
      fncToastr('error', 'Antes de agregar producto elige un cliente');

      return;
    }

    if (requiresAttr || requiresTopping || requiresProtein) {
      $('#modalOptions')
        .data('idProduct', idProduct)
        .data('requiresAttr', requiresAttr ? '1' : '0')
        .data('requiresTopping', requiresTopping ? '1' : '0')
        .data('requiresProtein', requiresProtein ? '1' : '0')
        .modal('show');
      return;
    }

    var data = new FormData();
    data.append('idProduct', idProduct);
    data.append('idOrder', $('#orderHeader').attr('idOrder'));
    data.append('idClient', $('#clientList').val());
    data.append('seller', $('#seller').attr('idAdmin'));
    data.append('idOffice', $('#idOffice').val());
    data.append('token', localStorage.getItem('tokenAdmin'));

    // Envío inmediato si no hay atributos requeridos
    fncSweetAlert('loading', 'Cargando producto...', '');
    $.ajax({
      url: '/ajax/pos.ajax.php',
      method: 'POST',
      data: data,
      contentType: false,
      cache: false,
      processData: false,
      success: function (response) {
        fncSweetAlert('close', '', '');
        if (response == 'error stock') {
          fncToastr('error', 'El producto no posee stock');
        } else if (response == 'logout') {
          fncSweetAlert(
            'error',
            'Token vencido, debe iniciar sesión nuevamente 3'
            // setTimeout(() => {
            //   window.location = '/logout';
            // }, 1250)
          );
        } else if (response == 'product exist') {
          fncToastr('error', 'El producto ya está agregado a la orden');
        } else {
          $('#addProduct').append(response);
          calculateProducts();
        }
      },
    });
  } else {
    fncToastr('error', 'Antes de agregar producto genere una orden');
  }
});

/*=============================================
Manipular Cantidad con botones
=============================================*/

$(document).on('click', '.btnQty', function () {
  /*=============================================
	Capturar id del producto
	=============================================*/

  var key = $(this).attr('key');

  /*=============================================
	Disminuir cantidad
	=============================================*/

  if ($(this).attr('type') == 'btnMin') {
    if (Number($('.showQuantity_' + key).val()) > 1) {
      $('.showQuantity_' + key).val(
        Number($('.showQuantity_' + key).val()) - 1
      );
    }
  }

  /*=============================================
	Aumentar cantidad
	=============================================*/

  if ($(this).attr('type') == 'btnMax') {
    $('.showQuantity_' + key).val(Number($('.showQuantity_' + key).val()) + 1);
  }

  changeQuantity(key);
});

/*=============================================
Manipular Cantidad manualmente
=============================================*/

$(document).on('change', '.showQuantity', function () {
  if ($(this).val() < 1) {
    $(this).val(1);

    fncToastr('error', 'No puede ingresar número inferior a 1');
    return;
  }

  changeQuantity($(this).attr('key'));
});

/*=============================================
Cambio de cantidad
=============================================*/

function changeQuantity(key) {
  /*=============================================
	Capturamos descuento
	=============================================*/

  var discount = Number($('.deleteSale_' + key).attr('discountSale'));

  /*=============================================
	Actualizamos subtotal
	=============================================*/

  var pricePurchase =
    Number($('.pricePurchase_' + key).attr('originalPricePurchase')) *
    $('.showQuantity_' + key).val();
  $('.pricePurchase_' + key).attr('pricePurchase', pricePurchase);
  $('.pricePurchase_' + key).html(money(pricePurchase.toFixed(2)));

  /*=============================================
	Actualizamos cantidad y subtotal en base de datos
	=============================================*/

  var data = new FormData();

  data.append('idSaleUpdate', $('.deleteSale_' + key).attr('idSale'));
  data.append('qtySale', $('.showQuantity_' + key).val());
  data.append('subtotalSale', pricePurchase);
  data.append('token', localStorage.getItem('tokenAdmin'));

  $.ajax({
    url: '/ajax/pos.ajax.php',
    method: 'POST',
    data: data,
    contentType: false,
    cache: false,
    processData: false,
    success: function (response) {
      if (response == 'logout') {
        fncSweetAlert(
          'error',
          'Token vencido, debe iniciar sesión nuevamente 4'
          //   setTimeout(() => {
          //     window.location = '/logout';
          //   }, 1250)
        );
      } else {
        /*=============================================
				Calculamos Productos
				=============================================*/

        calculateProducts();
      }
    },
  });
}

/*=============================================
Eliminar producto de la orden
=============================================*/

$(document).on('click', '.deleteSale', function () {
  var idSale = $(this).attr('idSale');
  var elem = $(this);

  fncSweetAlert('confirm', '¿Está seguro de borrar este producto?', '').then(
    (resp) => {
      if (resp) {
        var data = new FormData();
        data.append('idSaleDelete', idSale);
        data.append('token', localStorage.getItem('tokenAdmin'));

        $.ajax({
          url: '/ajax/pos.ajax.php',
          method: 'POST',
          data: data,
          contentType: false,
          cache: false,
          processData: false,
          success: function (response) {
            if (response == 'logout') {
              fncSweetAlert(
                'error',
                'Token vencido, debe iniciar sesión nuevamente 5'
                // setTimeout(() => {
                //   window.location = '/logout';
                // }, 1250)
              );
            } else if (response == 'error') {
              fncToastr('error', 'El producto no se puede remover');
            } else {
              fncToastr('success', 'El producto se ha removido correctamente');

              $(elem).parent().parent().remove();

              calculateProducts();
            }
          },
        });
      }
    }
  );
});

/*=============================================
Limpiar productos añadidos
=============================================*/

$(document).on('click', '#cleanListProduct', function () {
  if ($('#addProduct tr').length == 0) {
    fncToastr('error', 'No hay productos a remover');
    return;
  }

  var idOrderSale = $(this).attr('idOrder');

  fncSweetAlert(
    'confirm',
    '¿Está seguro de borrar estos productos añadidos?',
    ''
  ).then((resp) => {
    if (resp) {
      fncSweetAlert('loading', 'Eliminando productos...', '');

      var data = new FormData();
      data.append('idOrderSale', idOrderSale);
      data.append('token', localStorage.getItem('tokenAdmin'));

      $.ajax({
        url: '/ajax/pos.ajax.php',
        method: 'POST',
        data: data,
        contentType: false,
        cache: false,
        processData: false,
        success: function (response) {
          fncSweetAlert('close', '', '');

          if (response == 'error') {
            fncToastr('error', 'Los productos no se pueden remover');
          } else if (response == 'logout') {
            fncSweetAlert(
              'error',
              'Token vencido, debe iniciar sesión nuevamente 6'
              //   setTimeout(() => {
              //     window.location = '/logout';
              //   }, 1250)
            );
          } else {
            fncToastr('success', 'Los productos se han removido correctamente');

            $('#addProduct').html('');

            calculateProducts();
          }
        },
      });
    }
  });
});

/*=============================================
Cálculos de productos
=============================================*/

function calculateProducts() {
  /*=============================================
	Contabilizamos el total de productos
	=============================================*/

  var showQuantity = $('.showQuantity');
  var totalQty = 0;

  showQuantity.each((i) => {
    totalQty += Number($(showQuantity[i]).val());
  });

  $('#countProduct').html(totalQty);

  /*=============================================
	Contabilizamos los subtotales
	=============================================*/

  var pricePurchase = $('.pricePurchase');
  var totalPricePurchase = 0;

  pricePurchase.each((i) => {
    totalPricePurchase += Number($(pricePurchase[i]).attr('pricePurchase'));
  });

  /*=============================================
	Subtotal
	=============================================*/

  $('#subtotal').attr('subtotal', totalPricePurchase.toFixed(2));
  $('#subtotal').html(money(totalPricePurchase.toFixed(2)));

  /*=============================================
	Contabilizamos los descuentos e impuestos
	=============================================*/

  var deleteSale = $('.deleteSale');
  var calculateDiscount = 0;
  var totalPriceDiscount = 0;
  var calculateTax = 0;
  var totalPriceTax = 0;

  deleteSale.each((i) => {
    calculateDiscount =
      Number($(pricePurchase[i]).attr('pricePurchase')) *
      (Number($(deleteSale[i]).attr('discountSale')) / 100);
    totalPriceDiscount += calculateDiscount;

    if (Number($(deleteSale[i]).attr('discountSale')) > 0) {
      calculateTax =
        (Number($(pricePurchase[i]).attr('pricePurchase')) -
          Number(calculateDiscount)) *
        (Number($(deleteSale[i]).attr('taxSale')) / 100);
    } else {
      calculateTax =
        Number($(pricePurchase[i]).attr('pricePurchase')) *
        (Number($(deleteSale[i]).attr('taxSale')) / 100);
    }

    totalPriceTax += calculateTax;
  });

  /*=============================================
	Descuento
	=============================================*/

  $('#discount').attr('discount', totalPriceDiscount.toFixed(2));
  $('#discount').html(money(totalPriceDiscount.toFixed(2)));

  /*=============================================
	Impuesto
	=============================================*/

  $('#tax').attr('tax', totalPriceTax.toFixed(2));
  $('#tax').html(money(totalPriceTax.toFixed(2)));

  /*=============================================
	Gran Total
	=============================================*/

  var total =
    Number($('#subtotal').attr('subtotal')) -
    Number($('#discount').attr('discount')) +
    Number($('#tax').attr('tax'));

  $('#granTotal span').attr('granTotal', total.toFixed(2));
  $('#granTotal span').html(money(total.toFixed(2)));

  /*=============================================
	Actualizar Órden
	=============================================*/

  updateOrder();
}

function resetCurrentOrderUI() {
  // Header sin orden activa
  $('#orderHeader')
    .attr('mode', 'off')
    .attr('idOrder', '')
    .removeClass('backColor')
    .addClass('bg-light');
  $('#orderHeader h6').text('Orden # 0000000000');

  // Lista de productos
  $('#addProduct').empty();
  $('#countProduct').text('0').removeClass('backColor').addClass('bg-light');
  $('#cleanListProduct')
    .addClass('d-none')
    .attr('idOrder', '')
    .removeAttr('idOrder');

  // Totales a cero y estilo neutro
  $('#subtotal').attr('subtotal', '0').text('0.00');
  $('#discount').attr('discount', '0').text('0.00');
  $('#tax').attr('tax', '0').text('0.00');
  $('#granTotal span').attr('granTotal', '0').text('0.00');
  $('#granTotal').removeClass('backColor bg-blue').addClass('bg-light');

  // Cliente y botones relacionados
  $('#clientList').val('').prop('disabled', true);
  $('#addClient').addClass('d-none');
  $('#payMethods').hide();

  // Alertas que hubieran quedado
  $('.alertPos').remove();
}

/*=============================================
Actualizar cambios en la orden
=============================================*/

function updateOrder() {
  if ($('#orderHeader').attr('mode') == 'on') {
    var idOrder = $('#orderHeader').attr('idOrder');
    var idClient = $('#clientList').val();
    var subtotalOrder = $('#subtotal').attr('subtotal');
    var discountOrder = $('#discount').attr('discount');
    var taxOrder = $('#tax').attr('tax');
    var totalOrder = $('#granTotal span').attr('granTotal');

    var data = new FormData();
    data.append('idOrderUpdate', idOrder);
    data.append('idClient', idClient);
    data.append('subtotalOrder', subtotalOrder);
    data.append('discountOrder', discountOrder);
    data.append('taxOrder', taxOrder);
    data.append('totalOrder', totalOrder);
    data.append('token', localStorage.getItem('tokenAdmin'));

    $.ajax({
      url: '/ajax/pos.ajax.php',
      method: 'POST',
      data: data,
      contentType: false,
      cache: false,
      processData: false,
      success: function (response) {
        if (response == 'logout') {
          fncSweetAlert(
            'error',
            'Token vencido, debe iniciar sesión nuevamente 7'
            // setTimeout(() => {
            //   window.location = '/logout';
            // }, 1250)
          );
        }
      },
    });
  }
}

/*=============================================
ELIMINAR ÓRDEN
=============================================*/

$(document).on('click', '.removeOrder', function () {
  var idOrder = $(this).attr('idOrder');

  fncSweetAlert('confirm', '¿Está seguro de remover esta orden?', '').then(
    (resp) => {
      if (resp) {
        fncSweetAlert('loading', 'Eliminando Orden...', '');

        var data = new FormData();
        data.append('idOrderDelete', idOrder);
        data.append('token', localStorage.getItem('tokenAdmin'));

        $.ajax({
          url: '/ajax/pos.ajax.php',
          method: 'POST',
          data: data,
          contentType: false,
          cache: false,
          processData: false,
          success: function (response) {
            fncSweetAlert('close', '', '');

            if (response == 'error') {
              fncToastr('error', 'La orden no se puede remover');
            } else if (response == 'logout') {
              fncSweetAlert(
                'error',
                'Token vencido, debe iniciar sesión nuevamente 8'
                // setTimeout(() => {
                //   window.location = '/logout';
                // }, 1250)
              );
            } else {
              fncSweetAlert(
                'success',
                'La orden se ha removido con éxito',
                setTimeout(() => location.reload(), 1250)
              );
            }
          },
        });
      }
    }
  );
});

/*=============================================
Ventana Modal de pagos
=============================================*/

$(document).on('click', '.payMethod', function () {
  console.log('click');

  if ($('#addProduct tr').length == 0) {
    fncToastr('error', 'No hay productos añadidos');
    return;
  }

  var method = $(this).attr('method');

  console.log(method);

  $('#modalPayMethod').modal('show');

  // Registrar el handler antes de mostrar el modal
  $('#modalPayMethod').one('shown.bs.modal', function () {
    $('#idOrderPay').val($('#orderHeader').attr('idOrder'));
    $('#methodPay').val(method);

    /*=============================================
		Ocultar todos los métodos
		=============================================*/

    var allMethods = $('.allMethods');

    allMethods.each((i) => {
      $(allMethods[i]).hide();
    });

    // Mostrar el modal después de registrar el handler
    $('#modalPayMethod').modal('show');

    /*=============================================
		Activar formulario efectivo
		=============================================*/

    if (method == 'efectivo') {
      $('#typePay').html('en efectivo');

      $('#methodCash').show();

      $('#totalPayCash').val($('#granTotal span').attr('granTotal'));

      /*=============================================
			Mostrar la diferencia
			=============================================*/

      $(document)
        .off('change', '#cashPay')
        .on('change', '#cashPay', function () {
          var total = Number($('#granTotal span').attr('granTotal'));
          var cash = Number($(this).val());

          $('#returnPay').val((cash - total).toFixed(2));

          if (cash - total < 0) {
            $('#returnPay').after(
              `<div class="alert alert-danger rounded mt-3 alertReturn">El monto a devolver no puede ser negativo</div>`
            );
          } else {
            $('.alertReturn').remove();
          }
        });

      $('#idTransferPay').attr('required', false);
    }

    /*=============================================
		Activar formulario transferencia
		=============================================*/

    if (method == 'transferencia') {
      $('#typePay').html('con transferencia');

      $('#methodTransfer').show();

      $('#totalPayTransfer').val($('#granTotal span').attr('granTotal'));

      $('#idTransferPay').attr('required', true);

      /*=============================================
			Guardar el Id de la Transferencia
			=============================================*/

      $(document).on('change', '#idTransferPay', function () {
        $('#transferPay').val($(this).val());
      });
    }

    /*=============================================
		Activar formulario Orden Pendiente
		=============================================*/

    if (method == 'pendiente') {
      $('#typePay').html('pendiente');

      $('#methodCard').show();

      $('#totalPayCard').val($('#granTotal span').attr('granTotal'));

      $('#idTransferPay').attr('required', false);
    }
  });
});

/*=============================================
Ventana Modal Form
=============================================*/

$(document).on('submit', '#formPay', function (e) {
  e.preventDefault();

  const idOrder = $('#idOrderPay').val();
  const method = $('#methodPay').val();
  const transfer = $('#transferPay').val();
  const token = localStorage.getItem('tokenAdmin');

  if (!idOrder || !method) {
    fncToastr('error', 'No se pudo identificar la orden o el método de pago.');
    return;
  }

  fncSweetAlert('loading', 'Procesando la orden...', '');

  $.ajax({
    url: '/ajax/pos.ajax.php',
    method: 'POST',
    dataType: 'json',
    data: {
      completeOrder: 1,
      idOrderPay: idOrder,
      methodPay: method,
      transferPay: transfer,
      token: token,
    },
    success: function (resp) {
      fncSweetAlert('close', '', '');

      if (resp && resp.status === 200) {
        $('#modalPayMethod').modal('hide');
        fncSweetAlert(
          'success',
          `La orden #${resp.transaction_order} ha sido completada con éxito`,
          ''
        );
        resetCurrentOrderUI();
      } else if (resp && resp.status === 303) {
        fncSweetAlert(
          'error',
          'El token ha expirado. Inicia sesión nuevamente.',
          ''
        );
      } else {
        fncToastr(
          'error',
          (resp && resp.message) || 'Error al procesar la orden.'
        );
      }
    },
    error: function () {
      fncSweetAlert('close', '', '');
      fncToastr('error', 'No se pudo contactar al servidor.');
    },
  });
});

/*=============================================
Remover alertas del POS
=============================================*/

if ($('.alertPos').length > 0) {
  setTimeout(() => {
    $('.alertPos').remove();
  }, 10000);
}
