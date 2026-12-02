// 迭代记录页：「记录一次优化」表单 → POST /p/<id>/api/changes
document.querySelectorAll('form[data-changes-form]').forEach(function (form) {
  var msg = form.querySelector('[data-changes-msg]');
  var btn = form.querySelector('button[type=submit]');

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var body = {};
    ['title', 'version', 'what', 'why', 'next'].forEach(function (k) {
      body[k] = (form.elements[k].value || '').trim();
    });
    btn.disabled = true;
    msg.textContent = '写入中…';
    msg.className = 'pc-msg';

    fetch(form.dataset.changesUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) throw new Error(j.msg || '写入失败');
        msg.textContent = '已记录 v' + j.version + '，正在刷新…';
        msg.className = 'pc-msg is-ok';
        setTimeout(function () { location.reload(); }, 600);
      })
      .catch(function (err) {
        btn.disabled = false;
        msg.textContent = err.message;
        msg.className = 'pc-msg is-err';
      });
  });
});
