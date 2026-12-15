/**
 * EFOR Şifre / Lisans — Arayüz (Laravel Sunucu Taraflı API Uyumlu)
 */
(function () {
  "use strict";

  var BEKLEYEN_ANAHTAR = "efor_sifre_bekleyen_kod";
  var BEKLEYEN_LISANS = "efor_sifre_bekleyen_lisans";
  var AKTIF_SEKME_ANAHTAR = "efor_sifre_aktif_sekme";

  var body = document.body;
  var oturumAcik = body.getAttribute("data-oturum") === "1";
  var URL_GIRIS = body.getAttribute("data-url-giris");
  var URL_KILIT = body.getAttribute("data-url-kilit");
  var URL_DOGRULA = body.getAttribute("data-url-dogrula");
  var URL_COZ = body.getAttribute("data-url-coz");
  var URL_LISANS = body.getAttribute("data-url-lisans");
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var CSRF_TOKEN = csrfMeta ? csrfMeta.getAttribute("content") : "";

  var profilSifresiInput = document.getElementById("ef-ref-b");
  var brandSub = document.getElementById("brand-sub");
  var authBox = document.getElementById("shared-auth");
  var authLockMsg = document.getElementById("auth-lock-msg");
  var capsHint = document.getElementById("caps-hint");
  var kilitTimer = null;
  var kilitBitis = 0;
  var capsLockAcik = false;

  function apiPost(url, payload) {
    return fetch(url, {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "X-CSRF-TOKEN": CSRF_TOKEN
      },
      body: JSON.stringify(payload || {})
    }).then(function (yanit) {
      return yanit.json().then(function (veri) {
        return { status: yanit.status, ok: yanit.ok, veri: veri };
      });
    });
  }

  function capsLockUiYansit() {
    if (!capsHint || oturumAcik || !authBox) return;
    capsHint.hidden = !capsLockAcik;
  }

  function capsLockDurumu(e) {
    if (!e || typeof e.getModifierState !== "function") return;
    capsLockAcik = e.getModifierState("CapsLock");
    capsLockUiYansit();
  }

  document.addEventListener("keydown", capsLockDurumu);
  document.addEventListener("keyup", capsLockDurumu);
  document.addEventListener("mousedown", capsLockDurumu);

  if (profilSifresiInput) {
    profilSifresiInput.setAttribute("readonly", "readonly");
    var readonlyAc = function () {
      if (kilitBitis > Date.now()) return;
      profilSifresiInput.removeAttribute("readonly");
    };
    profilSifresiInput.addEventListener("focus", function (e) { readonlyAc(); capsLockDurumu(e); });
    profilSifresiInput.addEventListener("click", function (e) { readonlyAc(); capsLockDurumu(e); });
    profilSifresiInput.addEventListener("mousedown", capsLockDurumu);
    setTimeout(readonlyAc, 400);
  }

  if (authBox) {
    authBox.addEventListener("mousedown", capsLockDurumu);
  }

  function sureMetni(kalanSn) {
    var s = Math.max(0, Math.ceil(kalanSn));
    var dk = Math.floor(s / 60);
    var sn = s % 60;
    return dk > 0 ? dk + " dk " + (sn < 10 ? "0" : "") + sn + " sn" : s + " saniye";
  }

  function kilitUiGuncelle() {
    if (!authLockMsg || !authBox) return;
    var kalan = Math.ceil((kilitBitis - Date.now()) / 1000);
    if (kalan <= 0) {
      kilitBitis = 0;
      authBox.classList.remove("is-locked");
      authLockMsg.hidden = true;
      authLockMsg.textContent = "";
      if (profilSifresiInput) {
        profilSifresiInput.removeAttribute("disabled");
        profilSifresiInput.removeAttribute("readonly");
      }
      if (kilitTimer) { clearInterval(kilitTimer); kilitTimer = null; }
      return;
    }
    authBox.classList.add("is-locked");
    authLockMsg.hidden = false;
    authLockMsg.textContent = "Çok fazla hatalı deneme. " + sureMetni(kalan) + " sonra tekrar deneyin.";
    if (profilSifresiInput) {
      profilSifresiInput.setAttribute("disabled", "disabled");
      profilSifresiInput.setAttribute("readonly", "readonly");
    }
  }

  function kilitBaslat(bekleSaniye) {
    var sn = Math.max(0, parseInt(bekleSaniye, 10) || 0);
    if (sn <= 0) { kilitBitis = 0; kilitUiGuncelle(); return; }
    kilitBitis = Date.now() + sn * 1000;
    kilitUiGuncelle();
    if (kilitTimer) clearInterval(kilitTimer);
    kilitTimer = setInterval(kilitUiGuncelle, 250);
  }

  function kilitDurumuCek() {
    if (oturumAcik || !authBox) return;
    fetch(URL_KILIT, { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" })
      .then(function (r) { return r.json(); })
      .then(function (veri) {
        if (veri && veri.kilitli && veri.bekle_saniye > 0) kilitBaslat(veri.bekle_saniye);
      })
      .catch(function () {});
  }

  var tabButtons = document.querySelectorAll(".tab");
  var panelDecode = document.getElementById("panel-decode");
  var panelLicense = document.getElementById("panel-license");
  var decodeForm = document.getElementById("decode-form");
  var manualInput = document.getElementById("manual-code");
  var solveBtn = document.getElementById("solve-btn");
  var resultBox = document.getElementById("result");
  var resultCode = document.getElementById("result-code");
  var resultMeta = document.getElementById("result-meta");
  var errorBox = document.getElementById("error");

  var licenseForm = document.getElementById("license-form");
  var serialInput = document.getElementById("serial-input");
  var macInput = document.getElementById("mac-input");
  var licenseBtn = document.getElementById("license-btn");
  var licenseResult = document.getElementById("license-result");
  var licenseSeedEl = document.getElementById("license-seed");
  var licenseMovEl = document.getElementById("license-mov");
  var licenseError = document.getElementById("license-error");
  var copySeedBtn = document.getElementById("copy-seed");
  var copyMovBtn = document.getElementById("copy-mov");

  kilitDurumuCek();

  function guvenliDecode(metin) {
    try { return decodeURIComponent(String(metin || "").replace(/\+/g, " ")); }
    catch (e) { return String(metin || ""); }
  }

  function sorguKodunuAl(sorgu) {
    var icerik = String(sorgu || "").replace(/^\?/, "").trim();
    if (!icerik) return "";
    try {
      var params = new URLSearchParams("?" + icerik);
      var isimli = params.get("kod") || params.get("sifre") || params.get("c");
      if (isimli) return isimli.trim();
    } catch (e) {}
    if (icerik.indexOf("=") === -1) return guvenliDecode(icerik).trim();
    var ilkParca = icerik.split("&")[0];
    var esittir = ilkParca.indexOf("=");
    var anahtar = esittir === -1 ? ilkParca : ilkParca.slice(0, esittir);
    var deger = esittir === -1 ? "" : ilkParca.slice(esittir + 1);
    if (anahtar && !/^(kod|sifre|c)$/i.test(anahtar) && !deger) return guvenliDecode(anahtar).trim();
    return deger ? guvenliDecode(deger).trim() : "";
  }

  function urlKodunuAl() { return sorguKodunuAl(window.location.search || ""); }

  function manuelKodunuAl(ham) {
    var metin = String(ham || "").trim();
    if (!metin) return "";
    var soru = metin.indexOf("?");
    return soru === -1 ? metin : sorguKodunuAl(metin.slice(soru + 1));
  }

  function hataGoster(kutu, mesaj) { kutu.hidden = false; kutu.textContent = mesaj; }
  function hataGizle(kutu) { kutu.hidden = true; kutu.textContent = ""; }

  function sunucuyaGiris(profilSifresi) {
    return apiPost(URL_GIRIS, { profilSifresi: profilSifresi }).then(function (res) {
      var veri = res.veri;
      if (veri && veri.bekle_saniye > 0) kilitBaslat(veri.bekle_saniye);
      if (!res.ok || !veri || !veri.ok) {
        throw new Error((veri && veri.hata) || "Giriş başarısız.");
      }
      return veri;
    });
  }

  function oturumDogrula() {
    return fetch(URL_DOGRULA, { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" })
      .then(function (r) { return r.json(); })
      .then(function (veri) {
        if (!veri || !veri.gecerli) {
          throw new Error((veri && veri.mesaj) || "Oturum geçersiz. Profil şifrenizi tekrar girin.");
        }
        return veri;
      });
  }

  function oturumGecersizIsle(mesaj, hataKutu) {
    oturumAcik = false;
    if (hataKutu) hataGoster(hataKutu, mesaj);
    setTimeout(function () { window.location.reload(); }, 1200);
  }

  if (oturumAcik) {
    setInterval(function () {
      oturumDogrula().catch(function (err) {
        oturumGecersizIsle(err.message || "Oturum geçersiz.", null);
      });
    }, 45000);
  }

  function sifreAl() {
    if (oturumAcik) return { ok: true, sifre: "" };
    if (kilitBitis > Date.now()) {
      var kalan = Math.ceil((kilitBitis - Date.now()) / 1000);
      return { ok: false, hata: "Çok fazla hatalı deneme. " + sureMetni(kalan) + " sonra tekrar deneyin." };
    }
    if (!profilSifresiInput) return { ok: false, hata: "Oturum bulunamadı. Sayfayı yenileyin." };
    var sifre = (profilSifresiInput.value || "").trim();
    if (!sifre) return { ok: false, hata: "Profil Şifresi zorunludur." };
    return { ok: true, sifre: sifre };
  }

  function sifreTemizle() {
    if (profilSifresiInput) { profilSifresiInput.value = ""; profilSifresiInput.blur(); }
  }

  function oturumIle(sifre, sekme, onHazir, onHata) {
    if (oturumAcik) { onHazir(false); return; }
    sunucuyaGiris(sifre)
      .then(function () {
        sifreTemizle();
        try { sessionStorage.setItem(AKTIF_SEKME_ANAHTAR, sekme); } catch (e) {}
        onHazir(true);
      })
      .catch(onHata);
  }

  function kopyala(metin, btn) {
    if (!metin || !btn) return;
    var yazi = btn.querySelector("span") || btn;
    var eski = yazi.textContent || "Kopyala";
    function geriBildirim() {
      yazi.textContent = "Kopyalandı";
      if (btn._kopyaTimer) clearTimeout(btn._kopyaTimer);
      btn._kopyaTimer = setTimeout(function () { yazi.textContent = eski; btn._kopyaTimer = null; }, 1600);
    }
    var ta = document.createElement("textarea");
    ta.value = metin;
    ta.setAttribute("readonly", "");
    ta.style.cssText = "position:fixed;top:0;left:0;width:1px;height:1px;opacity:0;";
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    ta.setSelectionRange(0, metin.length);
    var ok = false;
    try { ok = document.execCommand("copy"); } catch (e) {}
    document.body.removeChild(ta);
    if (ok) { geriBildirim(); return; }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(metin).then(geriBildirim).catch(function () {});
    }
  }

  function sekmeAc(ad) {
    var decodeMi = ad === "decode";
    tabButtons.forEach(function (btn) {
      var aktif = btn.getAttribute("data-tab") === ad;
      btn.classList.toggle("is-active", aktif);
      btn.setAttribute("aria-selected", aktif ? "true" : "false");
    });
    panelDecode.hidden = !decodeMi;
    panelLicense.hidden = decodeMi;
    panelDecode.classList.toggle("is-active", decodeMi);
    panelLicense.classList.toggle("is-active", !decodeMi);
    if (brandSub) brandSub.textContent = decodeMi ? "Şifre Çözücü" : "Lisanslama";
    try { sessionStorage.setItem(AKTIF_SEKME_ANAHTAR, ad); } catch (e) {}
    capsLockUiYansit();
  }

  tabButtons.forEach(function (btn) {
    btn.addEventListener("click", function (e) {
      capsLockDurumu(e);
      sekmeAc(btn.getAttribute("data-tab"));
    });
  });

  (function () {
    var kayit = "";
    try { kayit = sessionStorage.getItem(AKTIF_SEKME_ANAHTAR) || ""; } catch (e) {}
    if (kayit === "license" || kayit === "decode") sekmeAc(kayit);
  })();

  function cozulecekKoduSec() {
    var manuelHam = (manualInput.value || "").trim();
    if (manuelHam) {
      var manuelKod = manuelKodunuAl(manuelHam);
      return manuelKod ? { kod: manuelKod, kaynak: "Manuel giriş" } : { kod: "", kaynak: "" };
    }
    var urlKod = urlKodunuAl();
    return urlKod ? { kod: urlKod, kaynak: "Adres satırı" } : { kod: "", kaynak: "" };
  }

  function cozVeGoster(secim) {
    return apiPost(URL_COZ, { kod: secim.kod }).then(function (res) {
      var sonuc = res.veri;
      if (res.status === 403 || (sonuc && sonuc.oturumDustu)) {
        oturumGecersizIsle((sonuc && sonuc.hata) || "Oturum geçersiz.", errorBox);
        return;
      }
      if (!sonuc || !sonuc.ok) {
        resultBox.hidden = true;
        hataGoster(errorBox, (sonuc && sonuc.hata) || "Kod geçersiz.");
        return;
      }
      hataGizle(errorBox);
      resultBox.hidden = false;
      resultCode.textContent = sonuc.sifre;
      resultMeta.textContent = sonuc.yontem + " · Kaynak: " + secim.kaynak;
    });
  }

  (function bekleyeniCoz() {
    if (!oturumAcik) return;
    var bekleyen = "";
    try {
      bekleyen = sessionStorage.getItem(BEKLEYEN_ANAHTAR) || "";
      sessionStorage.removeItem(BEKLEYEN_ANAHTAR);
    } catch (e) {}
    if (!bekleyen) return;
    sekmeAc("decode");
    manualInput.value = bekleyen;
    cozVeGoster({ kod: bekleyen, kaynak: "Manuel giriş" });
  })();

  decodeForm.addEventListener("submit", function (e) {
    e.preventDefault();
    hataGizle(errorBox);

    var secim = cozulecekKoduSec();
    if (!secim.kod) {
      hataGoster(errorBox, "Çözülecek metin yok. Lütfen alanı doldurun.");
      manualInput.focus();
      return;
    }

    var sifreSonuc = sifreAl();
    if (!sifreSonuc.ok) {
      hataGoster(errorBox, sifreSonuc.hata);
      if (profilSifresiInput) profilSifresiInput.focus();
      return;
    }

    solveBtn.disabled = true;

    oturumIle(
      sifreSonuc.sifre,
      "decode",
      function (yenilemeGerekli) {
        if (yenilemeGerekli) {
          try { sessionStorage.setItem(BEKLEYEN_ANAHTAR, secim.kod); } catch (err) {}
          window.location.reload();
          return;
        }
        cozVeGoster(secim).finally(function () { solveBtn.disabled = false; });
      },
      function (err) {
        hataGoster(errorBox, err.message || "Giriş başarısız.");
        solveBtn.disabled = false;
      }
    );
  });

  function lisansUretVeGoster() {
    return apiPost(URL_LISANS, {
      serial: serialInput.value,
      mac: macInput.value
    }).then(function (res) {
      var uretim = res.veri;
      if (res.status === 403 || (uretim && uretim.oturumDustu)) {
        oturumGecersizIsle((uretim && uretim.hata) || "Oturum geçersiz.", licenseError);
        return;
      }
      if (!uretim || !uretim.ok) {
        hataGoster(licenseError, (uretim && uretim.hata) || "Kod geçersiz.");
        return;
      }
      hataGizle(licenseError);
      licenseResult.hidden = false;
      licenseSeedEl.textContent = uretim.licenseSeed;
      licenseMovEl.textContent = uretim.movText;
      copySeedBtn.hidden = false;
      copyMovBtn.hidden = false;
    });
  }

  copySeedBtn.addEventListener("click", function () { kopyala(licenseSeedEl.textContent, copySeedBtn); });
  copyMovBtn.addEventListener("click", function () { kopyala(licenseMovEl.textContent, copyMovBtn); });

  licenseForm.addEventListener("submit", function (e) {
    e.preventDefault();
    hataGizle(licenseError);
    licenseResult.hidden = true;

    var sifreSonuc = sifreAl();
    if (!sifreSonuc.ok) {
      hataGoster(licenseError, sifreSonuc.hata);
      if (profilSifresiInput) profilSifresiInput.focus();
      return;
    }

    licenseBtn.disabled = true;

    oturumIle(
      sifreSonuc.sifre,
      "license",
      function (yenilemeGerekli) {
        if (yenilemeGerekli) {
          try {
            sessionStorage.setItem(BEKLEYEN_LISANS, JSON.stringify({
              serial: serialInput.value,
              mac: macInput.value
            }));
          } catch (err) {}
          window.location.reload();
          return;
        }
        lisansUretVeGoster().finally(function () { licenseBtn.disabled = false; });
      },
      function (err) {
        hataGoster(licenseError, err.message || "Giriş başarısız.");
        licenseBtn.disabled = false;
      }
    );
  });

  (function bekleyenLisans() {
    if (!oturumAcik) return;
    var ham = "";
    try {
      ham = sessionStorage.getItem(BEKLEYEN_LISANS) || "";
      sessionStorage.removeItem(BEKLEYEN_LISANS);
    } catch (e) {}
    if (!ham) return;
    try {
      var veri = JSON.parse(ham);
      sekmeAc("license");
      serialInput.value = veri.serial || "";
      macInput.value = veri.mac || "";
      lisansUretVeGoster();
    } catch (e2) {}
  })();
})();
