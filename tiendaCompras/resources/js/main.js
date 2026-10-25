"use strict";

/**
 * main.js — Archivo principal de JavaScript de la tienda AZUL.
 *
 * Los datos del catálogo y las sucursales los aporta Laravel en el DOM
 * (elementos [data-product] y .branch-card). El carrito vive en el backend
 * (tabla carts) y este script se encarga de sincronizarlo con /carrito en
 * cada cambio, además de los filtros y la búsqueda.
 *
 * También contiene la lógica del escáner de inventario (html5-qrcode).
 */

/* ======================================================================
   0. CONFIGURACIÓN DE APARIENCIA (Flux)
   ====================================================================== */

try {
  if (typeof window !== "undefined" && window.localStorage) {
    if (!window.localStorage.getItem("flux.appearance")) {
      window.localStorage.setItem("flux.appearance", "dark");
    }
  }
} catch (errorAlmacenamiento) {
  // Ignorar en caso de restricciones de almacenamiento local
}

/* ======================================================================
   1. CARRITO Y CATÁLOGO (storefront)
   ====================================================================== */

var carrito = new Map();
var elementosServidor = new Map();
var totalServidor = 0;
var categoriaActiva = null;

var catalogo = new Map();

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

/**
 * Petición JSON contra el backend; devuelve { exito, datos }.
 */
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

function hidratarCatalogo() {
  var tarjetas = document.querySelectorAll("[data-product-id]");

  for (var i = 0; i < tarjetas.length; i++) {
    var tarjeta = tarjetas[i];
    var idProducto = Number(tarjeta.dataset.productId);

    catalogo.set(idProducto, {
      id: idProducto,
      nombre: tarjeta.dataset.productName,
      precio: Number(tarjeta.dataset.productPrice),
      categoria: tarjeta.dataset.productCategory,
    });
  }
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
  var total = totalArticulosCarrito();
  insigniaCarrito.textContent = String(total);

  if (total > 0) {
    insigniaCarrito.classList.add("is-visible");
  } else {
    insigniaCarrito.classList.remove("is-visible");
  }
}

function renderizarArticulosCarrito() {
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

    fragmentos.push(
      '<article class="cart-item">' +
        '<div class="cart-item__thumb">' +
        '<svg class="icon--md" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="7" width="14" height="12" rx="2"/><path d="M9 7V5h6v2"/></svg>' +
        "</div>" +
        '<div class="cart-item__info">' +
        '<p class="cart-item__name">' +
        producto.nombre +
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
        producto.nombre +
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
  etiquetaTotalCarrito.textContent = formatearPrecio(totalServidor);
  botonFinalizarCompra.disabled = carrito.size === 0;
}

function animarInsigniaCarrito() {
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

/**
 * Reemplaza ":productId" en las URLs parametrizadas.
 */
function urlParaProducto(plantilla, idProducto) {
  if (!plantilla) {
    return null;
  }
  return plantilla.replace(":productId", String(idProducto));
}

/**
 * Refleja en pantalla la respuesta del backend.
 */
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

/**
 * Envía un cambio al backend; mientras responde el estado local queda
 * pintado y, si falla, se revierte a lo que tenía antes.
 */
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
      if (resultado.datos && resultado.datos.message) {
        mensajeError = resultado.datos.message;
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

function abrirCarrito() {
  panelCarrito.classList.add("is-open");
  fondoCarrito.classList.add("is-open");
  document.body.style.overflow = "hidden";
}

function cerrarCarrito() {
  panelCarrito.classList.remove("is-open");
  fondoCarrito.classList.remove("is-open");
  document.body.style.overflow = "";
}

function finalizarCompra() {
  var campoNombre = document.getElementById("checkout-name");
  var campoCorreo = document.getElementById("checkout-email");

  var nombre = "";
  if (campoNombre) {
    nombre = campoNombre.value.trim();
  }

  var correo = "";
  if (campoCorreo) {
    correo = campoCorreo.value.trim();
  }

  var textoOriginal = botonFinalizarCompra.textContent;

  botonFinalizarCompra.disabled = true;
  botonFinalizarCompra.textContent = "Procesando…";

  solicitarJson("post", puntosDeAcceso.finalizarCompra, {
    customer_name: nombre,
    customer_email: correo,
  }).then(function (resultado) {
    botonFinalizarCompra.disabled = false;
    botonFinalizarCompra.textContent = textoOriginal;

    if (!resultado.exito) {
      var datos = resultado.datos;
      if (!datos) {
        datos = {};
      }

      var primerMensaje = null;

      if (datos.errors) {
        var claves = Object.keys(datos.errors);
        if (claves.length > 0) {
          var primeraLista = datos.errors[claves[0]];
          if (primeraLista && primeraLista.length > 0) {
            primerMensaje = primeraLista[0];
          }
        }
      }

      if (!primerMensaje) {
        if (datos.message) {
          primerMensaje = datos.message;
        }
      }

      if (!primerMensaje) {
        primerMensaje = "No se pudo completar la compra.";
      }

      mostrarErrorCarrito(primerMensaje);
      return;
    }

    var redireccion = "/";
    if (resultado.datos && resultado.datos.redirect) {
      redireccion = resultado.datos.redirect;
    }
    window.location.assign(redireccion);
  });
}

function vincularEventos() {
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
      aplicarFiltros();
    });
  }

  if (campoBusqueda) {
    campoBusqueda.addEventListener("input", function () {
      categoriaActiva = null;
      marcarChipActivo("");
      aplicarFiltros();
    });
  }

  if (rejillaProductos) {
    rejillaProductos.addEventListener("click", function (evento) {
      var boton = evento.target.closest("[data-add-to-cart]");
      if (boton) {
        agregarAlCarrito(Number(boton.dataset.addToCart));
      }
    });
  }

  if (!botonCarrito) {
    return;
  }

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

  botonCarrito.addEventListener("click", abrirCarrito);
  botonCerrarCarrito.addEventListener("click", cerrarCarrito);
  fondoCarrito.addEventListener("click", cerrarCarrito);

  document.addEventListener("keydown", function (evento) {
    if (evento.key === "Escape") {
      cerrarCarrito();
    }
  });

  botonFinalizarCompra.addEventListener("click", function () {
    finalizarCompra();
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

/* Inicialización del catálogo y carrito */
hidratarCatalogo();
marcarChipActivo("");
actualizarContadorCatalogo();

if (botonCarrito) {
  refrescarVistasCarrito();
  vincularEventos();
  cargarCarritoRemoto();
}

/* ======================================================================
   2. ESCÁNER DE INVENTARIO (panel admin)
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
