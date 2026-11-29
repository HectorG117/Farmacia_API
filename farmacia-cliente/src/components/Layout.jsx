import { useEffect, useRef, useState } from 'react';
import { NavLink, Outlet, useLocation } from 'react-router-dom';
import { useTienda } from '../context/TiendaContext';
import Avisos from './Avisos';

/** Contador del menú; se anima cada vez que cambia su valor. */
function Contador({ valor, etiqueta }) {
  const [pulso, setPulso] = useState(false);
  const anterior = useRef(valor);

  useEffect(() => {
    if (anterior.current !== valor) {
      setPulso(true);
      const t = setTimeout(() => setPulso(false), 450);
      anterior.current = valor;
      return () => clearTimeout(t);
    }
    return undefined;
  }, [valor]);

  if (!valor) return null;
  return (
    <span className={`contador ${pulso ? 'pulso' : ''}`} aria-label={`${valor} ${etiqueta}`}>
      {valor > 99 ? '99+' : valor}
    </span>
  );
}

export default function Layout() {
  const [abierto, setAbierto] = useState(false);
  const { pathname } = useLocation();
  const { totalPiezasCarrito, totalDeseos, totalCitasActivas } = useTienda();

  useEffect(() => {
    setAbierto(false);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }, [pathname]);

  return (
    <>
      <header className="nav">
        <div className="contenedor nav-interno">
          <NavLink to="/" className="marca">
            <span className="marca-cruz" aria-hidden="true">+</span>
            <span>Farmacia <em>Vital</em></span>
          </NavLink>
          <button className="nav-toggle" onClick={() => setAbierto((a) => !a)} aria-label="Abrir menú">
            <span /><span /><span />
            {(totalPiezasCarrito + totalDeseos + totalCitasActivas) > 0 && <i className="nav-toggle-punto" />}
          </button>
          <nav className={`nav-links ${abierto ? 'abierto' : ''}`}>
            <NavLink to="/" end>Inicio</NavLink>
            <NavLink to="/catalogo">Catálogo</NavLink>
            <NavLink to="/nosotros">Nosotros</NavLink>
            <span className="nav-separador" aria-hidden="true" />
            <NavLink to="/citas" className="nav-con-contador">
              Citas <Contador valor={totalCitasActivas} etiqueta="solicitudes de cita pendientes" />
            </NavLink>
            <NavLink to="/lista-deseos" className="nav-con-contador">
              <span aria-hidden="true">♡</span> Lista <Contador valor={totalDeseos} etiqueta="productos en la lista de deseos" />
            </NavLink>
            <NavLink to="/carrito" className="nav-con-contador nav-carrito">
              Carrito <Contador valor={totalPiezasCarrito} etiqueta="piezas en el carrito" />
            </NavLink>
          </nav>
        </div>
      </header>

      <main>
        <Outlet />
      </main>

      <Avisos />

      <footer className="footer">
        <div className="contenedor footer-interno">
          <div>
            <span className="marca"><span className="marca-cruz">+</span> Farmacia <em>Vital</em></span>
            <p>Catálogo, carrito, lista de deseos y agenda de citas sin necesidad de iniciar sesión.</p>
          </div>
          <p className="footer-nota">Actividad 5.7 · Carrito, sesiones y cookies sobre la API REST de Laravel</p>
        </div>
      </footer>
    </>
  );
}
