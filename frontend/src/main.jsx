import React from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Routes, Route, Navigate, Link } from 'react-router-dom';
import './index.css';
import { AuthProvider, useAuth } from './auth.jsx';
import Login        from './pages/Login.jsx';
import StallMap     from './pages/StallMap.jsx';
import Stalls       from './pages/Stalls.jsx';
import Vendors      from './pages/Vendors.jsx';
import Applications from './pages/Applications.jsx';
import Payments     from './pages/Payments.jsx';

function Nav() {
  const { user, logout } = useAuth();
  if (!user) return null;
  return (
    <nav className="nav">
      <strong>TiangeLumina</strong>
      <Link to="/map">Map</Link>
      {user.role === 'market_office' && <Link to="/stalls">Stalls</Link>}
      {user.role === 'market_office' && <Link to="/vendors">Vendors</Link>}
      <Link to="/applications">Applications</Link>
      {user.role === 'market_office' && <Link to="/payments">Payments</Link>}
      <span className="spacer" />
      <span className="who">{user.name} · {user.role}</span>
      <button onClick={logout}>Logout</button>
    </nav>
  );
}

function Protected({ children }) {
  const { user, loading } = useAuth();
  if (loading) return <p className="container">Loading…</p>;
  return user ? children : <Navigate to="/login" replace />;
}

function App() {
  return (
    <AuthProvider>
      <Nav />
      <main className="container">
        <Routes>
          <Route path="/login"        element={<Login />} />
          <Route path="/map"          element={<Protected><StallMap /></Protected>} />
          <Route path="/stalls"       element={<Protected><Stalls /></Protected>} />
          <Route path="/vendors"      element={<Protected><Vendors /></Protected>} />
          <Route path="/applications" element={<Protected><Applications /></Protected>} />
          <Route path="/payments"     element={<Protected><Payments /></Protected>} />
          <Route path="/"             element={<Navigate to="/map" replace />} />
          <Route path="*"             element={<p className="container">Page not found.</p>} />
        </Routes>
      </main>
    </AuthProvider>
  );
}

createRoot(document.getElementById('root')).render(
  <BrowserRouter>
    <App />
  </BrowserRouter>
);