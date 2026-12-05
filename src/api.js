// One place for all calls to the PHP API. Always use relative /api/ paths (works locally, staging, production).
async function req(path, opts = {}) {
  const res = await fetch(`/api/${path}`, { credentials: 'include', ...opts });
  let data = null;
  try { data = await res.json(); } catch { /* empty or non-JSON body */ }
  if (!res.ok) throw new Error(data?.error || `Request failed (${res.status})`);
  return data;
}
export const get = (path) => req(path);
export const post = (path, body) =>
  req(path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
// FormData sets its own Content-Type (with the multipart boundary), so do not add one here.
export const upload = (path, formData) => req(path, { method: 'POST', body: formData });
export const imgUrl = (id, download = false) => `/api/image.php?id=${id}${download ? '&download=1' : ''}`;
