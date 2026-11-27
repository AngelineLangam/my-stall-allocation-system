import React, { useEffect, useState } from 'react';
import { api } from '../api.js';
import { useAuth } from '../auth.jsx';

export default function Payments() {
  const { user } = useAuth();
  const [rows, setRows] = useState([]);
  const [apps, setApps] = useState([]);
  const [appId, setAppId] = useState('');
  const [err, setErr]   = useState('');

  if (user.role !== 'market_office') return <p>Forbidden — market office only.</p>;

  async function load() {
    try {
      const [p, a] = await Promise.all([
        api('payments.php'),
        api('applications.php?status=approved'),
      ]);
      setRows(p);
      setApps(a);
    } catch (e) { setErr(e.message); }
  }
  useEffect(() => { load(); }, []);

  async function record(e) {
    e.preventDefault();
    setErr('');
    try {
      await api('payments.php', {
        method: 'POST',
        body: JSON.stringify({ application_id: Number(appId) }),
      });
      setAppId('');
      load();
    } catch (e) { setErr(e.message); }
  }

  return (
    <div>
      <h1>Payments</h1>
      {err && <p className="err">{err}</p>}

      <form className="row" onSubmit={record}>
        <select value={appId} onChange={e => setAppId(e.target.value)} required>
          <option value="">Select approved application…</option>
          {apps.map(a => (
            <option key={a.id} value={a.id}>
              #{a.id} — {a.vendor_name} — ₱{a.total_fee}
            </option>
          ))}
        </select>
        <button>Record payment</button>
      </form>

      <table>
        <thead>
          <tr><th>#</th><th>Application</th><th>Vendor</th><th>Amount</th><th>Paid at</th></tr>
        </thead>
        <tbody>
          {rows.map(r => (
            <tr key={r.id}>
              <td>{r.id}</td>
              <td>#{r.application_id}</td>
              <td>{r.vendor_name}</td>
              <td>₱{Number(r.amount).toFixed(2)}</td>
              <td>{r.paid_at}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}