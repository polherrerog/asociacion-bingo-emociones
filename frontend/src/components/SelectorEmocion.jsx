const LAS_12_EMOCIONES = [
  { slug: 'calma', nombre: 'Calma' },
  { slug: 'energia', nombre: 'Energía' },
  { slug: 'alegria', nombre: 'Alegría' },
  { slug: 'nostalgia', nombre: 'Nostalgia' },
  { slug: 'melancolia', nombre: 'Melancolía' },
  { slug: 'euforia', nombre: 'Euforia' },
  { slug: 'misterio', nombre: 'Misterio' },
  { slug: 'ternura', nombre: 'Ternura' },
  { slug: 'tension', nombre: 'Tensión' },
  { slug: 'esperanza', nombre: 'Esperanza' },
  { slug: 'rebeldia', nombre: 'Rebeldía' },
  { slug: 'gratitud', nombre: 'Gratitud' },
];

export default function SelectorEmocion({
  catalogo,
  modo,
  onCambiarModo,
  emocion1,
  onCambiarEmocion1,
  emocion2,
  onCambiarEmocion2,
  tema,
  onCambiarTema,
  onComprobar,
  onCrear,
  cargando,
}) {
  // Contamos cuántas canciones activas hay por emoción (y tema si se filtra)
  const conteo = {};
  const temasDisponibles = new Set();

  for (const c of catalogo) {
    temasDisponibles.add(c.theme_slug);
    if (tema && c.theme_slug !== tema) continue;
    conteo[c.emotion_slug] = (conteo[c.emotion_slug] || 0) + 1;
  }

  const minimoNecesario = modo === 'simple' ? 9 : 4;

  return (
    <div className="panel">
      <h2>Configurar partida</h2>

      <div className="fila" style={{ marginBottom: '0.75rem' }}>
        <label>
          Modo:{' '}
          <select value={modo} onChange={(e) => onCambiarModo(e.target.value)}>
            <option value="simple">Simple (1 emoción)</option>
            <option value="mix">Mix (2 emociones: 5 + 4)</option>
          </select>
        </label>

        <label>
          Tema:{' '}
          <select value={tema} onChange={(e) => onCambiarTema(e.target.value)}>
            <option value="">Todos los temas</option>
            {[...temasDisponibles].sort().map((t) => (
              <option key={t} value={t}>
                {t}
              </option>
            ))}
          </select>
        </label>
      </div>

      <div className="fila" style={{ marginBottom: '0.75rem' }}>
        <label>
          Emoción 1:{' '}
          <select value={emocion1} onChange={(e) => onCambiarEmocion1(e.target.value)}>
            {LAS_12_EMOCIONES.map((emo) => {
              const cantidad = conteo[emo.slug] || 0;
              const deshabilitada = cantidad < minimoNecesario;
              return (
                <option key={emo.slug} value={emo.slug} disabled={deshabilitada}>
                  {emo.nombre} ({cantidad}) {deshabilitada ? '— insuficiente' : ''}
                </option>
              );
            })}
          </select>
        </label>

        {modo === 'mix' && (
          <label>
            Emoción 2:{' '}
            <select value={emocion2} onChange={(e) => onCambiarEmocion2(e.target.value)}>
              {LAS_12_EMOCIONES.map((emo) => {
                const cantidad = conteo[emo.slug] || 0;
                const deshabilitada = cantidad < 4 || emo.slug === emocion1;
                return (
                  <option key={emo.slug} value={emo.slug} disabled={deshabilitada}>
                    {emo.nombre} ({cantidad}) {deshabilitada ? '— no disponible' : ''}
                  </option>
                );
              })}
            </select>
          </label>
        )}
      </div>

      <div className="fila">
        <button type="button" className="secundario" onClick={onComprobar} disabled={cargando}>
          Comprobar disponibilidad
        </button>
        <button type="button" onClick={onCrear} disabled={cargando}>
          Crear partida
        </button>
      </div>
    </div>
  );
}
