const MENSAJE_BIENVENIDA =
  "Hola. Soy el asistente de CodeTechMarket con Gemini. Pregúntame por productos en stock, precios o envíos.";

const MENSAJE_ERROR_FLUJO =
  "No pude recibir la respuesta en tiempo real. Intenta de nuevo en unos segundos.";

function obtenerReferenciasChat(raiz) {
  return {
    raiz: raiz,
    urlFlujo: raiz.dataset.chatStream || "",
    urlReiniciar: raiz.dataset.chatReset || "",
    botonAlternar: raiz.querySelector("[data-chat-alternar]"),
    panel: raiz.querySelector("[data-chat-panel]"),
    botonCerrar: raiz.querySelector("[data-chat-cerrar]"),
    botonLimpiar: raiz.querySelector("[data-chat-limpiar]"),
    listaMensajes: raiz.querySelector("[data-chat-mensajes]"),
    contenedorSugerencias: raiz.querySelector("[data-chat-sugerencias]"),
    formulario: raiz.querySelector("[data-chat-formulario]"),
    campoEntrada: raiz.querySelector("[data-chat-entrada]"),
    botonEnviar: raiz.querySelector("[data-chat-enviar]"),
  };
}

function referenciasCompletas(referencias) {
  return Boolean(
    referencias.urlFlujo &&
      referencias.botonAlternar &&
      referencias.panel &&
      referencias.listaMensajes &&
      referencias.formulario &&
      referencias.campoEntrada &&
      referencias.botonEnviar
  );
}

const ETIQUETAS_AUTOR = {
  asistente: "Asistente",
  cliente: "Tú",
};

const CLASES_AUTOR = {
  asistente: "chat-mensaje--asistente",
  cliente: "chat-mensaje--cliente",
};

function obtenerHoraActual() {
  const ahora = new Date();
  const horas = String(ahora.getHours()).padStart(2, "0");
  const minutos = String(ahora.getMinutes()).padStart(2, "0");

  return horas + ":" + minutos;
}

function crearCabeceraMensaje(autor) {
  const cabecera = document.createElement("div");
  cabecera.className = "chat-mensaje__meta";

  const etiqueta = document.createElement("span");
  etiqueta.textContent = ETIQUETAS_AUTOR[autor] || ETIQUETAS_AUTOR.asistente;

  const hora = document.createElement("span");
  hora.textContent = obtenerHoraActual();

  cabecera.appendChild(etiqueta);
  cabecera.appendChild(hora);

  return cabecera;
}

function crearNodoMensaje(autor, texto) {
  const articulo = document.createElement("article");
  const claseAutor = CLASES_AUTOR[autor] || CLASES_AUTOR.asistente;
  articulo.className = "chat-mensaje " + claseAutor;

  const parrafo = document.createElement("p");
  parrafo.className = "chat-mensaje__texto";
  parrafo.textContent = texto;

  articulo.appendChild(crearCabeceraMensaje(autor));
  articulo.appendChild(parrafo);

  return {
    articulo: articulo,
    parrafo: parrafo,
  };
}

function crearNodoIndicadorEscritura() {
  const articulo = document.createElement("article");
  articulo.className = "chat-mensaje chat-mensaje--asistente";
  articulo.setAttribute("aria-label", "El asistente está escribiendo");

  const indicador = document.createElement("div");
  indicador.className = "chat-indicador-escritura";

  for (let indice = 0; indice < 3; indice++) {
    indicador.appendChild(document.createElement("span"));
  }

  articulo.appendChild(crearCabeceraMensaje("asistente"));
  articulo.appendChild(indicador);

  return articulo;
}

function parsearJsonSeguro(datoCrudo) {
  if (typeof datoCrudo !== "string" || datoCrudo === "") {
    return null;
  }

  try {
    return JSON.parse(datoCrudo);
  } catch (errorParseo) {
    return null;
  }
}

function extraerDeltaPrism(datoCrudo) {
  const datos = parsearJsonSeguro(datoCrudo);

  if (datos && typeof datos.delta === "string") {
    return datos.delta;
  }

  return "";
}

function extraerMensajeErrorPrism(datoCrudo) {
  const datos = parsearJsonSeguro(datoCrudo);

  if (datos && typeof datos.message === "string" && datos.message !== "") {
    return datos.message;
  }

  return MENSAJE_ERROR_FLUJO;
}

function conectarFlujoPrism(urlFlujo, manejadores) {
  const fuenteEventos = new window.EventSource(urlFlujo);
  let finalizado = false;

  function cerrar() {
    if (finalizado) {
      return;
    }

    finalizado = true;
    fuenteEventos.close();
  }

  fuenteEventos.addEventListener("text_delta", function (evento) {
    if (typeof manejadores.alRecibirDelta === "function") {
      manejadores.alRecibirDelta(extraerDeltaPrism(evento.data));
    }
  });

  fuenteEventos.addEventListener("stream_end", function () {
    cerrar();
    if (typeof manejadores.alCompletar === "function") {
      manejadores.alCompletar();
    }
  });

  fuenteEventos.addEventListener("error", function (evento) {
    if (finalizado) {
      return;
    }

    cerrar();
    if (typeof manejadores.alError === "function") {
      manejadores.alError(extraerMensajeErrorPrism(evento.data));
    }
  });

  return cerrar;
}

