"use strict";

import { inicializarBurbujaChat } from "./chat-burbuja.js";

/**
 * main.js — JavaScript principal de CodeTechMarket.
 *
 * El catálogo y las sucursales se renderizan desde Laravel. El carrito vive
 * en el backend (tabla carts), requiere sesión iniciada y se sincroniza con
 * /carrito en cada cambio. Aquí también viven los filtros, el menú móvil,
 * el simulador de pago y el escáner de inventario del panel.
 */

/* ======================================================================
   0. APARIENCIA DE FLUX
   ====================================================================== */

try {
  if (typeof window !== "undefined" && window.localStorage) {
    if (!window.localStorage.getItem("flux.appearance")) {
      window.localStorage.setItem("flux.appearance", "dark");
    }
  }
} catch (errorAlmacenamiento) {
  // Ignorar restricciones de almacenamiento local.
}

/* ======================================================================
   1. UTILIDADES
   ====================================================================== */

function esperar(milisegundos) {
  return new Promise(function (resolver) {
    window.setTimeout(resolver, milisegundos);
  });
}

function escaparHtml(valor) {
  return String(valor).replace(/[&<>"']/g, function (caracter) {
    var reemplazos = {
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#039;",
    };
    return reemplazos[caracter];
  });
}

function primerMensajeDeError(datos) {
  if (!datos) {
    return "";
  }

  if (datos.errors) {
    var claves = Object.keys(datos.errors);

    for (var i = 0; i < claves.length; i++) {
      var lista = datos.errors[claves[i]];
      if (Array.isArray(lista) && lista.length > 0) {
        return lista[0];
      }
    }
  }

  if (datos.message) {
    return datos.message;
  }

  return "";
}

/* ======================================================================
   2. CARRITO Y CATÁLOGO
   ====================================================================== */

var carrito = new Map();
var elementosServidor = new Map();
var totalServidor = 0;
var categoriaActiva = null;

var rejillaProductos = document.getElementById("product-grid");
var contadorCatalogo = document.getElementById("catalog-count");
var contenedorChips = document.getElementById("category-chips");
var campoBusqueda = document.getElementById("search-input");
var botonCarrito = document.getElementById("cart-button");
var insigniaCarrito = document.getElementById("cart-badge");
var panelCarrito = document.getElementById("cart-drawer");
var fondoCarrito = document.getElementById("cart-overlay");
var botonCerrarCarrito = document.getElementById("cart-close");
var listaArticulos = document.getElementById("cart-items");
var etiquetaTotalCarrito = document.getElementById("cart-total");
var botonFinalizarCompra = document.getElementById("checkout-button");
var errorCarrito = document.getElementById("cart-error");

var botonMenu = document.getElementById("nav-toggle");
var navegacion = document.getElementById("site-nav");

var puntosDeAcceso = {
  mostrar: null,
  guardar: null,
  actualizar: null,
  eliminar: null,
  finalizarCompra: null,
};

if (panelCarrito) {
  puntosDeAcceso.mostrar = panelCarrito.dataset.cartShow;
  puntosDeAcceso.guardar = panelCarrito.dataset.cartStore;
  puntosDeAcceso.actualizar = panelCarrito.dataset.cartUpdate;
  puntosDeAcceso.eliminar = panelCarrito.dataset.cartDestroy;
  puntosDeAcceso.finalizarCompra = panelCarrito.dataset.checkout;
}

var tokenCsrf = null;
var metaCsrf = document.querySelector('meta[name="csrf-token"]');
if (metaCsrf) {
  tokenCsrf = metaCsrf.content;
}

var urlInicioSesion = null;
var metaInicioSesion = document.querySelector('meta[name="login-url"]');
if (metaInicioSesion) {
  urlInicioSesion = metaInicioSesion.content;
}

function solicitarJson(metodo, url, cuerpo) {
  if (!url) {
    return Promise.resolve({ exito: false, datos: null });
  }

  var cabeceras = {
    "Content-Type": "application/json",
    Accept: "application/json",
  };

  if (tokenCsrf) {
    cabeceras["X-CSRF-TOKEN"] = tokenCsrf;
  }

  var opciones = {
    method: metodo,
    headers: cabeceras,
  };

  if (cuerpo !== undefined) {
    opciones.body = JSON.stringify(cuerpo);
  }

  return fetch(url, opciones)
    .then(function (respuesta) {
      if (respuesta.status === 401 && urlInicioSesion) {
        window.location.assign(urlInicioSesion);
        return { exito: false, datos: null };
      }

      return respuesta
        .json()
        .catch(function () {
          return null;
        })
        .then(function (datos) {
          return { exito: respuesta.ok, datos: datos };
        });
    })
    .catch(function () {
      return { exito: false, datos: null };
    });
}

