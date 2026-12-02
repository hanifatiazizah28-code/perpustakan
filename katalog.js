/* E-catalog: live search + filter kategori memakai fetch (AJAX) */
(function () {
    'use strict';
    const grid = document.getElementById('grid-buku');
    if (!grid) return;

    const { el, sampul } = window.Pustaka;
    const api = grid.dataset.api;
    const kolomCari = document.getElementById('cari');
    const cekTersedia = document.getElementById('hanya-tersedia');
    const info = document.getElementById('info-hasil');
    const tombolMuat = document.getElementById('muat-lagi');
    const chips = document.querySelectorAll('.chip');
    const dlg = document.getElementById('dlg-buku');

    const state = { q: '', kategori: 0, tersedia: false, hal: 1 };
    let nomorPermintaan = 0;
    let penunda = null;

    function stokTeks(b) {
        return b.stok_tersedia > 0
            ? 'Tersedia ' + b.stok_tersedia + ' dari ' + b.stok_total
            : 'Sedang dipinjam semua';
    }

    function kartu(b) {
        const tombol = el('button', 'kartu-buku');
        tombol.type = 'button';
        tombol.setAttribute('aria-label', b.judul + ', ' + b.penulis + '. ' + stokTeks(b));
        tombol.append(sampul(b));

        const meta = el('div', 'kartu-meta');
        const status = el('span', 'stok ' + (b.stok_tersedia > 0 ? 'stok-ada' : 'stok-habis'), stokTeks(b));
        meta.append(status, el('span', 'kartu-kategori', b.nama_kategori));
        tombol.append(meta);

        tombol.addEventListener('click', function () { bukaDetail(b); });
        return tombol;
    }

    function bukaDetail(b) {
        console.log('DATA BUKU:', b);
console.log('ID BUKU:', b.id);
        const wadahSampul = document.getElementById('detail-sampul');
        wadahSampul.replaceChildren(sampul(b));
        document.getElementById('detail-judul').textContent = b.judul;
        const idPengajuan = document.getElementById('ajukan-buku-id');
        if (idPengajuan) {
    idPengajuan.value = b.id;
    console.log('ID YANG MASUK FORM:', idPengajuan.value);
}
        document.getElementById('detail-penulis').textContent = b.penulis;

        const stok = document.getElementById('detail-stok');
        stok.className = 'stok ' + (b.stok_tersedia > 0 ? 'stok-ada' : 'stok-habis');
        stok.textContent = stokTeks(b) + ' eksemplar';

        const rincian = document.getElementById('detail-rincian');
        rincian.replaceChildren();
        [
            ['Kategori', b.nama_kategori + ' (rak ' + b.kode_rak + ')'],
            ['Penerbit', b.penerbit || '-'],
            ['Tahun', b.tahun || '-'],
            ['ISBN', b.isbn || '-']
        ].forEach(function (baris) {
            rincian.append(el('dt', null, baris[0]), el('dd', null, baris[1]));
        });
        document.getElementById('detail-deskripsi').textContent = b.deskripsi || 'Belum ada deskripsi untuk buku ini.';
        dlg.showModal();
    }

    async function muat(tambah) {
        const id = ++nomorPermintaan;
        const params = new URLSearchParams({
            q: state.q,
            kategori: state.kategori,
            hal: state.hal,
            tersedia: state.tersedia ? 1 : 0
        });
        try {
            const res = await fetch(api + '?' + params.toString(), { headers: { Accept: 'application/json' } });
            if (res.status === 401) { window.location.reload(); return; }
            if (!res.ok) throw new Error('Status ' + res.status);
            const json = await res.json();
            if (id !== nomorPermintaan) return; // ada permintaan yang lebih baru

            if (!tambah) grid.replaceChildren();
            json.data.forEach(function (b) { grid.append(kartu(b)); });

            if (json.total === 0) {
                const teks = state.q
                    ? 'Tidak ada buku yang cocok dengan "' + state.q + '". Coba kata kunci lain atau pilih Semua.'
                    : 'Tidak ada buku pada pilihan ini.';
                info.textContent = teks;
            } else {
                info.textContent = 'Menampilkan ' + grid.children.length + ' dari ' + json.total + ' buku';
            }
            tombolMuat.hidden = !json.ada_lagi;
        } catch (err) {
            info.textContent = 'Katalog gagal dimuat. Periksa koneksi, lalu muat ulang halaman.';
            tombolMuat.hidden = true;
        }
    }

    function mulaiLagi() {
        state.hal = 1;
        muat(false);
    }

    kolomCari.addEventListener('input', function () {
        clearTimeout(penunda);
        penunda = setTimeout(function () {
            state.q = kolomCari.value.trim();
            mulaiLagi();
        }, 250);
    });

    cekTersedia.addEventListener('change', function () {
        state.tersedia = cekTersedia.checked;
        mulaiLagi();
    });

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('aktif'); });
            chip.classList.add('aktif');
            state.kategori = Number(chip.dataset.kategori);
            mulaiLagi();
        });
    });

    tombolMuat.addEventListener('click', function () {
        state.hal += 1;
        muat(true);
    });

    muat(false);
})();
