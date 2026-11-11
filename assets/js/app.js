// Konfirmasi aksi penting
document.querySelectorAll('form[data-yakin]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.dataset.yakin)) e.preventDefault(); });
});
// Filter berubah = langsung tampilkan
document.querySelectorAll('form[data-auto] select').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
});
// Centang semua
document.querySelectorAll('[data-semua]').forEach(function (c) {
    c.addEventListener('change', function () {
        c.closest('table').querySelectorAll('tbody input[type=checkbox]').forEach(function (x) { x.checked = c.checked; });
    });
});
// Cegah klik dobel pada tombol simpan (kecuali bila pengiriman dibatalkan konfirmasi)
document.querySelectorAll('form[method=post]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
        setTimeout(function () {
            if (ev.defaultPrevented) return;
            f.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
        }, 0);
    });
});
// Menu samping di HP
var bm = document.getElementById('buka-menu'), sp = document.getElementById('samping');
if (bm && sp) {
    bm.addEventListener('click', function () { sp.classList.toggle('buka'); });
}
