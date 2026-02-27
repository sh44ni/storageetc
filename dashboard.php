<?php
require_once __DIR__ . '/includes/common.php';

session_start();

function is_logged_in(): bool {
  return !empty($_SESSION['dashboard_logged_in']);
}

// Handle logout
if (isset($_GET['logout'])) {
  $_SESSION = [];
  session_destroy();
  header('Location: dashboard.php');
  exit;
}

// Handle login submit
$login_error = '';
if (isset($_POST['dashboard_password'])) {
  rate_limit_or_block(); // rate limit login attempts
  $pw = (string)$_POST['dashboard_password'];

  if (password_verify($pw, DASHBOARD_PASSWORD_HASH)) {
    $_SESSION['dashboard_logged_in'] = true;
    log_action('login_success', []);
    header('Location: dashboard.php');
    exit;
  } else {
    log_action('login_failed', []);
    $login_error = 'Invalid password';
  }
}

if (!is_logged_in()) {
  ?>
  <!doctype html>
  <html>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Storage Dashboard - Login</title>
    <style>
      body{margin:0;background:#0b1220;color:#e6eaf2;font-family:ui-sans-serif,system-ui,-apple-system,Segoe UI,Roboto;}
      .wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;}
      .card{width:100%;max-width:420px;background:#0f1a2e;border:1px solid rgba(255,255,255,.08);border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.35);padding:18px;}
      h1{margin:4px 0 12px;font-size:18px;}
      .muted{color:#9aa7c0;font-size:13px;margin-bottom:12px;}
      input{width:100%;padding:12px 12px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:#0b1324;color:#e6eaf2;outline:none;}
      button{width:100%;margin-top:12px;padding:12px 12px;border-radius:12px;border:0;background:#2b6cff;color:white;font-weight:700;cursor:pointer;}
      .err{margin-top:10px;color:#ff6b6b;font-size:13px;}
    </style>
  </head>
  <body>
    <div class="wrap">
      <form class="card" method="post">
        <h1>Storage Dashboard</h1>
        <div class="muted">Enter the dashboard password to continue.</div>
        <input type="password" name="dashboard_password" placeholder="Password" required autofocus>
        <button type="submit">Login</button>
        <?php if ($login_error): ?>
          <div class="err"><?= htmlspecialchars($login_error) ?></div>
        <?php endif; ?>
      </form>
    </div>
  </body>
  </html>
  <?php
  exit;
}

// Logged in
$tree = list_storage_tree();
$apiKey = API_KEY;
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Storage Dashboard</title>
  <style>
    :root{
      --bg:#0b1220; --panel:#0f1a2e; --panel2:#0b1324; --text:#e6eaf2; --muted:#9aa7c0;
      --border:rgba(255,255,255,.10); --accent:#2b6cff; --danger:#ff4d4d; --ok:#39d98a;
      --shadow:0 20px 60px rgba(0,0,0,.35);
      --radius:16px;
    }
    *{box-sizing:border-box}
    body{margin:0;background:var(--bg);color:var(--text);font-family:ui-sans-serif,system-ui,-apple-system,Segoe UI,Roboto;}
    a{color:inherit;text-decoration:none}
    .app{display:flex;min-height:100vh}
    .sidebar{
      width:280px;flex:0 0 280px;background:linear-gradient(180deg,#0f1a2e,#0b1220);
      border-right:1px solid var(--border);padding:16px;position:sticky;top:0;height:100vh;overflow:auto;
    }
    .brand{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
    .brand h1{font-size:15px;margin:0}
    .pill{font-size:12px;padding:6px 10px;border-radius:999px;border:1px solid var(--border);background:rgba(255,255,255,.03);color:var(--muted)}
    .btn{padding:10px 12px;border-radius:12px;border:1px solid var(--border);background:rgba(255,255,255,.03);color:var(--text);cursor:pointer}
    .btn.primary{background:var(--accent);border-color:transparent;font-weight:700}
    .btn.danger{background:rgba(255,77,77,.1);border-color:rgba(255,77,77,.35);color:#ffd1d1}
    .btn.small{padding:8px 10px;border-radius:10px;font-size:12px}
    .stack{display:flex;gap:10px;flex-wrap:wrap}
    .projects{margin-top:14px;display:flex;flex-direction:column;gap:6px}
    .proj{
      padding:10px 12px;border-radius:12px;border:1px solid var(--border);background:rgba(255,255,255,.02);
      display:flex;align-items:center;justify-content:space-between;cursor:pointer;
    }
    .proj.active{border-color:rgba(43,108,255,.65);background:rgba(43,108,255,.08)}
    .proj .name{font-weight:700;font-size:13px}
    .proj .count{color:var(--muted);font-size:12px}
    .main{flex:1;padding:16px;max-width:1200px;margin:0 auto;width:100%}
    .topbar{display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-bottom:12px}
    .search{
      flex:1;min-width:240px;padding:12px 12px;border-radius:12px;border:1px solid var(--border);
      background:var(--panel2);color:var(--text);outline:none;
    }
    .card{background:var(--panel);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow)}
    .content{padding:14px}
    .tabs{display:flex;gap:8px;border-bottom:1px solid var(--border);padding:10px 12px}
    .tab{padding:8px 10px;border-radius:12px;color:var(--muted);cursor:pointer}
    .tab.active{color:var(--text);background:rgba(255,255,255,.05);border:1px solid var(--border)}
    .grid{display:grid;grid-template-columns: 300px 1fr;gap:12px}
    .panelTitle{font-size:12px;color:var(--muted);margin:0 0 8px}
    .types{display:flex;flex-direction:column;gap:6px}
    .type{
      padding:10px 12px;border-radius:12px;border:1px solid var(--border);background:rgba(255,255,255,.02);
      display:flex;align-items:center;justify-content:space-between;cursor:pointer;
    }
    .type.active{border-color:rgba(43,108,255,.65);background:rgba(43,108,255,.08)}
    .table{width:100%;border-collapse:collapse}
    .table th,.table td{padding:10px;border-bottom:1px solid rgba(255,255,255,.06);text-align:left;font-size:13px;vertical-align:middle}
    .table th{color:var(--muted);font-weight:600}
    .url{font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;color:#cfe0ff;font-size:12px}
    .drop{
      border:1px dashed rgba(255,255,255,.18);border-radius:16px;background:rgba(255,255,255,.02);
      padding:14px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;
    }
    .drop.drag{border-color:rgba(43,108,255,.7);background:rgba(43,108,255,.08)}
    .muted{color:var(--muted);font-size:12px}
    .toast{position:fixed;right:14px;bottom:14px;background:#0b1324;border:1px solid var(--border);border-radius:14px;padding:10px 12px;display:none;max-width:360px}
    .toast.show{display:block}
    pre{
      white-space:pre-wrap;word-break:break-word;margin:0;background:#071022;border:1px solid rgba(255,255,255,.08);
      padding:12px;border-radius:14px;color:#dbe7ff;font-size:12px;overflow:auto;
    }
    @media (max-width: 980px){
      .app{flex-direction:column}
      .sidebar{width:100%;height:auto;position:relative}
      .grid{grid-template-columns: 1fr}
    }
  </style>
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="brand">
      <h1>Storage Dashboard</h1>
      <a class="pill" href="dashboard.php?logout=1">Logout</a>
    </div>

    <div class="stack">
      <button class="btn primary" id="btnNewProject">+ New Project</button>
      <button class="btn danger" id="btnDeleteProject" title="Delete selected project">Delete</button>
    </div>

    <div class="muted" style="margin-top:12px">
      Projects (websites)
    </div>

    <div class="projects" id="projectsList"></div>

    <div style="margin-top:14px" class="card">
      <div class="content">
        <div class="panelTitle">API</div>
        <div class="muted">API key is stored only in <code>config.php</code>. Dashboard shows it for integration snippets.</div>
      </div>
    </div>
  </aside>

  <main class="main">
    <div class="topbar">
      <input class="search" id="search" placeholder="Search files by name / URL...">
      <span class="pill" id="currentPath">No project selected</span>
    </div>

    <div class="card">
      <div class="tabs">
        <div class="tab active" data-tab="files">Files</div>
        <div class="tab" data-tab="integration">Integration</div>
      </div>
      <div class="content" id="tab_files">
        <div class="grid">
          <div>
            <div class="panelTitle">Folders</div>
            <div class="types" id="typesList"></div>
          </div>
          <div>
            <div class="drop" id="dropZone">
              <div>
                <div style="font-weight:800">Upload</div>
                <div class="muted">Drag & drop files here (or click Upload). Uses the folder you selected.</div>
              </div>
              <div class="stack">
                <input type="file" id="filePicker" style="display:none" />
                <button class="btn primary" id="btnUpload">Upload</button>
              </div>
            </div>

            <div style="height:12px"></div>

            <table class="table" id="filesTable">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Size</th>
                  <th>Date</th>
                  <th>URL</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="filesBody">
                <tr><td colspan="5" class="muted">Select a project and folder.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="content" id="tab_integration" style="display:none">
        <div class="panelTitle">Integration (per project)</div>
        <div class="muted" style="margin-bottom:10px">Snippets are pre-filled with the active project and API key.</div>

        <div style="display:grid;gap:12px">
          <div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px">
              <div style="font-weight:800">JavaScript (fetch)</div>
              <button class="btn small" data-copy="jsSnippet">Copy</button>
            </div>
            <pre id="jsSnippet"></pre>
          </div>

          <div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px">
              <div style="font-weight:800">PHP (cURL)</div>
              <button class="btn small" data-copy="phpSnippet">Copy</button>
            </div>
            <pre id="phpSnippet"></pre>
          </div>
        </div>
      </div>
    </div>

    <div class="toast" id="toast"></div>
  </main>
</div>

<script>
  const TREE = <?= json_encode($tree, JSON_UNESCAPED_SLASHES) ?>;
  const API_KEY = <?= json_encode($apiKey) ?>;
  const BASE = <?= json_encode(rtrim(base_url(), '/')) ?>;

  const elProjects = document.getElementById('projectsList');
  const elTypes = document.getElementById('typesList');
  const elFilesBody = document.getElementById('filesBody');
  const elPath = document.getElementById('currentPath');
  const elSearch = document.getElementById('search');
  const elDrop = document.getElementById('dropZone');
  const elFilePicker = document.getElementById('filePicker');

  let activeProject = null;
  let activeType = null;

  function toast(msg){
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(()=>t.classList.remove('show'), 2200);
  }

  function formatBytes(bytes){
    const units = ['B','KB','MB','GB'];
    let i=0, b=bytes;
    while(b>=1024 && i<units.length-1){ b/=1024; i++; }
    return `${b.toFixed(i?1:0)} ${units[i]}`;
  }

  function setTab(name){
    document.querySelectorAll('.tab').forEach(t => t.classList.toggle('active', t.dataset.tab === name));
    document.getElementById('tab_files').style.display = name==='files'?'block':'none';
    document.getElementById('tab_integration').style.display = name==='integration'?'block':'none';
    if(name === 'integration') renderIntegration();
  }

  document.querySelectorAll('.tab').forEach(t => t.addEventListener('click', ()=>setTab(t.dataset.tab)));

  function renderProjects(){
    const projects = Object.keys(TREE);
    elProjects.innerHTML = projects.length ? '' : `<div class="muted">No projects yet.</div>`;

    projects.forEach(p => {
      const typeCount = Object.keys(TREE[p] || {}).length;
      const div = document.createElement('div');
      div.className = 'proj' + (p===activeProject ? ' active' : '');
      div.innerHTML = `<div class="name">${p}</div><div class="count">${typeCount} folders</div>`;
      div.onclick = () => { activeProject = p; activeType = null; renderAll(); };
      elProjects.appendChild(div);
    });
  }

  function renderTypes(){
    elTypes.innerHTML = '';
    if(!activeProject){
      elTypes.innerHTML = `<div class="muted">Select a project.</div>`;
      return;
    }
    const types = Object.keys(TREE[activeProject] || {});
    if(!types.length){
      elTypes.innerHTML = `<div class="muted">No folders. Create folder types via API projects.php POST (or recreate project).</div>`;
      return;
    }
    types.forEach(t => {
      const fileCount = (TREE[activeProject][t] || []).length;
      const div = document.createElement('div');
      div.className = 'type' + (t===activeType ? ' active' : '');
      div.innerHTML = `<div style="font-weight:800">${t}</div><div class="count">${fileCount} files</div>`;
      div.onclick = () => { activeType = t; renderFiles(); renderPath(); };
      elTypes.appendChild(div);
    });
  }

  function matchesSearch(file){
    const q = (elSearch.value || '').trim().toLowerCase();
    if(!q) return true;
    return (file.name || '').toLowerCase().includes(q) || (file.full_url || '').toLowerCase().includes(q);
  }

  function renderFiles(){
    if(!activeProject || !activeType){
      elFilesBody.innerHTML = `<tr><td colspan="5" class="muted">Select a project and folder.</td></tr>`;
      return;
    }
    const files = (TREE[activeProject][activeType] || []).filter(matchesSearch);

    if(!files.length){
      elFilesBody.innerHTML = `<tr><td colspan="5" class="muted">No files found.</td></tr>`;
      return;
    }

    elFilesBody.innerHTML = '';
    files.forEach(f => {
      const tr = document.createElement('tr');
      const rel = `${activeProject}/${activeType}/${f.name}`;
      tr.innerHTML = `
        <td>${escapeHtml(f.name)}</td>
        <td>${formatBytes(f.size)}</td>
        <td>${new Date(f.date).toLocaleString()}</td>
        <td>
          <div class="url">${escapeHtml(f.full_url)}</div>
          <div class="stack" style="margin-top:6px">
            <button class="btn small" data-copytext="${escapeAttr(f.full_url)}">Copy URL</button>
            <a class="btn small" href="${escapeAttr(f.full_url)}" target="_blank" rel="noopener">Open</a>
          </div>
        </td>
        <td style="text-align:right">
          <button class="btn small danger" data-delete="${escapeAttr(rel)}">Delete</button>
        </td>
      `;
      elFilesBody.appendChild(tr);
    });

    document.querySelectorAll('[data-copytext]').forEach(b => {
      b.onclick = async () => {
        await navigator.clipboard.writeText(b.dataset.copytext);
        toast('Copied URL');
      };
    });

    document.querySelectorAll('[data-delete]').forEach(b => {
      b.onclick = () => confirmDelete(b.dataset.delete);
    });
  }

  function renderPath(){
    if(!activeProject) elPath.textContent = 'No project selected';
    else if(!activeType) elPath.textContent = `${activeProject}`;
    else elPath.textContent = `${activeProject} / ${activeType}`;
  }

  function renderIntegration(){
    const js = document.getElementById('jsSnippet');
    const php = document.getElementById('phpSnippet');

    if(!activeProject){
      js.textContent = 'Select a project to generate snippets.';
      php.textContent = 'Select a project to generate snippets.';
      return;
    }

    const project = activeProject;
    const typeExample = activeType || 'pdfs';

    js.textContent =
`// Base URL: ${BASE}
// API key & project are pre-filled

const API_KEY = ${JSON.stringify(API_KEY)};
const BASE = ${JSON.stringify(BASE)};
const PROJECT = ${JSON.stringify(project)};

// Upload
async function uploadFile(file, type=${JSON.stringify(typeExample)}) {
  const fd = new FormData();
  fd.append('file', file);
  fd.append('project', PROJECT);
  fd.append('type', type);

  const res = await fetch(\`\${BASE}/upload.php\`, {
    method: 'POST',
    headers: { 'X-API-KEY': API_KEY },
    body: fd
  });
  return res.json();
}

// List all
async function listAll() {
  const res = await fetch(\`\${BASE}/files.php\`, {
    headers: { 'X-API-KEY': API_KEY }
  });
  return res.json();
}

// Delete by relative path: "project/type/filename.ext"
async function deleteFile(relativePath) {
  const fd = new URLSearchParams();
  fd.set('filepath', relativePath);

  const res = await fetch(\`\${BASE}/delete.php\`, {
    method: 'POST',
    headers: {
      'X-API-KEY': API_KEY,
      'Content-Type': 'application/x-www-form-urlencoded'
    },
    body: fd.toString()
  });
  return res.json();
}`;

    php.textContent =
`<?php
$API_KEY = ${JSON.stringify(API_KEY)};
$BASE = ${JSON.stringify(BASE)};
$PROJECT = ${JSON.stringify(project)};

// Upload
function upload_file($pathToFile, $type='${typeExample}') {
  global $API_KEY, $BASE, $PROJECT;

  $ch = curl_init("$BASE/upload.php");
  $post = [
    'project' => $PROJECT,
    'type' => $type,
    'file' => new CURLFile($pathToFile),
  ];

  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $post,
    CURLOPT_HTTPHEADER => ["X-API-KEY: $API_KEY"],
  ]);

  $out = curl_exec($ch);
  curl_close($ch);
  return json_decode($out, true);
}

// List all
function list_all() {
  global $API_KEY, $BASE;

  $ch = curl_init("$BASE/files.php");
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ["X-API-KEY: $API_KEY"],
  ]);

  $out = curl_exec($ch);
  curl_close($ch);
  return json_decode($out, true);
}

// Delete by relative path: "project/type/filename.ext"
function delete_file($relativePath) {
  global $API_KEY, $BASE;

  $ch = curl_init("$BASE/delete.php");
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['filepath' => $relativePath]),
    CURLOPT_HTTPHEADER => ["X-API-KEY: $API_KEY"],
  ]);

  $out = curl_exec($ch);
  curl_close($ch);
  return json_decode($out, true);
}`.trim();
  }

  document.querySelectorAll('[data-copy]').forEach(btn => {
    btn.onclick = async () => {
      const id = btn.dataset.copy;
      const text = document.getElementById(id).textContent;
      await navigator.clipboard.writeText(text);
      toast('Copied snippet');
    };
  });

  function escapeHtml(s){ return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
  function escapeAttr(s){ return escapeHtml(s).replace(/"/g,'&quot;'); }

  elSearch.addEventListener('input', renderFiles);

  async function apiPost(url, formData){
    const res = await fetch(url, { method:'POST', headers:{ 'X-API-KEY': API_KEY }, body: formData });
    return res.json();
  }

  async function apiDeleteProject(project){
    const res = await fetch(`${BASE}/projects.php?project=${encodeURIComponent(project)}`, {
      method:'DELETE',
      headers:{ 'X-API-KEY': API_KEY }
    });
    return res.json();
  }

  async function refreshTree(){
    const res = await fetch(`${BASE}/files.php`, { headers:{ 'X-API-KEY': API_KEY }});
    const json = await res.json();
    if(json && json.success){
      location.reload();
    }else{
      toast(json.message || 'Failed to refresh');
    }
  }

  async function uploadFiles(files){
    if(!activeProject || !activeType){
      toast('Select project & folder first');
      return;
    }
    for(const file of files){
      const fd = new FormData();
      fd.append('file', file);
      fd.append('project', activeProject);
      fd.append('type', activeType);
      const out = await apiPost(`${BASE}/upload.php`, fd);
      if(!out.success){
        toast(out.message || 'Upload failed');
        break;
      }
    }
    await refreshTree();
  }

  function confirmDelete(relativePath){
    if(!confirm(`Delete this file?\n\n${relativePath}`)) return;
    const fd = new URLSearchParams();
    fd.set('filepath', relativePath);

    fetch(`${BASE}/delete.php`, {
      method:'POST',
      headers:{
        'X-API-KEY': API_KEY,
        'Content-Type':'application/x-www-form-urlencoded'
      },
      body: fd.toString()
    }).then(r=>r.json()).then(async out=>{
      if(out.success){
        toast('Deleted');
        await refreshTree();
      } else {
        toast(out.message || 'Delete failed');
      }
    });
  }

  document.getElementById('btnUpload').onclick = () => elFilePicker.click();
  elFilePicker.onchange = () => uploadFiles(elFilePicker.files);

  elDrop.addEventListener('dragover', (e)=>{ e.preventDefault(); elDrop.classList.add('drag'); });
  elDrop.addEventListener('dragleave', ()=> elDrop.classList.remove('drag'));
  elDrop.addEventListener('drop', (e)=>{
    e.preventDefault();
    elDrop.classList.remove('drag');
    if(e.dataTransfer?.files?.length) uploadFiles(e.dataTransfer.files);
  });

  document.getElementById('btnNewProject').onclick = async () => {
    const name = prompt('New project name (letters/numbers/_/-):');
    if(!name) return;

    const typesStr = prompt('Folder types (comma-separated), or leave empty for defaults (pdfs,jpgs):', 'pdfs,jpgs');
    const types = (typesStr || '').split(',').map(s=>s.trim()).filter(Boolean);

    const fd = new FormData();
    fd.append('project', name);
    types.forEach(t => fd.append('types[]', t));

    const out = await apiPost(`${BASE}/projects.php`, fd);
    if(out.success){
      toast('Project created');
      await refreshTree();
    }else{
      toast(out.message || 'Failed to create project');
    }
  };

  document.getElementById('btnDeleteProject').onclick = async () => {
    if(!activeProject){ toast('Select a project'); return; }
    if(!confirm(`Delete entire project "${activeProject}"? This deletes ALL files.`)) return;
    const out = await apiDeleteProject(activeProject);
    if(out.success){
      toast('Project deleted');
      await refreshTree();
    }else{
      toast(out.message || 'Failed to delete project');
    }
  };

  function renderAll(){
    renderProjects();
    renderTypes();
    renderFiles();
    renderPath();
    if(document.querySelector('.tab.active')?.dataset?.tab === 'integration') renderIntegration();
  }

  renderAll();
</script>
</body>
</html>
