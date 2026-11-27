import React, { useEffect, useState } from 'react';
import { api } from '../api.js';
import { useAuth } from '../auth.jsx';

export default function Applications() {
  const { user } = useAuth();
  const [rows, setRows]     = useState([]);
  const [status, setStatus] = useState('');
  const [err, setErr]       = useState('');

  async function load() {
    try {
      const params = new URLSearchParams();
      if (status) params.set('status', status);
      setRows(await api('applications.php?' + params));
    } catch (e) { setErr(e.message); }
  }
  useEffect(() => { load(); }, [status]);

  async function act(id, newStatus) {
    setErr('');
    try {
      await api('applications.php?id=' + id, {
        method: 'PUT',
        body: JSON.stringify({ status: newStatus }),
      });
      load();
    } catch (e) { setErr(e.message); }
  }
  async function cancel(id) {
    if (!confirm('Cancel your application?')) return;
    try {
      await api('applications.php?id=' + id, {
        method: 'PUT',
        body: JSON.stringify({ action: 'cancel' }),
      });
      load();
    } catch (e) { setErr(e.message); }
  }

  return (
    <div>
      <h1>Applications</h1>
      {err && <p className="err">{err}</p>}

      <div className="row">
        <select value={status} onChange={e => setStatus(e.target.value)}>
          <option value="">All statuses</option>
          <option>pending</option><option>approved</option><option>rejected</option>
        </select>
      </div>

      <table>
        <thead>
          <tr>
            <th>#</th><th>Vendor</th><th>Stall</th><th>Days</th>
            <th>Fee</th><th>Status</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          {rows.map(r => (
            <tr key={r.id}>
              <td>{r.id}</td>
              <td>{r.vendor_name || ('#' + r.vendor_id)}</td>
              <td>#{r.stall_id} ({r.section} {r.size})</td>
              <td>{r.days}</td>
              <td>₱{Number(r.total_fee).toFixed(2)}</td>
              <td>{r.status}</td>
              <td>
                {user.role === 'market_office' && r.status === 'pending' && (
                  <>
                    <button onClick={() => act(r.id, 'approved')}>Approve</button>{' '}
                    <button onClick={() => act(r.id, 'rejected')}>Reject</button>
                  </>
                )}
                {user.role === 'vendor' && r.status === 'pending' && (
                  <button onClick={() => cancel(r.id)}>Cancel</button>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}