function construirUrlConsulta(urlBase, consulta) {
  const url = new URL(urlBase, window.location.origin);
  url.searchParams.set("mensaje", consulta);

  return url.toString();
}

function obtenerTokenCsrf() {
  const etiquetaMeta = document.querySelector('meta[name="csrf-token"]');

  if (etiquetaMeta) {
    return etiquetaMeta.content;
  }

  return "";
}

function limpiarHistorialServidor(urlReiniciar) {
  if (!urlReiniciar) {
    return;
  }

  const cabeceras = {
    Accept: "application/json",
  };
  const token = obtenerTokenCsrf();

  if (token) {
    cabeceras["X-CSRF-TOKEN"] = token;
  }

  window.fetch(urlReiniciar, {
    method: "POST",
    headers: cabeceras,
  }).catch(function () {
    // El reinicio visual local continúa aunque falle la red.
  });
}

function desplazarAlFinal(listaMensajes) {
  listaMensajes.scrollTop = listaMensajes.scrollHeight;
}

function ajustarAlturaEntrada(campoEntrada) {
  campoEntrada.style.height = "auto";
  campoEntrada.style.height = Math.min(campoEntrada.scrollHeight, 104) + "px";
}

function actualizarEstadoEnviar(referencias, estaEscribiendo) {
  const tieneTexto = referencias.campoEntrada.value.trim().length > 0;
  referencias.botonEnviar.disabled = !tieneTexto || estaEscribiendo;
}

function actualizarVisibilidadLimpiar(referencias, cantidadMensajesUsuario) {
  if (!referencias.botonLimpiar) {
    return;
  }

  referencias.botonLimpiar.hidden = cantidadMensajesUsuario === 0;
}

function actualizarVisibilidadSugerencias(referencias, cantidadMensajesUsuario) {
  if (!referencias.contenedorSugerencias) {
    return;
  }

  referencias.contenedorSugerencias.hidden = cantidadMensajesUsuario > 0;
}

function hayModalSuperiorAbierto() {
  const dialogoConfirmacion = document.getElementById("confirm-dialog");
  const simuladorCompra = document.getElementById("checkout-simulator");
  const panelCarrito = document.getElementById("cart-drawer");

  const confirmacionAbierta =
    Boolean(dialogoConfirmacion) && !dialogoConfirmacion.hidden;
  const simuladorAbierto = Boolean(simuladorCompra) && !simuladorCompra.hidden;
  const carritoAbierto =
    Boolean(panelCarrito) && panelCarrito.classList.contains("is-open");

  return confirmacionAbierta || simuladorAbierto || carritoAbierto;
}

