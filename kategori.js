/* Modal tambah / ubah kategori */
(function () {
    const dlg = document.getElementById('dlg-kategori');
    if (!dlg) return;

    const idEl = document.getElementById('kategori-id');
    const judulEl = document.getElementById('kategori-judul');
    const namaEl = document.getElementById('kategori-nama');
    const rakEl = document.getElementById('kategori-rak');
    const warnaEl = dlg.querySelectorAll('input[name="warna"]');

    function buka(data) {
        idEl.value = data.id || 0;
        judulEl.textContent = data.id ? 'Ubah kategori' : 'Tambah kategori';
        namaEl.value = data.nama || '';
        rakEl.value = data.rak || '';
        warnaEl.forEach(function (r) { r.checked = r.value.toLowerCase() === (data.warna || '#565f69').toLowerCase(); });
        if (![...warnaEl].some(function (r) { return r.checked; })) warnaEl[0].checked = true;
        dlg.querySelectorAll('.galat').forEach(function (g) { g.textContent = ''; });
        dlg.showModal();
        namaEl.focus();
    }

    document.getElementById('tambah-kategori').addEventListener('click', function () { buka({}); });
    document.querySelectorAll('[data-ubah-kategori]').forEach(function (tombol) {
        tombol.addEventListener('click', function () { buka(tombol.dataset); });
    });
})();