function formatearPrecio(valor) {
  var numero = Number(valor);
  if (!valor && valor !== 0) {
    numero = 0;
  }
  return "$" + numero.toFixed(2);
}

function totalArticulosCarrito() {
  var total = 0;
  carrito.forEach(function (cantidad) {
    total += cantidad;
  });
  return total;
}

function renderizarInsigniaCarrito() {
  if (!insigniaCarrito) {
    return;
  }

  var total = totalArticulosCarrito();
  insigniaCarrito.textContent = String(total);

  if (total > 0) {
    insigniaCarrito.classList.add("is-visible");
  } else {
    insigniaCarrito.classList.remove("is-visible");
  }
}

function renderizarArticulosCarrito() {
  if (!listaArticulos) {
    return;
  }

  if (carrito.size === 0) {
    listaArticulos.innerHTML =
      '<div class="cart-empty">' +
      '<p class="cart-empty__title">Tu carrito está vacío</p>' +
      '<p class="text-muted">Agrega productos y aparecerán aquí.</p>' +
      "</div>";
    return;
  }

  var fragmentos = [];

  carrito.forEach(function (cantidad, id) {
    var producto = elementosServidor.get(id);
    if (!producto) {
      return;
    }

    var nombreSeguro = escaparHtml(producto.nombre);

    fragmentos.push(
      '<article class="cart-item">' +
        '<div class="cart-item__thumb">' +
        '<svg class="icon--md" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="7" width="14" height="12" rx="2"/><path d="M9 7V5h6v2"/></svg>' +
        "</div>" +
        '<div class="cart-item__info">' +
        '<p class="cart-item__name">' +
        nombreSeguro +
        "</p>" +
        '<p class="cart-item__price">' +
        formatearPrecio(producto.precio) +
        "</p>" +
        "</div>" +
        '<div class="cart-item__controls">' +
        '<button type="button" data-cambiar-cantidad="' +
        id +
        '" data-delta="-1" aria-label="Quitar uno" class="cart-item__step">−</button>' +
        '<span class="cart-item__quantity">' +
        cantidad +
        "</span>" +
        '<button type="button" data-cambiar-cantidad="' +
        id +
        '" data-delta="1" aria-label="Agregar uno" class="cart-item__step">+</button>' +
        "</div>" +
        '<button type="button" data-quitar-del-carrito="' +
        id +
        '" aria-label="Eliminar ' +
        nombreSeguro +
        '" class="cart-item__remove">' +
        '<svg class="icon--sm" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>' +
        "</button>" +
        "</article>"
    );
  });

  listaArticulos.innerHTML = fragmentos.join("");
}

function refrescarVistasCarrito() {
  renderizarInsigniaCarrito();
  renderizarArticulosCarrito();

  if (etiquetaTotalCarrito) {
    etiquetaTotalCarrito.textContent = formatearPrecio(totalServidor);
  }

  if (botonFinalizarCompra) {
    botonFinalizarCompra.disabled = carrito.size === 0;
  }
}

function animarInsigniaCarrito() {
  if (!insigniaCarrito) {
    return;
  }

  insigniaCarrito.animate(
    [
      { transform: "scale(1)" },
      { transform: "scale(1.45)" },
      { transform: "scale(1)" },
    ],
    { duration: 350, easing: "ease-out" }
  );
}

function mostrarErrorCarrito(mensaje) {
  if (!errorCarrito || !mensaje) {
    return;
  }
  errorCarrito.textContent = mensaje;
  errorCarrito.hidden = false;
}

function ocultarErrorCarrito() {
  if (!errorCarrito) {
    return;
  }
  errorCarrito.hidden = true;
}

function urlParaProducto(plantilla, idProducto) {
  if (!plantilla) {
    return null;
  }
  return plantilla.replace(":productId", String(idProducto));
}

function aplicarCarritoServidor(datos) {
  carrito.clear();
  elementosServidor.clear();

  var elementos = [];
  if (datos && datos.items) {
    elementos = datos.items;
  }

  for (var i = 0; i < elementos.length; i++) {
    var elemento = elementos[i];
    var idProducto = Number(elemento.product_id);
    carrito.set(idProducto, Number(elemento.quantity));
    elementosServidor.set(idProducto, {
      nombre: elemento.name,
      precio: Number(elemento.price),
    });
  }

  if (datos && datos.total !== undefined) {
    totalServidor = Number(datos.total);
  } else {
    totalServidor = 0;
  }
}

