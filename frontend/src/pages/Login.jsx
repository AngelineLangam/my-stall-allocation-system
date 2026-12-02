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

            {/* Test Accounts Text (Required by Instructor) */}
            <div style={{ marginTop: '2rem', textAlign: 'center', fontSize: '0.8rem', color: '#666' }}>
              <p style={{ fontWeight: 'bold', marginBottom: '0.2rem' }}>Test Accounts</p>
              <p>Admin: admin@tiangelumina.com / password123</p>
              <p>Angeline: angeline@tiangelumina.com / password123</p>
              <p>Harvey: harvey@tiangelumina.com / password123</p>
            </div>

          </div>
        </div>
      </div>
    </div>
  );
}