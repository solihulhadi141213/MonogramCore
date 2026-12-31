(function () {
    var KUNCI = 'zoom_nota_penjualan';
    var input = document.getElementById('ZoomNota');

    // Terapkan zoom pada seluruh ukuran huruf nota
    function terapkan() {
        document.documentElement.style.setProperty('--zoom', input.value / 100);
        document.getElementById('NilaiZoomNota').textContent = input.value + '%';
    }

    // Zoom terakhir disimpan pada browser karena setiap komputer dapat memakai printer yang berbeda
    try {
        input.value = window.localStorage.getItem(KUNCI) || 100;
    } catch (e) {
        input.value = 100;
    }
    terapkan();
    input.addEventListener('input', function () {
        terapkan();
        try {
            window.localStorage.setItem(KUNCI, input.value);
        } catch (e) {
            // Penyimpanan browser dimatikan; zoom tetap berlaku untuk nota ini
        }
    });
    document.getElementById('CetakNota').addEventListener('click', function () {
        window.print();
    });
    document.getElementById('TutupNota').addEventListener('click', function () {
        window.close();
    });
    document.getElementById('CetakNota').focus();
})();
