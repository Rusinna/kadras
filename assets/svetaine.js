/* KADRAS svetainės naršyklės dalis: filtrai, kalendorius, apmokėjimo laikmatis, patvirtinimai. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };

  /* ---- Filtrai: rezultatai atnaujinami tik paspaudus „Rodyti rezultatus“ ---- */
  var fb = $('#filtbtn'), side = $('#filters');
  if (fb && side) fb.addEventListener('click', function () {
    var o = side.classList.toggle('open');
    fb.setAttribute('aria-expanded', o ? 'true' : 'false');
  });

  /* Telefone rezervavimo juosta apačioje: palikti vietos turiniui */
  if ($('#k-cta')) document.body.classList.add('has-cta');

  /* ---- Patvirtinimas prieš negrįžtamą veiksmą ---- */
  document.addEventListener('submit', function (e) {
    var s = e.submitter, m = (s && s.getAttribute('data-confirm')) || e.target.getAttribute('data-confirm');
    // Kitas klausimas, jei pažymėtas susijęs langelis (pvz., „Nėra matomų pažeidimų“, bet spaudžiama „Pažymėti įrangą pažeista“)
    var jei = s && s.getAttribute('data-confirm-jei'), c = jei && document.querySelector(jei);
    if (c && c.checked) m = s.getAttribute('data-confirm-jei-tekstas');
    if (m && !window.confirm(m)) e.preventDefault();
  });

  /* ---- Formos eilutės pridėjimas (techninė informacija) ---- */
  $$('[data-add-row]').forEach(function (b) {
    b.addEventListener('click', function () {
      var box = $(b.getAttribute('data-add-row')), rows = $$('.spec-row', box), naujas = rows[rows.length - 1].cloneNode(true);
      $$('input', naujas).forEach(function (i, n) {
        i.value = ''; i.removeAttribute('aria-invalid'); i.removeAttribute('aria-describedby'); i.removeAttribute('autofocus');
        i.setAttribute('aria-label', (n ? 'Reikšmė ' : 'Savybė ') + (rows.length + 1));
      });
      var del = $('.spec-del', naujas); if (del) del.setAttribute('aria-label', 'Ištrinti ' + (rows.length + 1) + ' eilutę');
      box.appendChild(naujas);
      $('input', naujas).focus();
    });
  });

  /* ---- Techninės informacijos eilutės šalinimas (×); paskutinė eilutė tik išvaloma ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.spec-del'); if (!b) return;
    var row = b.closest('.spec-row'), box = row.parentNode;
    if ($$('.spec-row', box).length > 1) {
      var kita = row.nextElementSibling || row.previousElementSibling;
      row.remove();
      $$('.spec-row', box).forEach(function (r, n) {
        var i = $$('input', r); i[0].setAttribute('aria-label', 'Savybė ' + (n + 1)); i[1].setAttribute('aria-label', 'Reikšmė ' + (n + 1));
        $('.spec-del', r).setAttribute('aria-label', 'Ištrinti ' + (n + 1) + ' eilutę');
      });
      $('input', kita).focus();
    } else { $$('input', row).forEach(function (i) { i.value = ''; }); $('input', row).focus(); }
  });

  /* ---- Nuotraukos: kelios iš karto, peržiūra prieš įkeliant, šalinimas × ---- */
  $$('[data-photos]').forEach(function (box) {
    var input = document.getElementById('f5'), add = $('.padd', box), msg = $('.pmsg');
    var max = +box.getAttribute('data-max'), mb = +box.getAttribute('data-mb'), files = [];
    var dtOk = (function () { try { return !!new DataTransfer(); } catch (x) { return false; } })();
    if (!dtOk || !input) return;   // sena naršyklė – lieka įprastas failų laukas

    function say(t) { msg.textContent = t || ''; }
    function lieka() { return $$('.ptile', box).filter(function (t) { var c = $('input[type=checkbox]', t); return !c || !c.checked; }).length; }
    function zymos() {
      var pirma = true;
      $$('.ptile', box).forEach(function (t) {
        var c = $('input[type=checkbox]', t), aktyvi = !c || !c.checked;
        $('.ptag', t).textContent = aktyvi && pirma ? 'Pagrindinė' : '';
        if (aktyvi) pirma = false;
      });
      add.hidden = lieka() >= max;
    }
    function sinchronizuoti() { var dt = new DataTransfer(); files.forEach(function (f) { dt.items.add(f); }); input.files = dt.files; }
    function prideti(sarasas) {
      var atmesta = [];
      [].slice.call(sarasas).forEach(function (f) {
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { atmesta.push(f.name + ' (netinkamas formatas)'); return; }
        if (f.size > mb * 1048576) { atmesta.push(f.name + ' (didesnė nei ' + mb + ' MB)'); return; }
        if (lieka() >= max) { atmesta.push(f.name + ' (daugiausia ' + max + ' nuotraukų)'); return; }
        files.push(f);
        var t = document.createElement('div'); t.className = 'ptile'; t._f = f;
        t.innerHTML = '<img alt=""><span class="ptag"></span><button type="button" class="pdel" aria-label="Pašalinti ' + f.name.replace(/[<>"&]/g, '') + '"><span></span></button>';
        var r = new FileReader(); r.onload = function () { $('img', t).src = r.result; }; r.readAsDataURL(f);
        box.insertBefore(t, add);
      });
      sinchronizuoti(); zymos();
      say(atmesta.length ? 'Nepridėta: ' + atmesta.join(', ') + '.' : '');
    }
    input.addEventListener('change', function () {
      var naujos = [].slice.call(input.files);
      sinchronizuoti();            // grąžinti jau pasirinktas, tada pridėti naujas
      prideti(naujos);
    });
    box.addEventListener('click', function (e) {
      var b = e.target.closest('button.pdel'); if (!b) return;
      var t = b.closest('.ptile'); files.splice(files.indexOf(t._f), 1); t.remove();
      sinchronizuoti(); zymos(); say(''); input.focus();
    });
    box.addEventListener('change', function (e) { if (e.target.type === 'checkbox') { zymos(); say(''); } });
    ['dragenter', 'dragover'].forEach(function (n) { box.addEventListener(n, function (e) { e.preventDefault(); box.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (n) { box.addEventListener(n, function (e) { e.preventDefault(); box.classList.remove('drag'); }); });
    box.addEventListener('drop', function (e) { if (e.dataTransfer && e.dataTransfer.files.length) prideti(e.dataTransfer.files); });
    zymos();
  });

  /* ---- Komplekto sudėtis: pasirinktų vienetų skaičius ir kaina atskirai ---- */
  $$('[data-kit]').forEach(function (box) {
    function skaiciuoti() {
      var n = 0, s = 0;
      $$('input[data-price]:checked', box).forEach(function (i) { n++; s += +i.getAttribute('data-price'); });
      $('[data-kit-n]', box).textContent = n + ' vnt.';
      $('[data-kit-sum]', box).textContent = (Math.round(s * 100) / 100).toString().replace('.', ',') + ' € / d.';
    }
    box.addEventListener('change', skaiciuoti);
  });

  /* ---- Apmokėjimo laikmatis ---- */
  $$('[data-liko]').forEach(function (el) {
    var pabaiga = Date.now() + (+el.getAttribute('data-liko')) * 1000;
    function rodyti() {
      var s = Math.max(0, Math.round((pabaiga - Date.now()) / 1000));
      el.textContent = Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2);
      if (s === 0) { clearInterval(t); setTimeout(function () { location.reload(); }, 800); }
    }
    var t = setInterval(rodyti, 1000); rodyti();
  });

  /* ---- Užimtumo kalendorius ---- */
  var MEN = ['sausis', 'vasaris', 'kovas', 'balandis', 'gegužė', 'birželis', 'liepa', 'rugpjūtis', 'rugsėjis', 'spalis', 'lapkritis', 'gruodis'];
  function ymd(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function parse(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function eur(v) { return (Math.round(v * 100) / 100).toString().replace('.', ',') + ' €'; }

  $$('.cal[data-busy]:not([data-owner])').forEach(function (cal) {
    var busy = {}; JSON.parse(cal.getAttribute('data-busy')).forEach(function (d) { busy[d] = 1; });
    var min = cal.getAttribute('data-min'), max = cal.getAttribute('data-max'), kaina = +cal.getAttribute('data-price');
    var form = document.getElementById(cal.getAttribute('data-form'));
    var inNuo = form && form.elements.nuo, inIki = form && form.elements.iki;
    var s = inNuo && inNuo.value || null, e = inIki && inIki.value || null;
    var view = parse(s || min); view.setDate(1);
    var title = $('.caltitle', cal), grid = $('.calgrid', cal), msg = $('.calmsg', cal);
    var prev = $('[data-prev]', cal), next = $('[data-next]', cal);
    var minM = parse(min); minM.setDate(1); var maxM = parse(max); maxM.setDate(1);

    function blocked(d) { return d < min || d > max; }
    function rangeBusy(a, b) { for (var d = parse(a); ymd(d) <= b; d.setDate(d.getDate() + 1)) if (busy[ymd(d)]) return true; return false; }
    function say(t) { msg.textContent = t || ''; msg.hidden = !t; }

    function draw() {
      title.textContent = view.getFullYear() + ' m. ' + MEN[view.getMonth()];
      prev.disabled = view <= minM; next.disabled = view >= maxM;
      var h = ['Pr', 'An', 'Tr', 'Kt', 'Pn', 'Št', 'Sk'].map(function (x) { return '<div class="dow" aria-hidden="true">' + x + '</div>'; }).join('');
      var first = (view.getDay() + 6) % 7, days = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();
      for (var i = 0; i < first; i++) h += '<div class="d empty"></div>';
      for (var n = 1; n <= days; n++) {
        var d = ymd(new Date(view.getFullYear(), view.getMonth(), n)), cls, lbl;
        if (blocked(d)) { cls = 'past'; lbl = 'negalima rezervuoti'; }
        else if (busy[d]) { cls = 'busy'; lbl = 'užimta'; }
        else if (s && d >= s && d <= (e || s)) { cls = 'sel'; lbl = 'pasirinkta'; }
        else { cls = 'free'; lbl = 'laisva'; }
        var dis = cls === 'past' || cls === 'busy';
        h += '<button type="button" class="d ' + cls + '" data-d="' + d + '"' + (dis ? ' disabled' : '') +
             ' aria-label="' + d + ', ' + lbl + '"' + (cls === 'sel' ? ' aria-pressed="true"' : '') + '>' + n + '</button>';
      }
      grid.innerHTML = h;
      summary();
    }
    function summary() {
      var ok = !!(s && e);
      if (inNuo) { inNuo.value = ok ? s : ''; inIki.value = ok ? e : ''; }
      var dn = ok ? Math.round((parse(e) - parse(s)) / 864e5) + 1 : 0;
      $$('[data-sel-txt]').forEach(function (x) { x.textContent = ok ? (s === e ? s : s + ' – ' + e) + ' (' + dn + ' d.)' : 'Pasirinkite dienas kalendoriuje'; });
      $$('[data-sel-sum]').forEach(function (x) { x.textContent = ok ? eur(dn * kaina) : '–'; });
      $$('[data-sel-btn]').forEach(function (b) { b.disabled = !ok; });
    }
    grid.addEventListener('click', function (ev) {
      var b = ev.target.closest('button.d'); if (!b || b.disabled) return;
      var d = b.getAttribute('data-d');
      if (!s || e !== s || d < s) { s = d; e = d; say(''); }
      else if (rangeBusy(s, d)) { say('Tarp pasirinktų dienų yra užimta diena. Pasirinkite dienas iš naujo.'); s = d; e = d; }
      else { e = d; say(''); }
      draw();
      var f = $('[data-d="' + d + '"]', grid); if (f) f.focus();
    });
    prev.addEventListener('click', function () { view.setMonth(view.getMonth() - 1); draw(); });
    next.addEventListener('click', function () { view.setMonth(view.getMonth() + 1); draw(); });
    draw();
  });

  /* ---- Savininko kalendorius: nenuomojamų dienų žymėjimas (spustelėti arba braukti per kelias dienas) ---- */
  $$('.cal[data-owner]').forEach(function (cal) {
    var busy = {}; JSON.parse(cal.getAttribute('data-busy')).forEach(function (d) { busy[d] = 1; });
    var input = cal.parentNode.querySelector('input[name=nenuomojamos]');
    var off = {}; input.value.split(',').forEach(function (d) { if (d) off[d] = 1; });
    var min = cal.getAttribute('data-min'), max = cal.getAttribute('data-max');
    var view = parse(min); view.setDate(1);
    var minM = parse(min); minM.setDate(1); var maxM = parse(max); maxM.setDate(1);
    var title = $('.caltitle', cal), grid = $('.calgrid', cal), msg = $('.calmsg', cal);
    var prev = $('[data-prev]', cal), next = $('[data-next]', cal);
    var paint = null, skipClick = false;

    function save() {
      var a = Object.keys(off).filter(function (d) { return off[d]; }).sort();
      input.value = a.join(',');
      msg.textContent = a.length ? 'Pažymėta nenuomojamų dienų: ' + a.length + '. Pakeitimai įsigalios paspaudus „Išsaugoti“.' : 'Nenuomojamų dienų nepažymėta.';
    }
    function draw() {
      title.textContent = view.getFullYear() + ' m. ' + MEN[view.getMonth()];
      prev.disabled = view <= minM; next.disabled = view >= maxM;
      var h = ['Pr', 'An', 'Tr', 'Kt', 'Pn', 'Št', 'Sk'].map(function (x) { return '<div class="dow" aria-hidden="true">' + x + '</div>'; }).join('');
      var first = (view.getDay() + 6) % 7, days = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();
      for (var i = 0; i < first; i++) h += '<div class="d empty"></div>';
      for (var n = 1; n <= days; n++) {
        var d = ymd(new Date(view.getFullYear(), view.getMonth(), n)), cls, lbl;
        if (d < min || d > max) { cls = 'past'; lbl = 'negalima keisti'; }
        else if (busy[d]) { cls = 'busy'; lbl = 'rezervuota'; }
        else if (off[d]) { cls = 'block'; lbl = 'nenuomojama'; }
        else { cls = 'free'; lbl = 'nuomojama'; }
        var dis = cls === 'past' || cls === 'busy';
        h += '<button type="button" class="d ' + cls + '" data-d="' + d + '"' + (dis ? ' disabled' : ' aria-pressed="' + (cls === 'block') + '"') +
             ' aria-label="' + d + ', ' + lbl + '">' + n + '</button>';
      }
      grid.innerHTML = h;
    }
    function set(b, val) {
      if (!b || b.disabled) return;
      var d = b.getAttribute('data-d');
      if (!!off[d] === val) return;
      if (val) off[d] = 1; else delete off[d];
      b.className = 'd ' + (val ? 'block' : 'free');
      b.setAttribute('aria-pressed', val);
      b.setAttribute('aria-label', d + ', ' + (val ? 'nenuomojama' : 'nuomojama'));
      save();
    }
    grid.style.touchAction = 'pan-y';
    grid.addEventListener('pointerdown', function (ev) {
      var b = ev.target.closest('button.d'); if (!b || b.disabled) return;
      ev.preventDefault();
      paint = !off[b.getAttribute('data-d')]; skipClick = true;
      set(b, paint);
    });
    grid.addEventListener('pointermove', function (ev) {
      if (paint === null) return;
      var el = document.elementFromPoint(ev.clientX, ev.clientY);
      set(el && el.closest && el.closest('.calgrid button.d'), paint);
    });
    document.addEventListener('pointerup', function () { paint = null; });
    grid.addEventListener('pointercancel', function () { paint = null; });
    grid.addEventListener('keydown', function () { skipClick = false; });
    grid.addEventListener('click', function (ev) {   // klaviatūra (Enter / tarpas)
      if (skipClick) { skipClick = false; return; }
      var b = ev.target.closest('button.d'); if (b && !b.disabled) set(b, !off[b.getAttribute('data-d')]);
    });
    prev.addEventListener('click', function () { view.setMonth(view.getMonth() - 1); draw(); });
    next.addEventListener('click', function () { view.setMonth(view.getMonth() + 1); draw(); });
    draw(); save();
  });
})();
