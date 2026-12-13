export default function Cancion({ casilla, partidaActiva, onMarcar, cargando }) {
  const marcada = Boolean(casilla.marcada);

  return (
    <div className={`casilla ${marcada ? 'marcada' : ''}`}>
      <div>
        <strong>{casilla.title}</strong>
        <div>{casilla.artist}</div>
        <div>
          <span className="etiqueta">{casilla.emotion_slug}</span>{' '}
          <small>{casilla.theme_slug}</small>
        </div>
      </div>

      <div>
        {marcada ? (
          <span aria-label="Casilla marcada">Marcada</span>
        ) : partidaActiva ? (
          <button
            type="button"
            disabled={cargando}
            onClick={() => onMarcar(casilla.posicion)}
          >
            Marcar
          </button>
        ) : (
          <span>Sin marcar</span>
        )}
      </div>
    </div>
  );
}
