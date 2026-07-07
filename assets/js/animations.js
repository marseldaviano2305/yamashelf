(function () {
  'use strict';

  /* Tunggu GSAP + ScrollTrigger siap */
  function onGsap(fn) {
    if (window.gsap && window.ScrollTrigger) {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', function wait() {
        let n = 0;
        const t = setInterval(function () {
          if (window.gsap && window.ScrollTrigger) {
            clearInterval(t);
            fn();
          }
          if (++n > 60) clearInterval(t);
        }, 50);
      });
    }
  }

  // Dideklarasikan di sini (sebelum onGsap dipanggil) karena onGsap()
  // menjalankan callback-nya secara SINKRON kalau GSAP sudah siap saat
  // file ini dieksekusi — termasuk memanggil initFormFields() di bawah,
  // yang butuh _boundFields sudah terisi WeakSet, bukan masih undefined.
  var _boundFields = new WeakSet();

  onGsap(function () {
    gsap.registerPlugin(ScrollTrigger);

    /* ── Hapus semua inline opacity:0 yang dipasang PHP ────── */
    /* Tanpa ini elemen tidak terlihat jika GSAP gagal load     */
    document.querySelectorAll('[style*="opacity:0"], [style*="opacity: 0"]').forEach(function (el) {
      el.style.removeProperty('opacity');
    });

    initHero();
    initScrollReveal();
    initStagger();
    initNavbar();
    initCards();
    initCounters();
    initButtons();
    initFormFields();
    initNotifPanel();
    initCartBadge();
    initFaqAccordion();
    initKontakForm();
  });

  /* ── 1. Hero (hanya pada halaman beranda) ─────────────────── */
  function initHero() {
    var hero = document.querySelector('.hero');
    if (!hero) return;

    var tl = gsap.timeline({ defaults: { ease: 'power3.out', clearProps: 'all' } });
    var eyebrow = hero.querySelector('.eyebrow');
    var h1      = hero.querySelector('h1');
    var lead    = hero.querySelector('.lead');
    var search  = hero.querySelector('.search-card');
    var actions = hero.querySelector('.hero-actions');
    var spines  = hero.querySelectorAll('.spine');

    if (eyebrow) tl.from(eyebrow, { opacity: 0, x: -20, duration: 0.5 }, 0.05);
    if (h1)      tl.from(h1,      { opacity: 0, y: 24,  duration: 0.55 }, 0.15);
    if (lead)    tl.from(lead,    { opacity: 0, y: 18,  duration: 0.5  }, 0.28);
    if (search)  tl.from(search,  { opacity: 0, y: 14,  duration: 0.45 }, 0.38);
    if (actions) tl.from(actions, { opacity: 0, y: 12,  duration: 0.4  }, 0.46);

    if (spines.length) {
      gsap.from(spines, {
        opacity: 0, y: 36, scaleY: 0.65,
        duration: 0.5, ease: 'back.out(1.4)',
        stagger: 0.06, delay: 0.3,
        transformOrigin: 'bottom center',
        clearProps: 'opacity,transform,scaleY',  /* JANGAN clearProps:all — akan hapus background inline */
      });
      /* Float terus-menerus per spine — mulai setelah intro selesai */
      /* intro: delay 0.3 + duration 0.5 + stagger 0.06*8 = ~1.3s */
      var floatStart = 0.3 + 0.5 + (spines.length - 1) * 0.06 + 0.1;
      spines.forEach(function (s, i) {
        gsap.to(s, {
          y: -4 - (i % 3) * 2,
          duration: 2.6 + i * 0.15,
          ease: 'sine.inOut',
          yoyo: true,
          repeat: -1,
          delay: floatStart + i * 0.1,
        });
      });
    }
  }

  /* ── 2. Scroll Reveal — elemen dengan data-anim ─────────────*/
  function initScrollReveal() {
    document.querySelectorAll('[data-anim]').forEach(function (el) {
      var anim  = el.dataset.anim || 'pb-fade-up';
      var delay = (parseInt(el.dataset.delay || 0)) * 0.08;
      var vars  = { opacity: 0, y: 26, duration: 0.55, ease: 'power3.out', delay: delay, clearProps: 'all' };

      if (anim === 'pb-fade-in')     vars = { opacity: 0, duration: 0.45, ease: 'power2.out', delay: delay, clearProps: 'all' };
      if (anim === 'pb-scale-in')    vars = { opacity: 0, scale: 0.9, duration: 0.48, ease: 'back.out(1.5)', delay: delay, clearProps: 'all' };
      if (anim === 'pb-slide-right') vars = { opacity: 0, x: -24, duration: 0.5, ease: 'power3.out', delay: delay, clearProps: 'all' };
      if (anim === 'pb-slide-left')  vars = { opacity: 0, x: 24,  duration: 0.5, ease: 'power3.out', delay: delay, clearProps: 'all' };
      if (anim === 'pb-spring-pop')  vars = { opacity: 0, scale: 0.82, duration: 0.5, ease: 'back.out(2)', delay: delay, clearProps: 'all' };

      ScrollTrigger.create({
        trigger: el,
        start: 'top 90%',
        once: true,
        onEnter: function () { gsap.from(el, vars); },
      });
    });
  }

  /* ── 3. Stagger — children dari elemen data-stagger ─────────*/
  function initStagger() {
    document.querySelectorAll('[data-stagger]').forEach(function (parent) {
      var anim = parent.dataset.stagger || 'pb-fade-up';
      var kids = Array.from(parent.children);
      if (!kids.length) return;

      var vars = { opacity: 0, y: 28, ease: 'power3.out', stagger: 0.09, duration: 0.5, clearProps: 'all' };
      if (anim === 'pb-scale-in') vars = { opacity: 0, scale: 0.88, ease: 'back.out(1.4)', stagger: 0.08, duration: 0.48, clearProps: 'all' };
      if (anim === 'pb-fade-in')  vars = { opacity: 0, ease: 'power2.out', stagger: 0.07, duration: 0.4,  clearProps: 'all' };

      ScrollTrigger.create({
        trigger: parent,
        start: 'top 88%',
        once: true,
        onEnter: function () { gsap.from(kids, vars); },
      });
    });
  }

  /* ── 4. Navbar shadow saat scroll ───────────────────────────*/
  function initNavbar() {
    var nav = document.querySelector('.navbar');
    if (!nav) return;

    ScrollTrigger.create({
      start: 'top -50',
      onUpdate: function (self) {
        nav.style.boxShadow = self.progress > 0
          ? '0 2px 18px rgba(21,49,92,.12)'
          : '';
      },
    });
  }

  /* ── 5. Hover lift pada card buku, kategori, langkah ────────*/
  function initCards() {
    var boundCards = new WeakSet();
    function bind(card) {
      if (boundCards.has(card)) return;
      boundCards.add(card);
      card.addEventListener('mouseenter', function () {
        gsap.to(card, { y: -7, scale: 1.01, duration: 0.25, ease: 'power2.out',
          boxShadow: '0 16px 32px -6px rgba(21,49,92,.2)' });
      });
      card.addEventListener('mouseleave', function () {
        gsap.to(card, { y: 0, scale: 1, duration: 0.28, ease: 'power2.inOut',
          boxShadow: '' });
      });
    }

    document.querySelectorAll('.buku-card, .langkah-card, .testi-card, .kategori-card, .misi-card').forEach(bind);

    /* Tangkap card baru yang dimuat via fetch (katalog) */
    new MutationObserver(function () {
      document.querySelectorAll('.buku-card, .langkah-card, .testi-card, .kategori-card, .misi-card').forEach(bind);
    }).observe(document.body, { childList: true, subtree: true });
  }

  /* ── 6. Stats counter naik ───────────────────────────────────*/
  function initCounters() {
    var strip = document.querySelector('.stats-strip');
    if (!strip) return;
    ScrollTrigger.create({
      trigger: strip,
      start: 'top 82%',
      once: true,
      onEnter: function () {
        strip.querySelectorAll('.num[data-target]').forEach(function (el) {
          var target = parseInt(el.dataset.target) || 0;
          var suffix = el.dataset.suffix || '';
          var obj    = { val: 0 };
          gsap.to(obj, {
            val: target,
            duration: 1.5,
            ease: 'power2.out',
            onUpdate: function () { el.textContent = Math.round(obj.val) + suffix; },
          });
        });
        gsap.from(Array.from(strip.querySelectorAll('.stats-row > *')), {
          opacity: 0, y: 20, stagger: 0.1, duration: 0.5, ease: 'power3.out', clearProps: 'all',
        });
      },
    });
  }

  /* ── 7. Tombol press feel ────────────────────────────────────*/
  function initButtons() {
    var boundBtns = new WeakSet();
    function bind(btn) {
      if (boundBtns.has(btn)) return;
      boundBtns.add(btn);
      btn.addEventListener('mousedown',  function () { gsap.to(btn, { scale: 0.95, duration: 0.1 }); });
      btn.addEventListener('mouseup',    function () { gsap.to(btn, { scale: 1, duration: 0.18, ease: 'back.out(2)' }); });
      btn.addEventListener('mouseleave', function () { gsap.to(btn, { scale: 1, duration: 0.15 }); });
    }
    document.querySelectorAll('.btn, button').forEach(bind);
    new MutationObserver(function () {
      document.querySelectorAll('.btn, button').forEach(bind);
    }).observe(document.body, { childList: true, subtree: true });
  }

  /* ── 8. Form field focus glow ────────────────────────────────*/
  function initFormFields() {
    document.querySelectorAll('input:not([type=hidden]), textarea, select').forEach(function (f) {
      if (_boundFields.has(f)) return;
      _boundFields.add(f);
      f.addEventListener('focus', function () {
        gsap.to(f, { scale: 1.008, duration: 0.18, ease: 'power2.out',
          boxShadow: '0 0 0 2.5px rgba(242,169,59,.45)' });
      });
      f.addEventListener('blur', function () {
        gsap.to(f, { scale: 1, duration: 0.15, ease: 'power2.in',
          boxShadow: '0 0 0 0px rgba(242,169,59,0)' });
      });
    });
  }

  /* ── 9. (dihapus) Notif panel open/close ──────────────────────
     Dropdown notifikasi sekarang murni CSS (lihat includes/navbar.php,
     class .notif-dropdown / .is-open). Sebelumnya di sini ada animasi
     GSAP yang meng-override toggleNotifPanel() — itu justru sumber
     bug "nyangkut" kalau ikon lonceng diklik cepat berkali-kali,
     karena tween JS butuh waktu untuk selesai dan gampang saling
     menimpa. CSS transition ditangani langsung oleh browser, jadi
     tidak pernah nyangkut walau diklik secepat/sesering apapun. */
  function initNotifPanel() { /* sengaja kosong, dibiarkan supaya panggilan di bawah tidak error */ }

  /* ── 10. Cart badge bounce ───────────────────────────────────*/
  function initCartBadge() {
    var el = document.getElementById('navCartCount');
    if (!el) return;
    var last = el.textContent.trim();
    new MutationObserver(function () {
      var cur = el.textContent.trim();
      if (cur !== last) {
        gsap.fromTo(el, { scale: 1.5 }, { scale: 1, duration: 0.3, ease: 'back.out(2)' });
        last = cur;
      }
    }).observe(el, { childList: true, characterData: true, subtree: true });
  }

  /* ── 11. Bell ring (dipanggil dari main.js) ──────────────────*/
  window.pbRingBell = function (count) {
    if (!window._prevNotifCount) window._prevNotifCount = 0;
    if (count > window._prevNotifCount) {
      var svg = document.querySelector('#navNotifBtn svg');
      if (svg && window.gsap) {
        gsap.fromTo(svg, { rotation: 0 },
          { rotation: 18, duration: 0.08, yoyo: true, repeat: 7, ease: 'power1.inOut',
            onComplete: function () { gsap.set(svg, { rotation: 0 }); } });
      }
    }
    window._prevNotifCount = count;
  };

  /* ── 12. Chat bubble animate (dipanggil dari chat.php) ───────*/
  window.animateChatBubble = function (el, isSelf) {
    if (!el || !window.gsap) return;
    gsap.from(el, {
      opacity: 0, x: isSelf ? 16 : -16, scale: 0.93,
      duration: 0.28, ease: 'back.out(1.5)', clearProps: 'all',
    });
  };

  /* ── 13. FAQ accordion (halaman Kontak) ──────────────────────*/
  function initFaqAccordion() {
    document.querySelectorAll('.faq-item').forEach(function (item) {
      var q = item.querySelector('.faq-item__q');
      var a = item.querySelector('.faq-item__a');
      if (!q || !a) return;
      q.addEventListener('click', function () {
        var isOpen = item.classList.contains('is-open');
        if (isOpen) {
          gsap.to(a, { height: 0, duration: 0.28, ease: 'power2.inOut' });
          item.classList.remove('is-open');
        } else {
          item.classList.add('is-open');
          gsap.set(a, { height: 'auto' });
          gsap.from(a, { height: 0, duration: 0.32, ease: 'power2.inOut' });
        }
      });
    });
  }

  /* ── 14. Form kontak — animasi tombol saat "terkirim" ─────────*/
  function initKontakForm() {
    var form = document.querySelector('.js-kontak-form');
    if (!form) return;
    var btn = form.querySelector('.btn-submit');
    if (!btn) return;
    var labelDefault = btn.innerHTML;

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (btn.classList.contains('is-sent')) return;

      gsap.to(btn, { scale: 0.97, duration: 0.08, onComplete: function () {
        btn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg> Terkirim!';
        btn.classList.add('is-sent');
        gsap.fromTo(btn, { scale: 0.97 }, { scale: 1, duration: 0.32, ease: 'back.out(2.2)' });
      }});

      setTimeout(function () {
        if (typeof window.tampilkanToast === 'function') {
          window.tampilkanToast('Pesan terkirim! Tim kami akan membalas lewat email (tampilan demo front-end).');
        }
      }, 350);

      setTimeout(function () {
        gsap.to(btn, { opacity: 0, duration: 0.18, onComplete: function () {
          btn.innerHTML = labelDefault;
          btn.classList.remove('is-sent');
          gsap.to(btn, { opacity: 1, duration: 0.22 });
          form.reset();
        }});
      }, 2600);
    });
  }

})();
