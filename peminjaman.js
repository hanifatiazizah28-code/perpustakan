/*
 * Dua fitur di modul peminjaman:
 *  1. Modal "Catat pengembalian" dengan kalkulasi denda otomatis.
 *  2. Pemilih buku (live search AJAX) pada form peminjaman baru.
 */
(function () {
    'use strict';
    const { el, tanggalIndo, selisihHari, tambahHari, rupiah } = window.Pustaka;

    /* ---------- 1. Modal pengembalian ---------- */
    const dlg = document.getElementById('dlg-kembali');
    if (dlg) {
        const hariIni = dlg.dataset.hariIni;
        const tarif = Number(dlg.dataset.tarif);

        document.querySelectorAll('[data-kembali]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                const d = tombol.dataset;
                const telat = Math.max(0, selisihHari(d.jatuhTempo, hariIni));
                const denda = telat * tarif * Number(d.jumlah);

                document.getElementById('kembali-id').value = d.id;
                document.getElementById('kembali-kode').textContent = d.kode;
                document.getElementById('kembali-nama').textContent = d.nama;
                document.getElementById('kembali-buku').textContent = d.buku.split('; ').join(', ');
                document.getElementById('kembali-jt').textContent = tanggalIndo(d.jatuhTempo);
                document.getElementById('kembali-hari').textContent = tanggalIndo(hariIni) + ' (hari ini)';
                document.getElementById('kembali-telat').textContent = telat > 0 ? telat + ' hari' : 'Tepat waktu';
                document.getElementById('kembali-denda').textContent = denda > 0 ? rupiah(denda) : 'Tidak ada denda';
                dlg.showModal();
            });
        });
    }

    /* ---------- 2. Pemilih buku ---------- */
    const form = document.getElementById('form-pinjam');
    if (!form) return;

    const api = form.dataset.api;
    const maks = Number(form.dataset.maks);
    const hariIni = form.dataset.hariIni;
    const kolomCari = document.getElementById('cari-buku');
    const hasil = document.getElementById('hasil-buku');
    const terpilihEl = document.getElementById('terpilih-buku');
    const hitung = document.getElementById('hitung-buku');
    const galat = document.getElementById('galat-buku');
    const lamaEl = document.getElementById('lama');
    const infoJt = document.getElementById('info-jatuh-tempo');

    const terpilih = new Map();
    let nomor = 0;
    let penunda = null;

    function gambarTerpilih() {
        terpilihEl.replaceChildren();
        terpilih.forEach(function (b) {
            const li = el('li', 'item-terpilih');
            const teks = el('span', null, b.judul);
            teks.append(el('span', 'sub', b.penulis));
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'buku_id[]';
            input.value = b.id;
            const hapus = el('button', 'tombol tombol-teks-bahaya tombol-kecil', 'Hapus');
            hapus.type = 'button';
            hapus.addEventListener('click', function () {
                terpilih.delete(b.id);
                galat.textContent = '';
                gambarTerpilih();
                gambarHasil(hasilTerakhir);
            });
            li.append(teks, input, hapus);
            terpilihEl.append(li);
        });
        if (terpilih.size === 0) {
            terpilihEl.append(el('li', 'kosong-kecil', 'Belum ada buku dipilih.'));
        }
        hitung.textContent = '(' + terpilih.size + ' dari ' + maks + ')';
    }

    let hasilTerakhir = [];
    function gambarHasil(daftar) {
        hasilTerakhir = daftar;
        hasil.replaceChildren();
        if (daftar.length === 0) {
            hasil.append(el('li', 'kosong-kecil', 'Tidak ada buku tersedia yang cocok.'));
            return;
        }
        daftar.forEach(function (b) {
            const li = el('li', 'item-hasil');
            const teks = el('span', null, b.judul);
            teks.append(el('span', 'sub', b.penulis + ', rak ' + b.kode_rak + ', tersedia ' + b.stok_tersedia));
            const tombol = el('button', 'tombol tombol-garis tombol-kecil', terpilih.has(b.id) ? 'Dipilih' : 'Tambah');
            tombol.type = 'button';
            tombol.disabled = terpilih.has(b.id);
            tombol.addEventListener('click', function () {
                if (terpilih.size >= maks) {
                    galat.textContent = 'Maksimal ' + maks + ' buku per anggota pada satu waktu.';
                    return;
                }
                galat.textContent = '';
                terpilih.set(b.id, b);
                gambarTerpilih();
                gambarHasil(hasilTerakhir);
            });
            li.append(teks, tombol);
            hasil.append(li);
        });
    }

    async function cari() {
        const id = ++nomor;
        const params = new URLSearchParams({ q: kolomCari.value.trim(), tersedia: 1, per: 8 });
        try {
            const res = await fetch(api + '?' + params.toString(), { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error('Status ' + res.status);
            const json = await res.json();
            if (id !== nomor) return;
            gambarHasil(json.data);
        } catch (err) {
            hasil.replaceChildren(el('li', 'kosong-kecil', 'Pencarian gagal. Periksa koneksi lalu coba lagi.'));
        }
    }

    kolomCari.addEventListener('input', function () {
        clearTimeout(penunda);
        penunda = setTimeout(cari, 250);
    });

    // Cegah Enter di kolom cari mengirim formulir
    kolomCari.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') e.preventDefault();
    });

    function perbaruiJatuhTempo() {
        const n = parseInt(lamaEl.value, 10);
        const maksHari = Number(lamaEl.max);
        if (isNaN(n) || n < 1 || n > maksHari) {
            infoJt.textContent = '';
            return;
        }
        infoJt.textContent = 'Jatuh tempo ' + tanggalIndo(tambahHari(hariIni, n));
    }
    lamaEl.addEventListener('input', perbaruiJatuhTempo);

    form.addEventListener('submit', function (e) {
        if (terpilih.size === 0) {
            e.preventDefault();
            galat.textContent = 'Pilih minimal satu buku sebelum menyimpan.';
            kolomCari.focus();
        }
    });

    gambarTerpilih();
    perbaruiJatuhTempo();
    cari();
})();
