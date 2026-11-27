import React, { useEffect, useState } from 'react';
import { api } from '../api.js';
import { useAuth } from '../auth.jsx';

export default function Vendors() {
  const { user } = useAuth();
  const [rows, setRows] = useState([]);
  const [page, setPage] = useState(1);
  const [q, setQ]       = useState('');
  const [form, setForm] = useState({ name: '', email: '', password: '' });
  const [err, setErr]   = useState('');

  if (user.role !== 'market_office') return <p>Forbidden — market office only.</p>;

  async function load() {
    try {
      const params = new URLSearchParams({ page, per_page: 20 });
      if (q) params.set('q', q);
      setRows(await api('vendors.php?' + params));
    } catch (e) { setErr(e.message); }
  }
  useEffect(() => { load(); }, [page, q]);

  async function create(e) {
    e.preventDefault();
    setErr('');
    try {
      await api('vendors.php', { method: 'POST', body: JSON.stringify(form) });
      setForm({ name: '', email: '', password: '' });
      load();
    } catch (e) { setErr(e.message); }
  }
  async function remove(id) {
    if (!confirm('Delete vendor #' + id + '?')) return;
    try { await api('vendors.php?id=' + id, { method: 'DELETE' }); load(); }
    catch (e) { setErr(e.message); }
  }
  async function resetPassword(row) {
    const pw = prompt('New password for ' + row.name);
    if (!pw) return;
    try {
      await api('vendors.php?id=' + row.id, { method: 'PUT', body: JSON.stringify({ password: pw }) });
      alert('Password updated.');
    } catch (e) { setErr(e.message); }
  }

  return (
    <div>
      <h1>Vendors</h1>
      {err && <p className="err">{err}</p>}

      <form className="row" onSubmit={create}>
        <input placeholder="Name"    value={form.name}
               onChange={e => setForm({ ...form, name: e.target.value })} required />
        <input placeholder="Email" type="email" value={form.email}
               onChange={e => setForm({ ...form, email: e.target.value })} required />
        <input placeholder="Temp password" type="password" value={form.password}
               onChange={e => setForm({ ...form, password: e.target.value })} required />
        <button>Add vendor</button>
      </form>

      <div className="row">
        <input placeholder="Search name / email" value={q}
               onChange={e => { setQ(e.target.value); setPage(1); }} />
      </div>

      <table>
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Actions</th></tr></thead>
        <tbody>
          {rows.map(r => (
            <tr key={r.id}>
              <td>{r.id}</td>
              <td>{r.name}</td>
              <td>{r.email}</td>
              <td>
                <button onClick={() => resetPassword(r)}>Reset password</button>{' '}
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