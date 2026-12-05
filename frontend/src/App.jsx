import { useEffect, useState } from 'react';
import { get, post, upload, imgUrl } from './api.js';

/* ---------- Auth ---------- */
// Sample accounts from database.sql (the live site holds sample data only)
const DEMOS = [
  { label: 'Photographer', email: 'photographer@lcc.edu', password: 'photo123' },
  { label: 'Student', email: 'student@lcc.edu', password: 'student123' },
];

function AuthForm({ onLogin }) {
  const [f, setF] = useState({ email: '', password: '' });
  const [err, setErr] = useState('');
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });

  async function submit(e) {
    e.preventDefault(); setErr('');
    try {
      onLogin(await post('login.php', f));
    } catch (e2) { setErr(e2.message); }
  }
  async function demoLogin(d) {
    setErr('');
    try { onLogin(await post('login.php', { email: d.email, password: d.password })); }
    catch (e2) { setErr(e2.message); }
  }
  return (
    <form className="card auth" onSubmit={submit}>
      <h1>LitratoLumina</h1>
      <p className="muted">LCC event photo gallery</p>
      <input type="email" placeholder="Email" value={f.email} onChange={set('email')} required />
      <input type="password" placeholder="Password" value={f.password} onChange={set('password')} required />
      {err && <p className="error">{err}</p>}
      <button>Log in</button>
      {(
        <div className="demo">
          <strong>Demo accounts (click to log in)</strong>
          {DEMOS.map((d) => (
            <button type="button" className="demo-btn" key={d.email} onClick={() => demoLogin(d)}>
              {d.label}<span>{d.email} · {d.password}</span>
            </button>
          ))}
        </div>
      )}
    </form>
  );
}

/* ---------- Albums ---------- */
function Albums({ user, onOpen }) {
  const [albums, setAlbums] = useState([]);
  const [form, setForm] = useState({ title: '', event_date: '' });
  const [err, setErr] = useState('');
  const load = () => get('albums.php').then(setAlbums).catch((e) => setErr(e.message));
  useEffect(() => { load(); }, []);

  async function create(e) {
    e.preventDefault(); setErr('');
    try { await post('albums.php', form); setForm({ title: '', event_date: '' }); load(); }
    catch (e2) { setErr(e2.message); }
  }
  return (
    <>
      <h2>{user.role === 'photographer' ? 'My albums' : 'Event albums'}</h2>
      {(
        <form className="card row" onSubmit={create}>
          <input placeholder="Event name" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} required />
          <input type="date" value={form.event_date} onChange={(e) => setForm({ ...form, event_date: e.target.value })} required />
          <button>Create album</button>
        </form>
      )}
      {err && <p className="error">{err}</p>}
      <div className="grid">
        {albums.map((a) => (
          <button key={a.id} className="card album" onClick={() => onOpen(a.id)}>
            <strong>{a.title}</strong>
            <span className="muted">{a.event_date} · {a.photo_count} photos</span>
            <span className="muted">by {a.photographer}</span>
          </button>
        ))}
        {!albums.length && <p className="muted">No albums yet.</p>}
      </div>
    </>
  );
}