function mutarCarrito(metodo, idProducto, cuerpo) {
  var instantanea = new Map(carrito);

  var url;
  if (metodo === "post") {
    url = puntosDeAcceso.guardar;
  } else if (metodo === "patch") {
    url = urlParaProducto(puntosDeAcceso.actualizar, idProducto);
  } else {
    url = urlParaProducto(puntosDeAcceso.eliminar, idProducto);
  }

  return solicitarJson(metodo, url, cuerpo).then(function (resultado) {
    if (resultado.exito && resultado.datos) {
      aplicarCarritoServidor(resultado.datos);
      ocultarErrorCarrito();
    } else {
      carrito.clear();
      instantanea.forEach(function (cantidad, id) {
        carrito.set(id, cantidad);
      });

      var mensajeError = "No se pudo actualizar tu carrito.";
      var mensajeServidor = primerMensajeDeError(resultado.datos);
      if (mensajeServidor) {
        mensajeError = mensajeServidor;
      }
      mostrarErrorCarrito(mensajeError);
    }

    refrescarVistasCarrito();
  });
}

function agregarAlCarrito(idProducto) {
  var cantidadActual = carrito.get(idProducto);
  if (!cantidadActual) {
    cantidadActual = 0;
  }
  carrito.set(idProducto, cantidadActual + 1);

  refrescarVistasCarrito();
  animarInsigniaCarrito();
  mutarCarrito("post", idProducto, { product_id: idProducto, quantity: 1 });
}

function quitarDelCarrito(idProducto) {
  carrito.delete(idProducto);
  refrescarVistasCarrito();
  mutarCarrito("delete", idProducto);
}

function cambiarCantidad(idProducto, delta) {
  var cantidadActual = carrito.get(idProducto);
  if (!cantidadActual) {
    cantidadActual = 0;
  }
  var nuevaCantidad = cantidadActual + delta;

  if (nuevaCantidad <= 0) {
    quitarDelCarrito(idProducto);
    return;
  }

  carrito.set(idProducto, nuevaCantidad);
  refrescarVistasCarrito();
  mutarCarrito("patch", idProducto, { quantity: nuevaCantidad });
}

function actualizarContadorCatalogo() {
  if (!rejillaProductos || !contadorCatalogo) {
    return;
  }

  var tarjetas = rejillaProductos.querySelectorAll("[data-product-id]");
  var visibles = 0;

  for (var i = 0; i < tarjetas.length; i++) {
    if (!tarjetas[i].hidden) {
      visibles++;
    }
  }

  if (visibles === 1) {
    contadorCatalogo.textContent = "1 producto";
  } else {
    contadorCatalogo.textContent = visibles + " productos";
  }
}

function aplicarFiltros() {
  if (!rejillaProductos) {
    return;
  }

  var consulta = "";
  if (campoBusqueda) {
    consulta = campoBusqueda.value.trim().toLowerCase();
  }

  var tarjetas = rejillaProductos.querySelectorAll("[data-product-id]");

  for (var i = 0; i < tarjetas.length; i++) {
    var tarjeta = tarjetas[i];

    var coincideCategoria =
      !categoriaActiva ||
      tarjeta.dataset.productCategory === categoriaActiva;

    var coincideBusqueda =
      !consulta ||
      tarjeta.dataset.productName.toLowerCase().includes(consulta);

    tarjeta.hidden = !(coincideCategoria && coincideBusqueda);
  }

  actualizarContadorCatalogo();
}

function marcarChipActivo(valor) {
  if (!contenedorChips) {
    return;
  }

  var chips = contenedorChips.querySelectorAll(".chip");

  for (var i = 0; i < chips.length; i++) {
    if (chips[i].dataset.category === valor) {
      chips[i].classList.add("chip--active");
    } else {
      chips[i].classList.remove("chip--active");
    }
  }
}

function categoriaDesdeUrl() {
  var parametros = new URLSearchParams(window.location.search);
  return parametros.get("categoria") || "";
}

function sincronizarCategoriaEnUrl(valor) {
  var url = new URL(window.location.href);

  if (valor) {
    url.searchParams.set("categoria", valor);
  } else {
    url.searchParams.delete("categoria");
  }

  window.history.replaceState({}, "", url.pathname + url.search + url.hash);
}

