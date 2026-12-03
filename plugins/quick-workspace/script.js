(function () {
  window.SpaceHost.registerPlugin('quick-workspace', {
    mount(ctx) {
      const { root, config, host } = ctx;
      const q = (name) => root.querySelector('[data-qw="' + name + '"]');
      if (config.heading && q('heading')) q('heading').textContent = config.heading;
      const cmd = config.new_plugin_cmd || 'bash scripts/new_plugin.sh my-widget "我的组件" main';
      if (q('cmdText')) q('cmdText').textContent = cmd;

      q('btnToggleMarkers').addEventListener('click', () => {
        host.toggleSlotMarkers();
      });
      q('btnCopyCmd').addEventListener('click', () => {
        host.copy(cmd, '已复制新建插件命令');
      });
    },
  });
})();
