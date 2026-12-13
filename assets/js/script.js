/* =========================================================================
   SeyhanRent – arayüz etkileşimleri (saf JavaScript, kütüphane yok)
   Bölümler:
     1. Tema (localStorage)         5. Giriş formu doğrulaması
     2. Sidebar (mobil menü)        6. Araç formu doğrulaması + görsel önizleme
     3. Profil menüsü               7. Silme onay penceresi
     4. Flash mesajları             8. Filtre formu, görsel yedeği
   ========================================================================= */
(function () {
    'use strict';

    var THEME_KEY = 'seyhanrent_theme';   // localStorage anahtarı (yalnızca 'light' veya 'dark' saklanır)
    var PLACEHOLDER = 'assets/images/placeholder.svg';
    var root = document.documentElement;

    /* ------------------------------------------------------------------
       1. TEMA: seçim localStorage'a yazılır, sayfa yenilenince geri okunur.
          (İlk uygulama header.php içindeki küçük inline script ile yapılır.)
       ------------------------------------------------------------------ */
    function getTheme() {
        return root.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    }

    function setTheme(theme) {
        root.setAttribute('data-theme', theme);
        try {
            localStorage.setItem(THEME_KEY, theme);
        } catch (e) { /* localStorage engelliyse tema yalnızca bu sayfada geçerli olur */ }
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', theme === 'dark' ? '#0f1a2e' : '#192E51');
    }

    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            setTheme(getTheme() === 'dark' ? 'light' : 'dark');
        });
    });

    // Başka sekmede tema değişirse bu sekme de güncellensin
    window.addEventListener('storage', function (ev) {
        if (ev.key === THEME_KEY && (ev.newValue === 'dark' || ev.newValue === 'light')) {
            root.setAttribute('data-theme', ev.newValue);
        }
    });

    /* ------------------------------------------------------------------
       2. SIDEBAR (mobil)
       ------------------------------------------------------------------ */
    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (b) {
        b.addEventListener('click', function () { document.body.classList.toggle('sidebar-open'); });
    });
    document.querySelectorAll('[data-sidebar-close]').forEach(function (b) {
        b.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); });
    });

    /* ------------------------------------------------------------------
       3. PROFİL AÇILIR MENÜSÜ
       ------------------------------------------------------------------ */
    var profile = document.querySelector('[data-profile]');
    if (profile) {
        var pBtn = profile.querySelector('[data-profile-toggle]');
        pBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = profile.classList.toggle('open');
            pBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (!profile.contains(e.target)) {
                profile.classList.remove('open');
                pBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /* ------------------------------------------------------------------
       4. FLASH MESAJLARI: kapatma düğmesi + başarılı mesajlar 5 sn sonra kapanır
       ------------------------------------------------------------------ */
    function dismiss(el) {
        el.classList.add('hide');
        setTimeout(function () { el.remove(); }, 320);
    }
    document.querySelectorAll('[data-flash]').forEach(function (el) {
        var close = el.querySelector('[data-flash-close]');
        if (close) close.addEventListener('click', function () { dismiss(el); });
        if (el.classList.contains('flash-success')) {
            setTimeout(function () { if (el.isConnected) dismiss(el); }, 5000);
        }
    });

    /* ------------------------------------------------------------------
       Ortak doğrulama yardımcıları
       ------------------------------------------------------------------ */
    function setFieldError(form, name, message) {
        var input = form.elements[name];
        var box = form.querySelector('[data-error-for="' + name + '"]');
        var field = input && input.closest ? input.closest('.field') : null;
        if (box) {
            box.textContent = message || '';
            box.classList.toggle('show', !!message);
        }
        if (field) field.classList.toggle('has-error', !!message);
    }

    /* ------------------------------------------------------------------
       5. GİRİŞ FORMU (boş alan kontrolü + şifre göster/gizle)
       ------------------------------------------------------------------ */
    document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.parentElement.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            input.classList.toggle('pw-visible', show);
            btn.classList.toggle('on', show);
        });
    });

    var loginForm = document.querySelector('[data-validate-login]');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            var ok = true;
            var u = loginForm.elements.username.value.trim();
            var p = loginForm.elements.password.value;
            setFieldError(loginForm, 'username', u ? '' : 'Kullanıcı adı boş bırakılamaz.');
            setFieldError(loginForm, 'password', p ? '' : 'Şifre boş bırakılamaz.');
            if (!u || !p) ok = false;
            if (!ok) e.preventDefault();
        });
    }

    /* ------------------------------------------------------------------
       6. ARAÇ FORMU: sunucudaki kurallarla aynı doğrulama (kullanıcı deneyimi için;
          asıl güvenlik PHP tarafındadır).
       ------------------------------------------------------------------ */
    var vForm = document.querySelector('[data-vehicle-form]');
    if (vForm) {
        var maxYear = parseInt(vForm.getAttribute('data-max-year'), 10) || (new Date().getFullYear() + 1);
        var FUELS = ['Benzin', 'Dizel', 'Hibrit', 'Elektrik', 'LPG'];
        var GEARS = ['Manuel', 'Otomatik', 'Yarı Otomatik'];
        var STATUSES = ['Müsait', 'Kirada', 'Bakımda'];

        var rules = {
            marka: function (v) {
                if (!v.trim()) return 'Marka boş bırakılamaz.';
                if (v.trim().length > 40) return 'Marka en fazla 40 karakter olabilir.';
                return '';
            },
            model: function (v) {
                if (!v.trim()) return 'Model boş bırakılamaz.';
                if (v.trim().length > 60) return 'Model en fazla 60 karakter olabilir.';
                return '';
            },
            yil: function (v) {
                v = v.trim();
                if (!v) return 'Model yılı boş bırakılamaz.';
                if (!/^\d{4}$/.test(v)) return 'Model yılı 4 haneli geçerli bir sayı olmalıdır.';
                var n = parseInt(v, 10);
                if (n < 1980 || n > maxYear) return 'Model yılı 1980 ile ' + maxYear + ' arasında olmalıdır.';
                return '';
            },
            plaka: function (v) {
                var p = v.replace(/\s+/g, '').toUpperCase();
                if (!p) return 'Plaka boş bırakılamaz.';
                if (!/^(0[1-9]|[1-7][0-9]|8[01])[A-Z]{1,3}\d{2,4}$/.test(p)) return 'Geçerli bir plaka girin (örn: 34 ABC 123).';
                return '';
            },
            yakit: function (v) { return FUELS.indexOf(v) === -1 ? 'Geçerli bir yakıt türü seçin.' : ''; },
            vites: function (v) { return GEARS.indexOf(v) === -1 ? 'Geçerli bir vites türü seçin.' : ''; },
            durum: function (v) { return STATUSES.indexOf(v) === -1 ? 'Geçersiz araç durumu seçildi.' : ''; },
            fiyat: function (v) {
                v = v.trim().replace(',', '.');
                if (!v) return 'Günlük kiralama fiyatı boş bırakılamaz.';
                if (isNaN(Number(v))) return 'Günlük fiyat sayısal bir değer olmalıdır.';
                var n = Number(v);
                if (n < 0) return 'Günlük fiyat negatif olamaz.';
                if (n === 0) return 'Günlük fiyat 0\'dan büyük olmalıdır.';
                if (n > 1000000) return 'Günlük fiyat çok yüksek görünüyor.';
                return '';
            },
            gorsel: function (v) {
                v = v.trim();
                if (!v) return '';
                var isUrl = /^https?:\/\/\S+$/i.test(v);
                var isLocal = /^assets\/images\/[A-Za-z0-9_\-./]+\.(png|jpe?g|webp|gif|svg)$/i.test(v) && v.indexOf('..') === -1;
                return (isUrl || isLocal) ? '' : 'Görsel, http(s) ile başlayan bir URL veya assets/images/ altında bir dosya yolu olmalıdır.';
            }
        };

        function validateField(name) {
            var el = vForm.elements[name];
            if (!el || !rules[name]) return true;
            var msg = rules[name](el.value);
            setFieldError(vForm, name, msg);
            return msg === '';
        }

        Object.keys(rules).forEach(function (name) {
            var el = vForm.elements[name];
            if (!el) return;
            el.addEventListener('blur', function () { validateField(name); });
            el.addEventListener('input', function () {
                // Hata görünüyorsa kullanıcı düzeltirken anlık güncelle
                if (el.closest('.field').classList.contains('has-error')) validateField(name);
            });
        });

        vForm.addEventListener('submit', function (e) {
            var firstBad = null;
            Object.keys(rules).forEach(function (name) {
                if (!validateField(name) && !firstBad) firstBad = vForm.elements[name];
            });
            if (firstBad) {
                e.preventDefault();
                firstBad.focus();
            }
        });

        // Plakayı yazarken büyük harfe çevir
        var plate = vForm.elements.plaka;
        if (plate) plate.addEventListener('input', function () {
            var pos = plate.selectionStart;
            plate.value = plate.value.toUpperCase();
            try { plate.setSelectionRange(pos, pos); } catch (err) { /* bazı tarayıcılarda gerekmez */ }
        });

        // Görsel önizleme
        var imgInput = vForm.elements.gorsel;
        var preview = document.getElementById('image-preview');
        if (imgInput && preview) {
            var timer;
            imgInput.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    var v = imgInput.value.trim();
                    preview.removeAttribute('data-fallback-done');
                    preview.src = v || PLACEHOLDER;
                }, 350);
            });
        }
    }

    /* ------------------------------------------------------------------
       7. SİLME ONAY PENCERESİ
          Her satırdaki silme formu önce modal açar; "Evet, Sil" denince form gönderilir.
       ------------------------------------------------------------------ */
    var modal = document.getElementById('delete-modal');
    if (modal) {
        var pendingForm = null;
        var nameBox = modal.querySelector('[data-modal-name]');

        function openModal(form) {
            pendingForm = form;
            nameBox.textContent = form.getAttribute('data-name') || 'Bu araç';
            modal.hidden = false;
            modal.querySelector('[data-modal-confirm]').focus();
        }
        function closeModal() {
            modal.hidden = true;
            pendingForm = null;
        }

        document.querySelectorAll('[data-delete-form]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (form.getAttribute('data-confirmed') === '1') return;   // onaylandı, gönder
                e.preventDefault();
                openModal(form);
            });
        });
        modal.querySelectorAll('[data-modal-close]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });
        modal.querySelector('[data-modal-confirm]').addEventListener('click', function () {
            if (!pendingForm) return;
            pendingForm.setAttribute('data-confirmed', '1');
            pendingForm.submit();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.hidden) closeModal();
        });
    }

    /* ------------------------------------------------------------------
       8. FİLTRE FORMU + GÖRSEL YEDEĞİ
       ------------------------------------------------------------------ */
    document.querySelectorAll('[data-auto-submit]').forEach(function (sel) {
        sel.addEventListener('change', function () { sel.form.submit(); });
    });

    // Görsel yüklenemezse varsayılan görsele geç (sonsuz döngüyü önlemek için işaretle)
    function applyFallback(img) {
        if (img.getAttribute('data-fallback-done')) return;
        img.setAttribute('data-fallback-done', '1');
        img.src = PLACEHOLDER;
    }
    // 'error' olayı kabarcıklanmaz; yakalama (capture) aşamasında dinlenir
    document.addEventListener('error', function (e) {
        var t = e.target;
        if (t && t.tagName === 'IMG' && t.hasAttribute('data-fallback-img')) applyFallback(t);
    }, true);
    // Script çalışmadan önce hata almış görseller için
    document.querySelectorAll('img[data-fallback-img]').forEach(function (img) {
        if (img.complete && img.naturalWidth === 0) applyFallback(img);
    });
})();