/* ---------- Album view ---------- */
function PhotoCard({ photo, user, students, reload, owner }) {
  const [studentId, setStudentId] = useState('');
  const [err, setErr] = useState('');
  const isPh = user.role === 'photographer';
  const run = (fn) => async () => { setErr(''); try { await fn(); reload(); } catch (e) { setErr(e.message); } };

  return (
    <div className="card photo">
      <img src={imgUrl(photo.id)} alt={photo.caption || 'photo'} loading="lazy" />
      {photo.caption && <p>{photo.caption}</p>}
      <div className="chips">
        {photo.tags.map((t, i) => (
          <span className="chip" key={t.id ?? i}>
            {t.name}{t.removal_requested === 'yes' && ' (removal requested)'}
            {isPh && <b onClick={run(() => post('tags.php', { action: 'remove', tag_id: t.id }))}> ×</b>}
          </span>
        ))}
      </div>
      {isPh && (
        <div className="row">
          <select value={studentId} onChange={(e) => setStudentId(e.target.value)}>
            <option value="">Tag a student…</option>
            {students.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
          </select>
          <button disabled={!studentId} onClick={run(() => post('tags.php', { action: 'add', photo_id: photo.id, student_id: +studentId }))}>Tag</button>
        </div>
      )}
      {!isPh && (photo.tagged_me || owner) && <a className="btn" href={imgUrl(photo.id, true)}>Download</a>}
      {owner && (
        <button className="ghost danger" onClick={run(async () => {
          if (!confirm('Delete this photo? This cannot be undone.')) return;
          await post('photos.php', { action: 'delete', photo_id: photo.id });
        })}>Delete photo</button>
      )}
      {err && <p className="error">{err}</p>}
    </div>
  );
}

const MAX_SIDE = 2000;           // longest side after shrinking, in pixels
const SMALL_ENOUGH = 1.5 * 1024 * 1024;

// Phone photos are often 4-12 MB, above many servers' upload limit. Shrink them in the browser first.
async function shrink(file) {
  try {
    const bmp = await createImageBitmap(file);
    const scale = Math.min(1, MAX_SIDE / Math.max(bmp.width, bmp.height));
    if (scale === 1 && file.size <= SMALL_ENOUGH) { bmp.close(); return file; }
    const c = document.createElement('canvas');
    c.width = Math.round(bmp.width * scale); c.height = Math.round(bmp.height * scale);
    c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height); bmp.close();
    const blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', 0.85));
    if (!blob || blob.size >= file.size) return file;
    return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
  } catch { return file; }          // not decodable here (e.g. HEIC): let the server decide
}

function AlbumView({ id, user, onBack }) {
  const [data, setData] = useState(null);
  const [students, setStudents] = useState([]);
  const [caption, setCaption] = useState('');
  const [busy, setBusy] = useState('');
  const [err, setErr] = useState('');
  const load = () => get(`photos.php?album_id=${id}`).then(setData).catch((e) => setErr(e.message));
  useEffect(() => {
    load();
    if (user.role === 'photographer') get('students.php').then(setStudents).catch(() => {});
  }, [id]);

  // Called as soon as photos are picked: shrink and upload them one by one.
  async function sendFiles(files) {
    if (!files.length) return;
    setErr('');
    let i = 0;
    try {
      for (; i < files.length; i++) {
        setBusy(`Uploading ${i + 1} of ${files.length}…`);
        const fd = new FormData();
        fd.append('album_id', id); fd.append('caption', caption); fd.append('photo', await shrink(files[i]));
        await upload('photos.php', fd);
      }
      setCaption('');
    } catch (e2) { setErr(`${files[i].name}: ${e2.message}`); }
    finally { setBusy(''); load(); }
  }
  if (err && !data) return <><button onClick={onBack}>← Back</button><p className="error">{err}</p></>;
  if (!data) return <p>Loading…</p>;
  const isOwner = Number(data.album.photographer_id) === Number(user.id);
  async function removeAlbum() {
    if (!confirm(`Delete the album "${data.album.title}" and ALL its photos? This cannot be undone.`)) return;
    try { await post('albums.php', { action: 'delete', album_id: id }); onBack(); }
    catch (e2) { setErr(e2.message); }
  }
  return (
    <>
      <button onClick={onBack}>← Back</button>
      <h2>{data.album.title} <span className="muted">{data.album.event_date}</span>
        {isOwner && <button className="ghost danger" style={{ marginLeft: 12 }} onClick={removeAlbum}>Delete album</button>}
      </h2>
      {isOwner ? (
        <div className="card row">
          <input placeholder="Caption for the photos (optional)" value={caption}
                 onChange={(e) => setCaption(e.target.value)} disabled={!!busy} />
          <label className={'btn upload' + (busy ? ' disabled' : '')}>
            {busy || '+ Upload photos'}
            <input type="file" multiple hidden accept="image/jpeg,image/png,image/webp" disabled={!!busy}
                   onChange={(e) => { const list = [...e.target.files]; e.target.value = ''; sendFiles(list); }} />
          </label>
        </div>
      ) : (
        <p className="muted">You can only upload photos to albums you created.</p>
      )}
      {err && <p className="error">{err}</p>}
      <div className="grid">
        {data.photos.map((p) => <PhotoCard key={p.id} photo={p} user={user} students={students} reload={load} owner={isOwner} />)}
        {!data.photos.length && <p className="muted">No photos yet.</p>}
      </div>
    </>
  );
}

