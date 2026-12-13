/**
 * Cliente HTTP centralizado para comunicarse con la API PHP.
 */

let csrfTokenActual = null;

export function establecerCsrfToken(token) {
  csrfTokenActual = token || null;
}

async function pedirJson(url, opciones = {}) {
  const cabeceras = {
    Accept: 'application/json',
    ...(opciones.headers || {}),
  };

  if (opciones.body && !cabeceras['Content-Type']) {
    cabeceras['Content-Type'] = 'application/json';
  }
  if (csrfTokenActual) {
    cabeceras['X-CSRF-Token'] = csrfTokenActual;
  }

  const respuesta = await fetch(url, {
    credentials: 'include',
    ...opciones,
    headers: cabeceras,
  });

  const datos = await respuesta.json().catch(() => null);

  if (!respuesta.ok || !datos || datos.ok === false) {
    const error = new Error(datos?.error?.message || `Error HTTP ${respuesta.status}`);
    error.status = respuesta.status;
    error.code = datos?.error?.code || 'ERROR_HTTP';
    throw error;
  }

  return datos.data;
}

export function obtenerCatalogo() {
  return pedirJson('/api/catalogo.php');
}

export function comprobarDisponibilidad(payload) {
  return pedirJson('/api/disponibilidad.php', {
    method: 'POST',
    body: JSON.stringify(payload),
  });
}

export function obtenerSesion() {
  return pedirJson('/api/session.php');
}

export function registrarUsuario(nombre, email, password) {
  return pedirJson('/api/register.php', {
    method: 'POST',
    body: JSON.stringify({ nombre, email, password }),
  });
}

export function iniciarSesion(email, password) {
  return pedirJson('/api/login.php', {
    method: 'POST',
    body: JSON.stringify({ email, password }),
  });
}

export function cerrarSesion() {
  return pedirJson('/api/logout.php', {
    method: 'POST',
    body: JSON.stringify({}),
  });
}

export function crearPartida(payload) {
  return pedirJson('/api/partidas/crear.php', {
    method: 'POST',
    body: JSON.stringify(payload),
  });
}

export function listarPartidas() {
  return pedirJson('/api/partidas/listar.php');
}

export function leerPartida(id) {
  return pedirJson(`/api/partidas/leer.php?id=${encodeURIComponent(id)}`);
}

export function avanzarSorteo(partidaId, version) {
  return pedirJson('/api/partidas/avanzar.php', {
    method: 'POST',
    body: JSON.stringify({ partida_id: partidaId, version }),
  });
}

export function marcarCasilla(partidaId, posicion, version) {
  return pedirJson('/api/partidas/marcar.php', {
    method: 'POST',
    body: JSON.stringify({ partida_id: partidaId, posicion, version }),
  });
}
