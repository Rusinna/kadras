/* KADRAS: bendra visų puslapių dalis – žalias pranešimas dingsta po 5 s, slaptažodžio rodymas, automatinis filtro pateikimas. */
(function () {
  'use strict';
  var f = document.querySelector('.flash-ok');
  if (f) setTimeout(function () { f.style.opacity = '0'; setTimeout(function () { f.remove(); }, 400); }, 5000);

  [].forEach.call(document.querySelectorAll('input[type=password]'), function (i) {
    var w = document.createElement('div'); w.className = 'pwwrap';
    i.parentNode.insertBefore(w, i); w.appendChild(i);
    var b = document.createElement('button'); b.type = 'button'; b.className = 'pwbtn'; b.textContent = 'Rodyti';
    b.setAttribute('aria-label', 'Rodyti slaptažodį'); b.setAttribute('aria-pressed', 'false');
    b.addEventListener('click', function () {
      var rodo = i.type === 'password'; i.type = rodo ? 'text' : 'password';
      b.textContent = rodo ? 'Slėpti' : 'Rodyti'; b.setAttribute('aria-pressed', String(rodo));
      b.setAttribute('aria-label', rodo ? 'Slėpti slaptažodį' : 'Rodyti slaptažodį');
    });
    w.appendChild(b);
  });

  [].forEach.call(document.querySelectorAll('select[data-auto-submit]'), function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });
})();
