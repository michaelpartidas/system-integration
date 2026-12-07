const DEMOS = [
  { label: 'Photographer', email: 'photographer@lcc.edu ', password: 'photo123' },
  { label: 'Student', email: 'student@lcc.edu', password: 'student123' },
];

function AuthForm({ onLogin }) {
  const [f, setF] = useState({ email: '', password: '' });
  const [err, setErr] = useState('');
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });

  async function login(creds) {
    setErr('');
    try { onLogin(await post('login.php', creds)); }
    catch (e2) { setErr(e2.message); }
  }
  return (
    <form className="card auth" onSubmit={(e) => { e.preventDefault(); login(f); }}>
      <h1>LitratoLumina</h1>
      <p className="muted">LCC event photo gallery</p>
      <input type="email" placeholder="Email" value={f.email} onChange={set('email')} required />
      <input type="password" placeholder="Password" value={f.password} onChange={set('password')} required />
      {err && <p className="error">{err}</p>}
      <button>Log in</button>
      <div className="demo">
        <strong>Demo accounts (click to log in)</strong>
        {DEMOS.map((d) => (
          <button type="button" className="demo-btn" key={d.email} onClick={() => login(d)}>
            {d.label}<span>{d.email} · {d.password}</span>
          </button>
        ))}
      </div>
    </form>
  );
}