/* ---------- Student: photos of me ---------- */
function MyPhotos() {
  const [photos, setPhotos] = useState([]);
  const [err, setErr] = useState('');
  const load = () => get('my_photos.php').then(setPhotos).catch((e) => setErr(e.message));
  useEffect(() => { load(); }, []);
  async function requestRemoval(tagId) {
    if (!confirm('Ask the photographer to remove your tag from this photo?')) return;
    try { await post('removal.php', { action: 'request', tag_id: tagId }); load(); } catch (e) { setErr(e.message); }
  }
  return (
    <>
      <h2>Photos of me</h2>
      {err && <p className="error">{err}</p>}
      <div className="grid">
        {photos.map((p) => (
          <div className="card photo" key={p.tag_id}>
            <img src={imgUrl(p.photo_id)} alt={p.caption || 'photo of me'} loading="lazy" />
            <p><strong>{p.album}</strong> <span className="muted">{p.event_date}</span></p>
            {p.caption && <p>{p.caption}</p>}
            <div className="row">
              <a className="btn" href={imgUrl(p.photo_id, true)}>Download</a>
              {p.removal_requested === 'yes'
                ? <span className="muted">Removal requested</span>
                : <button className="ghost" onClick={() => requestRemoval(p.tag_id)}>Request tag removal</button>}
            </div>
          </div>
        ))}
        {!photos.length && <p className="muted">You haven't been tagged in any photos yet.</p>}
      </div>
    </>
  );
}

/* ---------- Photographer: removal requests ---------- */
function Removals() {
  const [rows, setRows] = useState([]);
  const [err, setErr] = useState('');
  const load = () => get('removal.php').then(setRows).catch((e) => setErr(e.message));
  useEffect(() => { load(); }, []);
  async function decide(tag_id, action) {
    try { await post('removal.php', { action, tag_id }); load(); } catch (e) { setErr(e.message); }
  }
  return (
    <>
      <h2>Tag removal requests</h2>
      {err && <p className="error">{err}</p>}
      {rows.map((r) => (
        <div className="card row" key={r.tag_id}>
          <span><strong>{r.student}</strong> in “{r.caption || 'untitled photo'}” ({r.album})</span>
          <button onClick={() => decide(r.tag_id, 'approve')}>Approve</button>
          <button className="ghost" onClick={() => decide(r.tag_id, 'reject')}>Reject</button>
        </div>
      ))}
      {!rows.length && <p className="muted">No pending requests.</p>}
    </>
  );
}

/* ---------- App shell ---------- */
export default function App() {
  const [user, setUser] = useState(null);
  const [ready, setReady] = useState(false);
  const [page, setPage] = useState('albums');
  const [albumId, setAlbumId] = useState(null);

  useEffect(() => { get('me.php').then(setUser).catch(() => {}).finally(() => setReady(true)); }, []);
  if (!ready) return null;
  if (!user) return <AuthForm onLogin={setUser} />;

  const logout = async () => { await post('logout.php', {}); setUser(null); setPage('albums'); setAlbumId(null); };
  const go = (p) => { setPage(p); setAlbumId(null); };
  const isPh = user.role === 'photographer';

  return (
    <div className="app">
      <header>
        <strong>LitratoLumina</strong>
        <nav>
          <button className="ghost" onClick={() => go('albums')}>Albums</button>
          {isPh ? <button className="ghost" onClick={() => go('removals')}>Removal requests</button>
                : <button className="ghost" onClick={() => go('mine')}>Photos of me</button>}
          <span className="muted">{user.name} ({user.role})</span>
          <button onClick={logout}>Log out</button>
        </nav>
      </header>
      <main>
        {page === 'albums' && (albumId
          ? <AlbumView id={albumId} user={user} onBack={() => setAlbumId(null)} />
          : <Albums user={user} onOpen={setAlbumId} />)}
        {page === 'mine' && !isPh && <MyPhotos />}
        {page === 'removals' && isPh && <Removals />}
      </main>
    </div>
  );
}
