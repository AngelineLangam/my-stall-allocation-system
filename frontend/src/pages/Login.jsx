import React, { useState } from 'react';
import { useAuth } from '../auth.jsx';
import { useNavigate } from 'react-router-dom';

export default function Login() {
  const { login } = useAuth();
  const nav = useNavigate();

  const [email, setEmail]       = useState('');
  const [password, setPassword] = useState('');
  const [err, setErr]           = useState('');
  const [loading, setLoading]   = useState(false);

  async function onSubmit(e) {
    e.preventDefault();
    setErr('');
    setLoading(true);

    try {
      await login(email.trim(), password);
      nav('/map', { replace: true });
    } catch (e) {
      setErr(e.message || 'Login failed. Please try again.');
    } finally {
      setLoading(false);
    }
  }

  // Updated to fill the new Angeline and Harvey emails
  const fillCreds = (role) => {
    setErr('');
    if (role === 'admin') {
      setEmail('admin@tiangelumina.com');
      setPassword('password123');
    } else if (role === 'angeline') {
      setEmail('angeline@tiangelumina.com');
      setPassword('password123');
    } else if (role === 'harvey') {
      setEmail('harvey@tiangelumina.com');
      setPassword('password123');
    }
  };

  return (
    <div className="login-wrapper">
      
      {/* Main Split Card */}
      <div className="login-card-wrapper">
        
        {/* Left Side - Branding Panel */}
        <div className="login-brand">
          <h1>
            TiangeLumina<br />
            Fiesta Stall<br />
            <span>Allocation.</span>
          </h1>
          <p>Modernizing the Sta. Lumina fiesta. Manage stall slots, approve vendors, and secure your spot seamlessly.</p>
        </div>

        {/* Right Side - Form Container */}
        <div className="login-form-container">
          <div className="login-form-inner">
            
            <h2>Welcome Back</h2>
            <p className="subtitle">Sign in to your account to continue.</p>

            <form onSubmit={onSubmit} noValidate>
              <label>Email Address</label>
              <input 
                value={email} 
                onChange={e => setEmail(e.target.value)} 
                type="email" 
                placeholder="Enter Email"
                autoComplete="email"
                required 
              />
              
              <label>Password</label>
              <input 
                value={password} 
                onChange={e => setPassword(e.target.value)} 
                type="password" 
                placeholder="Enter Password"
                autoComplete="current-password"
                required 
              />
              
              {err && <p className="err" role="alert">{err}</p>}

              <div style={{ display: 'flex', justifyContent: 'flex-end', marginBottom: '1rem' }}>
                <a href="#forgot" style={{ fontSize: '0.85rem', color: 'var(--brand)', textDecoration: 'none', fontWeight: '600' }}>
                  Recovery Password?
                </a>
              </div>
              
              <button type="submit" disabled={loading}>
                {loading ? 'Signing in...' : 'Sign In'}
              </button>
            </form>

            {/* Demo Accounts Section */}
            <div className="login-demo-section">
              <p className="hint">Demo Accounts</p>
              <div className="demo-buttons" style={{ flexWrap: 'wrap' }}>
                <button 
                  type="button" 
                  onClick={() => fillCreds('admin')}
                  style={{ background: 'var(--brand-light)', color: 'var(--brand-hover)', padding: '0.4rem 0.75rem', fontSize: '0.75rem', boxShadow: 'none' }}
                >
                  Fill Admin
                </button>
                <button 
                  type="button" 
                  onClick={() => fillCreds('angeline')}
                  style={{ background: 'var(--brand-light)', color: 'var(--brand-hover)', padding: '0.4rem 0.75rem', fontSize: '0.75rem', boxShadow: 'none' }}
                >
                  Fill Angeline
                </button>
                <button 
                  type="button" 
                  onClick={() => fillCreds('harvey')}
                  style={{ background: 'var(--brand-light)', color: 'var(--brand-hover)', padding: '0.4rem 0.75rem', fontSize: '0.75rem', boxShadow: 'none' }}
                >
                  Fill Harvey
                </button>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
  );
}