function abrirCarrito() {
  if (!panelCarrito || !fondoCarrito) {
    return;
  }

  panelCarrito.classList.add("is-open");
  fondoCarrito.classList.add("is-open");
  document.body.style.overflow = "hidden";
}

function cerrarCarrito() {
  if (!panelCarrito || !fondoCarrito) {
    return;
  }

  panelCarrito.classList.remove("is-open");
  fondoCarrito.classList.remove("is-open");

  var simuladorAbierto = simuladorCompra && !simuladorCompra.hidden;
  if (!simuladorAbierto) {
    document.body.style.overflow = "";
  }
}

/* ======================================================================
   3. CONFIRMACIÓN DE ACCIONES
   ====================================================================== */

var dialogoConfirmacion = document.getElementById("confirm-dialog");
var tituloConfirmacion = document.getElementById("confirm-title");
var mensajeConfirmacion = document.getElementById("confirm-message");
var botonAceptarConfirmacion = document.getElementById("confirm-accept");
var botonCancelarConfirmacion = document.getElementById("confirm-cancel");
var resolverConfirmacion = null;
var focoAntesDeConfirmar = null;

function restaurarDesplazamientoPagina() {
  var carritoAbierto =
    panelCarrito && panelCarrito.classList.contains("is-open");
  var pagoAbierto = simuladorCompra && !simuladorCompra.hidden;
  var confirmacionAbierta = dialogoConfirmacion && !dialogoConfirmacion.hidden;

  if (carritoAbierto || pagoAbierto || confirmacionAbierta) {
    document.body.style.overflow = "hidden";
    return;
  }

  document.body.style.overflow = "";
}

function solicitarConfirmacion(opciones) {
  var ajustes = opciones || {};

  if (
    !dialogoConfirmacion ||
    !tituloConfirmacion ||
    !mensajeConfirmacion ||
    !botonAceptarConfirmacion
  ) {
    return Promise.resolve(true);
  }

  if (resolverConfirmacion) {
    cerrarDialogoConfirmacion(false);
  }

  return new Promise(function (resolver) {
    var esPeligrosa = Boolean(ajustes.peligro);

    resolverConfirmacion = resolver;
    focoAntesDeConfirmar = document.activeElement;

    tituloConfirmacion.textContent = ajustes.titulo || "¿Confirmas esta acción?";
    mensajeConfirmacion.textContent = ajustes.mensaje || "";
    botonAceptarConfirmacion.textContent = ajustes.aceptar || "Sí, continuar";
    botonAceptarConfirmacion.classList.toggle("btn--danger", esPeligrosa);
    botonAceptarConfirmacion.classList.toggle("btn--lime", !esPeligrosa);

    if (botonCancelarConfirmacion) {
      botonCancelarConfirmacion.textContent = ajustes.cancelar || "Volver";
    }

    dialogoConfirmacion.hidden = false;
    document.body.style.overflow = "hidden";

    window.setTimeout(function () {
      botonAceptarConfirmacion.focus();
    }, 40);
  });
}

function cerrarDialogoConfirmacion(confirmado) {
  if (!dialogoConfirmacion || dialogoConfirmacion.hidden) {
    return;
  }

  dialogoConfirmacion.hidden = true;
  restaurarDesplazamientoPagina();

  var resolver = resolverConfirmacion;
  var foco = focoAntesDeConfirmar;

  resolverConfirmacion = null;
  focoAntesDeConfirmar = null;

  if (typeof resolver === "function") {
    resolver(Boolean(confirmado));
  }

  if (foco && typeof foco.focus === "function") {
    foco.focus();
  }
}

