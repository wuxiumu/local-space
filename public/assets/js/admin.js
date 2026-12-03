// 统一开源管理后台（Tabler + Marked + CodeMirror 5）
(function () {
  const $ = (id) => document.getElementById(id);
  const VIEW_TITLES = {
    overview: '总览与插槽地图',
    plugins: '首页插件管理',
    settings: '通用站点配置',
    guide: '开源与 AI 扩展指南',
  };

  const state = {
    slots: [],
    plugins: [],
    config: {},
    editor: null,
    editPlugin: null,
    editFile: '',
    readmeModal: null,
    editorModal: null,
  };

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));
  }

  let toastTimer = null;
  function showToast(msg) {
    const el = $('adminToast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 2200);
  }

  function copyText(text, label) {
    if (!text) return;
    const tip = (label || '已复制') + '：' + text;
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(() => showToast(tip), () => showToast('复制失败'));
    } else {
      showToast(text);
    }
  }

  function switchView(view) {
    const key = VIEW_TITLES[view] ? view : 'overview';
    $('pageTitle').textContent = VIEW_TITLES[key];
    document.querySelectorAll('#adminNav a[data-view]').forEach((a) => {
      a.classList.toggle('active', a.dataset.view === key);
    });
    document.querySelectorAll('.admin-view').forEach((sec) => {
      sec.hidden = sec.dataset.viewPanel !== key;
    });
  }

  function detectMode(file) {
    const ext = (file.split('.').pop() || '').toLowerCase();
    const map = {
      json: { name: 'javascript', json: true },
      js: 'javascript',
      css: 'css',
      html: 'htmlmixed',
      php: 'application/x-httpd-php',
      md: 'markdown',
    };
    return map[ext] || 'text/plain';
  }

  function ensureCodeMirror() {
    if (state.editor || typeof window.CodeMirror !== 'function') return state.editor;
    state.editor = window.CodeMirror.fromTextArea($('codeEditorArea'), {
      lineNumbers: true,
      matchBrackets: true,
      autoCloseBrackets: true,
      styleActiveLine: true,
      indentUnit: 2,
      tabSize: 2,
      extraKeys: {
        'Ctrl-S': () => saveCurrentFile(),
        'Cmd-S': () => saveCurrentFile(),
      },
    });
    return state.editor;
  }

  /* ---------- 渲染总览与插槽地图 ---------- */

  function renderOverview() {
    const total = state.plugins.length;
    const enabled = state.plugins.filter((p) => p.enabled).length;
    $('statPlugins').textContent = `${enabled} / ${total}`;
    $('statPluginsSub').textContent = `${enabled} 个运行中 · ${total - enabled} 个已停用`;
    $('navPluginBadge').textContent = String(total);

    const tbody = $('slotMapBody');
    tbody.innerHTML = state.slots.map((slot) => {
      const mounted = state.plugins.filter((p) => p.slot === slot.id);
      const chips = mounted.length
        ? mounted.map((p) => (
          `<span class="badge ${p.enabled ? 'bg-green-lt' : 'bg-secondary-lt'} me-1 mb-1">
            ${esc(p.name)} (${esc(p.id)} · #${p.order})${p.enabled ? '' : ' [已停用]'}
          </span>`
        )).join('')
        : '<span class="text-secondary small">空闲插槽（可直接新增插件挂载）</span>';

      return `
        <tr>
          <td><code>${esc(slot.id)}</code></td>
          <td class="fw-semibold">${esc(slot.name)}</td>
          <td><code>${esc(slot.selector)}</code></td>
          <td>${chips}</td>
          <td class="text-secondary small">${esc(slot.desc)}</td>
        </tr>`;
    }).join('');
  }

  /* ---------- 渲染插件管理卡片 ---------- */

  function renderPlugins() {
    const grid = $('pluginsGrid');
    if (!state.plugins.length) {
      grid.innerHTML = '<div class="col-12"><div class="card card-body text-center text-secondary">暂无插件包，请检查 plugins/ 目录。</div></div>';
      return;
    }

    const slotOptions = (cur) => state.slots.map((s) => (
      `<option value="${esc(s.id)}"${s.id === cur ? ' selected' : ''}>${esc(s.name)} (${esc(s.id)})</option>`
    )).join('');

    grid.innerHTML = state.plugins.map((p) => `
      <div class="col-lg-6">
        <div class="card h-100 ${p.enabled ? '' : 'opacity-75'}" data-plugin-card="${esc(p.id)}">
          <div class="card-header">
            <div>
              <h3 class="card-title mb-1">
                ${esc(p.name)}
                <span class="badge bg-blue-lt ms-2">v${esc(p.version)}</span>
                ${p.has_api ? '<span class="badge bg-purple-lt ms-1">PHP API</span>' : '<span class="badge bg-teal-lt ms-1">纯前端</span>'}
              </h3>
              <div class="plugin-path-chip">
                <span>目录：${esc(p.path)}/</span>
                <button class="btn btn-sm btn-ghost-primary py-0 px-1" type="button" data-copy-path="${esc(p.path)}/">复制给AI</button>
              </div>
            </div>
            <div class="card-actions">
              <label class="form-check form-switch m-0">
                <input class="form-check-input" type="checkbox" data-toggle-id="${esc(p.id)}"${p.enabled ? ' checked' : ''}>
                <span class="form-check-label small">${p.enabled ? '已启用' : '已停用'}</span>
              </label>
            </div>
          </div>

          <div class="card-body d-flex flex-column gap-3">
            <p class="text-secondary mb-0 small">${esc(p.description)}</p>
            ${p.ai_hint ? `<div class="plugin-ai-hint"><strong>AI 定位提示：</strong>${esc(p.ai_hint)}</div>` : ''}

            <div class="row g-2 align-items-end">
              <div class="col-7">
                <label class="form-label small mb-1">挂载插槽（Slot）</label>
                <select class="form-select form-select-sm" data-slot-id="${esc(p.id)}">${slotOptions(p.slot)}</select>
              </div>
              <div class="col-3">
                <label class="form-label small mb-1">排序权重</label>
                <input class="form-control form-control-sm" type="number" data-order-id="${esc(p.id)}" value="${p.order}">
              </div>
              <div class="col-2">
                <button class="btn btn-sm btn-outline-primary w-100" type="button" data-save-pos="${esc(p.id)}">应用</button>
              </div>
            </div>

            <div class="d-flex flex-wrap gap-1">
              ${(p.editable_files || []).map((f) => `<span class="badge bg-light text-dark border font-monospace">${esc(f)}</span>`).join('')}
            </div>
          </div>

          <div class="card-footer d-flex flex-wrap gap-2 justify-content-between">
            <div class="d-flex gap-2">
              ${p.has_readme ? `<button class="btn btn-sm btn-outline-secondary" type="button" data-readme-id="${esc(p.id)}">📖 查看 README</button>` : ''}
              <button class="btn btn-sm btn-outline-primary" type="button" data-edit-id="${esc(p.id)}">✏️ 在线编辑源码</button>
            </div>
            <a class="btn btn-sm btn-primary" href="${esc(p.assets.download_url)}">⬇️ 下载插件 ZIP</a>
          </div>
        </div>
      </div>`).join('');
  }

  /* ---------- 插件文档预览与在线编辑 ---------- */

  async function openReadme(id) {
    const p = state.plugins.find((x) => x.id === id);
    if (!p) return;
    $('readmeModalTitle').textContent = `${p.name} · ${p.path}/README.md`;
    $('readmeDownloadBtn').href = p.assets.download_url;
    $('readmeModalBody').innerHTML = '<div class="text-secondary">正在加载文档…</div>';
    state.readmeModal.show();

    const res = await window.API.pluginReadFile(id, p.files.readme || 'README.md');
    if (res && res.ok) {
      const md = res.content || '';
      $('readmeModalBody').innerHTML = (window.marked && typeof window.marked.parse === 'function')
        ? window.marked.parse(md)
        : `<pre>${esc(md)}</pre>`;
    } else {
      $('readmeModalBody').innerHTML = `<div class="alert alert-danger">${esc(res.msg || '文档加载失败')}</div>`;
    }
  }

  async function openEditor(id, file) {
    const p = state.plugins.find((x) => x.id === id);
    if (!p) return;
    state.editPlugin = p;
    const files = p.editable_files || ['plugin.json'];
    const targetFile = file || files[0];

    $('editorModalTitle').textContent = `编辑插件：${p.name} (${p.id})`;
    $('editorFileTabs').innerHTML = files.map((f) => (
      `<button type="button" class="nav-link ${f === targetFile ? 'active bg-white fw-bold' : ''}" data-ed-file="${esc(f)}">${esc(f)}</button>`
    )).join('');

    state.editorModal.show();
    setTimeout(() => {
      const cm = ensureCodeMirror();
      if (cm) cm.refresh();
    }, 180);

    await loadEditorFile(id, targetFile);
  }

  async function loadEditorFile(id, file) {
    state.editFile = file;
    $('editorFilePath').textContent = `plugins/${id}/${file}`;
    document.querySelectorAll('#editorFileTabs [data-ed-file]').forEach((btn) => {
      const active = btn.dataset.edFile === file;
      btn.classList.toggle('active', active);
      btn.classList.toggle('bg-white', active);
      btn.classList.toggle('fw-bold', active);
    });

    const res = await window.API.pluginReadFile(id, file);
    const cm = ensureCodeMirror();
    if (res && res.ok) {
      if (cm) {
        cm.setOption('mode', detectMode(file));
        cm.setValue(res.content || '');
        setTimeout(() => cm.refresh(), 50);
      } else {
        $('codeEditorArea').value = res.content || '';
      }
    } else {
      showToast(res.msg || '读取文件失败');
    }
  }

  async function saveCurrentFile() {
    if (!state.editPlugin || !state.editFile) return;
    const content = state.editor ? state.editor.getValue() : $('codeEditorArea').value;
    const res = await window.API.pluginSaveFile(state.editPlugin.id, state.editFile, content);
    if (res && res.ok) {
      showToast(`已保存 plugins/${state.editPlugin.id}/${state.editFile}`);
      if (state.editFile === 'plugin.json') {
        await loadPlugins();
      }
    } else {
      showToast(res.msg || '保存失败');
    }
  }

  /* ---------- 数据加载 ---------- */

  async function loadPlugins() {
    const res = await window.API.pluginList();
    if (!res || !res.ok) return;
    state.slots = res.slots || [];
    state.plugins = res.plugins || [];
    renderOverview();
    renderPlugins();
  }

  async function loadConfig() {
    const res = await window.API.siteConfig();
    if (!res || !res.ok) return;
    const cfg = res.config || {};
    state.config = cfg;
    $('adminBrandTitle').textContent = cfg.site_title || 'Local Space';
    $('adminBrandMark').textContent = cfg.brand_mark || 'LS';
    $('cfgSiteTitle').value = cfg.site_title || '';
    $('cfgSubtitle').value = cfg.site_subtitle || '';
    $('cfgBrandMark').value = cfg.brand_mark || '';
    $('cfgFooterNote').value = cfg.footer_note || '';
    $('cfgPublicUrl').value = cfg.public_url || '';
    $('cfgSmbShare').value = cfg.smb_share || '';
    $('cfgPageSize').value = cfg.page_size ?? 12;
    $('cfgRefresh').value = cfg.refresh_interval ?? 10;
    $('cfgDefaultCols').value = String(cfg.default_grid_cols ?? 4);
    $('cfgSmbEnabled').checked = Boolean(cfg.smb_enabled);
    $('cfgShowMarkers').checked = Boolean(cfg.show_slot_markers);
  }

  async function loadSystemSummary() {
    try {
      const d = await window.API.systemInfo();
      if (!d || !d.ok) return;
      $('statSites').textContent = String(d.service?.sites_count ?? '--');
      $('statSitesSub').textContent = `共享文件区：${d.service?.storage?.size_text || '0 B'} (${d.service?.storage?.files ?? 0} 文件)`;
      $('statHost').textContent = d.host?.name || 'LocalHost';
      $('statHostSub').textContent = `${d.host?.os || ''} · PHP ${d.service?.php_version || ''}`;
      $('statRes').textContent = `内存 ${d.memory?.used_pct ?? 0}% · 盘 ${d.disk?.used_pct ?? 0}%`;
      $('statResSub').textContent = `负载 ${d.cpu?.load1 ?? 0} · 运行 ${d.host?.uptime_text || '--'}`;
    } catch (_) {}
  }

  document.addEventListener('DOMContentLoaded', async () => {
    if (window.bootstrap && window.bootstrap.Modal) {
      state.readmeModal = new window.bootstrap.Modal($('readmeModal'));
      state.editorModal = new window.bootstrap.Modal($('editorModal'));
    }

    // 侧边栏切换
    $('adminNav').addEventListener('click', (e) => {
      const a = e.target.closest('a[data-view]');
      if (!a) return;
      e.preventDefault();
      switchView(a.dataset.view);
      history.replaceState(null, '', '#' + a.dataset.view);
    });

    $('btnGoPlugins').addEventListener('click', () => switchView('plugins'));
    $('btnRefreshPlugins').addEventListener('click', async () => {
      await loadPlugins();
      showToast('已刷新插件列表');
    });

    // 插件卡片事件代理
    $('pluginsGrid').addEventListener('click', async (e) => {
      const copyBtn = e.target.closest('[data-copy-path]');
      if (copyBtn) {
        copyText(copyBtn.dataset.copyPath, '已复制插件路径');
        return;
      }
      const readmeBtn = e.target.closest('[data-readme-id]');
      if (readmeBtn) {
        openReadme(readmeBtn.dataset.readmeId);
        return;
      }
      const editBtn = e.target.closest('[data-edit-id]');
      if (editBtn) {
        openEditor(editBtn.dataset.editId);
        return;
      }
      const posBtn = e.target.closest('[data-save-pos]');
      if (posBtn) {
        const id = posBtn.dataset.savePos;
        const slot = document.querySelector(`[data-slot-id="${CSS.escape(id)}"]`).value;
        const order = Number(document.querySelector(`[data-order-id="${CSS.escape(id)}"]`).value);
        const res = await window.API.pluginUpdate(id, { slot, order });
        if (res && res.ok) {
          showToast('插槽与权重已保存');
          await loadPlugins();
        } else {
          showToast(res.msg || '更新失败');
        }
      }
    });

    $('pluginsGrid').addEventListener('change', async (e) => {
      const toggle = e.target.closest('[data-toggle-id]');
      if (!toggle) return;
      const id = toggle.dataset.toggleId;
      const res = await window.API.pluginUpdate(id, { enabled: toggle.checked });
      if (res && res.ok) {
        showToast(`${id} 已${toggle.checked ? '启用' : '停用'}`);
        await loadPlugins();
      } else {
        toggle.checked = !toggle.checked;
        showToast(res.msg || '切换失败');
      }
    });

    // 编辑器文件标签页切换与保存
    $('editorFileTabs').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-ed-file]');
      if (!btn || !state.editPlugin) return;
      loadEditorFile(state.editPlugin.id, btn.dataset.edFile);
    });
    $('btnSaveCode').addEventListener('click', saveCurrentFile);

    // 通用站点配置提交
    $('settingsForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = {
        site_title: $('cfgSiteTitle').value.trim(),
        site_subtitle: $('cfgSubtitle').value.trim(),
        brand_mark: $('cfgBrandMark').value.trim(),
        footer_note: $('cfgFooterNote').value.trim(),
        public_url: $('cfgPublicUrl').value.trim(),
        smb_share: $('cfgSmbShare').value.trim(),
        page_size: Number($('cfgPageSize').value || 12),
        refresh_interval: Number($('cfgRefresh').value || 10),
        default_grid_cols: Number($('cfgDefaultCols').value || 4),
        smb_enabled: $('cfgSmbEnabled').checked,
        show_slot_markers: $('cfgShowMarkers').checked,
      };
      const res = await window.API.saveSiteConfig(payload);
      if (res && res.ok) {
        showToast('通用配置已保存，刷新首页即可生效');
        await loadConfig();
      } else {
        showToast(res.msg || '保存失败');
      }
    });

    // 指南页复制按钮
    $('btnCopyNewPlugin').addEventListener('click', () => copyText($('newPluginSnippet').textContent.trim(), '已复制命令'));
    $('btnCopyAiPrompt').addEventListener('click', () => copyText($('aiPromptSnippet').textContent.trim(), '已复制 AI 模板'));

    await Promise.all([loadPlugins(), loadConfig(), loadSystemSummary()]);

    // 支持从首页「后台编辑」直达某个插件（/admin.html#plugin=system-monitor）
    const hash = location.hash.replace(/^#/, '');
    if (hash.startsWith('plugin=')) {
      const targetId = decodeURIComponent(hash.slice(7));
      switchView('plugins');
      openEditor(targetId);
    } else if (VIEW_TITLES[hash]) {
      switchView(hash);
    }
  });
})();
