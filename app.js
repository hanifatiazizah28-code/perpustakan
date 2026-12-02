/*
 * Skrip umum: menu mobile, modal (dialog), konfirmasi hapus,
 * validasi formulir sisi klien, dan fungsi bantu bersama.
 */
(function () {
    'use strict';

    /* ---------- Fungsi bantu bersama ---------- */
    const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    function el(tag, kelas, teks) {
        const node = document.createElement(tag);
        if (kelas) node.className = kelas;
        if (teks !== undefined && teks !== null) node.textContent = teks;
        return node;
    }

    function sampul(buku) {
        const s = el('div', 'sampul');
        s.style.setProperty('--warna', buku.warna);
        s.append(
            el('span', 'sampul-rak', buku.kode_rak),
            el('span', 'sampul-judul', buku.judul),
            el('span', 'sampul-penulis', buku.penulis)
        );
        return s;
    }

    function tanggalIndo(ymd) {
        const [y, m, d] = ymd.split('-').map(Number);
        return d + ' ' + NAMA_BULAN[m - 1] + ' ' + y;
    }

    function selisihHari(dari, sampai) {
        const a = dari.split('-').map(Number);
        const b = sampai.split('-').map(Number);
        return Math.round((Date.UTC(b[0], b[1] - 1, b[2]) - Date.UTC(a[0], a[1] - 1, a[2])) / 86400000);
    }

    function tambahHari(ymd, n) {
        const [y, m, d] = ymd.split('-').map(Number);
        const t = new Date(Date.UTC(y, m - 1, d + n));
        return t.getUTCFullYear() + '-' + String(t.getUTCMonth() + 1).padStart(2, '0') + '-' + String(t.getUTCDate()).padStart(2, '0');
    }

    function rupiah(n) {
        return 'Rp' + Number(n).toLocaleString('id-ID');
    }

    window.Pustaka = { el, sampul, tanggalIndo, selisihHari, tambahHari, rupiah };

    /* ---------- Menu mobile ---------- */
    const tombolMenu = document.getElementById('tombol-menu');
    const sisi = document.getElementById('sisi');
    if (tombolMenu && sisi) {
        tombolMenu.addEventListener('click', function () {
            const buka = sisi.classList.toggle('terbuka');
            tombolMenu.setAttribute('aria-expanded', buka ? 'true' : 'false');
        });
    }

    /* ---------- Modal ---------- */
    document.addEventListener('click', function (e) {
        const tutup = e.target.closest('[data-modal-tutup]');
        if (tutup) {
            const dlg = tutup.closest('dialog');
            if (dlg) dlg.close();
            return;
        }
        // klik di area gelap (backdrop) menutup modal
        if (e.target instanceof HTMLDialogElement) {
            const r = e.target.getBoundingClientRect();
            const di_luar = e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            if (di_luar) e.target.close();
        }
    });

    /* ---------- Konfirmasi sebelum hapus ---------- */
    const dlgKonf = document.getElementById('dlg-konfirmasi');
    let formTertunda = null;
    if (dlgKonf) {
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || !form.dataset.konfirmasi) return;
            if (form.dataset.sudahKonfirmasi === '1') return;
            e.preventDefault();
            formTertunda = form;
            document.getElementById('konfirmasi-pesan').textContent = form.dataset.konfirmasi;
            dlgKonf.showModal();
        });
        document.getElementById('konfirmasi-ya').addEventListener('click', function () {
            if (!formTertunda) return;
            formTertunda.dataset.sudahKonfirmasi = '1';
            dlgKonf.close();
            formTertunda.submit();
        });
        dlgKonf.addEventListener('close', function () {
            if (formTertunda && formTertunda.dataset.sudahKonfirmasi !== '1') formTertunda = null;
        });
    }

    /* ---------- Validasi formulir (JavaScript native) ---------- */
    function pesanGalat(input) {
        const v = input.validity;
        if (v.valueMissing) {
            if (input.dataset.pesanWajib) return input.dataset.pesanWajib;
            return input.tagName === 'SELECT' ? 'Pilih salah satu.' : 'Kolom ini wajib diisi.';
        }
        if (v.tooShort) return 'Minimal ' + input.minLength + ' karakter.';
        if (v.patternMismatch) return input.dataset.pesanPola || 'Format isian belum sesuai.';
        if (v.rangeUnderflow) return 'Nilai minimal ' + input.min + '.';
        if (v.rangeOverflow) return 'Nilai maksimal ' + input.max + '.';
        if (v.typeMismatch || v.badInput) return 'Format isian belum sesuai.';
        return input.validationMessage || 'Isian belum benar.';
    }

    function tempatGalat(input) {
        const field = input.closest('.field') || input.parentElement;
        let pesan = field.querySelector(':scope > .galat');
        if (!pesan) {
            pesan = el('small', 'galat');
            pesan.setAttribute('role', 'alert');
            field.append(pesan);
        }
        return pesan;
    }

    function periksa(input) {
        const pesan = tempatGalat(input);
        if (input.validity.valid) {
            pesan.textContent = '';
            input.removeAttribute('aria-invalid');
            return true;
        }
        pesan.textContent = pesanGalat(input);
        input.setAttribute('aria-invalid', 'true');
        return false;
    }

    document.querySelectorAll('form[data-validasi]').forEach(function (form) {
        form.setAttribute('novalidate', '');
        const kolom = Array.from(form.elements).filter(function (x) {
            return /^(INPUT|SELECT|TEXTAREA)$/.test(x.tagName) && !['hidden', 'submit', 'button', 'radio', 'checkbox'].includes(x.type);
        });

        form.addEventListener('submit', function (e) {
            let pertama = null;
            kolom.forEach(function (input) {
                if (!periksa(input) && !pertama) pertama = input;
            });
            if (pertama) {
                e.preventDefault();
                pertama.focus();
            }
        });

        kolom.forEach(function (input) {
            input.addEventListener('input', function () {
                if (input.getAttribute('aria-invalid') === 'true') periksa(input);
            });
            input.addEventListener('change', function () {
                if (input.getAttribute('aria-invalid') === 'true') periksa(input);
            });
        });
    });
})();