function inicializarConfirmaciones() {
  if (!dialogoConfirmacion) {
    return;
  }

  if (botonAceptarConfirmacion) {
    botonAceptarConfirmacion.addEventListener("click", function () {
      cerrarDialogoConfirmacion(true);
    });
  }

  if (botonCancelarConfirmacion) {
    botonCancelarConfirmacion.addEventListener("click", function () {
      cerrarDialogoConfirmacion(false);
    });
  }

  dialogoConfirmacion.addEventListener("click", function (evento) {
    if (evento.target === dialogoConfirmacion) {
      cerrarDialogoConfirmacion(false);
    }
  });

  document.addEventListener("keydown", function (evento) {
    if (evento.key !== "Escape" || dialogoConfirmacion.hidden) {
      return;
    }

    evento.preventDefault();
    evento.stopImmediatePropagation();
    cerrarDialogoConfirmacion(false);
  });

  document.addEventListener("submit", function (evento) {
    var formulario = evento.target;

    if (
      !formulario.matches ||
      !formulario.matches("form[data-confirm-submit]")
    ) {
      return;
    }

    if (formulario.dataset.confirmado === "true") {
      return;
    }

    evento.preventDefault();

    solicitarConfirmacion({
      titulo: formulario.dataset.confirmTitle,
      mensaje: formulario.dataset.confirmMessage,
      aceptar: formulario.dataset.confirmAccept,
      peligro: formulario.dataset.confirmDanger === "true",
    }).then(function (confirmado) {
      if (!confirmado) {
        return;
      }

      formulario.dataset.confirmado = "true";
      formulario.requestSubmit();
    });
  });
}

/* ======================================================================
   4. SIMULADOR DE COMPRA
   ====================================================================== */

var simuladorCompra = document.getElementById("checkout-simulator");
var botonCerrarPago = document.getElementById("pay-close");
var botonConfirmarPago = document.getElementById("pay-confirm");
var botonReintentarPago = document.getElementById("pay-retry");
var botonCerrarPagoError = document.getElementById("pay-error-close");
var botonCerrarPagoExito = document.getElementById("pay-success-close");
var totalPago = document.getElementById("pay-total");
var cantidadPago = document.getElementById("pay-count");
var mensajePagoExito = document.getElementById("pay-success-message");
var enlacePagoExito = document.getElementById("pay-success-link");
var mensajePagoError = document.getElementById("pay-error-message");
var compraEnCurso = false;
var temporizadoresPago = [];

function mostrarPasoPago(nombre) {
  if (!simuladorCompra) {
    return;
  }

  var pasos = simuladorCompra.querySelectorAll("[data-pay-step]");
  for (var i = 0; i < pasos.length; i++) {
    pasos[i].hidden = pasos[i].dataset.payStep !== nombre;
  }
}

function actualizarResumenPago() {
  if (cantidadPago) {
    cantidadPago.textContent = String(totalArticulosCarrito());
  }

  if (totalPago) {
    totalPago.textContent = formatearPrecio(totalServidor);
  }
}

function reiniciarProgresoPago() {
  if (!simuladorCompra) {
    return;
  }

  var etapas = simuladorCompra.querySelectorAll("[data-pay-stage]");
  for (var i = 0; i < etapas.length; i++) {
    etapas[i].classList.remove("is-active");
    etapas[i].classList.remove("is-done");
  }
}

function activarEtapaPago(indice) {
  if (!simuladorCompra) {
    return;
  }

  var etapas = simuladorCompra.querySelectorAll("[data-pay-stage]");
  for (var i = 0; i < etapas.length; i++) {
    etapas[i].classList.toggle("is-active", i === indice);
    etapas[i].classList.toggle("is-done", i < indice);
  }
}

function completarProgresoPago() {
  if (!simuladorCompra) {
    return;
  }

  var etapas = simuladorCompra.querySelectorAll("[data-pay-stage]");
  for (var i = 0; i < etapas.length; i++) {
    etapas[i].classList.remove("is-active");
    etapas[i].classList.add("is-done");
  }
}

function limpiarTemporizadoresPago() {
  while (temporizadoresPago.length > 0) {
    window.clearTimeout(temporizadoresPago.shift());
  }
}

function animarProgresoPago() {
  activarEtapaPago(0);

  temporizadoresPago.push(
    window.setTimeout(function () {
      activarEtapaPago(1);
    }, 600)
  );

  temporizadoresPago.push(
    window.setTimeout(function () {
      activarEtapaPago(2);
    }, 1200)
  );
}

function reiniciarSimuladorPago() {
  limpiarTemporizadoresPago();
  compraEnCurso = false;
  mostrarPasoPago("review");
  reiniciarProgresoPago();

  if (botonConfirmarPago) {
    botonConfirmarPago.disabled = false;
    botonConfirmarPago.textContent = "Pagar y confirmar";
  }
}

function abrirSimuladorCompra() {
  if (!simuladorCompra || carrito.size === 0) {
    return;
  }

  actualizarResumenPago();
  reiniciarSimuladorPago();
  simuladorCompra.hidden = false;
  document.body.style.overflow = "hidden";

  window.setTimeout(function () {
    if (botonConfirmarPago) {
      botonConfirmarPago.focus();
    }
  }, 80);
}

