// ---------- Fungsi bantu ----------

// Ambil daftar akun yang sudah terdaftar (kalau belum ada, hasilnya kosong)
function ambilPengguna() {
  return JSON.parse(localStorage.getItem("pengguna")) || [];
}

// Tampilkan pesan di bawah form (warna merah = salah, hijau = berhasil)
function tampilkanPesan(teks, berhasil) {
  var kotakPesan = document.getElementById("pesan");
  kotakPesan.textContent = teks;
  kotakPesan.className = berhasil ? "pesan sukses" : "pesan gagal";
}

// ---------- Hash password (SHA-256) ----------
// Ditulis sendiri supaya tetap jalan di alamat http://...test (Laragon)
function sha256(teks) {
  var K = [], H = [], n = 2;
  function pecahan(x) { return ((x - Math.floor(x)) * 4294967296) | 0; }
  while (K.length < 64) {                       // konstanta dari bilangan prima
    var prima = true;
    for (var d = 2; d * d <= n; d++) { if (n % d === 0) { prima = false; } }
    if (prima) {
      if (H.length < 8) { H.push(pecahan(Math.pow(n, 1 / 2))); }
      K.push(pecahan(Math.pow(n, 1 / 3)));
    }
    n++;
  }

  var data = Array.from(new TextEncoder().encode(teks));
  var panjangBit = data.length * 8;
  data.push(0x80);
  while (data.length % 64 !== 56) { data.push(0); }
  for (var s = 7; s >= 0; s--) { data.push(Math.floor(panjangBit / Math.pow(2, s * 8)) & 255); }

  function putar(x, b) { return (x >>> b) | (x << (32 - b)); }
  for (var awal = 0; awal < data.length; awal += 64) {
    var w = [];
    for (var i = 0; i < 64; i++) {
      if (i < 16) {
        var j = awal + i * 4;
        w[i] = (data[j] << 24) | (data[j + 1] << 16) | (data[j + 2] << 8) | data[j + 3];
      } else {
        var s0 = putar(w[i - 15], 7) ^ putar(w[i - 15], 18) ^ (w[i - 15] >>> 3);
        var s1 = putar(w[i - 2], 17) ^ putar(w[i - 2], 19) ^ (w[i - 2] >>> 10);
        w[i] = (w[i - 16] + s0 + w[i - 7] + s1) | 0;
      }
    }
    var v = H.slice();
    for (var t = 0; t < 64; t++) {
      var t1 = (v[7] + (putar(v[4], 6) ^ putar(v[4], 11) ^ putar(v[4], 25)) +
                ((v[4] & v[5]) ^ (~v[4] & v[6])) + K[t] + w[t]) | 0;
      var t2 = ((putar(v[0], 2) ^ putar(v[0], 13) ^ putar(v[0], 22)) +
                ((v[0] & v[1]) ^ (v[0] & v[2]) ^ (v[1] & v[2]))) | 0;
      v.pop();
      v.unshift((t1 + t2) | 0);
      v[4] = (v[4] + t1) | 0;
    }
    for (var k = 0; k < 8; k++) { H[k] = (H[k] + v[k]) | 0; }
  }
  return H.map(function (x) { return (x >>> 0).toString(16).padStart(8, "0"); }).join("");
}

// Salt = teks acak, supaya password yang sama menghasilkan hash berbeda
function buatSalt() {
  return Array.from(crypto.getRandomValues(new Uint8Array(16)))
    .map(function (b) { return b.toString(16).padStart(2, "0"); }).join("");
}

// Akun lama yang passwordnya masih teks biasa langsung diubah menjadi hash
function amankanAkunLama() {
  var daftar = ambilPengguna();
  var berubah = false;
  daftar.forEach(function (u) {
    if (u.password !== undefined) {
      u.salt = buatSalt();
      u.hash = sha256(u.salt + u.password);
      delete u.password;
      berubah = true;
    }
  });
  if (berubah) { localStorage.setItem("pengguna", JSON.stringify(daftar)); }
}
amankanAkunLama();

// ---------- REGISTRASI ----------
var formRegistrasi = document.getElementById("formRegistrasi");
if (formRegistrasi) {
  formRegistrasi.addEventListener("submit", function (e) {
    e.preventDefault(); // cegah halaman reload

    var nama = document.getElementById("namaLengkap").value.trim();
    var username = document.getElementById("username").value.trim();
    var password = document.getElementById("password").value;
    var konfirmasi = document.getElementById("konfirmasi").value;

    // 1. Semua kolom harus diisi
    if (nama === "" || username === "" || password === "" || konfirmasi === "") {
      tampilkanPesan("Semua kolom wajib diisi.", false);
      return;
    }
    // 2. Password dan konfirmasi harus sama
    if (password !== konfirmasi) {
      tampilkanPesan("Konfirmasi password tidak sama.", false);
      return;
    }
    // 3. Username tidak boleh sudah dipakai
    var daftar = ambilPengguna();
    for (var i = 0; i < daftar.length; i++) {
      if (daftar[i].username === username) {
        tampilkanPesan("Username sudah dipakai, coba yang lain.", false);
        return;
      }
    }

    // Simpan akun baru
    var salt = buatSalt();
    daftar.push({ nama: nama, username: username, salt: salt, hash: sha256(salt + password) });
    localStorage.setItem("pengguna", JSON.stringify(daftar));

    tampilkanPesan("Registrasi berhasil! Mengarahkan ke halaman login...", true);
    setTimeout(function () { window.location.href = "login.php"; }, 1200);
  });
}

// ---------- LOGIN ----------
var formLogin = document.getElementById("formLogin");
if (formLogin) {
  formLogin.addEventListener("submit", function (e) {
    e.preventDefault();

    var username = document.getElementById("username").value.trim();
    var password = document.getElementById("password").value;

    // Cari akun yang username dan password-nya cocok
    var daftar = ambilPengguna();
    var cocok = null;
    for (var i = 0; i < daftar.length; i++) {
      if (daftar[i].username === username && daftar[i].hash === sha256(daftar[i].salt + password)) {
        cocok = daftar[i];
      }
    }

    if (cocok === null) {
      tampilkanPesan("Username atau password salah.", false);
      return;
    }

    // Simpan siapa yang sedang login, lalu buka dashboard
    localStorage.setItem("sedangLogin", cocok.username);
    window.location.href = "dashboard.php";
  });
}

// ---------- HALAMAN DALAM (Dashboard, Kategori, Transaksi, Laporan) ----------
if (document.body.getAttribute("data-halaman") === "app") {
  var usernameLogin = localStorage.getItem("sedangLogin");
  var akun = null;
  var semua = ambilPengguna();
  for (var j = 0; j < semua.length; j++) {
    if (semua[j].username === usernameLogin) { akun = semua[j]; }
  }

  // Belum login? Kembalikan ke halaman login
  if (akun === null) {
    window.location.href = "login.php";
  } else {
    // Tampilkan nama pengguna di pojok kanan atas
    document.getElementById("namaPengguna").textContent = akun.nama;
  }

  // Tombol Logout: hapus status login, lalu ke halaman login
  document.getElementById("logout").addEventListener("click", function () {
    localStorage.removeItem("sedangLogin");
  });
}
