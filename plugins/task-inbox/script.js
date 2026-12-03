(function () {
  const STATUS_NEXT = { todo: 'doing', doing: 'done', done: 'todo' };
  const STATUS_LABEL = { todo: '待处理', doing: '进行中', done: '已完成' };
  const STATUS_GLYPH = { todo: '', doing: '…', done: '✓' };

  window.SpaceHost.registerPlugin('task-inbox', {
    mount(ctx) {
      const { root, config, host } = ctx;
      const q = (name) => root.querySelector('[data-ti="' + name + '"]');
      const esc = host.esc;

      if (config.heading && q('heading')) q('heading').textContent = config.heading;

      const previewLimit = Math.max(3, Number(config.preview_limit || 8));
      const st = {
        status: 'all',
        q: '',
        items: [],
        counts: { all: 0, todo: 0, doing: 0, done: 0 },
        expanded: localStorage.getItem('ti_expanded') !== '0' && config.default_expanded !== false,
        showAll: false,
      };

      function applyExpandState() {
        q('listBody').hidden = !st.expanded;
        q('btnToggleList').textContent = st.expanded ? '▾ 收起列表' : '▸ 展开列表';
      }

      function renderCounts() {
        q('cntAll').textContent = String(st.counts.all ?? 0);
        q('cntTodo').textContent = String(st.counts.todo ?? 0);
        q('cntDoing').textContent = String(st.counts.doing ?? 0);
        q('cntDone').textContent = String(st.counts.done ?? 0);
      }

      function renderList() {
        renderCounts();
        const listEl = q('taskList');
        const total = st.items.length;
        q('filterHint').textContent = `当前显示 ${total} 条记录`;
        q('emptyBox').hidden = total > 0;

        if (total === 0) {
          listEl.innerHTML = '';
          q('moreWrap').hidden = true;
          return;
        }

        const visible = st.showAll ? st.items : st.items.slice(0, previewLimit);
        const hiddenCount = total - visible.length;
        q('moreWrap').hidden = hiddenCount <= 0;
        if (hiddenCount > 0) {
          q('btnShowAll').textContent = `展开剩余 ${hiddenCount} 条记录（共 ${total} 条）`;
        }

        listEl.innerHTML = visible.map((it) => {
          const status = it.status || 'todo';
          const srcCls = it.source === 'X / Twitter' ? ' is-x' : (it.source === 'GitHub' ? ' is-gh' : '');
          const prioBadge = it.priority === 'high'
            ? '<span class="ti-prio is-high">高优先</span>'
            : (it.priority === 'low' ? '<span class="ti-prio is-low">低优先</span>' : '');
          const tagsHtml = (it.tags && it.tags.length)
            ? `<div class="ti-tags">${it.tags.map((t) => `<span class="ti-tag">#${esc(t)}</span>`).join('')}</div>`
            : '';

          return `
            <article class="ti-item is-${esc(status)}" data-item-id="${esc(it.id)}">
              <button class="ti-status-toggle is-${esc(status)}" type="button" data-ti-act="cycle" title="点击切换状态（待处理 → 进行中 → 已完成）">
                ${STATUS_GLYPH[status] || ''}
              </button>
              <div class="ti-item-main">
                <div class="ti-item-top">
                  <span class="ti-source${srcCls}">${esc(it.source || '灵感')}</span>
                  <span class="ti-status-pill is-${esc(status)}">${esc(STATUS_LABEL[status] || '待处理')}</span>
                  ${prioBadge}
                  <span class="ti-time" title="创建：${esc(it.created_at)} · 更新：${esc(it.updated_at)}">创建 ${esc((it.created_at || '').slice(0, 16))}</span>
                </div>
                ${it.url ? `<a class="ti-item-url" href="${esc(it.url)}" target="_blank" rel="noopener">${esc(it.url)}</a>` : ''}
                ${it.note ? `<p class="ti-item-note">${esc(it.note)}</p>` : ''}
                ${tagsHtml}
              </div>
              <div class="ti-item-ops">
                <button class="ti-op is-ai" type="button" data-ti-act="copy-ai" title="复制链接与描述发给 AI 处理">🤖 复制给AI</button>
                <button class="ti-op" type="button" data-ti-act="edit">✏️ 编辑</button>
                <button class="ti-op is-del" type="button" data-ti-act="delete">🗑️ 删除</button>
              </div>
            </article>`;
        }).join('');
      }

      async function fetchList() {
        try {
          const res = await window.API.pluginCall('task-inbox', 'list', {
            status: st.status,
            q: st.q,
          });
          if (res && res.ok) {
            st.items = res.items || [];
            st.counts = res.counts || st.counts;
            renderList();
          }
        } catch (_) {
          host.toast('任务列表加载失败');
        }
      }

      function openModal(item) {
        const isEdit = Boolean(item && item.id);
        q('modalTitle').textContent = isEdit ? '编辑收集记录' : '添加新的收集任务';
        q('editId').value = isEdit ? item.id : '';
        q('editUrl').value = isEdit ? (item.url || '') : '';
        q('editNote').value = isEdit ? (item.note || '') : '';
        q('editTags').value = isEdit ? ((item.tags || []).join(' ')) : '';
        q('editPriority').value = isEdit ? (item.priority || 'normal') : 'normal';
        q('editStatus').value = isEdit ? (item.status || 'todo') : 'todo';
        q('modalBackdrop').hidden = false;
        setTimeout(() => q('editUrl').focus(), 20);
      }

      function closeModal() {
        q('modalBackdrop').hidden = true;
      }

      // 快速添加提交
      q('quickForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const raw = q('quickRaw').value.trim();
        if (!raw) {
          host.toast('请先粘贴链接或输入文字描述');
          q('quickRaw').focus();
          return;
        }
        const res = await window.API.pluginPost('task-inbox', 'create', {
          raw,
          tags: q('quickTags').value.trim(),
          priority: q('quickPriority').value,
        });
        if (res && res.ok) {
          q('quickRaw').value = '';
          q('quickTags').value = '';
          q('quickPriority').value = 'normal';
          st.expanded = true;
          localStorage.setItem('ti_expanded', '1');
          applyExpandState();
          host.toast('已收入任务收集箱');
          await fetchList();
        } else {
          host.toast((res && res.msg) || '添加失败');
        }
      });

      // 状态筛选标签
      q('statusTabs').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-ti-status]');
        if (!btn) return;
        st.status = btn.dataset.tiStatus || 'all';
        st.showAll = false;
        q('statusTabs').querySelectorAll('[data-ti-status]').forEach((b) => {
          b.classList.toggle('is-active', b === btn);
        });
        if (!st.expanded) {
          st.expanded = true;
          localStorage.setItem('ti_expanded', '1');
          applyExpandState();
        }
        fetchList();
      });

      // 列表内搜索（防抖）
      let filterTimer = null;
      q('filterInput').addEventListener('input', () => {
        clearTimeout(filterTimer);
        filterTimer = setTimeout(() => {
          st.q = q('filterInput').value.trim();
          st.showAll = false;
          fetchList();
        }, 180);
      });

      // 列表项操作（切状态 / 复制给AI / 编辑 / 删除）
      q('taskList').addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-ti-act]');
        if (!btn) return;
        const card = btn.closest('[data-item-id]');
        if (!card) return;
        const id = card.dataset.itemId;
        const item = st.items.find((x) => x.id === id);
        if (!item) return;

        const act = btn.dataset.tiAct;
        if (act === 'cycle') {
          const nextStatus = STATUS_NEXT[item.status || 'todo'] || 'todo';
          const res = await window.API.pluginPost('task-inbox', 'update', { id, status: nextStatus });
          if (res && res.ok) {
            host.toast('状态已更新为：' + STATUS_LABEL[nextStatus]);
            await fetchList();
          }
        } else if (act === 'copy-ai') {
          const parts = [];
          if (item.url) parts.push(item.url);
          if (item.note) parts.push('说明：' + item.note);
          host.copy(parts.join('\n'), '已复制任务给 AI');
        } else if (act === 'edit') {
          openModal(item);
        } else if (act === 'delete') {
          if (!confirm('确定删除这条收集记录吗？')) return;
          const res = await window.API.pluginPost('task-inbox', 'delete', { id });
          if (res && res.ok) {
            host.toast('已删除');
            await fetchList();
          } else {
            host.toast((res && res.msg) || '删除失败');
          }
        }
      });

      // 弹窗提交（新建或编辑）
      q('modalForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = q('editId').value.trim();
        const payload = {
          url: q('editUrl').value.trim(),
          note: q('editNote').value.trim(),
          tags: q('editTags').value.trim(),
          priority: q('editPriority').value,
          status: q('editStatus').value,
        };
        if (!payload.url && !payload.note) {
          host.toast('请至少填写链接或文字描述');
          return;
        }
        const op = id ? 'update' : 'create';
        if (id) payload.id = id;
        const res = await window.API.pluginPost('task-inbox', op, payload);
        if (res && res.ok) {
          closeModal();
          host.toast(id ? '记录已更新' : '已添加到收集箱');
          st.expanded = true;
          applyExpandState();
          await fetchList();
        } else {
          host.toast((res && res.msg) || '保存失败');
        }
      });

      // 顶部操作按钮
      q('btnOpenCreate').addEventListener('click', () => openModal(null));
      q('btnCloseModal').addEventListener('click', closeModal);
      q('btnCancelModal').addEventListener('click', closeModal);
      q('modalBackdrop').addEventListener('click', (e) => {
        if (e.target === q('modalBackdrop')) closeModal();
      });

      q('btnToggleList').addEventListener('click', () => {
        st.expanded = !st.expanded;
        localStorage.setItem('ti_expanded', st.expanded ? '1' : '0');
        applyExpandState();
      });

      q('btnShowAll').addEventListener('click', () => {
        st.showAll = true;
        renderList();
      });

      q('btnExportMd').addEventListener('click', async () => {
        const res = await window.API.pluginCall('task-inbox', 'export_md');
        if (res && res.ok) {
          host.copy(res.markdown || '', `已复制 Markdown 清单（${res.total} 条）`);
        }
      });

      const onEsc = (e) => {
        if (e.key === 'Escape' && !q('modalBackdrop').hidden) closeModal();
      };
      document.addEventListener('keydown', onEsc);

      applyExpandState();
      fetchList();

      return () => {
        document.removeEventListener('keydown', onEsc);
      };
    },
  });
})();