function cerrarSimuladorCompra() {
  if (!simuladorCompra || compraEnCurso) {
    return;
  }

  simuladorCompra.hidden = true;
  limpiarTemporizadoresPago();

  var carritoAbierto = panelCarrito && panelCarrito.classList.contains("is-open");
  if (!carritoAbierto) {
    document.body.style.overflow = "";
  }
}

function solicitarConfirmacionDeCompra() {
  if (compraEnCurso || !simuladorCompra) {
    return;
  }

  var cantidad = totalArticulosCarrito();
  var sustantivo = "artículos";

  if (cantidad === 1) {
    sustantivo = "artículo";
  }

  solicitarConfirmacion({
    titulo: "¿Finalizar la compra?",
    mensaje:
      "Confirmarás " +
      cantidad +
      " " +
      sustantivo +
      " por un total de " +
      formatearPrecio(totalServidor) +
      ". Se generará tu pedido con pago simulado.",
    aceptar: "Sí, pagar y confirmar",
    cancelar: "Revisar de nuevo",
  }).then(function (confirmado) {
    if (confirmado) {
      iniciarPagoSimulado();
    }
  });
}

function iniciarPagoSimulado() {
  if (compraEnCurso || !simuladorCompra) {
    return;
  }

  compraEnCurso = true;
  limpiarTemporizadoresPago();
  mostrarPasoPago("processing");
  reiniciarProgresoPago();
  animarProgresoPago();

  if (botonConfirmarPago) {
    botonConfirmarPago.disabled = true;
  }

  Promise.all([
    solicitarJson("post", puntosDeAcceso.finalizarCompra),
    esperar(1800),
  ]).then(function (resultados) {
    var resultado = resultados[0];
    completarProgresoPago();
    compraEnCurso = false;

    if (resultado.exito) {
      var mensaje = "Tu pedido quedó registrado.";
      if (resultado.datos && resultado.datos.message) {
        mensaje = resultado.datos.message;
      }

      if (mensajePagoExito) {
        mensajePagoExito.textContent = mensaje;
      }

      if (enlacePagoExito && resultado.datos && resultado.datos.redirect) {
        enlacePagoExito.href = resultado.datos.redirect;
      }

      carrito.clear();
      elementosServidor.clear();
      totalServidor = 0;
      refrescarVistasCarrito();
      mostrarPasoPago("success");
      return;
    }

    var mensajeError = primerMensajeDeError(resultado.datos);
    if (!mensajeError) {
      mensajeError = "No se pudo completar la compra.";
    }

    if (mensajePagoError) {
      mensajePagoError.textContent = mensajeError;
    }

    mostrarPasoPago("error");
  });
}

function inicializarSimuladorPago() {
  if (!simuladorCompra) {
    return;
  }

  if (botonCerrarPago) {
    botonCerrarPago.addEventListener("click", cerrarSimuladorCompra);
  }

  if (botonConfirmarPago) {
    botonConfirmarPago.addEventListener("click", solicitarConfirmacionDeCompra);
  }

  if (botonReintentarPago) {
    botonReintentarPago.addEventListener("click", function () {
      reiniciarSimuladorPago();

      if (botonConfirmarPago) {
        botonConfirmarPago.focus();
      }
    });
  }

  if (botonCerrarPagoError) {
    botonCerrarPagoError.addEventListener("click", cerrarSimuladorCompra);
  }

  if (botonCerrarPagoExito) {
    botonCerrarPagoExito.addEventListener("click", function () {
      cerrarSimuladorCompra();
      cerrarCarrito();
    });
  }

  simuladorCompra.addEventListener("click", function (evento) {
    if (evento.target === simuladorCompra) {
      cerrarSimuladorCompra();
    }
  });

  document.addEventListener("keydown", function (evento) {
    if (evento.key !== "Escape" || simuladorCompra.hidden) {
      return;
    }

    cerrarSimuladorCompra();
  });
}

/* ======================================================================
   5. FILTROS, MENÚ Y CARRITO
   ====================================================================== */

