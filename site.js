(function(){
  const $ = s => document.querySelector(s), $$ = s => document.querySelectorAll(s);
  $('#y').textContent = new Date().getFullYear();

  // Menu mobilne
  const nav = $('#nav'), mb = $('#menuBtn');
  mb.addEventListener('click', () => { const o = nav.classList.toggle('open'); mb.setAttribute('aria-expanded', o); });
  $$('#nav a').forEach(a => a.addEventListener('click', () => { nav.classList.remove('open'); mb.setAttribute('aria-expanded', false); }));

  // Nagłówek, przycisk do góry, aktywna sekcja
  const hdr = $('#hdr'), tt = $('#toTop');
  const secs = [...$$('main section[id]')];
  function onScroll(){
    const y = window.scrollY;
    hdr.classList.toggle('scrolled', y > 20);
    tt.classList.toggle('show', y > 700);
    let cur = '';
    secs.forEach(s => { if (s.offsetTop - 140 <= y) cur = s.id; });
    $$('#nav a').forEach(a => a.classList.toggle('active', cur && a.getAttribute('href').endsWith('#' + cur) && !a.classList.contains('nav-cta')));
  }
  window.addEventListener('scroll', onScroll, {passive:true}); onScroll();
  tt.addEventListener('click', () => window.scrollTo({top:0, behavior:'smooth'}));

  // Animacje przy przewijaniu
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), {threshold:.12});
    $$('.reveal').forEach(el => io.observe(el));
  } else { $$('.reveal').forEach(el => el.classList.add('in')); }

  // Zakładki dokumentów
  $$('.tab').forEach(t => t.addEventListener('click', () => {
    $$('.tab').forEach(x => x.setAttribute('aria-selected', 'false'));
    $$('.panel').forEach(p => p.classList.remove('show'));
    t.setAttribute('aria-selected', 'true');
    $('#' + t.dataset.t).classList.add('show');
  }));

  // Mapa ładowana na żądanie
  $('#loadMap')?.addEventListener('click', () => {
    const f = document.createElement('iframe');
    f.title = 'Mapa dojazdu – ul. Moniuszki 12, Radom';
    f.loading = 'lazy';
    f.src = 'https://maps.google.com/maps?q=Stanis%C5%82awa%20Moniuszki%2012%2C%2026-600%20Radom&z=16&output=embed';
    $('#map').appendChild(f);
  });


  // Wielkość tekstu
  const fsBtns = $$('.fs button');
  function setFs(v){
    document.documentElement.setAttribute('data-fs', v);
    fsBtns.forEach(b => b.setAttribute('aria-pressed', b.dataset.fs === String(v)));
    try { localStorage.setItem('fs', v); } catch(e) {}
  }
  try { const s = localStorage.getItem('fs'); if (s) setFs(s); } catch(e) {}
  fsBtns.forEach(b => b.addEventListener('click', () => setFs(b.dataset.fs)));

  // Komunikat
  const toast = $('#toast'); let tt2;
  function say(msg){ toast.textContent = msg; toast.classList.add('show'); clearTimeout(tt2); tt2 = setTimeout(() => toast.classList.remove('show'), 2400); }

  // Kopiuj adres
  $('#copyAddr')?.addEventListener('click', () => {
    const t = 'Kancelaria Notarialna Tadeusz Stanisławek, ul. Stanisława Moniuszki 12 lok. 2, 26-600 Radom';
    const done = () => say('Adres skopiowany do schowka');
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(t).then(done, () => say(t));
    else say(t);
  });

  // Drukuj listę dokumentów
  $('#printDocs')?.addEventListener('click', () => {
    $('#printDate').textContent = 'Wydrukowano: ' + new Date().toLocaleDateString('pl-PL');
    document.body.classList.add('print-docs');
    window.print();
    window.addEventListener('afterprint', () => document.body.classList.remove('print-docs'), {once:true});
  });


  // Formularz kontaktowy
  const cf = $('#cform');
  if (cf) {
    const ts = cf.querySelector('[name=ts]'); if (ts) ts.value = Math.floor(Date.now()/1000);
    const msg = $('#cformMsg');
    const params = new URLSearchParams(location.search);
    if (params.get('wyslano') === '1') { msg.className = 'form-msg ok'; msg.textContent = 'Dziękujemy. Wiadomość została wysłana – odpowiemy najszybciej, jak to możliwe.'; }
    if (params.get('blad')) { msg.className = 'form-msg err'; msg.textContent = 'Nie udało się wysłać wiadomości. Prosimy o kontakt telefoniczny: 48 363 09 90 lub 513 775 403.'; }
    cf.addEventListener('submit', async e => {
      e.preventDefault();
      const btn = cf.querySelector('button[type=submit]');
      msg.className = 'form-msg'; msg.textContent = '';
      if (!cf.checkValidity()) { cf.reportValidity(); return; }
      btn.disabled = true; const old = btn.textContent; btn.textContent = 'Wysyłanie…';
      try {
        const r = await fetch(cf.action, { method: 'POST', body: new FormData(cf), headers: { 'Accept': 'application/json' } });
        const d = await r.json().catch(() => ({ ok: false }));
        if (d.ok) { msg.className = 'form-msg ok'; msg.textContent = 'Dziękujemy. Wiadomość została wysłana – odpowiemy najszybciej, jak to możliwe.'; cf.reset(); if (ts) ts.value = Math.floor(Date.now()/1000); }
        else { msg.className = 'form-msg err'; msg.textContent = d.error || 'Nie udało się wysłać wiadomości. Prosimy o kontakt telefoniczny: 48 363 09 90 lub 513 775 403.'; }
      } catch (err) {
        msg.className = 'form-msg err'; msg.textContent = 'Brak połączenia. Prosimy spróbować ponownie lub zadzwonić: 48 363 09 90 lub 513 775 403.';
      }
      btn.disabled = false; btn.textContent = old;
      msg.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  }

  // RODO
  const dlg = $('#rodo');
  if (dlg) {
  $('#openRodo')?.addEventListener('click', () => dlg.showModal ? dlg.showModal() : dlg.setAttribute('open',''));
  $('#closeRodo')?.addEventListener('click', () => dlg.close ? dlg.close() : dlg.removeAttribute('open'));
  dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });
  }
})();
