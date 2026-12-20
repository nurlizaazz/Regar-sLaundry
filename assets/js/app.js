/* Regar's Laundry — interaksi ringan (tanpa library) */
(function () {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

  // Dropdown
  document.addEventListener('click', e => {
    if (e.target.closest('.dropdown-menu')) return;
    const t = e.target.closest('[data-dropdown]');
    $$('.dropdown.open').forEach(d => { if (!t || d !== t.parentElement) d.classList.remove('open'); });
    if (t) t.parentElement.classList.toggle('open');
  });

  // Sidebar mobile
  $$('[data-open-sidebar]').forEach(b => b.addEventListener('click', () => document.body.classList.add('sb-open')));
  $$('[data-close-sidebar]').forEach(b => b.addEventListener('click', () => document.body.classList.remove('sb-open')));

  // Alert dismiss
  $$('.alert-x').forEach(b => b.addEventListener('click', () => b.closest('.alert').remove()));

  // Modal
  document.addEventListener('click', e => {
    const open = e.target.closest('[data-modal-open]');
    if (open) { e.preventDefault(); const m = document.getElementById(open.dataset.modalOpen); if (m) m.classList.add('open'); }
    if (e.target.closest('[data-modal-close]') || e.target.classList.contains('modal')) {
      const m = e.target.closest('.modal'); if (m) m.classList.remove('open');
    }
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') $$('.modal.open').forEach(m => m.classList.remove('open')); });

  // Konfirmasi
  document.addEventListener('submit', e => {
    const msg = e.target.dataset.confirm;
    if (msg && !confirm(msg)) e.preventDefault();
  });

  // Qty stepper
  document.addEventListener('click', e => {
    const b = e.target.closest('.qty button');
    if (!b) return;
    const inp = b.parentElement.querySelector('input');
    const v = Math.max(parseInt(inp.min || 0, 10), (parseInt(inp.value, 10) || 0) + (b.dataset.step === '-' ? -1 : 1));
    inp.value = Math.min(v, parseInt(inp.max || 99, 10));
    inp.dispatchEvent(new Event('input', { bubbles: true }));
  });

  // Nama file pada dropzone + preview
  $$('.dropzone input[type=file]').forEach(inp => inp.addEventListener('change', () => {
    const z = inp.closest('.dropzone'); const out = z.querySelector('[data-filename]');
    if (out) out.textContent = inp.files[0] ? 'File dipilih: ' + inp.files[0].name : '';
  }));

  // ===== Konfirmasi logout =====
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-logout]');
    if (!b) return;
    const m = $('#modal-logout');
    if (!m) return;               // tanpa pop-up: form logout langsung dikirim
    e.preventDefault();
    $$('.dropdown.open').forEach(d => d.classList.remove('open'));
    m.classList.add('open'); const ok = $('button[type=submit]', m); ok && ok.focus();
  });

  // ===== Validasi formulir (login, registrasi, password, data pelanggan) =====
  const ATURAN = {
    email: v => /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(v) || 'Format email tidak valid. Contoh: nama@email.com',
    tel: v => { let d = v.replace(/\D/g, ''); if (d.startsWith('62')) d = '0' + d.slice(2); else if (d.startsWith('8')) d = '0' + d;
      return /^08[1-9]\d{7,11}$/.test(d) || 'Nomor HP/WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx (10–13 digit).'; },
    nama: v => /^[\p{L} .'-]+$/u.test(v) || 'Nama hanya boleh berisi huruf, spasi, titik, atau tanda petik.',
    kuat: v => (v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v)) || 'Password minimal 8 karakter dan memuat huruf serta angka.',
    otp: v => /^\d{6}$/.test(v) || 'Kode OTP terdiri dari 6 angka.',
  };
  const labelOf = el => { const g = el.closest('.form-group'); const l = g && g.querySelector('label'); return l ? l.textContent.replace('*', '').trim() : 'Kolom ini'; };
  const cekField = el => {
    if (el.disabled || el.type === 'hidden' || el.readOnly && !el.required) return true;
    const v = (el.value || '').trim();
    let pesan = '';
    if (el.required && !v) pesan = labelOf(el) + ' wajib diisi.';
    else if (v) {
      const r = el.dataset.rule || (el.type === 'email' ? 'email' : el.type === 'tel' ? 'tel' : '');
      if (r && ATURAN[r]) { const h = ATURAN[r](v); if (h !== true) pesan = h; }
      if (!pesan && el.dataset.match) { const t = el.form.querySelector(`[name="${el.dataset.match}"]`); if (t && t.value !== el.value) pesan = 'Konfirmasi password tidak sama.'; }
      if (!pesan && el.minLength > 0 && v.length < el.minLength) pesan = labelOf(el) + ` minimal ${el.minLength} karakter.`;
    }
    const g = el.closest('.form-group') || el.parentElement;
    let msg = g.querySelector('.field-error');
    if (pesan) {
      if (!msg) { msg = document.createElement('div'); msg.className = 'field-error'; g.appendChild(msg); }
      msg.textContent = pesan; el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true');
    } else { if (msg) msg.remove(); el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); if (v) el.classList.add('is-valid'); }
    return !pesan;
  };
  $$('form[data-validate]').forEach(f => {
    f.noValidate = true;
    const fields = () => $$('input,select,textarea', f).filter(i => i.name && i.type !== 'hidden');
    fields().forEach(i => {
      i.addEventListener('blur', () => { if (i.value || i.dataset.touched) cekField(i); i.dataset.touched = 1; });
      i.addEventListener('input', () => { if (i.classList.contains('is-invalid')) cekField(i); if (i.name && f.querySelector(`[data-match="${i.name}"]`)?.value) cekField(f.querySelector(`[data-match="${i.name}"]`)); });
    });
    f.addEventListener('submit', e => {
      const salah = fields().filter(i => !cekField(i));
      if (salah.length) { e.preventDefault(); e.stopImmediatePropagation(); salah[0].focus(); }
      else { const b = f.querySelector('button[type=submit],button:not([type])'); if (b) { b.disabled = true; b.classList.add('loading'); setTimeout(() => { b.disabled = false; b.classList.remove('loading'); }, 8000); } }
    });
  });
  // Indikator kekuatan password
  $$('[data-strength]').forEach(inp => {
    const bar = document.createElement('div'); bar.className = 'pw-meter'; bar.innerHTML = '<span></span><small></small>';
    (inp.closest('.form-group') || inp.parentElement).appendChild(bar);
    const upd = () => {
      const v = inp.value; let n = 0;
      if (v.length >= 8) n++; if (/[a-z]/.test(v) && /[A-Z]/.test(v)) n++; if (/\d/.test(v)) n++; if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) n++;
      const lv = !v ? ['', 0] : n <= 1 ? ['Lemah', 1] : n === 2 ? ['Cukup', 2] : n === 3 ? ['Kuat', 3] : ['Sangat kuat', 4];
      bar.dataset.level = lv[1]; bar.querySelector('small').textContent = v ? 'Kekuatan password: ' + lv[0] : 'Gunakan minimal 8 karakter berisi huruf & angka.';
    };
    inp.addEventListener('input', upd); upd();
  });

  // Salin teks (data-copy="teks" atau data-copy-from="#id-elemen"); ada cadangan untuk http/non-secure.
  const salin = t => {
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(t);
    const ta = document.createElement('textarea'); ta.value = t; ta.style.position = 'fixed'; ta.style.opacity = '0';
    document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); } catch (e) {} ta.remove();
    return Promise.resolve();
  };
  /* QR → kanvas PNG (dipakai untuk tampilan cadangan, Salin Gambar QR, dan Unduh QR). */
  const kanvasQr = (teks, px = 8) => {
    if (!teks || typeof qrcode !== 'function') return null;
    const qr = qrcode(0, 'M'); qr.addData(teks); qr.make();
    const n = qr.getModuleCount(), m = 4, c = document.createElement('canvas');
    c.width = c.height = (n + m * 2) * px;
    const g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.fillStyle = '#000';
    for (let r = 0; r < n; r++) for (let k = 0; k < n; k++) if (qr.isDark(r, k)) g.fillRect((k + m) * px, (r + m) * px, px, px);
    return c;
  };
  window.kanvasQr = kanvasQr;
  const pesanTombol = (b, t) => { const o = b.innerHTML; b.textContent = t; b.disabled = true; setTimeout(() => { b.innerHTML = o; b.disabled = false; }, 1600); };
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-qr-salin],[data-qr-unduh],[data-qr-url-salin]'); if (!b) return;
    const kartu = b.closest('.auto-card'), wadah = kartu && kartu.querySelector('[data-qr]');
    if (b.hasAttribute('data-qr-url-salin')) {
      // Link gambar QR resmi Midtrans — tempel di simulator QRIS Midtrans Sandbox untuk mencoba bayar.
      if (!wadah || !wadah.dataset.url) return pesanTombol(b, 'Link QR belum tersedia');
      return salin(wadah.dataset.url).then(() => pesanTombol(b, 'Link tersalin ✓')).catch(() => pesanTombol(b, 'Gagal menyalin link'));
    }
    const c = wadah && kanvasQr(wadah.dataset.payload, 10);
    if (!c) return pesanTombol(b, 'QR belum siap');
    if (b.hasAttribute('data-qr-unduh')) {
      const a = document.createElement('a'); a.href = c.toDataURL('image/png');
      a.download = 'QRIS-Regars-Laundry.png'; document.body.appendChild(a); a.click(); a.remove();
      return pesanTombol(b, 'Tersimpan ✓');
    }
    if (navigator.clipboard && window.ClipboardItem && window.isSecureContext) {
      const blob = new Promise(ok => c.toBlob(ok, 'image/png'));
      navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })])
        .then(() => pesanTombol(b, 'Gambar tersalin ✓'))
        .catch(() => pesanTombol(b, 'Gagal — pakai Unduh QR'));
    } else pesanTombol(b, 'Browser tidak mendukung — pakai Unduh QR');
  });
  $$('[data-copy],[data-copy-from]').forEach(b => b.addEventListener('click', () => {
    const t = b.dataset.copyFrom ? ($(b.dataset.copyFrom).value || $(b.dataset.copyFrom).textContent) : b.dataset.copy;
    salin(t);
    const o = b.innerHTML; b.textContent = 'Tersalin!'; setTimeout(() => (b.innerHTML = o), 1400);
  }));

  // Toggle field berdasarkan pilihan (data-toggle-target="id" data-toggle-value="x")
  function syncToggles() {
    $$('[data-show-when]').forEach(el => {
      const [name, val] = el.dataset.showWhen.split('=');
      const cur = $(`[name="${name}"]:checked`) || $(`select[name="${name}"]`);
      const on = cur && val.split('|').includes(cur.value);
      el.classList.toggle('hidden', !on);
      $$('input,select,textarea', el).forEach(i => { if (i.dataset.req) i.required = on; });
    });
  }
  document.addEventListener('change', syncToggles); syncToggles();

  // ===== Estimasi biaya form pemesanan =====
  const form = $('#form-pesan');
  if (form) {
    const layanan = JSON.parse(form.dataset.layanan);
    const calc = () => {
      const jenis = $('[name=jenis]:checked', form)?.value;
      const kat = $('[name=kategori]:checked', form)?.value;
      const l = layanan.find(x => x.jenis_layanan === jenis && x.kategori === kat);
      $$('[data-harga-jenis]', form).forEach(el => {
        const m = layanan.find(x => x.jenis_layanan === el.dataset.hargaJenis && x.kategori === kat);
        if (m) el.textContent = rupiah(m.harga_paket);
      });
      const lines = [];
      let total = 0;
      if (l) { total += +l.harga_paket; lines.push([`${l.jenis_layanan} (${kat === 'ekspres' ? 'Ekspres 1 hari' : 'Reguler 2 hari'})`, rupiah(l.harga_paket)]); }
      $$('[data-addon]', form).forEach(inp => {
        const q = parseInt(inp.value, 10) || 0;
        if (q > 0) { const s = q * +inp.dataset.tarif; total += s; lines.push([`${inp.dataset.nama} (${q} × ${rupiah(inp.dataset.tarif)})`, '+ ' + rupiah(s)]); }
      });
      const vc = $('[name=id_voucher]', form);
      if (vc && vc.value && l) { total -= +l.harga_paket; lines.push(['Voucher Cuci Gratis (1 paket)', '− ' + rupiah(l.harga_paket)]); }
      const antar = $('[name=jenis_pengantaran]:checked', form)?.value;
      const jk = form.dataset.jarak;
      lines.push([antar === 'antar_jemput' ? `Kurir Antar-Jemput (Radius ${jk ? String(jk).replace('.', ',') + ' KM' : 'belum dicek'})` : 'Antar sendiri ke outlet', antar === 'antar_jemput' ? (form.dataset.geo === 'luar' ? '<span class="red">Di luar radius</span>' : '<span class="green">Termasuk (Maks. 1 KM)</span>') : 'Gratis']);
      $('#ringkasan', form).innerHTML = lines.map(r => `<li><span>${r[0]}</span><b>${r[1]}</b></li>`).join('');
      $('#estimasi-total', form).textContent = rupiah(Math.max(0, total));
      $('[name=id_layanan]', form).value = l ? l.id_layanan : '';
    };
    form.addEventListener('input', calc); form.addEventListener('change', calc); calc();
  }

  // ===== Form pemeriksaan: hitung paket & ringkasan =====
  // Total biaya baru muncul setelah berat timbangan diisi (SRS: biaya dihitung setelah penimbangan).
  const fp = $('#form-periksa');
  if (fp) {
    let maks = +fp.dataset.maks, harga = +fp.dataset.harga;
    const diskonVoucher = fp.dataset.voucher === '1';
    const sel = $('#pilih-layanan', fp);
    const okIc = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
    const icScale = $('#rb-ic', fp).innerHTML;
    const calc = () => {
      if (sel) {
        const o = sel.selectedOptions[0];
        harga = +o.dataset.harga; maks = +o.dataset.maks;
        const [nm, rest] = o.textContent.split(' · ');
        $('#sum-layanan', fp).textContent = nm; $('#sum-kat', fp).textContent = (rest || '').split(' — ')[0];
        const ganti = sel.value !== sel.dataset.orig;
        $('#ganti-layanan', fp).classList.toggle('hidden', !ganti);
        $('[name=setuju_ganti]', fp).required = ganti;
      }
      const berat = parseFloat(($('[name=berat_kg]', fp).value || '0').replace(',', '.')) || 0;
      $$('[data-addon]', fp).forEach(i => { const o = $(`[data-sum="${i.name}"]`, fp); if (o) o.textContent = (parseInt(i.value, 10) || 0) + ' item'; });
      const box = $('#ready-box', fp), total = $('#sum-total', fp);
      if (berat <= 0) {
        $('#paket', fp).textContent = '-'; $('#sum-berat', fp).textContent = '-'; $('#sum-paket', fp).textContent = '-';
        if ($('#sum-lebih', fp)) $('#sum-lebih', fp).textContent = '-'; if ($('#lebih-info', fp)) $('#lebih-info', fp).textContent = '';
        box.classList.remove('ready'); $('#rb-ic', fp).innerHTML = icScale;
        $('#rb-title', fp).textContent = 'Menunggu Berat Timbangan';
        $('#rb-sub', fp).textContent = 'Total biaya dihitung otomatis setelah berat cucian aktual dimasukkan.';
        total.classList.add('hidden');
        return;
      }
      // Sama dengan rincian_berat() di server: ≤7 kg = 1 tabung; lebih <1 kg = Rp2.000/0,1 kg; lebih ≥1 kg = tabung berikutnya.
      const tarifLebih = +fp.dataset.tarifLebih || 2000, tol = Math.round((+fp.dataset.toleransi || 1) * 1000);
      const g = Math.round(berat * 1000), mG = Math.round(maks * 1000);
      let paket = 1, unit = 0;
      if (g > mG) {
        const penuh = Math.floor(g / mG), sisa = g - penuh * mG;
        if (sisa === 0) paket = penuh;
        else if (sisa < tol) { paket = penuh; unit = Math.ceil(sisa / 100); }
        else paket = penuh + 1;
      }
      const lebih = unit * tarifLebih;
      let tambahan = 0;
      $$('[data-addon]', fp).forEach(i => { tambahan += (parseInt(i.value, 10) || 0) * +i.dataset.tarif; });
      const sub = harga * paket + lebih + tambahan;
      const disc = diskonVoucher ? Math.min(harga, sub) : 0;
      $('#paket', fp).textContent = paket + ' Tabung';
      if ($('#lebih-info', fp)) $('#lebih-info', fp).textContent = lebih ? '+ ' + rupiah(lebih) + ' kelebihan' : '';
      $('#sum-berat', fp).textContent = berat.toLocaleString('id-ID') + ' kg';
      $('#sum-paket', fp).textContent = paket + ' Tabung';
      if ($('#sum-lebih', fp)) $('#sum-lebih', fp).textContent = lebih ? unit + ' × 0,1 kg = ' + rupiah(lebih) : '-';
      box.classList.add('ready'); $('#rb-ic', fp).innerHTML = okIc;
      $('#rb-title', fp).textContent = 'Siap Dihitung';
      $('#rb-sub', fp).textContent = 'Hasil pemeriksaan telah lengkap dan siap untuk dihitung rinciannya.';
      total.classList.remove('hidden'); total.textContent = 'Estimasi ' + rupiah(Math.max(0, sub - disc));
    };
    fp.addEventListener('input', calc); fp.addEventListener('change', calc); calc();
  }

  // ===== Modal Tambah Pesanan (admin) =====
  const ft = $('#form-tambah');
  if (ft) {
    const list = JSON.parse(ft.dataset.pelanggan), target = +ft.dataset.target, tic = ft.dataset.ic;
    const idInp = $('[name=id_pelanggan]', ft), cari = $('#cari-pel', ft);
    const setPel = p => {
      idInp.value = p ? p.id : '';
      $('[name=nama_pelanggan]', ft).value = p ? p.nama : '';
      $('[name=no_hp]', ft).value = p ? p.hp : '';
      const em = $('[name=email]', ft);
      if (em) {
        em.value = p ? (p.email || '') : '';
        em.required = !p;
        ['nama_pelanggan', 'no_hp', 'email'].forEach(n => { const i = $(`[name=${n}]`, ft); i.readOnly = !!p; i.classList.toggle('is-locked', !!p); });
        $('#pel-info', ft).innerHTML = p ? (p.email ? `Pesanan akan terhubung ke akun <b>${p.email}</b>.` : 'Pelanggan lama tanpa akun. Buatkan akun lewat menu Data Pelanggan.') : 'Pelanggan baru otomatis dibuatkan akun dengan password sementara.';
      }
      $('[name=alamat]', ft).value = p ? p.alamat : ''; $('[name=alamat]', ft).dispatchEvent(new Event('input', { bubbles: true }));
      sync();
    };
    cari.addEventListener('change', () => {
      const v = cari.value.toLowerCase();
      const p = list.find(x => (x.nama + ' · ' + x.hp).toLowerCase() === v) || list.find(x => x.hp.replace(/\D/g, '') === v.replace(/\D/g, '') && v.replace(/\D/g, '').length > 5);
      if (p) setPel(p);
    });
    $('#pel-baru', ft).addEventListener('click', () => { cari.value = ''; setPel(null); $('[name=nama_pelanggan]', ft).focus(); });
    const sync = () => {
      const p = list.find(x => String(x.id) === idInp.value);
      const kat = $('[name=kategori]:checked', ft)?.value || 'reguler';
      const met = $('[name=metode]:checked', ft);
      $('#rs-nama', ft).textContent = $('[name=nama_pelanggan]', ft).value || '-';
      $('#rs-jenis', ft).textContent = $('[name=jenis]', ft).value;
      $('#rs-kat', ft).textContent = kat === 'ekspres' ? 'Ekspres' : 'Reguler';
      $('#rs-metode', ft).textContent = met ? met.parentElement.textContent.trim() : '-';
      const box = $('#voucher-box', ft);
      const prevSel = $('[name=id_voucher]:checked', ft)?.value;
      let html = '';
      if (p && p.voucher) html += `<label class="radio-card" style="border-color:var(--pink)"><input type="radio" name="id_voucher" value="${p.voucher}" ${prevSel !== '' ? 'checked' : ''}><span class="stat-ic tone-pink" style="width:38px;height:38px">${tic}</span><span style="flex:1">Voucher Cuci Gratis<br><small class="muted" style="font-weight:500">1 kali pencucian gratis</small></span><span class="text-right"><span class="pill green">Tersedia</span><br><small class="muted" style="font-weight:500">Berlaku untuk 1 pesanan</small></span></label>`;
      html += `<label class="radio-card" ${p && p.voucher ? '' : 'style="opacity:.75"'}><input type="radio" name="id_voucher" value="" ${!(p && p.voucher) || prevSel === '' ? 'checked' : ''}><span class="stat-ic" style="width:38px;height:38px;background:#F1F2F7;color:#9A9EB5">${tic}</span><span style="flex:1">${p && p.voucher ? 'Tanpa Voucher' : 'Voucher Cuci Gratis'}<br><small class="muted" style="font-weight:500">${p && p.voucher ? 'Bayar normal' : 'Belum memenuhi syarat'}</small></span><span class="text-right">${p && p.voucher ? '' : '<span class="pill gray">Tidak Tersedia</span><br>'}<small class="muted" style="font-weight:500">Progress: ${p ? p.stempel : 0}/${target} pencucian</small></span></label>`;
      box.innerHTML = html;
      const chosen = $('[name=id_voucher]:checked', ft)?.value;
      $('#rs-voucher', ft).innerHTML = chosen ? `<div class="m-box" style="background:var(--green-50);border-color:#C8F0D6;color:var(--green);font-size:12px"><b>${tic} Voucher Cuci Gratis</b><br>(akan diterapkan setelah pemeriksaan)</div>` : '<span class="muted" style="font-size:12px">Tidak ada voucher</span>';
    };
    ft.addEventListener('input', e => { if (e.target !== cari) sync(); });
    ft.addEventListener('change', e => { if (e.target.name === 'id_voucher') { const c = e.target.value; $('#rs-voucher', ft).innerHTML = c ? `<div class="m-box" style="background:var(--green-50);border-color:#C8F0D6;color:var(--green);font-size:12px"><b>${tic} Voucher Cuci Gratis</b><br>(akan diterapkan setelah pemeriksaan)</div>` : '<span class="muted" style="font-size:12px">Tidak ada voucher</span>'; } else if (e.target !== cari) sync(); });
    sync();
  }

  // ===== Pembayaran pelanggan: pilih metode (QRIS / Transfer / Tunai) =====
  const pm = $('#pay-methods');
  const qc = $('#qris-card');
  let qrisSiap = null;
  if (pm) {
    const pilih = v => {
      $$('[data-pm-panel]', pm).forEach(x => x.classList.toggle('hidden', x.dataset.pmPanel !== v));
      $$('.pm-card', pm).forEach(c => c.classList.toggle('on', $('input', c).value === v));
      if (v === 'qris' && qrisSiap) qrisSiap();
    };
    $$('input[name=pm]', pm).forEach(r => r.addEventListener('change', () => pilih(r.value)));
    const awal = $('input[name=pm]:checked', pm); if (awal) pilih(awal.value);
  }
  // ===== Pembayaran otomatis: Dynamic QRIS & Virtual Account (satu pengendali untuk keduanya) =====
  const autoCards = $$('.auto-card');
  const kunciSemua = (jenisAktif) => {
    $$('[data-lock-auto]').forEach(b => { const kartu = b.closest('.auto-card'); b.disabled = !!jenisAktif && !(kartu && kartu.dataset.jenis === jenisAktif); });
    $$('[data-lock-note]').forEach(n => { const k = n.dataset.lockNote; n.classList.toggle('hidden', !(jenisAktif && (k === 'auto' || k === jenisAktif))); });
    const manual = $('input[name=tf][value=manual]'); if (manual) manual.disabled = !!jenisAktif;
  };
  const fmtJam = d => { const p2 = n => String(n).padStart(2, '0'); return `${p2(Math.floor(d / 3600))}:${p2(Math.floor(d % 3600 / 60))}:${p2(d % 60)}`; };
  const pengendali = {};
  autoCards.forEach(card => {
    const jenis = card.dataset.jenis, api = card.dataset.api, id = card.dataset.id, token = card.dataset.token;
    const q = sel => $(sel, card);
    let timer = null, poll = null, selisih = 0, exp = null, dibuat = false, habis = false, perluBatal = false;
    const btn = q('[data-auto-buat]'), batal = q('[data-auto-batal]'), sim = q('[data-auto-sim]'), live = q('[data-auto-live]');
    const post = (aksi, extra = {}) => {
      const fd = new FormData(); fd.append('aksi', aksi); fd.append('id', id); fd.append('_token', token); fd.append('jenis', jenis);
      Object.entries(extra).forEach(([k, v]) => fd.append(k, v));
      return fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' }).then(r => r.json());
    };
    const henti = () => { clearInterval(poll); clearInterval(timer); poll = null; };
    const tampil = d => {
      const note = q('[data-auto-note]');
      if (!d.ok) { if (note) note.textContent = d.pesan || 'Pembayaran belum dapat dibuat.'; btn && btn.classList.remove('hidden'); return; }
      if (!d.ada) return;
      if (d.jenis !== jenis && d.status === 'menunggu') { kunciSemua(d.jenis); return; }   // pembayaran aktif milik metode lain
      const st = q('[data-auto-status]');
      st.className = 'pill ' + d.warna; st.textContent = d.label;
      selisih = d.sekarang * 1000 - Date.now(); exp = d.kedaluwarsa ? d.kedaluwarsa * 1000 : null;
      if (exp) q('[data-auto-exp]').textContent = 'sampai ' + new Date(exp).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) + ' WIB';
      if (d.lunas) { st.textContent = 'Berhasil · Lunas'; henti(); setTimeout(() => location.reload(), 1200); return; }
      if (d.status === 'menunggu' && d.menunggu_konfirmasi) {
        // Masa berlaku lokal habis: status sedang dipastikan ke Midtrans (QR/VA tidak ditampilkan lagi).
        st.className = 'pill amber'; st.textContent = 'Memastikan status ke Midtrans…';
        live.classList.add('hidden'); if (sim) sim.classList.add('hidden'); batal.classList.add('hidden');
        const em = q('[data-auto-empty]'); if (em) { em.classList.remove('hidden'); $('small', em).textContent = 'Masa berlaku habis — memastikan status…'; }
        q('[data-auto-timer]').textContent = '00:00:00'; clearInterval(timer); kunciSemua(jenis);
        // Pelanggan tidak perlu menunggu: tombol ini membatalkan transaksi lama di Midtrans (aman) lalu membuat yang baru.
        perluBatal = true;
        if (btn) { btn.classList.remove('hidden'); $('span', btn).textContent = 'Buat Pembayaran Baru'; }
        const pilih = q('[data-va-pilih]'); if (pilih) pilih.classList.remove('hidden');
        if (!poll) poll = setInterval(cek, 6000);
        return;
      }
      perluBatal = false;
      const aktif = d.status === 'menunggu' && (jenis === 'qris' ? !!d.order_id : !!d.va);
      if (aktif) {
       
        if (jenis === 'qris') {
          const wadah = q('[data-qr]');
          const resmi = d.mode === 'midtrans' && typeof d.qr_url === 'string' && d.qr_url.startsWith('https://');
          const demo = d.mode === 'simulasi' && card.dataset.mode === 'simulasi';
          const sumber = resmi ? d.qr_url : (demo ? d.qr : 'tidak-tersedia');
          const identitas = d.order_id + '|' + sumber;
          if (live.dataset.qrAktif !== identitas) {
            wadah.replaceChildren();
            if (resmi || demo) {
              const img = document.createElement('img');
              img.alt = 'QRIS Pembayaran';
              img.style.cssText = 'width:100%;height:100%;object-fit:contain';
              if (resmi) {
                img.src = d.qr_url;
                img.onerror = () => {
                  img.replaceWith(document.createTextNode('Gambar Midtrans gagal dimuat. Coba salin link QR atau batalkan dan buat ulang.'));
                };
              } else {
                const c = kanvasQr(d.qr, 8);
                if (c) img.src = c.toDataURL('image/png');
              }
              wadah.appendChild(img);
            } else {
              wadah.textContent = d.mode === 'simulasi'
                ? 'QR simulasi lokal lama. Batalkan lalu buat QRIS Sandbox baru.'
                : 'URL resmi Midtrans tidak tersedia. Batalkan lalu buat QRIS baru.';
            }
            wadah.dataset.payload = (resmi || demo) ? (d.qr || '') : '';
            wadah.dataset.url = resmi ? d.qr_url : '';
            const tUrl = q('[data-qr-url-salin]');
            if (tUrl) tUrl.classList.toggle('hidden', !resmi || d.lingkungan !== 'sandbox');
            // Tanpa payload, gambar resmi masih bisa disimpan via klik kanan.
            q('[data-qr-salin]').classList.toggle('hidden', !wadah.dataset.payload);
            q('[data-qr-unduh]').classList.toggle('hidden', !wadah.dataset.payload);
            live.dataset.qrAktif = identitas;
          }
          const labelMode = q('[data-auto-mode]');
          if (labelMode) labelMode.textContent = d.mode === 'simulasi'
            ? 'SIMULASI LOKAL — bukan Midtrans Sandbox'
            : (d.lingkungan === 'sandbox' ? 'Midtrans Sandbox — pengujian, tanpa uang asli' : 'Midtrans');
          const langkah = q('[data-qr-real-steps]');
          if (langkah) langkah.classList.toggle('hidden', !resmi || d.lingkungan === 'sandbox');
          if (note && resmi && d.lingkungan === 'sandbox') note.textContent = 'Salin Link QR lalu tempel di Midtrans Sandbox Simulator. Jangan bayar dengan aplikasi perbankan asli.';
          if (note && demo) note.textContent = 'QR demo lokal, tidak bisa digunakan untuk pembayaran asli atau simulator Midtrans.';
          if (note && !resmi && !demo) note.textContent = 'Batalkan transaksi lama untuk membuat QRIS baru dengan konfigurasi yang benar.';
        }
        if (jenis === 'va') {
          q('[data-va-bank]').textContent = d.bank_label;
          q('[data-va-no]').textContent = (d.va || '').replace(/(\d{4})(?=\d)/g, '$1 ');
          q('[data-va-copy]').dataset.nilai = d.va;
          q('[data-va-biller-row]').classList.toggle('hidden', !d.biller);
          q('[data-va-mandiri]').classList.toggle('hidden', d.bank !== 'mandiri');
          if (d.biller) q('[data-va-biller]').textContent = d.biller;
          q('[data-va-label]').textContent = d.bank === 'mandiri' ? 'Nomor Tagihan (Bill Key)' : 'Nomor Virtual Account';
          const pilih = q('[data-va-pilih]'); if (pilih) pilih.classList.add('hidden');
        }
        q('[data-auto-amt]').textContent = d.nominal_teks;
        q('[data-auto-trx]').textContent = 'ID Transaksi: ' + d.transaksi_id;
        live.classList.remove('hidden'); const em = q('[data-auto-empty]'); if (em) em.classList.add('hidden');
        if (btn && jenis === 'qris') btn.classList.add('hidden');
        batal.classList.remove('hidden'); if (sim) sim.classList.remove('hidden');
        kunciSemua(jenis); mulai();
      } else {
        live.classList.add('hidden'); if (sim) sim.classList.add('hidden');
        const em = q('[data-auto-empty]');
        if (em) { em.classList.remove('hidden'); $('small', em).textContent = d.status === 'kedaluwarsa' ? 'Sudah kedaluwarsa' : d.dibatalkan ? 'Dibatalkan' : 'Tidak aktif'; }
        const pilih = q('[data-va-pilih]'); if (pilih) pilih.classList.remove('hidden');
        if (btn) { btn.classList.remove('hidden'); $('span', btn).textContent = jenis === 'qris' ? 'Buat QRIS Baru' : 'Buat Nomor Virtual Account'; }
        batal.classList.add('hidden'); q('[data-auto-timer]').textContent = '—'; henti(); kunciSemua(null);
        if (d.dibatalkan) location.reload();
      }
    };
    const mulai = () => {
      clearInterval(timer);
      const tick = () => { if (!exp) return; const sisa = Math.max(0, Math.round((exp - Date.now() - selisih) / 1000)); q('[data-auto-timer]').textContent = fmtJam(sisa); if (sisa === 0 && !habis) { habis = true; cek(); } };
      habis = false; tick(); timer = setInterval(tick, 1000);
      if (!poll) poll = setInterval(cek, 4000);
    };
    const cek = () => fetch(api + (api.includes('?') ? '&' : '?') + 'aksi=status&id=' + id, { credentials: 'same-origin', cache: 'no-store' }).then(r => r.json()).then(tampil).catch(() => {});
    const buat = () => {
      const extra = {};
      if (jenis === 'va') { const b = $('input[name=va_bank]:checked', card); extra.bank = b ? b.value : ''; }
      if (btn) btn.disabled = true;
      const lanjut = () => post('buat', extra).then(tampil);
      // Masa berlaku habis tetapi Midtrans belum mengonfirmasi: tutup dulu transaksi lama, baru buat yang baru.
      const jalan = perluBatal
        ? post('batal').then(d => {
            if (!d.ok) { alert(d.pesan || 'Transaksi lama belum dapat ditutup. Coba lagi sebentar.'); cek(); return; }
            if (d.lunas) { tampil(d); return; }
            return lanjut();
          })
        : lanjut();
      return jalan.finally(() => { if (btn) btn.disabled = false; });
    };
    if (btn) btn.addEventListener('click', buat);
    batal.addEventListener('click', () => { if (confirm('Batalkan pembayaran ini? Nomor/QR tidak bisa dipakai lagi dan Anda dapat memilih metode lain.')) post('batal').then(d => { if (!d.ok) { alert(d.pesan || 'Pembatalan gagal. Coba lagi.'); cek(); } else tampil(d); }); });
    const salinVa = q('[data-va-copy]');
    if (salinVa) salinVa.addEventListener('click', () => { salin(salinVa.dataset.nilai || ''); const o = salinVa.innerHTML; salinVa.textContent = 'Tersalin!'; setTimeout(() => (salinVa.innerHTML = o), 1400); });
    $$('[data-auto-simulasi]', card).forEach(b => b.addEventListener('click', () => post('simulasi', { hasil: b.dataset.autoSimulasi }).then(tampil)));
    // QRIS dibuat saat metode QRIS dipilih; VA dibuat setelah pelanggan memilih bank & menekan tombol.
    pengendali[jenis] = () => { if (dibuat) return; dibuat = true; if (card.dataset.aktif === '1') cek(); else if (jenis === 'qris') buat(); };
    if (card.dataset.aktif === '1') { dibuat = true; cek(); }
  });
  qrisSiap = () => pengendali.qris && pengendali.qris();
  // Sub-pilihan Transfer: Virtual Account / Manual
  $$('input[name=tf]').forEach(r => r.addEventListener('change', () => {
    $$('[data-tf-panel]').forEach(x => x.classList.toggle('hidden', x.dataset.tfPanel !== r.value));
    $$('.sub-tab').forEach(t => t.classList.toggle('on', $('input', t).checked));
  }));
  $$('.sub-tab').forEach(t => t.classList.toggle('on', $('input', t).checked));

  // Panel notifikasi staf: tab & muat lebih banyak
  $$('[data-notif]').forEach(panel => {
    panel.addEventListener('click', e => {
      const tab = e.target.closest('[data-tab]');
      if (tab) {
        $$('[data-tab]', panel).forEach(t => t.classList.toggle('on', t === tab));
        $$('.np-card', panel).forEach(c => c.classList.toggle('hidden', tab.dataset.tab === 'unread' ? !c.classList.contains('unread') : c.classList.contains('more') && !panel.dataset.expanded));
      }
      if (e.target.closest('[data-more]')) { panel.dataset.expanded = 1; $$('.np-card.more', panel).forEach(c => c.classList.remove('hidden')); e.target.closest('[data-more]').remove(); }
    });
  });

  // Tampilkan / sembunyikan sandi
  $$('[data-toggle-pass]').forEach(b => b.addEventListener('click', () => { const i = b.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; }));

  // ===== Cek radius antar-jemput otomatis dari alamat (SRS UC-05) =====
  $$('[data-geo]').forEach(box => {
    const form = box.closest('form');
    const inp = box.dataset.input ? form.querySelector(`[name="${box.dataset.input}"]`) : $('.geo-input input', box);
    const status = $('[data-geo-status]', box);
    let src = $('[name=geo_src]', box);
    if (!src) { src = document.createElement('input'); src.type = 'hidden'; src.name = 'geo_src'; src.value = 'alamat'; box.appendChild(src); }
    const radius = +box.dataset.radius || 1;
    const badge = $('[data-geo-badge]');
    let timer, lastQ = '', seq = 0;
    const svg = {
      ok: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 3 3 5.5-6"/></svg>',
      no: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/></svg>',
      warn: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17v.01"/></svg>',
      load: '<span class="spin"></span>'
    };
    const set = (cls, ic, title, sub) => { status.className = 'geo-status ' + cls; status.innerHTML = `<span class="gs-ic">${svg[ic]}</span><div><b>${title}</b><small>${sub}</small></div>`; };
    const fmt = n => String(n).replace('.', ',');
    const apply = r => {
      form.dataset.geo = r.ok ? (r.boleh ? 'ok' : 'luar') : 'gagal';
      form.dataset.jarak = r.ok ? r.jarak_km : '';
      const lbl = r.label ? `<br><span class="muted">Terdeteksi: ${r.label}</span>` : '';
      if (r.ok && r.boleh) set('ok', 'ok', `Radius ke Outlet: ${fmt(r.jarak_km)} KM (Memenuhi Syarat Area Layanan Antar-Jemput)`, `Catatan: Regar's Laundry hanya melayani antar-jemput untuk radius maksimal ${fmt(radius)} KM.` + lbl);
      else if (r.ok) set('bad', 'no', `Radius ke Outlet: ${fmt(r.jarak_km)} KM (Di Luar Area Layanan Antar-Jemput)`, `Antar-jemput hanya untuk radius maksimal ${fmt(radius)} KM. Silakan pilih <b>Antar Sendiri ke Outlet</b>.` + lbl + `<br><button type="button" class="geo-switch" data-geo-switch>Ganti ke Antar Sendiri ke Outlet</button>`);
      else set('warn', 'warn', r.status === 'notfound' ? 'Alamat belum ditemukan di peta' : 'Jarak belum dapat dicek', r.pesan);
      if (badge) {
        badge.innerHTML = badge.innerHTML.replace(/\(Posisi Anda:[^)]*\)/, r.ok ? `(Posisi Anda: ${fmt(r.jarak_km)} KM - ${r.boleh ? 'Terjangkau' : 'Di Luar Radius'})` : '(Posisi Anda: belum terdeteksi)');
        badge.classList.toggle('out', !!(r.ok && !r.boleh));
      }
      form.dispatchEvent(new Event('change'));
    };
    const kirim = (fd, after) => {
      const my = ++seq;
      form.dataset.geo = 'cek';
      fetch(box.dataset.api, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(r => r.json()).then(r => { if (my === seq) { if (after) after(r); apply(r); } })
        .catch(() => { if (my === seq) apply({ ok: false, status: 'error', pesan: 'Koneksi ke layanan peta gagal. Periksa internet lalu coba lagi.' }); });
    };
    const cekAlamat = () => {
      const q = inp.value.trim();
      if (q.length < 5 || q === lastQ) return;
      lastQ = q; src.value = 'alamat';
      set('load', 'load', 'Mengecek jarak alamat ke outlet...', 'Mencari lokasi alamat di peta.');
      const fd = new FormData(); fd.append('alamat', q); kirim(fd);
    };
    inp.addEventListener('input', () => { clearTimeout(timer); if (inp.value.trim() !== lastQ) form.dataset.geo = 'cek'; timer = setTimeout(cekAlamat, 1200); });
    inp.addEventListener('blur', () => { clearTimeout(timer); cekAlamat(); });
    status.addEventListener('click', e => {
      if (!e.target.closest('[data-geo-switch]')) return;
      const r = form.querySelector('[name=jenis_pengantaran][value=antar_sendiri]') || form.querySelector('[name=metode][value=antar_sendiri]');
      if (r) { r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); }
    });
    const gps = $('[data-geo-gps]', box);
    if (gps) gps.addEventListener('click', () => {
      if (!navigator.geolocation) return set('warn', 'warn', 'Browser tidak mendukung lokasi', 'Silakan ketik alamat secara manual.');
      set('load', 'load', 'Mengambil lokasi Anda...', 'Izinkan akses lokasi pada browser.');
      navigator.geolocation.getCurrentPosition(p => {
        const fd = new FormData(); fd.append('lat', p.coords.latitude); fd.append('lng', p.coords.longitude);
        src.value = 'gps';
        kirim(fd, r => { if (r.ok && r.label) { inp.value = r.label; lastQ = r.label; } });
      }, () => set('warn', 'warn', 'Lokasi tidak dapat diakses', 'Izin lokasi ditolak atau tidak tersedia. Silakan ketik alamat secara manual.'), { enableHighAccuracy: true, timeout: 10000 });
    });
    // Cegah kirim bila antar-jemput dipilih tetapi alamat di luar radius / masih dicek
    form.addEventListener('submit', e => {
      const pilih = form.querySelector('[name=jenis_pengantaran]:checked') || form.querySelector('[name=metode]:checked');
      if (!pilih || pilih.value === 'antar_sendiri' || box.closest('.hidden')) return;
      if (form.dataset.geo === 'luar') { e.preventDefault(); inp.focus(); alert('Alamat berada di luar radius ' + radius + ' km. Pilih "Antar Sendiri ke Outlet" untuk melanjutkan.'); }
      else if (form.dataset.geo === 'cek') { e.preventDefault(); alert('Tunggu sebentar, sistem sedang mengecek jarak alamat.'); }
    });
    if (inp.value.trim().length >= 5 && !box.closest('.hidden')) cekAlamat();
    form.addEventListener('change', e => { if (e.target.name === 'jenis_pengantaran' || e.target.name === 'metode') setTimeout(() => { if (!box.closest('.hidden')) cekAlamat(); }, 50); });
  });

  // Auto-submit pill select status
  $$('select[data-autosubmit]').forEach(s => {
    const awal = s.value;
    s.addEventListener('change', () => {
      if (s.value === 'Dibatalkan' && s.dataset.confirmBatal && !confirm(s.dataset.confirmBatal)) { s.value = awal; return; }
      s.form.submit();
    });
  });
})();