function inicializarFiltros() {
  if (contenedorChips) {
    contenedorChips.addEventListener("click", function (evento) {
      var chip = evento.target.closest("[data-category]");
      if (!chip) {
        return;
      }

      if (chip.dataset.category) {
        categoriaActiva = chip.dataset.category;
      } else {
        categoriaActiva = null;
      }

      marcarChipActivo(chip.dataset.category);
      sincronizarCategoriaEnUrl(chip.dataset.category);
      aplicarFiltros();
    });
  }

  if (campoBusqueda) {
    campoBusqueda.addEventListener("input", function () {
      categoriaActiva = null;
      marcarChipActivo("");
      sincronizarCategoriaEnUrl("");
      aplicarFiltros();
    });
  }

  var categoriaInicial = categoriaDesdeUrl();
  if (categoriaInicial) {
    categoriaActiva = categoriaInicial;
  }

  marcarChipActivo(categoriaInicial);
  aplicarFiltros();
}

function inicializarMenuMovil() {
  if (!botonMenu || !navegacion) {
    return;
  }

  function cerrarMenu() {
    navegacion.classList.remove("is-open");
    botonMenu.setAttribute("aria-expanded", "false");
    botonMenu.setAttribute("aria-label", "Abrir menú");
  }

  botonMenu.addEventListener("click", function () {
    var estaAbierto = navegacion.classList.contains("is-open");

    if (estaAbierto) {
      cerrarMenu();
      return;
    }

    navegacion.classList.add("is-open");
    botonMenu.setAttribute("aria-expanded", "true");
    botonMenu.setAttribute("aria-label", "Cerrar menú");
  });

  navegacion.addEventListener("click", function (evento) {
    if (evento.target.closest("a")) {
      cerrarMenu();
    }
  });

  document.addEventListener("keydown", function (evento) {
    if (evento.key === "Escape") {
      cerrarMenu();
    }
  });

  window.addEventListener("resize", function () {
    if (window.innerWidth > 960) {
      cerrarMenu();
    }
  });
}

function inicializarCarrito() {
  if (!botonCarrito || !panelCarrito) {
    return;
  }

  if (listaArticulos) {
    listaArticulos.addEventListener("click", function (evento) {
      var paso = evento.target.closest("[data-cambiar-cantidad]");
      if (paso) {
        cambiarCantidad(
          Number(paso.dataset.cambiarCantidad),
          Number(paso.dataset.delta)
        );
        return;
      }

      var quitar = evento.target.closest("[data-quitar-del-carrito]");
      if (quitar) {
        quitarDelCarrito(Number(quitar.dataset.quitarDelCarrito));
      }
    });
  }

  botonCarrito.addEventListener("click", abrirCarrito);

  if (botonCerrarCarrito) {
    botonCerrarCarrito.addEventListener("click", cerrarCarrito);
  }

  if (fondoCarrito) {
    fondoCarrito.addEventListener("click", cerrarCarrito);
  }

  if (botonFinalizarCompra) {
    botonFinalizarCompra.addEventListener("click", abrirSimuladorCompra);
  }

  document.addEventListener("keydown", function (evento) {
    if (evento.key !== "Escape") {
      return;
    }

    if (simuladorCompra && !simuladorCompra.hidden) {
      return;
    }

    cerrarCarrito();
  });

  refrescarVistasCarrito();
  cargarCarritoRemoto();
}

function inicializarCatalogoInteractivo() {
  document.addEventListener("click", function (evento) {
    var boton = evento.target.closest("[data-add-to-cart]");

    if (!boton || !botonCarrito) {
      return;
    }

    agregarAlCarrito(Number(boton.dataset.addToCart));

    var textoOriginal = boton.textContent;
    boton.textContent = "Añadido ✓";
    boton.disabled = true;

    window.setTimeout(function () {
      boton.textContent = textoOriginal;
      boton.disabled = false;
    }, 900);
  });
}

function cargarCarritoRemoto() {
  return solicitarJson("get", puntosDeAcceso.mostrar).then(function (
    resultado
  ) {
    if (resultado.exito && resultado.datos) {
      aplicarCarritoServidor(resultado.datos);
      refrescarVistasCarrito();
    }
  });
}

/* ======================================================================
   6. CARRUSEL DE PEDIDOS
   ====================================================================== */

var carruselesInicializados = new WeakSet();

function inicializarCarruseles() {
  var carruseles = document.querySelectorAll("[data-carrusel]");

  for (var i = 0; i < carruseles.length; i++) {
    inicializarCarrusel(carruseles[i]);
  }
}