export function inicializarBurbujaChat() {
  const raiz = document.querySelector("[data-chat-raiz]");
  if (!raiz) {
    return;
  }

  const referencias = obtenerReferenciasChat(raiz);
  if (!referenciasCompletas(referencias)) {
    return;
  }

  const estadoChat = {
    estaAbierto: false,
    estaEscribiendo: false,
    cantidadMensajesUsuario: 0,
    cerrarFlujoActivo: null,
    nodoEscritura: null,
    parrafoRespuestaActiva: null,
  };

  function agregarMensaje(autor, texto) {
    const nodo = crearNodoMensaje(autor, texto);
    referencias.listaMensajes.appendChild(nodo.articulo);
    desplazarAlFinal(referencias.listaMensajes);

    return nodo;
  }

  function ocultarIndicadorEscritura() {
    if (estadoChat.nodoEscritura && estadoChat.nodoEscritura.parentNode) {
      estadoChat.nodoEscritura.parentNode.removeChild(estadoChat.nodoEscritura);
    }
    estadoChat.nodoEscritura = null;
  }

  function mostrarIndicadorEscritura() {
    ocultarIndicadorEscritura();
    estadoChat.nodoEscritura = crearNodoIndicadorEscritura();
    referencias.listaMensajes.appendChild(estadoChat.nodoEscritura);
    desplazarAlFinal(referencias.listaMensajes);
  }

  function cancelarFlujoPendiente() {
    if (typeof estadoChat.cerrarFlujoActivo === "function") {
      estadoChat.cerrarFlujoActivo();
      estadoChat.cerrarFlujoActivo = null;
    }
    estadoChat.estaEscribiendo = false;
    estadoChat.parrafoRespuestaActiva = null;
    ocultarIndicadorEscritura();
  }

  function sincronizarControles() {
    actualizarEstadoEnviar(referencias, estadoChat.estaEscribiendo);
    actualizarVisibilidadLimpiar(referencias, estadoChat.cantidadMensajesUsuario);
    actualizarVisibilidadSugerencias(
      referencias,
      estadoChat.cantidadMensajesUsuario
    );
  }

  function abrirPanel() {
    estadoChat.estaAbierto = true;
    referencias.panel.hidden = false;
    referencias.botonAlternar.setAttribute("aria-expanded", "true");
    window.setTimeout(function () {
      referencias.campoEntrada.focus();
    }, 40);
  }

  function cerrarPanel() {
    if (!estadoChat.estaAbierto) {
      return;
    }

    estadoChat.estaAbierto = false;
    referencias.panel.hidden = true;
    referencias.botonAlternar.setAttribute("aria-expanded", "false");
    referencias.botonAlternar.focus();
  }

  function alternarPanel() {
    if (estadoChat.estaAbierto) {
      cerrarPanel();
      return;
    }

    abrirPanel();
  }

  function mostrarBienvenidaInicial() {
    referencias.listaMensajes.textContent = "";
    estadoChat.cantidadMensajesUsuario = 0;
    agregarMensaje("asistente", MENSAJE_BIENVENIDA);
    sincronizarControles();
  }

  function reiniciarConversacion() {
    cancelarFlujoPendiente();
    limpiarHistorialServidor(referencias.urlReiniciar);
    mostrarBienvenidaInicial();
    referencias.campoEntrada.focus();
  }

  function agregarFragmentoAsistente(fragmento) {
    if (!fragmento) {
      return;
    }

    if (!estadoChat.parrafoRespuestaActiva) {
      ocultarIndicadorEscritura();
      const nodoRespuesta = agregarMensaje("asistente", "");
      estadoChat.parrafoRespuestaActiva = nodoRespuesta.parrafo;
    }

    estadoChat.parrafoRespuestaActiva.textContent += fragmento;
    desplazarAlFinal(referencias.listaMensajes);
  }

  function finalizarFlujo(mensajeError) {
    estadoChat.cerrarFlujoActivo = null;
    estadoChat.estaEscribiendo = false;
    ocultarIndicadorEscritura();

    if (mensajeError && !estadoChat.parrafoRespuestaActiva) {
      agregarMensaje("asistente", mensajeError);
    }

    estadoChat.parrafoRespuestaActiva = null;
    sincronizarControles();
  }

  function iniciarFlujoRespuesta(consultaLimpia) {
    const urlConsulta = construirUrlConsulta(referencias.urlFlujo, consultaLimpia);

    estadoChat.cerrarFlujoActivo = conectarFlujoPrism(urlConsulta, {
      alRecibirDelta: agregarFragmentoAsistente,
      alCompletar: function () {
        finalizarFlujo("");
      },
      alError: function (mensajeError) {
        finalizarFlujo(mensajeError);
      },
    });
  }

  function enviarConsulta(textoConsulta) {
    const consultaLimpia = textoConsulta.trim();
    if (!consultaLimpia || estadoChat.estaEscribiendo) {
      return;
    }

    estadoChat.cantidadMensajesUsuario += 1;
    agregarMensaje("cliente", consultaLimpia);

    referencias.campoEntrada.value = "";
    ajustarAlturaEntrada(referencias.campoEntrada);

    estadoChat.estaEscribiendo = true;
    estadoChat.parrafoRespuestaActiva = null;
    sincronizarControles();
    mostrarIndicadorEscritura();
    iniciarFlujoRespuesta(consultaLimpia);
  }

  function manejarTecladoEntrada(evento) {
    if (evento.key !== "Enter" || evento.shiftKey) {
      return;
    }

    evento.preventDefault();
    enviarConsulta(referencias.campoEntrada.value);
  }

  function manejarClickSugerencia(evento) {
    const botonSugerencia = evento.target.closest("[data-chat-sugerencia]");
    if (!botonSugerencia) {
      return;
    }

    const textoSugerencia = botonSugerencia.dataset.chatSugerencia || "";
    enviarConsulta(textoSugerencia);
  }

  function manejarEscapeGlobal(evento) {
    if (evento.key !== "Escape" || !estadoChat.estaAbierto) {
      return;
    }

    if (hayModalSuperiorAbierto()) {
      return;
    }

    cerrarPanel();
  }

  referencias.botonAlternar.addEventListener("click", alternarPanel);

  if (referencias.botonCerrar) {
    referencias.botonCerrar.addEventListener("click", cerrarPanel);
  }

  if (referencias.botonLimpiar) {
    referencias.botonLimpiar.addEventListener("click", reiniciarConversacion);
  }

  if (referencias.contenedorSugerencias) {
    referencias.contenedorSugerencias.addEventListener(
      "click",
      manejarClickSugerencia
    );
  }

  referencias.campoEntrada.addEventListener("input", function () {
    ajustarAlturaEntrada(referencias.campoEntrada);
    actualizarEstadoEnviar(referencias, estadoChat.estaEscribiendo);
  });

  referencias.campoEntrada.addEventListener("keydown", manejarTecladoEntrada);

  referencias.formulario.addEventListener("submit", function (evento) {
    evento.preventDefault();
    enviarConsulta(referencias.campoEntrada.value);
  });

  document.addEventListener("keydown", manejarEscapeGlobal);

  mostrarBienvenidaInicial();
}