/* Cetak struk di jendela terpisah agar hanya struk yang tercetak */
function cetakStruk() {
  const el = document.getElementById('struk');
  if (!el) return;
  const css = Array.from(document.querySelectorAll('link[rel=stylesheet]')).map(l => `<link rel="stylesheet" href="${l.href}">`).join('');
  const w = window.open('', '_blank', 'width=420,height=700');
  w.document.write(`<!DOCTYPE html><html><head><title>Struk</title>${css}<style>body{background:#fff;padding:16px;display:block}.receipt{box-shadow:none;max-width:360px;margin:0 auto}</style></head><body>${el.outerHTML}<script>window.onload=()=>{window.print();}<\/script></body></html>`);
  w.document.close();
}

/* ===== Pembaruan otomatis tanpa reload manual (SRS 3.2 Kinerja) =====
   Setiap 15 detik memeriksa perubahan data. Jika ada perubahan:
   - halaman dimuat ulang otomatis bila pengguna tidak sedang mengisi formulir / membuka pop-up,
   - jika sedang mengisi, tampilkan pemberitahuan dengan tombol "Muat ulang". */
(function () {
  const api = document.body.dataset.poll;
  if (!api) return;
  let sig = null, dirty = false, shown = false;
  document.addEventListener('input', e => { if (e.target.closest('form')) dirty = true; });
  const toast = (msg) => {
    if (shown) return; shown = true;
    const t = document.createElement('div');
    t.className = 'live-toast';
    t.innerHTML = `<span class="lt-dot"></span><div><b>Pembaruan terbaru</b><small>${msg}</small></div><button type="button">Muat ulang</button><button type="button" class="x" aria-label="Tutup">&times;</button>`;
    t.querySelector('button').onclick = () => location.reload();
    t.querySelector('.x').onclick = () => { t.remove(); shown = false; };
    document.body.appendChild(t);
  };
  const tick = () => {
    if (document.hidden) return;
    fetch(api, { credentials: 'same-origin', cache: 'no-store' }).then(r => r.json()).then(d => {
      if (!d.sig) return;
      const bell = document.querySelector('.bell');
      if (bell) {
        let dot = bell.querySelector('.dot');
        if (d.unread > 0 && !dot) { dot = document.createElement('i'); dot.className = 'dot'; bell.appendChild(dot); }
        if (d.unread === 0 && dot) dot.remove();
      }
      if (sig === null) { sig = d.sig; return; }
      if (d.sig !== sig) {
        sig = d.sig;
        const sibuk = dirty || document.querySelector('.modal.open') || document.querySelector('.dropdown.open') || (document.activeElement && /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName));
        if (sibuk) toast(d.pesan || 'Ada perubahan data.');
        else location.reload();
      }
    }).catch(() => {});
  };
  tick();
  setInterval(tick, 15000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) tick(); });
})();
