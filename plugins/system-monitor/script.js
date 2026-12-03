(function () {
  window.SpaceHost.registerPlugin('system-monitor', {
    mount(ctx) {
      const { root, config, siteConfig, host } = ctx;
      const q = (name) => root.querySelector('[data-sm="' + name + '"]');

      const refreshSec = Number(config.refresh_seconds ?? siteConfig.refresh_interval ?? 10);
      const maxPoints = Math.max(8, Number(config.max_history_points || 20));
      let autoRefresh = refreshSec > 0;
      let serverOffsetMs = 0;
      let smbUrl = '';
      let chart = null;
      const historyLabels = [];
      const historyValues = [];

      if (config.show_battery === false && q('cardBattery')) q('cardBattery').hidden = true;
      if (config.show_network === false && q('cardNetwork')) q('cardNetwork').hidden = true;
      if (config.show_chart === false && q('chartWrap')) q('chartWrap').hidden = true;

      function setTone(el, tone) {
        if (!el) return;
        el.classList.remove('is-ok', 'is-warn', 'is-hot');
        if (tone) el.classList.add(tone);
      }

      function initChart() {
        const canvas = q('cpuChart');
        if (!canvas || config.show_chart === false || typeof window.Chart !== 'function') return;
        const c2d = canvas.getContext('2d');
        const grad = c2d.createLinearGradient(0, 0, 0, 46);
        grad.addColorStop(0, 'rgba(56, 189, 248, 0.42)');
        grad.addColorStop(1, 'rgba(56, 189, 248, 0.02)');

        chart = new window.Chart(c2d, {
          type: 'line',
          data: {
            labels: historyLabels,
            datasets: [{
              data: historyValues,
              borderColor: '#38bdf8',
              backgroundColor: grad,
              borderWidth: 2,
              pointRadius: 0,
              fill: true,
              tension: 0.35,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            plugins: { legend: { display: false }, tooltip: { enabled: false } },
            scales: {
              x: { display: false },
              y: { display: false, min: 0, max: 100 },
            },
          },
        });
      }

      function pushCpuPoint(pct) {
        const now = new Date();
        historyLabels.push(now.toTimeString().slice(0, 8));
        historyValues.push(Math.min(100, Math.max(0, Number(pct || 0))));
        if (historyLabels.length > maxPoints) {
          historyLabels.shift();
          historyValues.shift();
        }
        if (chart) chart.update();
      }

      function render(d) {
        if (!d || !d.ok) return;
        if (d.timestamp) serverOffsetMs = d.timestamp * 1000 - Date.now();

        const hostInfo = d.host || {};
        const cpu = d.cpu || {};
        const mem = d.memory || {};
        const disk = d.disk || {};
        const batt = d.battery || {};
        const net = d.network || {};
        const svc = d.service || {};

        q('hostName').textContent = hostInfo.name || 'Local Space Host';
        q('hostOs').textContent = [hostInfo.os, hostInfo.build ? '(' + hostInfo.build + ')' : ''].filter(Boolean).join(' ');
        q('hostMeta').textContent = [
          cpu.brand || '',
          cpu.cores ? cpu.cores + ' 核' : '',
          hostInfo.model || '',
          hostInfo.arch || '',
          hostInfo.kernel ? 'Kernel ' + hostInfo.kernel : '',
        ].filter(Boolean).join(' · ');
        q('hostUptime').textContent = hostInfo.uptime_text || '--';
        q('hostBoot').textContent = hostInfo.boot_at || '--';

        q('cpuLoad1').textContent = cpu.load1 !== undefined ? Number(cpu.load1).toFixed(2) : '--';
        q('cpuCores').textContent = (cpu.cores || '--') + ' 核 · 压力 ' + (cpu.load_pct ?? '--') + '%';
        q('cpuBrand').textContent = cpu.brand || '--';
        q('cpuLoadAll').textContent = `5m ${Number(cpu.load5 || 0).toFixed(2)} · 15m ${Number(cpu.load15 || 0).toFixed(2)}`;
        const cpuLevel = q('cpuLevel');
        cpuLevel.textContent = cpu.level || '--';
        setTone(cpuLevel, cpu.load_ratio < 0.7 ? 'is-ok' : (cpu.load_ratio < 1.25 ? 'is-warn' : 'is-hot'));
        const cpuBar = q('cpuBar');
        cpuBar.style.width = Math.min(100, Math.max(4, Number(cpu.load_pct || 0))) + '%';
        cpuBar.classList.toggle('is-hot', Number(cpu.load_ratio || 0) >= 1.25);
        pushCpuPoint(cpu.load_pct);

        const memPct = Number(mem.used_pct || 0);
        const memTotalBytes = Number(mem.total_bytes || 1);
        q('memUsed').textContent = mem.used_text || '--';
        q('memTotal').textContent = '/ ' + (mem.total_text || '--');
        const memPill = q('memPctPill');
        memPill.textContent = memPct.toFixed(1) + '%';
        setTone(memPill, memPct < 70 ? 'is-ok' : (memPct < 88 ? 'is-warn' : 'is-hot'));

        const appPct = Math.min(100, (Number(mem.app_bytes || 0) / memTotalBytes) * 100);
        const wiredPct = Math.min(100 - appPct, (Number(mem.wired_bytes || 0) / memTotalBytes) * 100);
        const compPct = Math.min(100 - appPct - wiredPct, (Number(mem.compressed_bytes || 0) / memTotalBytes) * 100);
        q('memBarApp').style.width = appPct.toFixed(1) + '%';
        q('memBarWired').style.width = wiredPct.toFixed(1) + '%';
        q('memBarComp').style.width = compPct.toFixed(1) + '%';

        const lbls = Array.isArray(mem.labels) ? mem.labels : ['应用', '联动', '压缩'];
        q('memLbl0').textContent = lbls[0] || '应用';
        q('memLbl1').textContent = lbls[1] || '联动';
        q('memLbl2').textContent = lbls[2] || '压缩';
        q('memApp').textContent = mem.app_text || '--';
        q('memWired').textContent = mem.wired_text || '--';
        q('memComp').textContent = mem.compressed_text || '--';
        q('memFree').textContent = mem.free_text || '--';
        if (mem.note) q('memNote').textContent = mem.note;

        const diskPct = Number(disk.used_pct || 0);
        q('diskUsed').textContent = disk.used_text || '--';
        q('diskTotal').textContent = '/ ' + (disk.total_text || '--');
        const diskPill = q('diskPctPill');
        diskPill.textContent = diskPct.toFixed(1) + '%';
        setTone(diskPill, diskPct < 75 ? 'is-ok' : (diskPct < 90 ? 'is-warn' : 'is-hot'));
        q('diskBar').style.width = Math.min(100, Math.max(2, diskPct)) + '%';
        q('diskFree').textContent = disk.free_text || '--';
        q('diskMount').textContent = disk.mount || '/';

        const storage = svc.storage || {};
        q('storageSize').textContent = storage.size_text || '0 B';
        q('storageCount').textContent = `${storage.files ?? 0} 文件 · ${storage.dirs ?? 0} 目录`;

        const battSource = q('battSource');
        battSource.textContent = batt.source || '交流电源';
        if (batt.has_battery && batt.pct !== null && batt.pct !== undefined) {
          const bp = Number(batt.pct);
          q('battPct').textContent = bp + '%';
          q('battState').textContent = batt.state_label || '';
          q('battMode').textContent = batt.source || '--';
          q('battRem').textContent = batt.remaining || (batt.state === 'charged' ? '已满电' : '计算中');
          q('battHint').textContent = batt.state === 'discharging' ? '电池运行中' : '供电稳定';
          const bar = q('battBar');
          bar.style.width = Math.min(100, Math.max(2, bp)) + '%';
          bar.classList.toggle('is-low', bp <= 20);
          setTone(battSource, bp <= 20 ? 'is-hot' : 'is-ok');
        } else {
          q('battPct').textContent = 'AC';
          q('battState').textContent = '直连供电';
          q('battMode').textContent = batt.source || '外接电源';
          q('battRem').textContent = '持续运行';
          q('battBar').style.width = '100%';
          setTone(battSource, 'is-ok');
        }

        const link = q('siteUrl');
        const url = net.url || location.origin + '/';
        link.textContent = url;
        link.href = url;
        smbUrl = net.smb || '';
        q('smbRow').hidden = !net.smb_enabled || !smbUrl;
        q('smbUrl').textContent = smbUrl;
        q('netIface').textContent = net.iface_label || net.iface || 'LAN';
        q('phpInfo').textContent = `PHP ${svc.php_version || '--'} · 端口 ${net.port || 80}`;
        q('platformInfo').textContent = `${hostInfo.platform || ''} 运行中`;

        const ss = svc.sites_stats || {};
        const totalSites = ss.sites_count ?? svc.sites_count;
        if (totalSites !== undefined) {
          q('sitesTotalBig').textContent = String(totalSites);
        }
        q('sitesSizePill').textContent = ss.total_text || '--';
        q('sitesMetaUnit').textContent = `个站点 · ${ss.total_files ?? '--'} 文件`;

        const img = ss.images || {};
        const vid = ss.videos || {};
        const oth = ss.others || {};
        q('sitesBarImg').style.width = Math.min(100, Number(img.pct || 0)).toFixed(1) + '%';
        q('sitesBarVid').style.width = Math.min(100, Number(vid.pct || 0)).toFixed(1) + '%';
        q('sitesBarOther').style.width = Math.min(100, Number(oth.pct || 0)).toFixed(1) + '%';

        q('sitesImgSize').textContent = img.size_text || '0 B';
        q('sitesImgCount').textContent = `${img.count ?? 0} 个 · ${img.pct ?? 0}%`;
        q('sitesVidSize').textContent = vid.size_text || '0 B';
        q('sitesVidCount').textContent = `${vid.count ?? 0} 个 · ${vid.pct ?? 0}%`;
        q('sitesOtherSize').textContent = oth.size_text || '0 B';
        q('sitesOtherCount').textContent = `${oth.count ?? 0} 个 · ${oth.pct ?? 0}%`;

        host.emit('system:updated', d);
      }

      async function fetchStatus(tip) {
        try {
          const data = await window.API.pluginCall('system-monitor', 'status', tip ? { force: 1 } : {});
          render(data);
          if (tip) host.toast('主机与空间统计已刷新');
        } catch (e) {
          if (tip) host.toast('状态刷新失败');
        }
      }

      function tickClock() {
        const now = new Date(Date.now() + serverOffsetMs);
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        const ss = String(now.getSeconds()).padStart(2, '0');
        const el = q('serverClock');
        if (el) el.textContent = `${hh}:${mm}:${ss}`;
      }

      const btnAuto = q('btnAutoRefresh');
      function updateAutoBtn() {
        btnAuto.classList.toggle('is-active', autoRefresh);
        btnAuto.setAttribute('aria-pressed', String(autoRefresh));
        btnAuto.textContent = autoRefresh ? `● ${refreshSec || 10}s 自动刷新` : '○ 自动刷新已暂停';
      }
      updateAutoBtn();

      q('btnRefresh').addEventListener('click', () => fetchStatus(true));
      btnAuto.addEventListener('click', () => {
        autoRefresh = !autoRefresh;
        updateAutoBtn();
        host.toast(autoRefresh ? '已开启自动刷新' : '已暂停自动刷新');
      });
      q('btnCopySmb').addEventListener('click', () => host.copy(smbUrl, '已复制 SMB 地址'));

      host.on('catalog:meta', (meta) => {
        if (!meta) return;
        if (meta.total_all !== undefined) q('sitesTotalBig').textContent = String(meta.total_all);
        if (meta.categories_count !== undefined) q('catsTotal').textContent = meta.categories_count + ' 类';
        if (meta.latest_updated) q('latestUpdated').textContent = meta.latest_updated;
      });

      initChart();
      tickClock();
      const clockId = setInterval(tickClock, 1000);
      fetchStatus(false);

      const pollMs = Math.max(3, refreshSec || 10) * 1000;
      const pollId = setInterval(() => {
        if (autoRefresh && !document.hidden) fetchStatus(false);
      }, pollMs);

      return () => {
        clearInterval(clockId);
        clearInterval(pollId);
        if (chart) chart.destroy();
      };
    },
  });
})();
