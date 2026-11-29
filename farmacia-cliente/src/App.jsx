import { Route, Routes } from 'react-router-dom';
import Layout from './components/Layout';
import HomeView from './views/HomeView';
import CatalogView from './views/CatalogView';
import ProductDetailView from './views/ProductDetailView';
import AboutView from './views/AboutView';
import NotFoundView from './views/NotFoundView';
import CarritoView from './views/CarritoView';
import DeseosView from './views/DeseosView';
import CitasView from './views/CitasView';

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<HomeView />} />
        <Route path="catalogo" element={<CatalogView />} />
        <Route path="producto/:id" element={<ProductDetailView />} />
        <Route path="nosotros" element={<AboutView />} />
        <Route path="carrito" element={<CarritoView />} />
        <Route path="lista-deseos" element={<DeseosView />} />
        <Route path="citas" element={<CitasView />} />
        <Route path="*" element={<NotFoundView />} />
      </Route>
    </Routes>
  );
}
