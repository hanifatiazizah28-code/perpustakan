/* Tombol cetak laporan (lembar gaya cetak ada di style.css) */
(function () {
    const tombol = document.getElementById('cetak-laporan');
    if (tombol) tombol.addEventListener('click', function () { window.print(); });
})();
