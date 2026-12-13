import { useEffect, useState } from 'react';
import {
  avanzarSorteo,
  cerrarSesion,
  comprobarDisponibilidad,
  crearPartida,
  establecerCsrfToken,
  iniciarSesion,
  leerPartida,
  listarPartidas,
  marcarCasilla,
  obtenerCatalogo,
  obtenerSesion,
  registrarUsuario,
} from './lib/api.js';
import SelectorEmocion from './components/SelectorEmocion.jsx';
import Carton from './components/Carton.jsx';
import ReproductorAudio from './components/ReproductorAudio.jsx';

const COLORES_EMOCION = {
  calma: { acento: '#0284c7', suave: '#e0f2fe' },
  energia: { acento: '#ea580c', suave: '#ffedd5' },
  alegria: { acento: '#ca8a04', suave: '#fef9c3' },
  nostalgia: { acento: '#7c3aed', suave: '#ede9fe' },
};

export default function App() {
  const [catalogo, setCatalogo] = useState([]);
  const [usuario, setUsuario] = useState(null);
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState('');
  const [mensaje, setMensaje] = useState('');

  // Formularios de acceso
  const [nombre, setNombre] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');

  // Selector de emociones
  const [modo, setModo] = useState('simple');
  const [emocion1, setEmocion1] = useState('calma');
  const [emocion2, setEmocion2] = useState('energia');
  const [tema, setTema] = useState('');

  // Partida e historial
  const [partida, setPartida] = useState(null);
  const [historial, setHistorial] = useState([]);

  useEffect(() => {
    async function inicializar() {
      try {
        const [datosCatalogo, datosSesion] = await Promise.all([
          obtenerCatalogo(),
          obtenerSesion(),
        ]);
        setCatalogo(datosCatalogo);
        if (datosSesion.authenticated) {
          setUsuario(datosSesion.user);
          establecerCsrfToken(datosSesion.csrf_token);
          const lista = await listarPartidas();
          setHistorial(lista);
        }
      } catch (e) {
        setError(e.message);
      } finally {
        setCargando(false);
      }
    }
    inicializar();
  }, []);

  // Aplicar color de la emoción seleccionada
  useEffect(() => {
    const colores = COLORES_EMOCION[emocion1] || { acento: '#1d4ed8', suave: '#dbeafe' };
    document.documentElement.style.setProperty('--color-acento', colores.acento);
    document.documentElement.style.setProperty('--color-acento-suave', colores.suave);
  }, [emocion1]);

  async function manejarLogin(e) {
    e.preventDefault();
    setError('');
    setMensaje('');
    try {
      const res = await iniciarSesion(email, password);
      setUsuario(res.user);
      establecerCsrfToken(res.csrf_token);
      setHistorial(await listarPartidas());
      setMensaje('Sesión iniciada correctamente.');
    } catch (e) {
      setError(e.message);
    }
  }

  async function manejarRegistro(e) {
    e.preventDefault();
    setError('');
    setMensaje('');
    try {
      const res = await registrarUsuario(nombre, email, password);
      setUsuario(res.user);
      establecerCsrfToken(res.csrf_token);
      setHistorial(await listarPartidas());
      setMensaje('Cuenta registrada correctamente.');
    } catch (e) {
      setError(e.message);
    }
  }

  async function manejarLogout() {
    setError('');
    setMensaje('');
    try {
      await cerrarSesion();
      setUsuario(null);
      establecerCsrfToken(null);
      setPartida(null);
      setHistorial([]);
      setMensaje('Sesión cerrada.');
    } catch (e) {
      setError(e.message);
    }
  }

  async function manejarComprobar() {
    setError('');
    setMensaje('');
    const emociones = modo === 'mix' ? [emocion1, emocion2] : [emocion1];
    const themes = tema ? [tema] : [];
    try {
      const res = await comprobarDisponibilidad({ mode: modo, emotions: emociones, themes });
      setMensaje(`${res.mensaje} (${res.disponibles} canciones disponibles).`);
    } catch (e) {
      setError(e.message);
    }
  }

  async function manejarCrearPartida() {
    if (!usuario) {
      setError('Inicia sesión para crear y guardar una partida.');
      return;
    }
    setError('');
    setMensaje('');
    const emociones = modo === 'mix' ? [emocion1, emocion2] : [emocion1];
    const temas = tema ? [tema] : [];
    const request_id = `${Date.now()}-${Math.random().toString(16).slice(2)}`;

    try {
      const nueva = await crearPartida({ modo, emociones, temas, request_id });
      setPartida(nueva);
      setHistorial(await listarPartidas());
      setMensaje(`Partida #${nueva.id} creada.`);
    } catch (e) {
      setError(e.message);
    }
  }

  async function manejarAvanzar() {
    if (!partida) return;
    setError('');
    setMensaje('');
    try {
      const actualizada = await avanzarSorteo(partida.id, partida.version);
      setPartida(actualizada);
    } catch (e) {
      if (e.status === 409) {
        const recargada = await leerPartida(partida.id);
        setPartida(recargada);
      }
      setError(e.message);
    }
  }

  async function manejarMarcar(posicion) {
    if (!partida) return;
    setError('');
    setMensaje('');
    try {
      const actualizada = await marcarCasilla(partida.id, posicion, partida.version);
      setPartida(actualizada);
      if (actualizada.bingo) {
        setMensaje('¡BINGO! Has completado las 9 casillas.');
      } else if (actualizada.linea) {
        setMensaje('¡LÍNEA! Has completado una fila horizontal.');
      }
    } catch (e) {
      if (e.status === 409) {
        const recargada = await leerPartida(partida.id);
        setPartida(recargada);
      }
      setError(e.message);
    }
  }

  async function manejarAbrirPartida(id) {
    setError('');
    setMensaje('');
    try {
      const cargada = await leerPartida(id);
      setPartida(cargada);
    } catch (e) {
      setError(e.message);
    }
  }

  if (cargando) {
    return <div className="contenedor">Cargando Bingo Musical...</div>;
  }

  return (
    <div className="contenedor">
      <header className="panel cabecera">
        <div>
          <h1 style={{ margin: 0 }}>Bingo Musical</h1>
          <small>Catálogo activo: {catalogo.length} canciones</small>
        </div>
        {usuario && (
          <div className="fila">
            <span>
              <strong>{usuario.nombre}</strong> ({usuario.email})
            </span>
            <button type="button" className="secundario" onClick={manejarLogout}>
              Cerrar sesión
            </button>
          </div>
        )}
      </header>

      {error && (
        <div className="alerta-error" role="alert">
          {error}
        </div>
      )}
      {mensaje && (
        <div className="alerta-ok" role="status">
          {mensaje}
        </div>
      )}

      {!usuario && (
        <section className="panel">
          <h2>Acceso de participante</h2>
          <form onSubmit={manejarLogin} className="fila" style={{ marginBottom: '0.75rem' }}>
            <input
              type="email"
              placeholder="Correo"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              required
            />
            <input
              type="password"
              placeholder="Contraseña"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
            />
            <button type="submit">Entrar</button>
          </form>

          <form onSubmit={manejarRegistro} className="fila">
            <input
              type="text"
              placeholder="Nombre (para registro)"
              value={nombre}
              onChange={(e) => setNombre(e.target.value)}
            />
            <button type="button" className="secundario" onClick={manejarRegistro}>
              Crear cuenta nueva
            </button>
          </form>
        </section>
      )}

      <SelectorEmocion
        catalogo={catalogo}
        modo={modo}
        onCambiarModo={setModo}
        emocion1={emocion1}
        onCambiarEmocion1={setEmocion1}
        emocion2={emocion2}
        onCambiarEmocion2={setEmocion2}
        tema={tema}
        onCambiarTema={setTema}
        onComprobar={manejarComprobar}
        onCrear={manejarCrearPartida}
        cargando={cargando}
      />

      {partida && (
        <section className="panel">
          <div className="cabecera">
            <h2 style={{ margin: 0 }}>
              Partida #{partida.id} ({partida.modo})
            </h2>
            <div className="fila">
              <span className="etiqueta">Estado: {partida.estado}</span>
              <span className="etiqueta">
                Ronda: {partida.ronda} / {partida.total_sorteo}
              </span>
              {partida.linea && <span className="etiqueta premio">LÍNEA</span>}
              {partida.bingo && <span className="etiqueta premio">BINGO</span>}
            </div>
          </div>

          <p>
            Emociones:{' '}
            {partida.emociones.map((emo) => (
              <span key={emo} className="etiqueta" style={{ marginRight: '0.4rem' }}>
                {emo}
              </span>
            ))}
          </p>

          {partida.estado === 'active' && (
            <button type="button" onClick={manejarAvanzar}>
              Avanzar sorteo
            </button>
          )}

          <ReproductorAudio cancion={partida.cancion_actual} />

          <Carton
            carton={partida.carton}
            estado={partida.estado}
            onMarcar={manejarMarcar}
            cargando={cargando}
          />
        </section>
      )}

      {usuario && (
        <section className="panel">
          <h2>Historial de partidas</h2>
          {historial.length === 0 ? (
            <p>Todavía no tienes partidas guardadas.</p>
          ) : (
            <ul>
              {historial.map((h) => (
                <li key={h.id} style={{ marginBottom: '0.35rem' }}>
                  <button
                    type="button"
                    className="secundario"
                    onClick={() => manejarAbrirPartida(h.id)}
                  >
                    Abrir #{h.id}
                  </button>{' '}
                  Modo {h.modo} · Estado: {h.estado} · Ronda {h.ronda}{' '}
                  {h.linea ? '· LÍNEA' : ''} {h.bingo ? '· BINGO' : ''}
                </li>
              ))}
            </ul>
          )}
        </section>
      )}
    </div>
  );
}