function inicializarCarrusel(carrusel) {
  if (carruselesInicializados.has(carrusel)) {
    return;
  }

  var pista = carrusel.querySelector("[data-carrusel-pista]");
  var botonAnterior = carrusel.querySelector("[data-carrusel-anterior]");
  var botonSiguiente = carrusel.querySelector("[data-carrusel-siguiente]");

  if (!pista || !botonAnterior || !botonSiguiente) {
    return;
  }

  carruselesInicializados.add(carrusel);

  function anchoDePaso() {
    var tarjeta = pista.querySelector("[data-carrusel-item]");

    if (!tarjeta) {
      return pista.clientWidth;
    }

    var separacion = parseFloat(window.getComputedStyle(pista).columnGap) || 0;

    return tarjeta.getBoundingClientRect().width + separacion;
  }

  function actualizarControles() {
    var recorridoMaximo = pista.scrollWidth - pista.clientWidth;

    botonAnterior.disabled = pista.scrollLeft <= 2;
    botonSiguiente.disabled = pista.scrollLeft >= recorridoMaximo - 2;
  }

  function desplazar(direccion) {
    pista.scrollBy({
      left: anchoDePaso() * direccion,
      behavior: "smooth",
    });
  }

  botonAnterior.addEventListener("click", function () {
    desplazar(-1);
  });

  botonSiguiente.addEventListener("click", function () {
    desplazar(1);
  });

  pista.addEventListener("scroll", actualizarControles, { passive: true });
  window.addEventListener("resize", actualizarControles);

  actualizarControles();
}

document.addEventListener("livewire:navigated", inicializarCarruseles);

/* Inicialización del storefront */
inicializarConfirmaciones();
inicializarMenuMovil();
inicializarFiltros();
inicializarCatalogoInteractivo();
inicializarCarrito();
inicializarSimuladorPago();
inicializarCarruseles();
inicializarBurbujaChat();

/* ======================================================================
   7. ESCÁNER DE INVENTARIO (panel admin)
   ====================================================================== */

function inicializarEscaner() {
  var formularioStock = document.getElementById("stock-form");
  var campoCodigoBarras = document.getElementById("barcode");
  var resultadoEscaneo = document.getElementById("scan-result");
  var botonIniciarCamara = document.getElementById("start-camera");
  var escaner = null;

  if (!formularioStock || !botonIniciarCamara) {
    return;
  }

  botonIniciarCamara.addEventListener("click", function () {
    if (typeof Html5Qrcode === "undefined") {
      resultadoEscaneo.textContent = "El lector aún no está disponible.";
      return;
    }

    if (!escaner) {
      escaner = new Html5Qrcode("reader");
    }

    escaner
      .start(
        { facingMode: "environment" },
        { fps: 10, qrbox: 250 },
        function (textoDecodificado) {
          campoCodigoBarras.value = textoDecodificado;
          resultadoEscaneo.textContent =
            "Código detectado: " + textoDecodificado;
        }
      )
      .then(function () {
        botonIniciarCamara.disabled = true;
      })
      .catch(function () {
        resultadoEscaneo.textContent = "No se pudo acceder a la cámara.";
      });
  });

  formularioStock.addEventListener("submit", function (evento) {
    evento.preventDefault();
    resultadoEscaneo.textContent = "Enviando…";

    var tokenInput = formularioStock.querySelector('input[name="_token"]');
    var selectorTipo = formularioStock.querySelector('select[name="type"]');
    var campoCantidad = formularioStock.querySelector(
      'input[name="quantity"]'
    );

    var cabecerasEnvio = {
      "Content-Type": "application/json",
      Accept: "application/json",
    };

    if (tokenInput) {
      cabecerasEnvio["X-CSRF-TOKEN"] = tokenInput.value;
    }

    fetch(formularioStock.action, {
      method: "POST",
      headers: cabecerasEnvio,
      body: JSON.stringify({
        barcode: campoCodigoBarras.value,
        type: selectorTipo.value,
        quantity: campoCantidad.value,
      }),
    })
      .then(function (respuesta) {
        return respuesta.json().then(function (datos) {
          if (respuesta.ok) {
            if (datos.message) {
              resultadoEscaneo.textContent = datos.message;
            } else {
              resultadoEscaneo.textContent = "Movimiento aplicado.";
            }
          } else {
            if (datos.message) {
              resultadoEscaneo.textContent = datos.message;
            } else {
              resultadoEscaneo.textContent = "Revisa los datos.";
            }
          }
        });
      })
      .catch(function () {
        resultadoEscaneo.textContent =
          "No se pudo conectar con el servidor.";
      });
  });
}

/* Inicializar escáner cuando el DOM esté listo */
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", inicializarEscaner);
} else {
  inicializarEscaner();
}
