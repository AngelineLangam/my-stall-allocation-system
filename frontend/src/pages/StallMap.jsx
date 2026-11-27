import React, { useEffect, useMemo, useState } from 'react';
import { api } from '../api.js';
import { useAuth } from '../auth.jsx';

export default function StallMap() {
  const { user } = useAuth();
  const [stalls, setStalls] = useState([]);
  const [apps, setApps]     = useState([]);
  const [err, setErr]       = useState('');
  const [days, setDays]     = useState(1);
  const [busy, setBusy]     = useState(false);
  
  // State for the confirmation modal
  const [confirmStall, setConfirmStall] = useState(null);

  async function load() {
    try {
      const [s, a] = await Promise.all([api('stalls.php'), api('applications.php')]);
      setStalls(s);
      setApps(a);
    } catch (e) { setErr(e.message); }
  }
  
  useEffect(() => { load(); }, []);

  const takenIds = useMemo(
    () => new Set(apps.filter(a => a.status === 'approved').map(a => Number(a.stall_id))),
    [apps]
  );
  const myApp = apps.find(a => Number(a.vendor_id) === Number(user?.id));

  async function handleConfirmApply() {
    if (!confirmStall || busy) return;
    setErr('');
    setBusy(true);
    
    try {
      await api('applications.php', {
        method: 'POST',
        body: JSON.stringify({ stall_id: confirmStall.id, days: Number(days) }),
      });
      await load();
      setConfirmStall(null); // Close modal on success
    } catch (e) { 
      setErr(e.message); 
      setConfirmStall(null); // Close modal on error so they can see the error message
    } finally { 
      setBusy(false); 
    }
  }

  // Group stalls into rows of 4
  const rows = [];
  for (let i = 0; i < stalls.length; i += 4) {
    rows.push(stalls.slice(i, i + 4));
  }

  return (
    <div>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', flexWrap: 'wrap', gap: '1rem', marginBottom: '1.5rem' }}>
        <div>
          <h1 style={{ margin: 0 }}>Market Stalls</h1>
          <p className="hint">Select an open stall and click Apply.</p>
        </div>
        
        {user.role === 'vendor' && (
          <div className="card" style={{ margin: 0, padding: '1rem', flex: '1 1 300px', maxWidth: '400px' }}>
            <p style={{ margin: '0 0 0.5rem 0', fontSize: '0.9rem' }}>
              Your application: {myApp
                ? <><strong>Stall #{myApp.stall_id}</strong> · {myApp.status} · ₱{Number(myApp.total_fee).toFixed(2)}</>
                : 'none yet'}
            </p>
            {!myApp && (
              <div style={{ display: 'flex', gap: '0.5rem', alignItems: 'center' }}>
                <label style={{ margin: 0, fontSize: '0.85rem', flex: 1 }}>Days to rent:
                  <input
                    type="number" min="1" max="30" value={days}
                    onChange={e => setDays(e.target.value)}
                    style={{ padding: '0.4rem', marginTop: '0.2rem' }}
                  />
                </label>
                <span className="hint" style={{ flex: 2, fontSize: '0.75rem' }}>Select days first, then apply.</span>
              </div>
            )}
          </div>
        )}
      </div>

      {err && <p className="err">{err}</p>}

      <div className="map-legend">
        <div className="legend-item"><div className="legend-color" style={{background: '#ef4444'}}></div> Section A</div>
        <div className="legend-item"><div className="legend-color" style={{background: '#3b82f6'}}></div> Section B</div>
        <div className="legend-item"><div className="legend-color" style={{background: '#eab308'}}></div> Section C</div>
        <div className="legend-item"><div className="legend-color" style={{background: '#a855f7'}}></div> Section D</div>
      </div>

      <div className="map-container">
        {rows.map((row, rowIndex) => (
          <div className="map-row" key={rowIndex}>
            {row.map(s => {
              const taken  = takenIds.has(Number(s.id)) || s.status !== 'open';
              const isMine = myApp && Number(myApp.stall_id) === Number(s.id);
              const sectionClass = `section-${s.section}`;

              return (
                <div 
                  key={s.id} 
                  className={`isometric-slot ${taken ? 'taken' : 'open'} ${isMine ? 'mine' : ''} ${sectionClass}`}
                >
                  <div className="slot-badge">{s.id}</div>
                  
                  <div className="slot-content">
                    <strong>Stall {s.id}</strong>
                    <span>Size: {s.size}</span>
                    <div className="price">₱{Number(s.fee_per_day).toFixed(0)}/day</div>
                    
                    {/* SEPARATE APPLY BUTTON */}
                    {!taken && user.role === 'vendor' && !myApp && (
                      <button 
                        className="apply-btn"
                        onClick={(e) => {
                          e.stopPropagation(); // Prevents double firing if you click the card
                          setConfirmStall(s);
                        }}
                      >
                        Apply
                      </button>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        ))}
      </div>

      {/* TWO-STEP CONFIRMATION MODAL */}
      {confirmStall && (
        <div className="modal-overlay" onClick={() => setConfirmStall(null)}>
          <div className="modal-content" onClick={e => e.stopPropagation()}>
            <h2>Confirm Application</h2>
            <p>Are you sure you want to apply for <strong>Stall #{confirmStall.id}</strong>?</p>
            
            <div className="modal-details">
              <div><span>Section:</span> <strong>{confirmStall.section}</strong></div>
              <div><span>Size:</span> <strong>{confirmStall.size}</strong></div>
              <div><span>Days:</span> <strong>{days}</strong></div>
              <div><span>Total Fee:</span> <strong>₱{(confirmStall.fee_per_day * days).toFixed(2)}</strong></div>
            </div>

            <div className="modal-actions">
              <button className="cancel-btn" onClick={() => setConfirmStall(null)} disabled={busy}>
                Cancel
              </button>
              <button className="confirm-btn" onClick={handleConfirmApply} disabled={busy}>
                {busy ? 'Processing...' : 'Yes, Apply Now'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}