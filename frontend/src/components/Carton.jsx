import Cancion from './Cancion.jsx';

export default function Carton({ carton, estado, onMarcar, cargando }) {
  const partidaActiva = estado === 'active';

  return (
    <div className="carton-grid" role="grid" aria-label="Cartón de bingo 3 por 3">
      {carton.map((casilla) => (
        <Cancion
          key={casilla.posicion}
          casilla={casilla}
          partidaActiva={partidaActiva}
          onMarcar={onMarcar}
          cargando={cargando}
        />
      ))}
    </div>
  );
}
