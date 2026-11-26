// Finder 风格文件管理（前端逻辑，与样式/后端 API 解耦）
(function () {
  const state = { dir: '', view: 'grid', items: [], selected: null };
  const $ = (id) => document.getElementById(id);
  let toastTimer = null;

  function showToast(msg) {
    const t = $('toast');
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 1800);
  }

  function setUpProgress(text) {
    $('upProgress').textContent = text;
  }

  /* ---------- 弹窗 ---------- */
  function openModal({ title, body, okText = '确定', onOk }) {
    const backdrop = $('modalBackdrop');
    const modal = $('modal');
    modal.innerHTML = `<h3></h3><div class="modal-body"></div>
      <div class="actions"><button class="ghost" data-act="cancel">取消</button>
      <button data-act="ok">${okText}</button></div>`;
    modal.querySelector('h3').textContent = title;
    const bodyEl = modal.querySelector('.modal-body');
    if (typeof body === 'string') bodyEl.innerHTML = body; else bodyEl.appendChild(body);
    backdrop.hidden = false;
    modal.querySelector('[data-act="cancel"]').onclick = closeModal;
    modal.querySelector('[data-act="ok"]').onclick = async () => {
      const keepOpen = await onOk(bodyEl);
      if (!keepOpen) closeModal();
    };
    backdrop.onclick = (e) => { if (e.target === backdrop) closeModal(); };
    const first = bodyEl.querySelector('input, textarea');
    if (first) first.focus();
  }
  function closeModal() { $('modalBackdrop').hidden = true; }

  /* ---------- 渲染 ---------- */
  function renderCrumbs() {
    const nav = $('crumbs');
    const parts = state.dir ? state.dir.split('/') : [];
    const mk = (dir, label) => {
      const a = document.createElement('a');
      a.href = '#';
      a.textContent = label;
      a.onclick = (e) => { e.preventDefault(); load(dir); };
      return a;
    };
    nav.innerHTML = '';
    nav.appendChild(mk('', 'storage'));
    let acc = '';
    parts.forEach((p) => {
      acc = acc ? acc + '/' + p : p;
      const sep = document.createElement('span');
      sep.className = 'sep';
      sep.textContent = '›';
      nav.appendChild(sep);
      nav.appendChild(mk(acc, p));
    });
    $('windowTitle').textContent = state.dir ? state.dir.split('/').pop() : 'storage';
  }

  function opsButton(item) {
    const btn = document.createElement('button');
    btn.className = 'mini';
    btn.textContent = '⋯';
    btn.onclick = (e) => { e.stopPropagation(); openMenu(e.currentTarget, item); };
    return btn;
  }

  function renderItems() {
    const box = $('content');
    box.className = 'content ' + state.view;
    box.innerHTML = '';

    const makeOps = (item) => opsButton(item);
    const bind = (el, item) => {
      el.onclick = () => select(item, el);
      el.ondblclick = () => openItem(item);
    };

    if (state.view === 'grid') {
      state.items.forEach((item) => {
        const el = document.createElement('div');
        el.className = 'item';
        const icon = item.is_dir ? '📁' : '📄';
        el.innerHTML = `<div class="icon">${icon}</div><div class="name"></div>
          <div class="meta">${item.is_dir ? '目录' : item.size + ' · ' + item.mtime}</div>`;
        el.querySelector('.name').textContent = item.name;
        el.appendChild(makeOps(item));
        bind(el, item);
        box.appendChild(el);
      });
    } else {
      const table = document.createElement('table');
      table.innerHTML = '<thead><tr><th>名称</th><th>大小</th><th>修改时间</th><th></th></tr></thead>';
      const tbody = document.createElement('tbody');
      state.items.forEach((item) => {
        const tr = document.createElement('tr');
        tr.className = 'item';
        const icon = item.is_dir ? '📁' : '📄';
        tr.innerHTML = `<td><span class="icon">${icon}</span> <span class="name"></span></td>
          <td>${item.is_dir ? '—' : item.size}</td><td>${item.mtime}</td><td class="ops"></td>`;
        tr.querySelector('.name').textContent = item.name;
        tr.querySelector('td:last-child').appendChild(makeOps(item));
        bind(tr, item);
        tbody.appendChild(tr);
      });
      table.appendChild(tbody);
      box.appendChild(table);
    }

    if (!state.items.length) {
      const empty = document.createElement('div');
      empty.style.cssText = 'text-align:center;color:#94a3b8;padding:40px';
      empty.textContent = '目录为空，用上方工具栏新建或上传';
      box.appendChild(empty);
    }
    $('count').textContent = state.items.length + ' 个项目';
    $('selInfo').textContent = state.selected ? '已选中：' + state.selected.name : '';
  }

  function select(item, el) {
    state.selected = item;
    document.querySelectorAll('.item.selected').forEach((n) => n.classList.remove('selected'));
    el.classList.add('selected');
    $('selInfo').textContent = '已选中：' + item.name;
  }

  /* ---------- 右键/操作菜单 ---------- */
  function openMenu(anchor, item) {
    const menu = $('ctxMenu');
    menu.innerHTML = '';
    const add = (label, fn, cls = '') => {
      const b = document.createElement('button');
      b.textContent = label;
      if (cls) b.className = cls;
      b.onclick = () => { closeMenu(); fn(item); };
      menu.appendChild(b);
    };
    if (!item.is_dir && item.is_text) add('查看 / 编辑', openEditor);
    if (!item.is_dir) add('下载', (it) => { location.href = API.url('download', { dir: state.dir, file: it.name }); });
    add('重命名', openRename);
    add('删除', confirmDelete, 'danger');
    const r = anchor.getBoundingClientRect();
    menu.classList.add('open');
    menu.style.left = Math.min(r.left, window.innerWidth - 170) + 'px';
    menu.style.top = (r.bottom + 6) + 'px';
  }
  function closeMenu() { $('ctxMenu').classList.remove('open'); }
  document.addEventListener('click', (e) => {
    if (!e.target.closest('#ctxMenu') && !e.target.closest('.ops')) closeMenu();
  });

  /* ---------- 动作 ---------- */
  async function load(dir) {
    const res = await API.get('list', { dir });
    if (!res.ok) { showToast(res.msg); return; }
    state.dir = res.dir;
    state.items = res.items;
    state.selected = null;
    renderCrumbs();
    renderItems();
  }

  async function openItem(item) {
    if (item.is_dir) {
      load(state.dir ? state.dir + '/' + item.name : item.name);
    } else if (item.is_text) {
      openEditor(item);
    } else {
      location.href = API.url('download', { dir: state.dir, file: item.name });
    }
  }

  function cmMode(name) {
    const ext = (name.split('.').pop() || '').toLowerCase();
    const map = {
      php: { mode: 'application/x-httpd-php', requires: 'php' },
      js: { mode: 'javascript', requires: 'javascript' },
      json: { mode: 'application/json', requires: 'javascript' },
      css: { mode: 'css', requires: 'css' },
      html: { mode: 'htmlmixed', requires: 'htmlmixed' },
      htm: { mode: 'htmlmixed', requires: 'htmlmixed' },
      xml: { mode: 'xml', requires: 'xml' },
      svg: { mode: 'xml', requires: 'xml' },
      md: { mode: 'markdown', requires: 'markdown' },
      markdown: { mode: 'markdown', requires: 'markdown' },
      sh: { mode: 'shell', requires: 'shell' },
      bash: { mode: 'shell', requires: 'shell' },
      conf: { mode: 'shell', requires: 'shell' },
      py: { mode: 'python', requires: 'python' },
      yml: { mode: 'yaml', requires: 'yaml' },
      yaml: { mode: 'yaml', requires: 'yaml' },
      c: { mode: 'text/x-csrc', requires: 'clike' },
      h: { mode: 'text/x-csrc', requires: 'clike' },
      java: { mode: 'text/x-java', requires: 'clike' },
      go: { mode: 'text/x-go', requires: 'go' },
    };
    const m = map[ext];
    if (m && CodeMirror.modes[m.requires]) return m.mode;
    return 'text/plain';
  }

  async function openEditor(item) {
    const res = await API.get('read', { dir: state.dir, file: item.name });
    if (!res.ok) { showToast(res.msg); return; }

    const wrap = document.createElement('div');
    const ta = document.createElement('textarea');
    ta.value = res.content;
    wrap.appendChild(ta);

    openModal({
      title: '编辑：' + item.name,
      body: wrap,
      okText: '保存',
      onOk: async () => {
        const r = await API.post('save', { dir: state.dir, file: item.name, content: editor.getValue() });
        showToast(r.msg);
        if (!r.ok) return true;
        load(state.dir);
      },
    });

    // 弹窗已插入 DOM，再初始化 CodeMirror
    let editor;
    if (typeof CodeMirror === 'function') {
      editor = CodeMirror.fromTextArea(ta, {
        lineNumbers: true,
        mode: cmMode(item.name),
        indentUnit: 4,
        smartIndent: true,
        lineWrapping: false,
        matchBrackets: true,
        autoCloseBrackets: true,
        styleActiveLine: true,
        inputStyle: 'contenteditable',
      });
      editor.setSize('100%', '56vh');
    } else {
      editor = { getValue: () => ta.value };
    }
  }

  function openCreate(kind) {
    const input = document.createElement('input');
    input.type = 'text';
    input.placeholder = kind === 'folder' ? '新目录名称' : '新文件名称';
    openModal({
      title: kind === 'folder' ? '新建文件夹' : '新建文件',
      body: input,
      okText: '创建',
      onOk: async () => {
        const r = await API.post('create', { dir: state.dir, kind, name: input.value });
        showToast(r.msg);
        if (!r.ok) return true;
        load(state.dir);
      },
    });
  }

  function openRename(item) {
    const input = document.createElement('input');
    input.type = 'text';
    input.value = item.name;
    openModal({
      title: '重命名',
      body: input,
      okText: '重命名',
      onOk: async () => {
        const r = await API.post('rename', { dir: state.dir, old: item.name, new: input.value });
        showToast(r.msg);
        if (!r.ok) return true;
        load(state.dir);
      },
    });
  }

  function confirmDelete(item) {
    openModal({
      title: '删除确认',
      body: `<p>确定删除「${item.name}」吗？此操作不可恢复。</p>`,
      okText: '删除',
      onOk: async () => {
        const r = await API.post('delete', { dir: state.dir, target: item.name });
        showToast(r.msg);
        load(state.dir);
      },
    });
  }

  /* ---------- 绑定 ---------- */
  document.addEventListener('DOMContentLoaded', () => {
    $('btnBack').onclick = () => {
      const parts = state.dir.split('/').filter(Boolean);
      parts.pop();
      load(parts.join('/'));
    };
    $('btnNewFile').onclick = () => openCreate('file');
    $('btnNewFolder').onclick = () => openCreate('folder');
    $('btnUpload').onclick = () => $('fileInput').click();

    // Resumable.js 分块上传：大文件 + 断点续传
    if (typeof Resumable === 'function') {
      const r = new Resumable({
        target: '/api/upload.php',
        chunkSize: 4 * 1024 * 1024, // 4MB/块
        simultaneousUploads: 3,
        testChunks: true,           // 已传分块自动跳过（断点续传）
        fileParameterName: 'file',
        generateUniqueIdentifier: (file) =>
          file.size + '-' + file.name.replace(/[^\w\-.]+/g, '_'),
      });
      r.assignBrowse($('fileInput'));

      r.on('fileAdded', (file) => { setUpProgress('上传 ' + file.fileName + ' 0%'); r.upload(); });
      r.on('fileProgress', (file) => {
        setUpProgress('上传 ' + file.fileName + ' ' + Math.floor(file.progress() * 100) + '%');
      });
      r.on('fileSuccess', async (file) => {
        setUpProgress('合并 ' + file.fileName + ' …');
        const j = await API.mergeChunk({
          resumableIdentifier: file.uniqueIdentifier,
          dir: state.dir,
          name: file.fileName,
        });
        setUpProgress('');
        showToast(j.msg || (j.ok ? '上传完成' : '上传失败'));
        load(state.dir);
      });
      r.on('fileError', (file, msg) => {
        setUpProgress('');
        showToast('上传失败：' + file.fileName + ' ' + msg);
      });
    } else {
      // 兜底：Resumable 未加载时退回普通上传
      $('fileInput').onchange = async (e) => {
        const f = e.target.files[0];
        if (!f) return;
        setUpProgress('上传 ' + f.name + ' …');
        const r = await API.upload(state.dir, f);
        setUpProgress('');
        showToast(r.msg);
        e.target.value = '';
        load(state.dir);
      };
    }
    $('btnView').onclick = () => {
      state.view = state.view === 'grid' ? 'list' : 'grid';
      renderItems();
    };
    $('content').onclick = (e) => {
      if (e.target === $('content')) {
        state.selected = null;
        document.querySelectorAll('.item.selected').forEach((n) => n.classList.remove('selected'));
        $('selInfo').textContent = '';
      }
    };
    document.querySelectorAll('[data-dir]').forEach((li) => {
      li.onclick = () => {
        document.querySelectorAll('[data-dir]').forEach((n) => n.classList.remove('active'));
        li.classList.add('active');
        load(li.dataset.dir);
      };
    });
    load('');
  });
})();
