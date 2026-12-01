var daftarHalaman = ["dashboard.php", "kategori.php", "transaksi.php", "laporan.php"];

// Hidupkan lagi tombol dan data di halaman yang baru ditampilkan
function jalankanFitur() {
  if (!localStorage.getItem("sedangLogin")) return;
  if (document.getElementById("formKategori")) halamanKategori();
  if (document.getElementById("formTransaksi")) halamanTransaksi();
  if (document.getElementById("isiTerbaru")) halamanDashboard();
  if (document.getElementById("rekapMasuk")) halamanLaporan();
}

function muatHalaman(halaman, catatRiwayat) {
  fetch(halaman, { cache: "no-store" })
    .then(function (res) {
      if (!res.ok) throw new Error("Halaman tidak ditemukan");
      return res.text();
    })
    .then(function (html) {
      var dokumen = new DOMParser().parseFromString(html, "text/html");
      var kontenBaru = dokumen.querySelector(".konten");
      if (!kontenBaru) throw new Error("Konten tidak ada");

      document.querySelector(".konten").innerHTML = kontenBaru.innerHTML;
      document.title = dokumen.title;

      document.querySelectorAll(".sidebar a").forEach(function (a) {
        a.classList.toggle("aktif", a.getAttribute("href") === halaman);
      });

      if (catatRiwayat) history.pushState(null, "", halaman);
      window.scrollTo(0, 0);
      jalankanFitur();
    })
    .catch(function () {
      window.location.href = halaman; // cadangan: buka seperti biasa
    });
}

document.addEventListener("click", function (e) {
  var link = e.target.closest("a");
  if (!link) return;

  var halaman = link.getAttribute("href");
  if (daftarHalaman.indexOf(halaman) === -1) return;

  e.preventDefault();
  muatHalaman(halaman, true);
});

window.addEventListener("popstate", function () {
  var halaman = location.pathname.split("/").pop();
  if (daftarHalaman.indexOf(halaman) !== -1) muatHalaman(halaman, false);
});