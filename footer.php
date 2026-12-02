</main>

<dialog id="dlg-konfirmasi" class="dialog dialog-kecil">
    <div class="dialog-isi">
        <h2 id="konfirmasi-judul">Yakin?</h2>
        <p id="konfirmasi-pesan"></p>
        <div class="dialog-aksi">
            <button type="button" class="tombol tombol-garis" data-modal-tutup>Batal</button>
            <button type="button" class="tombol tombol-bahaya" id="konfirmasi-ya">Ya, lanjutkan</button>
        </div>
    </div>
</dialog>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php foreach (($skrip ?? []) as $s): ?>
<script src="<?= e(url('assets/js/' . $s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php unset($_SESSION['lama']); ?>
