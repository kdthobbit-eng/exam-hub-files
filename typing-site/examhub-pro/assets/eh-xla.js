/* Admin Panel (/xl-admin/): ₹1 check payment. Same server flow as a student's: order on the server, Razorpay checkout, signature checked on the server. */
(function () {
  var b = document.getElementById('xla-pay1'), out = document.getElementById('xla-res');
  if (!b || !window.EHX) return;
  function say(t, ok) { out.hidden = false; out.textContent = t; out.className = 'xla-res' + (ok ? ' ok' : ok === false ? ' no' : ''); }
  function post(p, d) {
    return fetch(EHX.api + p, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': EHX.nonce }, body: JSON.stringify(d || {}) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error(j.message || j.msg || 'कुछ गड़बड़ हुई'); return j; }); });
  }
  function lib() {
    return new Promise(function (ok, no) {
      if (window.Razorpay) return ok();
      var s = document.createElement('script'); s.src = 'https://checkout.razorpay.com/v1/checkout.js'; s.onload = ok; s.onerror = function () { no(new Error('Razorpay का पेज नहीं खुला, इंटरनेट देखें')); }; document.head.appendChild(s);
    });
  }
  b.addEventListener('click', function () {
    b.disabled = true; say('Razorpay से ऑर्डर बना रहे हैं…');
    post('check1').then(function (o) {
      return lib().then(function () {
        var rz = new Razorpay({ key: o.key, order_id: o.order, amount: o.amount, currency: o.currency, name: o.name, description: o.desc, prefill: o.prefill, theme: { color: '#e8590c' },
          handler: function (res) {
            say('पेमेंट हो गया, सर्वर पर पुष्टि कर रहे हैं…');
            post('paid', res).then(function () { say('✅ ₹1 का पेमेंट सफल। Razorpay से पैसा आया और सर्वर ने पुष्टि कर दी। पेमेंट चालू है।', true); setTimeout(function () { location.href = location.pathname + '?t=pay'; }, 2500); })
              .catch(function (e) { say('पेमेंट हुआ पर पुष्टि नहीं हो पाई: ' + e.message, false); b.disabled = false; });
          },
          modal: { ondismiss: function () { if (out.className.indexOf('ok') < 0) { say('पेमेंट विंडो बंद कर दी, कोई पैसा नहीं कटा।'); b.disabled = false; } } }
        });
        rz.on('payment.failed', function (r) { say('पेमेंट नहीं हुआ: ' + ((r && r.error && r.error.description) || 'दोबारा कोशिश करें'), false); b.disabled = false; });
        rz.open();
      });
    }).catch(function (e) { say(e.message, false); b.disabled = false; });
  });
})();

/* copy checking: live total, confirm before release */
(function () {
  var f = document.getElementById('xlc-form'); if (!f) return;
  var out = document.getElementById('xlc-sum'), ms = f.querySelectorAll('[data-xlc-m]');
  function sum() { var t = 0; Array.prototype.forEach.call(ms, function (i) { var v = parseFloat(i.value); if (!isNaN(v)) t += Math.max(0, Math.min(parseFloat(i.max) || v, v)); }); out.textContent = Math.round(t * 2) / 2; }
  Array.prototype.forEach.call(ms, function (i) { i.addEventListener('input', sum); }); sum();
  var rel = f.querySelector('[data-xlc-rel]');
  if (rel) rel.addEventListener('click', function (e) { if (!confirm('अंक जारी करें? विद्यार्थी को अंक और टिप्पणी दिखने लगेंगी।')) e.preventDefault(); });
})();

/* speed (16 Dec): a press shows at once that it is working (thin bar on top, button says so), and a second press can't send the form twice */
(function () {
  var root = document.querySelector('.xla'); if (!root) return;
  function busy(on) { document.documentElement.classList.toggle('xla-busy', !!on); }
  window.addEventListener('pageshow', function () { busy(false); Array.prototype.forEach.call(root.querySelectorAll('[data-xla-was]'), function (b) { b.disabled = false; b.textContent = b.getAttribute('data-xla-was'); b.removeAttribute('data-xla-was'); }); });
  root.addEventListener('submit', function (e) {
    var f = e.target; if (e.defaultPrevented) return;
    if (f.getAttribute('data-xla-sent')) { e.preventDefault(); return; }
    f.setAttribute('data-xla-sent', '1'); setTimeout(function () { f.removeAttribute('data-xla-sent'); }, 15000);
    var s = e.submitter || f.querySelector('button:not([type=button])');
    if (s && s.name) { var h = document.createElement('input'); h.type = 'hidden'; h.name = s.name; h.value = s.value; f.appendChild(h); }
    if (s) { s.setAttribute('data-xla-was', s.textContent); s.textContent = (f.method || '').toLowerCase() === 'post' ? 'सेव हो रहा है…' : 'खुल रहा है…'; s.disabled = true; }
    busy(true);
  });
  root.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]'); if (!a || e.ctrlKey || e.metaKey || e.shiftKey || a.target === '_blank') return;
    var u = a.getAttribute('href'); if (!u || u.charAt(0) === '#' || u.indexOf('/xl-admin/') < 0) return;
    a.classList.add('xla-go'); busy(true);
  });
})();
