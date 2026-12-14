import { useEffect, useRef, useState } from 'react';

export default function ReproductorAudio({ cancion }) {
  const audioRef = useRef(null);
  const [reproduciendo, setReproduciendo] = useState(false);

  useEffect(() => {
    setReproduciendo(false);
    if (audioRef.current) {
      audioRef.current.pause();
      audioRef.current.load();
    }
  }, [cancion?.id]);

  if (!cancion) {
    return <p>Pulsa &quot;Avanzar sorteo&quot; para escuchar la primera canción.</p>;
  }

  async function alternarReproduccion() {
    const el = audioRef.current;
    if (!el) return;

    if (el.paused) {
      try {
        await el.play();
        setReproduciendo(true);
      } catch {
        setReproduciendo(false);
      }
    } else {
      el.pause();
      setReproduciendo(false);
    }
  }

  return (
    <div style={{ marginTop: '0.75rem', padding: '0.75rem', background: '#f1f5f9', borderRadius: '8px' }}>
      <div>
        <strong>Sonando ahora:</strong> {cancion.title} — {cancion.artist}
      </div>
      <div className="fila" style={{ marginTop: '0.5rem' }}>
        <button type="button" onClick={alternarReproduccion}>
          {reproduciendo ? 'Pausar canción' : 'Reproducir canción'}
        </button>
        <span aria-live="polite">
          Estado audio: {reproduciendo ? 'Reproduciendo' : 'En pausa'}
        </span>
      </div>
      <audio
        ref={audioRef}
        src={cancion.audio_path}
        onEnded={() => setReproduciendo(false)}
        onPause={() => setReproduciendo(false)}
        onPlay={() => setReproduciendo(true)}
      />
    </div>
  );
}
