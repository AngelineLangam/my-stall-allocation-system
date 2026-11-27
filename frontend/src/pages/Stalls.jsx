import React, { useEffect, useState } from 'react';
import { api } from '../api.js';
import { useAuth } from '../auth.jsx';

export default function Stalls() {
  const { user } = useAuth();
  const [rows, setRows] = useState([]);
  const [page, setPage] = useState(1);
  const [q, setQ]       = useState('');
  const [form, setForm] = useState({ section: 'A', size: 'small', fee_per_day: 150, status: 'open' });
  const [err, setErr]   = useState('');

  if (user.role !== 'market_office') return <p>Forbidden — market office only.</p>;

  async function load() {
    try {
      const params = new URLSearchParams({ page, per_page: 20 });
      if (q) params.set('q', q);
      setRows(await api('stalls.php?' + params));
    } catch (e) { setErr(e.message); }
  }
  useEffect(() => { load(); }, [page, q]);

  async function create(e) {
    e.preventDefault();
    setErr('');
    try {
      await api('stalls.php', {
        method: 'POST',
        body: JSON.stringify({ ...form, fee_per_day: Number(form.fee_per_day) }),
      });
      load();
    } catch (e) { setErr(e.message); }
  }
  async function update(row) {
    try {
      await api('stalls.php?id=' + row.id, { method: 'PUT', body: JSON.stringify(row) });
      load();
    } catch (e) { setErr(e.message); }
  }
  async function remove(id) {
    if (!confirm('Delete stall #' + id + '?')) return;
    try { await api('stalls.php?id=' + id, { method: 'DELETE' }); load(); }
    catch (e) { setErr(e.message); }
  }

  return (
    <div>
      <h1>Stalls</h1>
      {err && <p className="err">{err}</p>}

      <form className="row" onSubmit={create}>
        <input value={form.section} onChange={e => setForm({ ...form, section: e.target.value })} placeholder="Section" />
        <select value={form.size} onChange={e => setForm({ ...form, size: e.target.value })}>
          <option>small</option><option>medium</option><option>large</option>
        </select>
        <input type="number" value={form.fee_per_day}
               onChange={e => setForm({ ...form, fee_per_day: e.target.value })}
               placeholder="Fee/day" />
        <select value={form.status} onChange={e => setForm({ ...form, status: e.target.value })}>
          <option>open</option><option>taken</option><option>maintenance</option>
        </select>
        <button>Add</button>
      </form>

      <div className="row">
        <input placeholder="Search section / size" value={q}
               onChange={e => { setQ(e.target.value); setPage(1); }} />
      </div>

      <table>
        <thead><tr><th>#</th><th>Section</th><th>Size</th><th>Fee/day</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          {rows.map(r => (
            <tr key={r.id}>
              <td>{r.id}</td>
              <td>{r.section}</td>
              <td>{r.size}</td>
              <td>₱{Number(r.fee_per_day).toFixed(2)}</td>
              <td>{r.status}</td>
              <td>
                <button onClick={() => {
                  const fee = prompt('New fee/day', r.fee_per_day);
                  if (fee !== null && fee !== '') update({ ...r, fee_per_day: Number(fee) });
                }}>Edit fee</button>{' '}
                <button onClick={() => remove(r.id)}>Delete</button>
              </td>
            </tr>
          ))}
        </tbody>
      </table>

      <div className="pager">
        <button disabled={page <= 1} onClick={() => setPage(p => p - 1)}>Prev</button>
        <span>Page {page}</span>
        <button onClick={() => setPage(p => p + 1)}>Next</button>
      </div>
    </div>
  );
}