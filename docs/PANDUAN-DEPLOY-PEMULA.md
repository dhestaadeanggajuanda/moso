# Panduan Deploy moso ke Server Produksi untuk Pemula

**Lima website perangkat daerah, satu per satu, dari bucket S3 sampai website tampil.** Versi moso: 3.10.0. Dokumen: 11 Desember 2026.

Dokumen ini ditulis untuk Anda yang baru pertama kali memasang aplikasi seperti ini. Tidak ada langkah yang dilewati dan tidak ada skrip otomatis: setiap perintah ditulis lengkap dan dijelaskan, supaya Anda paham apa yang terjadi di server. Referensi teknis yang lebih ringkas ada di `docs/DEPLOY-PRODUKSI.md`.

## Daftar isi

- Bagian 1: Baca ini dulu
- Bagian 2: Menyiapkan server aplikasi (sekali saja)
- Bagian 3: Website 1 — Bapenda
- Bagian 4: Website 2 — Dishub
- Bagian 5: Website 3 — Dukcapil
- Bagian 6: Website 4 — Dinkes
- Bagian 7: Website 5 — Diskominfo
- Bagian 8: Memperbarui kode moso ke semua website
- Bagian 9: Operasi sehari-hari (cadangan, ganti secret, hapus website)
- Bagian 10: Masalah yang sering muncul
- Bagian 11: Yang sudah diuji dan yang belum
- Lampiran A: Lembar catatan

# Bagian 1: Baca ini dulu

## 1.1 Apa yang akan Anda bangun

Ada **dua server** yang saling bicara lewat jaringan:

- **Server S3 (RustFS)**: tempat menyimpan foto, dokumen, dan berkas lain. Sudah Anda siapkan. Anda mengaturnya lewat browser.
- **Server aplikasi**: tempat moso berjalan di dalam Docker. Baru, Docker sudah terpasang, tanpa aaPanel.

Untuk **tiap website** (satu perangkat daerah), Anda membuat satu paket yang terpisah dari website lain:

```text
pengunjung --HTTPS--> Nginx (di server) --> 127.0.0.1:8001 --> proyek Docker "moso-bapenda"
                                                                ├─ app        melayani website
                                                                ├─ worker     mengerjakan tugas antrean
                                                                ├─ scheduler  tugas terjadwal
                                                                ├─ ssr        merender halaman untuk SEO
                                                                ├─ mysql      database milik Bapenda saja
                                                                └─ redis      cache dan sesi milik Bapenda saja

app --> server S3: bucket bapenda-public dan bapenda-private,
         lewat user "moso-bapenda" yang hanya berhak atas kedua bucket itu
```

Satu website = satu proyek Docker = satu database = satu Redis = satu pasang bucket = satu user S3. Kalau satu website bermasalah atau diretas, website lain tidak ikut terpengaruh. Yang dipakai bersama hanya **kode** dan **image Docker** (supaya tidak membangun lima kali).

> **Kenapa satu pasang bucket (dua), bukan satu?** Aplikasi memakai dua jenis penyimpanan dengan aturan berlawanan. Bucket `-public` boleh dibaca siapa pun (gambar berita, dokumen terbit). Bucket `-private` tidak boleh dibaca tanpa izin (draf, dokumen sebelum terbit). Konfigurasi aplikasi mewajibkan keduanya (`AWS_BUCKET` dan `AWS_PRIVATE_BUCKET`).

## 1.2 Cara memakai dokumen ini

- Kerjakan **berurutan**. Selesaikan Bagian 2 sekali, lalu satu website demi satu website (Bagian 3 sampai 7). Website pertama paling lengkap penjelasannya; website 2 sampai 5 langkahnya sama dengan nilai masing-masing.
- Kotak berwarna abu-abu berisi perintah. **Ketik atau tempel ke terminal server** satu blok demi satu blok, lalu tekan Enter. Baca hasilnya sebelum lanjut.
- Bagian bertulisan **Hasil yang benar** adalah tanda Anda boleh lanjut. Bila hasilnya beda, **berhenti** dan lihat Bagian 10.
- Teks di dalam tanda < > seperti `<IP-server-RustFS>` harus diganti dengan nilai Anda. Nama lain (mis. `bapenda`) sudah benar selama nama OPD Anda sama dengan contoh. Bila nama atau domain OPD Anda berbeda, ganti **di semua tempat** secara konsisten.
- Jangan pernah menempelkan kata sandi atau isi `.env` ke chat, email, atau tempat umum.

## 1.3 Istilah singkat

| Istilah                 | Artinya                                                                    |
| ----------------------- | -------------------------------------------------------------------------- |
| Server                  | Komputer yang selalu menyala dan dikelola lewat terminal                   |
| Terminal / SSH          | Jendela teks untuk mengetik perintah ke server dari jauh                   |
| Docker                  | Alat yang menjalankan aplikasi dalam "kotak" terpisah                      |
| Image                   | "Paket jadi" aplikasi, dibangun sekali                                     |
| Container               | Satu kotak yang berjalan dari sebuah image                                 |
| Docker Compose          | Alat untuk menjalankan banyak container sekaligus dari satu berkas         |
| Volume                  | Tempat Docker menyimpan data agar tidak hilang saat container dibuat ulang |
| Bucket                  | "Folder besar" di server S3                                                |
| Policy                  | Daftar aturan siapa boleh melakukan apa                                    |
| Access Key / Secret Key | "Nama pengguna" dan "kata sandi" untuk S3                                  |
| `.env`                  | Berkas teks berisi pengaturan dan kata sandi satu website                  |
| Reverse proxy (Nginx)   | Penerima kunjungan dari internet yang meneruskannya ke container           |
| Domain / DNS            | Nama website dan "buku telepon" yang menghubungkannya ke IP server         |

## 1.4 Lima website dalam dokumen ini

Nama dan domain di bawah adalah **contoh**. Ganti sesuai kebutuhan Anda sebelum mulai, dan pakai nilai yang sama di seluruh dokumen.

| No  | OPD                                                | Slug         | Port | Alamat website                    |
| --- | -------------------------------------------------- | ------------ | ---- | --------------------------------- |
| 1   | Badan Pendapatan Daerah (Bapenda)                  | `bapenda`    | 8001 | `bapenda.singkawangkota.go.id`    |
| 2   | Dinas Perhubungan (Dishub)                         | `dishub`     | 8002 | `dishub.singkawangkota.go.id`     |
| 3   | Dinas Kependudukan dan Pencatatan Sipil (Dukcapil) | `dukcapil`   | 8003 | `dukcapil.singkawangkota.go.id`   |
| 4   | Dinas Kesehatan (Dinkes)                           | `dinkes`     | 8004 | `dinkes.singkawangkota.go.id`     |
| 5   | Dinas Komunikasi dan Informatika (Diskominfo)      | `diskominfo` | 8005 | `diskominfo.singkawangkota.go.id` |

Port harus **berbeda** untuk tiap website. Nama slug hanya huruf kecil, angka, dan tanda hubung.

## 1.5 Yang perlu disiapkan sebelum mulai

- Akses ke server aplikasi lewat SSH (alamat IP, nama pengguna, kata sandi atau kunci) dengan hak `sudo`.
- Alamat konsol web RustFS dan **akun admin** RustFS (access key dan secret key).
- Alamat S3 yang dibuka pengunjung lewat HTTPS, mis. `https://s3.singkawangkota.go.id`. Server aplikasi harus bisa menjangkaunya.
- Lima nama domain website, dan kemampuan mengarahkannya ke IP server aplikasi (atau orang yang bisa melakukannya).
- Data SMTP (untuk email reset kata sandi). Boleh menyusul.
- Aplikasi autentikator 2FA di ponsel (Google Authenticator, Aegis, dan sejenisnya).
- Tempat aman untuk menyimpan kata sandi dan secret (pengelola kata sandi).
- Satu website (enam container) memakai sekitar **0,9 GB RAM** sesaat setelah menyala dan sepi (diukur: MySQL 0,48 GB, app 0,15 GB, SSR 0,12 GB, worker dan scheduler masing-masing 0,05 GB, Redis 0,02 GB); angkanya naik saat ramai. Untuk lima website siapkan **RAM minimal 8 GB, nyaman 12 GB**, ruang disk 60 GB atau lebih, dan 4 inti CPU.

# Bagian 2: Menyiapkan server aplikasi (sekali saja)

Bagian ini hanya dikerjakan **satu kali** untuk server aplikasi, tidak per website.

## 2.1 Masuk ke server

Dari komputer Anda buka terminal (Windows: PowerShell atau PuTTY; Mac dan Linux: Terminal), lalu:

```bash
ssh nama-pengguna@IP-server-aplikasi
```

Ketik "yes" bila ditanya soal sidik jari, lalu masukkan kata sandi. Anda masuk bila prompt berubah menjadi nama server. Semua perintah di dokumen ini diketik **di jendela ini**.

## 2.2 Periksa Docker dan Docker Compose

```bash
docker --version
docker compose version
```

**Hasil yang benar:** Docker 24 atau lebih baru, dan Docker Compose **v2.24 atau lebih baru** (misalnya `Docker Compose version v2.29.0`). Compose lebih lama tidak mendukung fitur `include` yang dipakai di sini; perbarui dulu. Pastikan Docker menyala otomatis saat server hidup:

```bash
sudo systemctl enable --now docker
```

## 2.3 Izinkan Anda memakai Docker tanpa `sudo`

Bila `docker ps` menjawab "permission denied", tambahkan akun Anda ke grup `docker`, lalu **keluar dan masuk lagi** (`exit`, lalu `ssh` lagi):

```bash
sudo usermod -aG docker $USER
```

Setelah masuk lagi, `docker ps` harus menampilkan tabel (boleh kosong). Bila tidak mau mengubah grup, awali setiap perintah `docker` dengan `sudo`.

## 2.4 Pasang git, openssl, Nginx, dan certbot

Pilih sesuai sistem operasi server (cek dengan `cat /etc/os-release`).

Ubuntu atau Debian:

```bash
sudo apt update
sudo apt install -y git openssl nginx certbot python3-certbot-nginx curl
sudo systemctl enable --now nginx
```

AlmaLinux, Rocky, atau RHEL:

```bash
sudo dnf install -y epel-release
sudo dnf install -y git openssl nginx certbot python3-certbot-nginx curl
sudo systemctl enable --now nginx
sudo setsebool -P httpd_can_network_connect 1
```

Baris `setsebool` (hanya AlmaLinux dan sejenisnya) mengizinkan Nginx meneruskan kunjungan ke port lokal; tanpanya Nginx membalas 502.

## 2.5 Firewall: buka hanya yang perlu

Hanya SSH (22), HTTP (80), dan HTTPS (443) yang perlu terbuka dari luar. Port 8001 sampai 8005 sudah terikat ke `127.0.0.1` (hanya terlihat dari dalam server), dan MySQL serta Redis tidak membuka port sama sekali.

Ubuntu atau Debian (`ufw`). **Izinkan SSH dulu, baru aktifkan**, kalau tidak Anda terkunci:

```bash
sudo ufw allow OpenSSH
sudo ufw allow 80,443/tcp
sudo ufw enable
```

AlmaLinux, Rocky, atau RHEL (`firewalld`):

```bash
sudo firewall-cmd --permanent --add-service=http --add-service=https
sudo firewall-cmd --reload
```

## 2.6 Soal HTTPS

Dokumen ini memakai **certbot** (sertifikat gratis Let's Encrypt) di langkah 7 tiap website. Syaratnya: nama domain sudah mengarah ke IP server, dan port 80 server bisa dijangkau dari internet. Bila server berada di jaringan internal tanpa akses dari internet, atau HTTPS sudah dipegang proxy pusat/Mikrotik/CDN, lewati certbot. Pakai contoh di `docker/deploy/app/nginx-host.conf` (Nginx hanya mendengar port 80 dan meneruskan header `X-Forwarded-Proto` dari proxy pusat), dan lihat `docs/DEPLOY.md`. Kedua cara menghasilkan website yang sama; bedanya hanya siapa yang memegang sertifikat.

## 2.7 Ambil kode moso dan pilih versinya

Buat folder kerja. `/opt/moso/app` untuk kode (dipakai bersama), `/opt/moso/instances` untuk folder tiap website:

```bash
sudo mkdir -p /opt/moso/instances
sudo chown -R "$USER": /opt/moso
git clone https://github.com/dhestaadeanggajuanda/moso.git /opt/moso/app
cd /opt/moso/app
git checkout v3.10.0
```

`git clone` mengunduh kode, `git checkout v3.10.0` memilih **versi 3.10.0** (versi yang dipakai dokumen ini). Pesan "detached HEAD" wajar: Anda memakai versi bertanda, bukan cabang yang bergerak. Cek:

```bash
git describe --tags
ls /opt/moso/app/docker/deploy/app
```

**Hasil yang benar:** `v3.10.0`, dan daftar berkas memuat `compose.yaml` dan `.env.example`.

## 2.8 Cek sambungan ke luar

Aplikasi mengambil berita dan data dari beberapa layanan Pemkot. Dari server aplikasi, semua harus menjawab (kode `200`, `301`, atau `302` berarti terjangkau):

```bash
for h in mediacenter.singkawangkota.go.id data.singkawangkota.go.id satudata.singkawangkota.go.id jdih.dprd.singkawangkota.go.id; do
  printf "%s  " "$h"; curl -s -o /dev/null -m 10 -w "%{http_code}\n" "https://$h/"
done
```

Angka `000` berarti tidak terjangkau (DNS atau firewall). Website tetap berjalan tanpa itu; blok berita atau data terkait hanya menampilkan tautan ke sumbernya. Alamat S3 juga harus terjangkau; ujinya ada di langkah 8 tiap website.

# Bagian 3: Website 1 — Bapenda (Badan Pendapatan Daerah)

Kartu data website ini. Semua perintah di bagian ini sudah memakai nilai di bawah, jadi tidak perlu diganti selama nama Anda sama.

| Item                    | Nilai                                             |
| ----------------------- | ------------------------------------------------- |
| Slug (nama pendek)      | `bapenda`                                         |
| Alamat website          | `https://bapenda.singkawangkota.go.id`            |
| Port lokal              | `8001` (hanya di dalam server)                    |
| Folder di server        | `/opt/moso/instances/bapenda`                     |
| Nama proyek Docker      | `moso-bapenda`                                    |
| Database dan user MySQL | `moso_bapenda` (di container MySQL milik sendiri) |
| Redis                   | container Redis milik sendiri                     |
| Bucket S3               | `bapenda-public` dan `bapenda-private`            |
| Policy dan user S3      | `moso-bapenda`                                    |

## 3.1 Langkah 1: buat secret S3 di terminal

Secret ini adalah "kata sandi" khusus Bapenda untuk masuk ke S3. Ia dibuat sekarang karena akan dipakai dua kali: di konsol RustFS (langkah 3.2) dan di berkas `.env` (langkah 3.3). **Pakai satu terminal yang sama sampai langkah 3.3 selesai**, supaya nilainya tidak hilang.

Di terminal server aplikasi, ketik:

```bash
S3_SECRET=$(openssl rand -hex 20)
echo "$S3_SECRET"
```

Hasilnya 40 karakter acak (huruf a sampai f dan angka), misalnya `3f9a...`. **Salin dan simpan di tempat aman sekarang** (pengelola kata sandi atau catatan terenkripsi). Jangan kirim lewat chat. Bila nanti hilang, tidak ada cara melihatnya lagi; Anda hanya bisa membuat yang baru (lihat bagian 9, "Mengganti secret S3").

> **Kenapa tepat 40 karakter?** Kolom Password di konsol RustFS hanya menerima **maksimal 40 karakter** dan memotong sisanya **tanpa peringatan**. Secret yang lebih panjang, misalnya 48 karakter, tersimpan terpotong, sehingga aplikasi nanti ditolak S3 dengan pesan kunci salah. `openssl rand -hex 20` menghasilkan tepat 40 karakter, jadi aman.

## 3.2 Langkah 2: buat bucket, policy, dan user di konsol RustFS

Semua langkah di sini dikerjakan di **browser**, lewat konsol web RustFS. Gambar di bagian ini diambil dari RustFS 1.0.1; tampilan versi lain bisa sedikit berbeda, tetapi nama menu dan tombolnya (bahasa Inggris) sama. Yang akan Anda buat untuk Bapenda: **2 bucket**, **1 policy**, **1 user**.

> **Istilah.** _Bucket_ = "folder besar" tempat berkas disimpan. _Policy_ = daftar aturan siapa boleh melakukan apa. _User_ = akun untuk aplikasi; nama user dan secret-nya dipakai aplikasi sebagai Access Key dan Secret Key.

### Masuk ke konsol

1. Buka alamat konsol RustFS di browser. Alamatnya diberikan administrator server S3, biasanya `http://<IP-server-RustFS>:9001`. Anda akan diarahkan ke halaman login.
2. Tetap di tab **Key Login**. Isi **Account** dengan access key admin RustFS dan **Key** dengan secret key admin. Klik **Login**.

![Halaman login konsol RustFS](img/panduan/01-login.png)

> **Penting.** Akun admin RustFS ini sangat berkuasa (bisa menghapus semua bucket). Pakai hanya untuk bagian ini. **Jangan** memasukkannya ke `.env` aplikasi dan jangan membagikannya. Aplikasi memakai user khusus yang dibuat di langkah ini.

### A. Buat dua bucket

3. Di menu kiri klik **Browser**. Halaman **Buckets** terbuka (pada server baru daftarnya kosong).

![Halaman Buckets](img/panduan/02-buckets-kosong.png)

4. Klik tombol **Create Bucket** (kanan atas). Pada kolom nama ketik `bapenda-public`. Biarkan **Version**, **Object Lock**, dan **Bucket Quota** dalam keadaan mati. Klik **Create**. Muncul pesan "Create Success".

![Dialog Create Bucket](img/panduan/03-create-bucket.png)

5. Ulangi: **Create Bucket**, nama `bapenda-private`, **Create**.

![Dua bucket sudah dibuat](img/panduan/04-dua-bucket.png)

> **Aturan nama bucket:** huruf kecil, angka, dan tanda hubung, tanpa spasi atau garis bawah. Nama `-public` dan `-private` bukan hiasan: aplikasi memakai dua bucket dengan aturan berlawanan. `-public` boleh dibaca siapa pun (gambar berita, dokumen terbit). `-private` tidak boleh dibaca tanpa izin (draf dan dokumen sebelum terbit).

### B. Izinkan baca-saja untuk umum pada bucket publik

6. Pada baris `bapenda-public`, klik **Settings**. Halaman **Bucket Settings** terbuka. Di bagian **Access & Sharing**, baris **Access Policy** bertuliskan **Private**. Klik **Edit** di baris itu.

![Bucket Settings](img/panduan/05-bucket-settings.png)

7. Di jendela **Set Policy**, buka pilihan **Policy**, lalu pilih **Custom**. Kotak **Policy Content** muncul berisi `{}`. Hapus isinya, lalu tempel JSON berikut (seluruhnya):

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "PublicReadObjects",
            "Effect": "Allow",
            "Principal": {
                "AWS": ["*"]
            },
            "Action": ["s3:GetObject"],
            "Resource": ["arn:aws:s3:::bapenda-public/*"]
        }
    ]
}
```

![Jendela Set Policy dengan JSON](img/panduan/06-set-policy-publik.png)

Klik **Save Policy**. Kembali ke **Bucket Settings**, tanda di **Access Policy** berubah menjadi **Custom**.

> **Catatan.** (1) JSON ini hanya memberi izin `s3:GetObject`: pengunjung boleh membuka gambar bila tahu alamatnya, tetapi tidak bisa melihat daftar isi bucket, menulis, atau menghapus. (2) Daftar bucket di halaman **Buckets** tetap menulis **Private** untuk policy Custom. Itu tampilan saja, bukan kegagalan; yang benar-benar menentukan adalah pengujian di langkah 8. (3) Ada pilihan **Public** yang lebih singkat. Pilihan itu juga berfungsi (diuji: baca anonim berhasil, daftar isi ditolak), tetapi menambah izin yang tidak dibutuhkan, jadi dokumen ini memakai **Custom**. (4) Bucket `-private` **jangan diberi policy apa pun**; biarkan **Private**.

### C. Buat policy untuk user aplikasi

Policy ini menentukan apa yang boleh dilakukan aplikasi: membaca, menulis, dan menghapus berkas di **dua bucket miliknya saja**. Ia tidak boleh membuat bucket, menghapus bucket, atau menyentuh bucket website lain.

8. Menu kiri **Policies** → tombol **New Policy**. Di **Policy Name** ketik `moso-bapenda`. Di kotak **Policy** tempel JSON berikut, lalu klik **Save**. Nama baru tampil di daftar policy.

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "BucketLevel",
            "Effect": "Allow",
            "Action": [
                "s3:ListBucket",
                "s3:GetBucketLocation",
                "s3:ListBucketMultipartUploads"
            ],
            "Resource": [
                "arn:aws:s3:::bapenda-public",
                "arn:aws:s3:::bapenda-private"
            ]
        },
        {
            "Sid": "ObjectLevel",
            "Effect": "Allow",
            "Action": [
                "s3:GetObject",
                "s3:PutObject",
                "s3:DeleteObject",
                "s3:AbortMultipartUpload",
                "s3:ListMultipartUploadParts"
            ],
            "Resource": [
                "arn:aws:s3:::bapenda-public/*",
                "arn:aws:s3:::bapenda-private/*"
            ]
        }
    ]
}
```

![Dialog New Policy](img/panduan/08-new-policy.png)

### D. Buat user dan pasang policy-nya

9. Menu kiri **Users** → tombol **Add User**. Isi: **User Name** = `moso-bapenda`; **Password** = secret 40 karakter dari langkah 3.1 (tempel; kolomnya tersamar titik-titik); **Groups** = kosongkan. Pada **Policy**, klik kotaknya dan pilih `moso-bapenda`; namanya muncul sebagai label di bawah kotak. Tutup daftar dengan menekan **Esc**, lalu klik **Submit**.

![Dialog Create User](img/panduan/10-add-user.png)

10. Muncul "Add Success". Di daftar **Users** harus tampil `moso-bapenda` dengan status **Enabled** dan **Policy Name** `moso-bapenda`.

![Daftar Users](img/panduan/11-users.png)

> **Yang dipakai aplikasi.** **User Name** menjadi `AWS_ACCESS_KEY_ID`, dan **Password** menjadi `AWS_SECRET_ACCESS_KEY` di `.env` (langkah 3.3).

> **Menonaktifkan atau mengganti secret nanti:** **Users** → **Edit** pada baris user. Tab **Account** punya sakelar **Status** (mati = akses dicabut seketika) dan kolom **Change Secret Key** (maksimal 40 karakter juga).

![Jendela Edit user](img/panduan/12-edit-user.png)

## 3.3 Langkah 3: siapkan folder dan berkas `.env` Bapenda

Berkas `.env` berisi semua pengaturan dan kata sandi satu website. Setiap website punya `.env` sendiri di folder sendiri, sehingga pengaturan dan kata sandinya tidak tercampur.

Pertama buat folder, lalu salin contoh `.env` dari kode moso dan batasi hak bacanya (`chmod 600` = hanya pemilik yang boleh membaca):

```bash
mkdir -p /opt/moso/instances/bapenda
cd /opt/moso/instances/bapenda
cp /opt/moso/app/docker/deploy/app/.env.example .env
chmod 600 .env
```

Untuk mengisi `.env` kita pakai satu fungsi kecil bernama `setv`. Ia mencari baris `NAMA=...` di `.env` lalu menggantinya (atau menambahkannya bila belum ada). Hasilnya sama dengan membuka `.env` dengan editor dan mengetik sendiri, hanya tanpa salah ketik. Ketik sekali per sesi terminal:

```bash
setv() { k=$1; v=$2; if grep -q "^$k=" .env; then sed -i "s|^$k=.*|$k=$v|" .env; else echo "$k=$v" >> .env; fi; }
```

> **Batasan `setv`:** jangan dipakai untuk nilai yang mengandung karakter `|`, `&`, atau `\`. Isian seperti sandi SMTP yang mungkin memuat karakter itu diisi dengan editor (`nano`), lihat di bawah.

Tentukan dua nilai yang dipakai di bawah. Ganti isinya dengan data Anda:

```bash
ALAMAT_S3="https://s3.singkawangkota.go.id"
EMAIL_ADMIN="admin.bapenda@singkawangkota.go.id"
```

`ALAMAT_S3` adalah alamat server RustFS **yang bisa dibuka pengunjung** lewat HTTPS (tanpa `/` di akhir): gambar website dimuat browser pengunjung dari alamat ini. `EMAIL_ADMIN` adalah email untuk akun Super Admin pertama.

Sekarang isi pengaturannya. Setiap baris mengganti satu pengaturan:

```bash
setv APP_NAME '"Portal Bapenda"'
setv APP_URL https://bapenda.singkawangkota.go.id
setv APP_HTTP_PORT 8001
setv MOSO_ENV_FILE /opt/moso/instances/bapenda/.env
setv DB_DATABASE moso_bapenda
setv DB_USERNAME moso_bapenda
setv DB_PASSWORD "$(openssl rand -hex 24)"
setv DB_ROOT_PASSWORD "$(openssl rand -hex 24)"
setv REDIS_PASSWORD "$(openssl rand -hex 24)"
setv AWS_ACCESS_KEY_ID moso-bapenda
setv AWS_SECRET_ACCESS_KEY "$S3_SECRET"
setv AWS_BUCKET bapenda-public
setv AWS_PRIVATE_BUCKET bapenda-private
setv AWS_ENDPOINT "$ALAMAT_S3"
setv AWS_URL "$ALAMAT_S3/bapenda-public"
setv SSO_ENABLED false
setv VITE_THEMES TemaModern,TemaSingkawang
setv SEED_SUPERADMIN_EMAIL "$EMAIL_ADMIN"
setv MAIL_FROM_ADDRESS '"noreply@singkawangkota.go.id"'
```

Arti baris-baris penting:

- `APP_URL`: alamat website. Host-nya (`bapenda.singkawangkota.go.id`) menjadi **satu-satunya** nama yang diterima aplikasi.
- `APP_HTTP_PORT`: port lokal. Setiap website harus punya port berbeda (8001, 8002, ...).
- `MOSO_ENV_FILE`: memberi tahu Docker Compose di mana `.env` website ini berada. **Wajib**; tanpa ini Compose gagal dengan pesan `env file ... not found`.
- `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `REDIS_PASSWORD`: tiga kata sandi acak. Anda tidak perlu mengingatnya; hanya aplikasi dan containernya yang memakai.
- `AWS_*`: alamat dan kunci S3 dari langkah 2. `AWS_ENDPOINT` dan `AWS_URL` memakai gaya path (`.../bapenda-public`).
- `SSO_ENABLED=false`: login memakai akun lokal. Hidupkan SSO Keycloak nanti (lihat `docs/DEPLOY.md`).
- `VITE_THEMES`: tema yang ikut dikompilasi ke image. Pilih tema tiap website nanti di panel admin (**Pengaturan**). **Nilainya harus sama di kelima website**, karena imagenya dipakai bersama.

Dua hal yang belum terisi: **APP_KEY** (langkah 6) dan **surel (SMTP)**. Isi SMTP dengan editor `nano`:

```bash
nano .env
```

Pakai tombol panah untuk mencari baris `MAIL_HOST=`, `MAIL_PORT=`, `MAIL_USERNAME=`, `MAIL_PASSWORD=`, isi sesuai data SMTP dari Diskominfo. Simpan dengan **Ctrl+O** lalu **Enter**, keluar dengan **Ctrl+X**. Bila belum punya SMTP, lewati dulu: website tetap berjalan, hanya email (reset kata sandi) yang belum terkirim.

Periksa hasilnya tanpa menampilkan kata sandi:

```bash
grep -E '^(APP_NAME|APP_URL|APP_HTTP_PORT|MOSO_ENV_FILE|DB_DATABASE|DB_USERNAME|AWS_ACCESS_KEY_ID|AWS_BUCKET|AWS_PRIVATE_BUCKET|AWS_ENDPOINT|AWS_URL|SSO_ENABLED|VITE_THEMES)=' .env
```

Nilainya harus sesuai kartu data di atas. Periksa juga bahwa keempat isian rahasia tidak kosong: `grep -c -E '^(DB_PASSWORD|DB_ROOT_PASSWORD|REDIS_PASSWORD|AWS_SECRET_ACCESS_KEY)=.+' .env` harus menampilkan `4`.

## 3.4 Langkah 4: buat berkas `docker-compose.yml` Bapenda

Berkas kecil ini memberi nama proyek `moso-bapenda` dan menunjuk ke compose bersama di kode moso, dengan `.env` milik Bapenda. Nama proyek itulah yang membuat container, jaringan, dan volume (tempat data MySQL dan Redis) Bapenda terpisah dari website lain.

```bash
cat > docker-compose.yml <<EOF
name: moso-bapenda
include:
    - path: /opt/moso/app/docker/deploy/app/compose.yaml
      env_file: /opt/moso/instances/bapenda/.env
EOF
```

Periksa. Perintah ini tidak menjalankan apa pun; ia hanya membaca dan memeriksa isian wajib:

```bash
docker compose config --quiet && echo "konfigurasi valid"
docker compose config | grep "name: moso-bapenda"
```

Harus tampil `konfigurasi valid`, lalu baris `name: moso-bapenda` diikuti empat nama berawalan `moso-bapenda`: `moso-bapenda_default`, `moso-bapenda_mysql-data`, `moso-bapenda_redis-data`, dan `moso-bapenda_storage-logs`. Itulah bukti data Bapenda terpisah dari website lain.

> **Kalau gagal:** pesan `env file .../docker/deploy/app/.env not found` berarti baris `MOSO_ENV_FILE` di `.env` belum diisi. Pesan `required variable DB_PASSWORD is missing a value` berarti salah satu kata sandi kosong.

## 3.5 Langkah 5: bangun image Docker

_Image_ adalah "paket jadi" berisi aplikasi moso lengkap. Ia dibangun **sekali** dari kode di `/opt/moso/app`, lalu dipakai oleh kelima website. Prosesnya memakan beberapa menit dan butuh internet:

```bash
docker compose build
```

Hasilnya dua image: `moso-app:latest` dan `moso-ssr:latest`. Cek:

```bash
docker images | grep -E "moso-(app|ssr)"
```

## 3.6 Langkah 6: buat APP_KEY, jalankan, isi data awal

**APP_KEY** adalah kunci enkripsi sesi dan data sensitif website. Buat, lalu masukkan ke `.env`:

```bash
KEY=$(docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show | grep "^base64:")
echo "$KEY"
setv APP_KEY "$KEY"
```

Harus tampil satu baris berawalan `base64:`. **Simpan salinannya** di tempat aman bersama `.env`: bila `APP_KEY` berubah setelah website dipakai, sesi dan data terenkripsi tidak bisa dibaca lagi.

Jalankan website. Docker membuat container MySQL dan Redis dulu, menunggu keduanya sehat, lalu menjalankan aplikasi (yang otomatis membuat tabel database), pekerja antrean, penjadwal, dan SSR:

```bash
docker compose up -d
docker compose ps
```

Ulangi `docker compose ps` tiap beberapa detik sampai `app`, `mysql`, dan `redis` berstatus **healthy** (sekitar 1 menit). Enam container harus berjalan: `app`, `worker`, `scheduler`, `ssr`, `mysql`, `redis`. Kalau `app` tidak kunjung healthy, lihat log:

```bash
docker compose logs --tail=50 app
```

Isi data awal (peran dan hak akses, pengaturan, akun Super Admin, halaman beranda dasar):

```bash
docker compose exec app php artisan db:seed --force
```

Di tengah hasilnya ada satu baris berbunyi: **Super Admin (email Anda) dibuat dengan password acak (catat sekarang, tidak ditampilkan lagi): (kata sandi)**. **Salin kata sandi itu sekarang.** Setelah itu, kosongkan isian akun awal supaya tidak tertinggal di `.env`:

```bash
setv SEED_SUPERADMIN_EMAIL ""
docker compose up -d
```

> **Aman diulang:** `db:seed` tidak menimpa konten yang sudah dibuat admin. Bila kata sandi Super Admin hilang, buat ulang lewat fitur lupa kata sandi (butuh SMTP) atau tanyakan pengembang.

## 3.7 Langkah 7: Nginx dan HTTPS untuk Bapenda

Website hanya terbuka di `127.0.0.1:8001` (di dalam server). **Nginx** di server menerima kunjungan dari internet untuk `bapenda.singkawangkota.go.id` lalu meneruskannya ke port itu. Satu berkas per website:

```bash
sudo tee /etc/nginx/conf.d/bapenda.conf >/dev/null <<'EOF'
server {
    listen 80;
    server_name bapenda.singkawangkota.go.id;

    # Dokumen PDF maks. 20 MB, gambar maks. 5 MB.
    client_max_body_size 25m;

    location / {
        proxy_pass http://127.0.0.1:8001;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;
        proxy_read_timeout 60s;

        # Header respons moso besar (cookie sesi terenkripsi, CSP, Link preload).
        # Tanpa tiga baris ini Nginx membalas 502 di halaman login.
        proxy_buffer_size 16k;
        proxy_buffers 8 16k;
        proxy_busy_buffers_size 32k;
    }
}
EOF
sudo nginx -t && sudo systemctl reload nginx
```

`nginx -t` harus menampilkan `syntax is ok` dan `test is successful`. Dua hal penting di berkas ini. Pertama, `proxy_set_header Host $host`: aplikasi hanya menerima host yang sama dengan `APP_URL`, host lain dibalas `400 Bad Request`. Kedua, tiga baris `proxy_buffer*`: respons halaman login memuat cookie sesi terenkripsi dan header keamanan yang lebih besar daripada penyangga bawaan Nginx. Tanpa baris itu halaman beranda terbuka tetapi **halaman login membalas 502** (di log Nginx: `upstream sent too big header`).

Arahkan nama `bapenda.singkawangkota.go.id` ke IP server ini di DNS (minta ke pengelola DNS bila bukan Anda). Setelah DNS aktif, pasang HTTPS:

```bash
sudo certbot --nginx -d bapenda.singkawangkota.go.id
```

Jawab pertanyaan certbot (email, setuju syarat) dan pilih opsi mengalihkan HTTP ke HTTPS. Certbot menambah blok HTTPS ke berkas yang sama dan memperbarui sertifikat otomatis. Bila server tidak bisa dijangkau dari internet, atau HTTPS dipegang proxy pusat Pemkot, lewati certbot dan lihat catatan di bagian 2.6.

## 3.8 Langkah 8: pemeriksaan akhir Bapenda

Kerjakan berurutan, dari folder website (`cd /opt/moso/instances/bapenda`):

**1. Kesehatan aplikasi.** Harus mencetak `200`:

```bash
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: bapenda.singkawangkota.go.id" http://127.0.0.1:8001/up
```

**2. Lewat Nginx.** Harus `200` juga (membuktikan Nginx meneruskan dengan benar):

```bash
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: bapenda.singkawangkota.go.id" http://127.0.0.1/up
```

**3. Pemeriksaan keamanan konfigurasi.** Semua baris harus **OK**, dan akhirnya "Semua pemeriksaan wajib lolos." Baris "Log tidak di level debug" bisa tampil **PERIKSA** padahal `LOG_LEVEL=warning`; itu salah baca pemeriksanya, abaikan:

```bash
docker compose exec app php artisan security:check
```

**4. Uji S3 dari aplikasi.** Ini bukti terpenting bahwa kunci, bucket, dan alamat S3 Bapenda benar. Perintah menulis satu berkas kecil ke tiap bucket, mengujinya, lalu menghapusnya:

```bash
docker compose exec app php artisan tinker --execute '
$pub = Storage::disk("s3"); $pri = Storage::disk("s3_private");
$pub->put("cek/ok.txt", "ok"); $pri->put("cek/ok.txt", "ok");
echo "publik dibaca anonim: ", @file_get_contents($pub->url("cek/ok.txt")) === "ok" ? "YA" : "TIDAK", PHP_EOL;
echo "privat dibaca anonim: ", @file_get_contents(config("filesystems.disks.s3.endpoint")."/".config("filesystems.disks.s3_private.bucket")."/cek/ok.txt") === false ? "TIDAK (benar)" : "YA (SALAH)", PHP_EOL;
echo "privat lewat URL bertanda tangan: ", @file_get_contents($pri->temporaryUrl("cek/ok.txt", now()->addMinutes(5))) === "ok" ? "YA" : "TIDAK", PHP_EOL;
$pub->deleteDirectory("cek"); $pri->deleteDirectory("cek");'
```

Hasil yang benar tepat tiga baris:

```text
publik dibaca anonim: YA
privat dibaca anonim: TIDAK (benar)
privat lewat URL bertanda tangan: YA
```

Bila muncul `UnableToWriteFile` atau `SignatureDoesNotMatch`, kunci atau secret di `.env` tidak sama dengan yang dibuat di RustFS (periksa bagian 10).

**5. Buka di browser** `https://bapenda.singkawangkota.go.id`. Beranda dasar tampil. Lalu buka `https://bapenda.singkawangkota.go.id/login` dan masuk dengan email yang Anda isi di `EMAIL_ADMIN` (langkah 3.3) dan kata sandi dari langkah 3.6. Akun Super Admin wajib memakai **2FA** (kode dari aplikasi autentikator seperti Google Authenticator), jadi siapkan ponsel Anda. Setelah masuk, buka **Pengaturan** lalu isi nama, logo, kontak, dan pilih **Tema situs**.

**6. Unggah satu gambar** di panel admin, lalu pastikan tampil di halaman publik. Bila tidak tampil, periksa `AWS_URL` dan policy bucket publik.

## 3.9 Langkah 9: bersihkan dan catat

Hapus secret dari memori terminal, lalu isi lembar catatan di Lampiran A:

```bash
unset S3_SECRET KEY
```

Simpan di tempat aman: salinan `/opt/moso/instances/bapenda/.env`, nilai `APP_KEY`, kata sandi Super Admin, dan secret S3 Bapenda. Website Bapenda selesai.

# Bagian 4: Website 2 — Dishub (Dinas Perhubungan)

Kartu data website ini. Semua perintah di bagian ini sudah memakai nilai di bawah, jadi tidak perlu diganti selama nama Anda sama.

| Item                    | Nilai                                            |
| ----------------------- | ------------------------------------------------ |
| Slug (nama pendek)      | `dishub`                                         |
| Alamat website          | `https://dishub.singkawangkota.go.id`            |
| Port lokal              | `8002` (hanya di dalam server)                   |
| Folder di server        | `/opt/moso/instances/dishub`                     |
| Nama proyek Docker      | `moso-dishub`                                    |
| Database dan user MySQL | `moso_dishub` (di container MySQL milik sendiri) |
| Redis                   | container Redis milik sendiri                    |
| Bucket S3               | `dishub-public` dan `dishub-private`             |
| Policy dan user S3      | `moso-dishub`                                    |

## 4.1 Langkah 1: buat secret S3 di terminal

Secret ini adalah "kata sandi" khusus Dishub untuk masuk ke S3. Ia dibuat sekarang karena akan dipakai dua kali: di konsol RustFS (langkah 4.2) dan di berkas `.env` (langkah 4.3). **Pakai satu terminal yang sama sampai langkah 4.3 selesai**, supaya nilainya tidak hilang.

Di terminal server aplikasi, ketik:

```bash
S3_SECRET=$(openssl rand -hex 20)
echo "$S3_SECRET"
```

Hasilnya 40 karakter acak (huruf a sampai f dan angka), misalnya `3f9a...`. **Salin dan simpan di tempat aman sekarang** (pengelola kata sandi atau catatan terenkripsi). Jangan kirim lewat chat. Bila nanti hilang, tidak ada cara melihatnya lagi; Anda hanya bisa membuat yang baru (lihat bagian 9, "Mengganti secret S3").

## 4.2 Langkah 2: buat bucket, policy, dan user di konsol RustFS

Langkahnya sama persis dengan website 1 (Bapenda), dengan nama Dishub. Gambar ada di bagian 3.

### A. Masuk dan buat dua bucket

1. Buka konsol RustFS dan login dengan akun admin (**Key Login**).
2. Menu **Browser** → **Create Bucket** → ketik `dishub-public` → **Create**.
3. **Create Bucket** lagi → ketik `dishub-private` → **Create**.

### B. Izinkan baca-saja untuk umum pada bucket publik

4. Pada baris `dishub-public` klik **Settings**. Di **Access & Sharing**, baris **Access Policy**, klik **Edit**.
5. Di jendela **Set Policy**, pilih **Policy** → **Custom**. Hapus `{}` di kotak **Policy Content**, lalu tempel JSON berikut:

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "PublicReadObjects",
            "Effect": "Allow",
            "Principal": {
                "AWS": ["*"]
            },
            "Action": ["s3:GetObject"],
            "Resource": ["arn:aws:s3:::dishub-public/*"]
        }
    ]
}
```

Klik **Save Policy**. Kembali ke **Bucket Settings**, tanda di **Access Policy** berubah menjadi **Custom**.

### C. Buat policy untuk user aplikasi

6. Menu kiri **Policies** → **New Policy**. **Policy Name**: `moso-dishub`. Kotak **Policy**: tempel JSON berikut, lalu **Save**.

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "BucketLevel",
            "Effect": "Allow",
            "Action": [
                "s3:ListBucket",
                "s3:GetBucketLocation",
                "s3:ListBucketMultipartUploads"
            ],
            "Resource": [
                "arn:aws:s3:::dishub-public",
                "arn:aws:s3:::dishub-private"
            ]
        },
        {
            "Sid": "ObjectLevel",
            "Effect": "Allow",
            "Action": [
                "s3:GetObject",
                "s3:PutObject",
                "s3:DeleteObject",
                "s3:AbortMultipartUpload",
                "s3:ListMultipartUploadParts"
            ],
            "Resource": [
                "arn:aws:s3:::dishub-public/*",
                "arn:aws:s3:::dishub-private/*"
            ]
        }
    ]
}
```

### D. Buat user dan pasang policy-nya

7. Menu kiri **Users** → **Add User**. **User Name**: `moso-dishub`. **Password**: tempel secret 40 karakter dari langkah 4.1. **Groups**: kosongkan. **Policy**: pilih `moso-dishub`, tekan **Esc**, lalu **Submit**.
8. Pastikan di daftar **Users** ada `moso-dishub` berstatus **Enabled** dengan **Policy Name** `moso-dishub`.

## 4.3 Langkah 3: siapkan folder dan berkas `.env` Dishub

Berkas `.env` berisi semua pengaturan dan kata sandi satu website. Setiap website punya `.env` sendiri di folder sendiri, sehingga pengaturan dan kata sandinya tidak tercampur.

```bash
mkdir -p /opt/moso/instances/dishub
cd /opt/moso/instances/dishub
cp /opt/moso/app/docker/deploy/app/.env.example .env
chmod 600 .env
```

Bila ini terminal baru, ketik ulang fungsi `setv` (penjelasannya ada di bagian 3.3):

```bash
setv() { k=$1; v=$2; if grep -q "^$k=" .env; then sed -i "s|^$k=.*|$k=$v|" .env; else echo "$k=$v" >> .env; fi; }
```

Tentukan dua nilai yang dipakai di bawah. Ganti isinya dengan data Anda:

```bash
ALAMAT_S3="https://s3.singkawangkota.go.id"
EMAIL_ADMIN="admin.dishub@singkawangkota.go.id"
```

Sekarang isi pengaturannya. Setiap baris mengganti satu pengaturan:

```bash
setv APP_NAME '"Portal Dishub"'
setv APP_URL https://dishub.singkawangkota.go.id
setv APP_HTTP_PORT 8002
setv MOSO_ENV_FILE /opt/moso/instances/dishub/.env
setv DB_DATABASE moso_dishub
setv DB_USERNAME moso_dishub
setv DB_PASSWORD "$(openssl rand -hex 24)"
setv DB_ROOT_PASSWORD "$(openssl rand -hex 24)"
setv REDIS_PASSWORD "$(openssl rand -hex 24)"
setv AWS_ACCESS_KEY_ID moso-dishub
setv AWS_SECRET_ACCESS_KEY "$S3_SECRET"
setv AWS_BUCKET dishub-public
setv AWS_PRIVATE_BUCKET dishub-private
setv AWS_ENDPOINT "$ALAMAT_S3"
setv AWS_URL "$ALAMAT_S3/dishub-public"
setv SSO_ENABLED false
setv VITE_THEMES TemaModern,TemaSingkawang
setv SEED_SUPERADMIN_EMAIL "$EMAIL_ADMIN"
setv MAIL_FROM_ADDRESS '"noreply@singkawangkota.go.id"'
```

Dua hal yang belum terisi: **APP_KEY** (langkah 6) dan **surel (SMTP)**. Isi SMTP dengan editor `nano`:

```bash
nano .env
```

Pakai tombol panah untuk mencari baris `MAIL_HOST=`, `MAIL_PORT=`, `MAIL_USERNAME=`, `MAIL_PASSWORD=`, isi sesuai data SMTP dari Diskominfo. Simpan dengan **Ctrl+O** lalu **Enter**, keluar dengan **Ctrl+X**. Bila belum punya SMTP, lewati dulu: website tetap berjalan, hanya email (reset kata sandi) yang belum terkirim.

Periksa hasilnya tanpa menampilkan kata sandi:

```bash
grep -E '^(APP_NAME|APP_URL|APP_HTTP_PORT|MOSO_ENV_FILE|DB_DATABASE|DB_USERNAME|AWS_ACCESS_KEY_ID|AWS_BUCKET|AWS_PRIVATE_BUCKET|AWS_ENDPOINT|AWS_URL|SSO_ENABLED|VITE_THEMES)=' .env
```

Nilainya harus sesuai kartu data di atas. Periksa juga bahwa keempat isian rahasia tidak kosong: `grep -c -E '^(DB_PASSWORD|DB_ROOT_PASSWORD|REDIS_PASSWORD|AWS_SECRET_ACCESS_KEY)=.+' .env` harus menampilkan `4`.

## 4.4 Langkah 4: buat berkas `docker-compose.yml` Dishub

Berkas kecil ini memberi nama proyek `moso-dishub` dan menunjuk ke compose bersama di kode moso, dengan `.env` milik Dishub. Nama proyek itulah yang membuat container, jaringan, dan volume (tempat data MySQL dan Redis) Dishub terpisah dari website lain.

```bash
cat > docker-compose.yml <<EOF
name: moso-dishub
include:
    - path: /opt/moso/app/docker/deploy/app/compose.yaml
      env_file: /opt/moso/instances/dishub/.env
EOF
```

Periksa. Perintah ini tidak menjalankan apa pun; ia hanya membaca dan memeriksa isian wajib:

```bash
docker compose config --quiet && echo "konfigurasi valid"
docker compose config | grep "name: moso-dishub"
```

Harus tampil `konfigurasi valid`, lalu baris `name: moso-dishub` diikuti empat nama berawalan `moso-dishub`: `moso-dishub_default`, `moso-dishub_mysql-data`, `moso-dishub_redis-data`, dan `moso-dishub_storage-logs`. Itulah bukti data Dishub terpisah dari website lain.

## 4.5 Langkah 5: bangun image Docker

**Lewati langkah ini** bila Anda sudah membangun image di website 1 (Bapenda): `moso-app:latest` dan `moso-ssr:latest` sama untuk semua website. Cek dengan `docker images | grep -E "moso-(app|ssr)"`. Bila belum ada, jalankan `docker compose build` di folder Dishub.

## 4.6 Langkah 6: buat APP_KEY, jalankan, isi data awal

**APP_KEY** adalah kunci enkripsi sesi dan data sensitif website. Buat, lalu masukkan ke `.env`:

```bash
KEY=$(docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show | grep "^base64:")
echo "$KEY"
setv APP_KEY "$KEY"
```

Harus tampil satu baris berawalan `base64:`. **Simpan salinannya** di tempat aman bersama `.env`: bila `APP_KEY` berubah setelah website dipakai, sesi dan data terenkripsi tidak bisa dibaca lagi.

Jalankan website. Docker membuat container MySQL dan Redis dulu, menunggu keduanya sehat, lalu menjalankan aplikasi (yang otomatis membuat tabel database), pekerja antrean, penjadwal, dan SSR:

```bash
docker compose up -d
docker compose ps
```

Ulangi `docker compose ps` tiap beberapa detik sampai `app`, `mysql`, dan `redis` berstatus **healthy** (sekitar 1 menit). Enam container harus berjalan: `app`, `worker`, `scheduler`, `ssr`, `mysql`, `redis`. Kalau `app` tidak kunjung healthy, lihat log:

```bash
docker compose logs --tail=50 app
```

Isi data awal (peran dan hak akses, pengaturan, akun Super Admin, halaman beranda dasar):

```bash
docker compose exec app php artisan db:seed --force
```

Di tengah hasilnya ada satu baris berbunyi: **Super Admin (email Anda) dibuat dengan password acak (catat sekarang, tidak ditampilkan lagi): (kata sandi)**. **Salin kata sandi itu sekarang.** Setelah itu, kosongkan isian akun awal supaya tidak tertinggal di `.env`:

```bash
setv SEED_SUPERADMIN_EMAIL ""
docker compose up -d
```

> **Aman diulang:** `db:seed` tidak menimpa konten yang sudah dibuat admin. Bila kata sandi Super Admin hilang, buat ulang lewat fitur lupa kata sandi (butuh SMTP) atau tanyakan pengembang.

## 4.7 Langkah 7: Nginx dan HTTPS untuk Dishub

Website hanya terbuka di `127.0.0.1:8002` (di dalam server). **Nginx** di server menerima kunjungan dari internet untuk `dishub.singkawangkota.go.id` lalu meneruskannya ke port itu. Satu berkas per website:

```bash
sudo tee /etc/nginx/conf.d/dishub.conf >/dev/null <<'EOF'
server {
    listen 80;
    server_name dishub.singkawangkota.go.id;

    # Dokumen PDF maks. 20 MB, gambar maks. 5 MB.
    client_max_body_size 25m;

    location / {
        proxy_pass http://127.0.0.1:8002;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;
        proxy_read_timeout 60s;

        # Header respons moso besar (cookie sesi terenkripsi, CSP, Link preload).
        # Tanpa tiga baris ini Nginx membalas 502 di halaman login.
        proxy_buffer_size 16k;
        proxy_buffers 8 16k;
        proxy_busy_buffers_size 32k;
    }
}
EOF
sudo nginx -t && sudo systemctl reload nginx
```

`nginx -t` harus menampilkan `syntax is ok` dan `test is successful`. Dua hal penting di berkas ini. Pertama, `proxy_set_header Host $host`: aplikasi hanya menerima host yang sama dengan `APP_URL`, host lain dibalas `400 Bad Request`. Kedua, tiga baris `proxy_buffer*`: respons halaman login memuat cookie sesi terenkripsi dan header keamanan yang lebih besar daripada penyangga bawaan Nginx. Tanpa baris itu halaman beranda terbuka tetapi **halaman login membalas 502** (di log Nginx: `upstream sent too big header`).

Arahkan nama `dishub.singkawangkota.go.id` ke IP server ini di DNS (minta ke pengelola DNS bila bukan Anda). Setelah DNS aktif, pasang HTTPS:

```bash
sudo certbot --nginx -d dishub.singkawangkota.go.id
```

Jawab pertanyaan certbot (email, setuju syarat) dan pilih opsi mengalihkan HTTP ke HTTPS. Certbot menambah blok HTTPS ke berkas yang sama dan memperbarui sertifikat otomatis. Bila server tidak bisa dijangkau dari internet, atau HTTPS dipegang proxy pusat Pemkot, lewati certbot dan lihat catatan di bagian 2.6.

## 4.8 Langkah 8: pemeriksaan akhir Dishub

Kerjakan berurutan, dari folder website (`cd /opt/moso/instances/dishub`):

**1. Kesehatan aplikasi.** Harus mencetak `200`:

```bash
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: dishub.singkawangkota.go.id" http://127.0.0.1:8002/up
```

**2. Lewat Nginx.** Harus `200` juga (membuktikan Nginx meneruskan dengan benar):

```bash
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: dishub.singkawangkota.go.id" http://127.0.0.1/up
```

**3. Pemeriksaan keamanan konfigurasi.** Semua baris harus **OK**, dan akhirnya "Semua pemeriksaan wajib lolos." Baris "Log tidak di level debug" bisa tampil **PERIKSA** padahal `LOG_LEVEL=warning`; itu salah baca pemeriksanya, abaikan:

```bash
docker compose exec app php artisan security:check
```

**4. Uji S3 dari aplikasi.** Ini bukti terpenting bahwa kunci, bucket, dan alamat S3 Dishub benar. Perintah menulis satu berkas kecil ke tiap bucket, mengujinya, lalu menghapusnya:

```bash
docker compose exec app php artisan tinker --execute '
$pub = Storage::disk("s3"); $pri = Storage::disk("s3_private");
$pub->put("cek/ok.txt", "ok"); $pri->put("cek/ok.txt", "ok");
echo "publik dibaca anonim: ", @file_get_contents($pub->url("cek/ok.txt")) === "ok" ? "YA" : "TIDAK", PHP_EOL;
echo "privat dibaca anonim: ", @file_get_contents(config("filesystems.disks.s3.endpoint")."/".config("filesystems.disks.s3_private.bucket")."/cek/ok.txt") === false ? "TIDAK (benar)" : "YA (SALAH)", PHP_EOL;
echo "privat lewat URL bertanda tangan: ", @file_get_contents($pri->temporaryUrl("cek/ok.txt", now()->addMinutes(5))) === "ok" ? "YA" : "TIDAK", PHP_EOL;
$pub->deleteDirectory("cek"); $pri->deleteDirectory("cek");'
```

Hasil yang benar tepat tiga baris:

```text
publik dibaca anonim: YA
privat dibaca anonim: TIDAK (benar)
privat lewat URL bertanda tangan: YA
```

Bila muncul `UnableToWriteFile` atau `SignatureDoesNotMatch`, kunci atau secret di `.env` tidak sama dengan yang dibuat di RustFS (periksa bagian 10).

**5. Buka di browser** `https://dishub.singkawangkota.go.id`. Beranda dasar tampil. Lalu buka `https://dishub.singkawangkota.go.id/login` dan masuk dengan email yang Anda isi di `EMAIL_ADMIN` (langkah 4.3) dan kata sandi dari langkah 4.6. Akun Super Admin wajib memakai **2FA** (kode dari aplikasi autentikator seperti Google Authenticator), jadi siapkan ponsel Anda. Setelah masuk, buka **Pengaturan** lalu isi nama, logo, kontak, dan pilih **Tema situs**.

**6. Unggah satu gambar** di panel admin, lalu pastikan tampil di halaman publik. Bila tidak tampil, periksa `AWS_URL` dan policy bucket publik.

## 4.9 Langkah 9: bersihkan dan catat

Hapus secret dari memori terminal, lalu isi lembar catatan di Lampiran A:

```bash
unset S3_SECRET KEY
```

Simpan di tempat aman: salinan `/opt/moso/instances/dishub/.env`, nilai `APP_KEY`, kata sandi Super Admin, dan secret S3 Dishub. Website Dishub selesai.

# Bagian 5: Website 3 — Dukcapil (Dinas Kependudukan dan Pencatatan Sipil)

Kartu data website ini. Semua perintah di bagian ini sudah memakai nilai di bawah, jadi tidak perlu diganti selama nama Anda sama.

| Item                    | Nilai                                              |
| ----------------------- | -------------------------------------------------- |
| Slug (nama pendek)      | `dukcapil`                                         |
| Alamat website          | `https://dukcapil.singkawangkota.go.id`            |
| Port lokal              | `8003` (hanya di dalam server)                     |
| Folder di server        | `/opt/moso/instances/dukcapil`                     |
| Nama proyek Docker      | `moso-dukcapil`                                    |
| Database dan user MySQL | `moso_dukcapil` (di container MySQL milik sendiri) |
| Redis                   | container Redis milik sendiri                      |
| Bucket S3               | `dukcapil-public` dan `dukcapil-private`           |
| Policy dan user S3      | `moso-dukcapil`                                    |

## 5.1 Langkah 1: buat secret S3 di terminal

Secret ini adalah "kata sandi" khusus Dukcapil untuk masuk ke S3. Ia dibuat sekarang karena akan dipakai dua kali: di konsol RustFS (langkah 5.2) dan di berkas `.env` (langkah 5.3). **Pakai satu terminal yang sama sampai langkah 5.3 selesai**, supaya nilainya tidak hilang.

Di terminal server aplikasi, ketik:

```bash
S3_SECRET=$(openssl rand -hex 20)
echo "$S3_SECRET"
```

Hasilnya 40 karakter acak (huruf a sampai f dan angka), misalnya `3f9a...`. **Salin dan simpan di tempat aman sekarang** (pengelola kata sandi atau catatan terenkripsi). Jangan kirim lewat chat. Bila nanti hilang, tidak ada cara melihatnya lagi; Anda hanya bisa membuat yang baru (lihat bagian 9, "Mengganti secret S3").

## 5.2 Langkah 2: buat bucket, policy, dan user di konsol RustFS

Langkahnya sama persis dengan website 1 (Bapenda), dengan nama Dukcapil. Gambar ada di bagian 3.

### A. Masuk dan buat dua bucket

1. Buka konsol RustFS dan login dengan akun admin (**Key Login**).
2. Menu **Browser** → **Create Bucket** → ketik `dukcapil-public` → **Create**.
3. **Create Bucket** lagi → ketik `dukcapil-private` → **Create**.

### B. Izinkan baca-saja untuk umum pada bucket publik

4. Pada baris `dukcapil-public` klik **Settings**. Di **Access & Sharing**, baris **Access Policy**, klik **Edit**.
5. Di jendela **Set Policy**, pilih **Policy** → **Custom**. Hapus `{}` di kotak **Policy Content**, lalu tempel JSON berikut:

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "PublicReadObjects",
            "Effect": "Allow",
            "Principal": {
                "AWS": ["*"]
            },
            "Action": ["s3:GetObject"],
            "Resource": ["arn:aws:s3:::dukcapil-public/*"]
        }
    ]
}
```

Klik **Save Policy**. Kembali ke **Bucket Settings**, tanda di **Access Policy** berubah menjadi **Custom**.

### C. Buat policy untuk user aplikasi

6. Menu kiri **Policies** → **New Policy**. **Policy Name**: `moso-dukcapil`. Kotak **Policy**: tempel JSON berikut, lalu **Save**.

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "BucketLevel",
            "Effect": "Allow",
            "Action": [
                "s3:ListBucket",
                "s3:GetBucketLocation",
                "s3:ListBucketMultipartUploads"
            ],
            "Resource": [
                "arn:aws:s3:::dukcapil-public",
                "arn:aws:s3:::dukcapil-private"
            ]
        },
        {
            "Sid": "ObjectLevel",
            "Effect": "Allow",
            "Action": [
                "s3:GetObject",
                "s3:PutObject",
                "s3:DeleteObject",
                "s3:AbortMultipartUpload",
                "s3:ListMultipartUploadParts"
            ],
            "Resource": [
                "arn:aws:s3:::dukcapil-public/*",
                "arn:aws:s3:::dukcapil-private/*"
            ]
        }
    ]
}
```

### D. Buat user dan pasang policy-nya

7. Menu kiri **Users** → **Add User**. **User Name**: `moso-dukcapil`. **Password**: tempel secret 40 karakter dari langkah 5.1. **Groups**: kosongkan. **Policy**: pilih `moso-dukcapil`, tekan **Esc**, lalu **Submit**.
8. Pastikan di daftar **Users** ada `moso-dukcapil` berstatus **Enabled** dengan **Policy Name** `moso-dukcapil`.

## 5.3 Langkah 3: siapkan folder dan berkas `.env` Dukcapil

Berkas `.env` berisi semua pengaturan dan kata sandi satu website. Setiap website punya `.env` sendiri di folder sendiri, sehingga pengaturan dan kata sandinya tidak tercampur.

```bash
mkdir -p /opt/moso/instances/dukcapil
cd /opt/moso/instances/dukcapil
cp /opt/moso/app/docker/deploy/app/.env.example .env
chmod 600 .env
```

Bila ini terminal baru, ketik ulang fungsi `setv` (penjelasannya ada di bagian 3.3):

```bash
setv() { k=$1; v=$2; if grep -q "^$k=" .env; then sed -i "s|^$k=.*|$k=$v|" .env; else echo "$k=$v" >> .env; fi; }
```

Tentukan dua nilai yang dipakai di bawah. Ganti isinya dengan data Anda:

```bash
ALAMAT_S3="https://s3.singkawangkota.go.id"
EMAIL_ADMIN="admin.dukcapil@singkawangkota.go.id"
```

Sekarang isi pengaturannya. Setiap baris mengganti satu pengaturan:

```bash
setv APP_NAME '"Portal Dukcapil"'
setv APP_URL https://dukcapil.singkawangkota.go.id
setv APP_HTTP_PORT 8003
setv MOSO_ENV_FILE /opt/moso/instances/dukcapil/.env
setv DB_DATABASE moso_dukcapil
setv DB_USERNAME moso_dukcapil
setv DB_PASSWORD "$(openssl rand -hex 24)"
setv DB_ROOT_PASSWORD "$(openssl rand -hex 24)"
setv REDIS_PASSWORD "$(openssl rand -hex 24)"
setv AWS_ACCESS_KEY_ID moso-dukcapil
setv AWS_SECRET_ACCESS_KEY "$S3_SECRET"
setv AWS_BUCKET dukcapil-public
setv AWS_PRIVATE_BUCKET dukcapil-private
setv AWS_ENDPOINT "$ALAMAT_S3"
setv AWS_URL "$ALAMAT_S3/dukcapil-public"
setv SSO_ENABLED false
setv VITE_THEMES TemaModern,TemaSingkawang
setv SEED_SUPERADMIN_EMAIL "$EMAIL_ADMIN"
setv MAIL_FROM_ADDRESS '"noreply@singkawangkota.go.id"'
```

Dua hal yang belum terisi: **APP_KEY** (langkah 6) dan **surel (SMTP)**. Isi SMTP dengan editor `nano`:

```bash
nano .env
```

Pakai tombol panah untuk mencari baris `MAIL_HOST=`, `MAIL_PORT=`, `MAIL_USERNAME=`, `MAIL_PASSWORD=`, isi sesuai data SMTP dari Diskominfo. Simpan dengan **Ctrl+O** lalu **Enter**, keluar dengan **Ctrl+X**. Bila belum punya SMTP, lewati dulu: website tetap berjalan, hanya email (reset kata sandi) yang belum terkirim.

Periksa hasilnya tanpa menampilkan kata sandi:

```bash
grep -E '^(APP_NAME|APP_URL|APP_HTTP_PORT|MOSO_ENV_FILE|DB_DATABASE|DB_USERNAME|AWS_ACCESS_KEY_ID|AWS_BUCKET|AWS_PRIVATE_BUCKET|AWS_ENDPOINT|AWS_URL|SSO_ENABLED|VITE_THEMES)=' .env
```

Nilainya harus sesuai kartu data di atas. Periksa juga bahwa keempat isian rahasia tidak kosong: `grep -c -E '^(DB_PASSWORD|DB_ROOT_PASSWORD|REDIS_PASSWORD|AWS_SECRET_ACCESS_KEY)=.+' .env` harus menampilkan `4`.

## 5.4 Langkah 4: buat berkas `docker-compose.yml` Dukcapil

Berkas kecil ini memberi nama proyek `moso-dukcapil` dan menunjuk ke compose bersama di kode moso, dengan `.env` milik Dukcapil. Nama proyek itulah yang membuat container, jaringan, dan volume (tempat data MySQL dan Redis) Dukcapil terpisah dari website lain.

```bash
cat > docker-compose.yml <<EOF
name: moso-dukcapil
include:
    - path: /opt/moso/app/docker/deploy/app/compose.yaml
      env_file: /opt/moso/instances/dukcapil/.env
EOF
```

Periksa. Perintah ini tidak menjalankan apa pun; ia hanya membaca dan memeriksa isian wajib:

```bash
docker compose config --quiet && echo "konfigurasi valid"
docker compose config | grep "name: moso-dukcapil"
```

Harus tampil `konfigurasi valid`, lalu baris `name: moso-dukcapil` diikuti empat nama berawalan `moso-dukcapil`: `moso-dukcapil_default`, `moso-dukcapil_mysql-data`, `moso-dukcapil_redis-data`, dan `moso-dukcapil_storage-logs`. Itulah bukti data Dukcapil terpisah dari website lain.

## 5.5 Langkah 5: bangun image Docker

**Lewati langkah ini** bila Anda sudah membangun image di website 1 (Bapenda): `moso-app:latest` dan `moso-ssr:latest` sama untuk semua website. Cek dengan `docker images | grep -E "moso-(app|ssr)"`. Bila belum ada, jalankan `docker compose build` di folder Dukcapil.

## 5.6 Langkah 6: buat APP_KEY, jalankan, isi data awal

**APP_KEY** adalah kunci enkripsi sesi dan data sensitif website. Buat, lalu masukkan ke `.env`:

```bash
KEY=$(docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show | grep "^base64:")
echo "$KEY"
setv APP_KEY "$KEY"
```

Harus tampil satu baris berawalan `base64:`. **Simpan salinannya** di tempat aman bersama `.env`: bila `APP_KEY` berubah setelah website dipakai, sesi dan data terenkripsi tidak bisa dibaca lagi.

Jalankan website. Docker membuat container MySQL dan Redis dulu, menunggu keduanya sehat, lalu menjalankan aplikasi (yang otomatis membuat tabel database), pekerja antrean, penjadwal, dan SSR:

```bash
docker compose up -d
docker compose ps
```

Ulangi `docker compose ps` tiap beberapa detik sampai `app`, `mysql`, dan `redis` berstatus **healthy** (sekitar 1 menit). Enam container harus berjalan: `app`, `worker`, `scheduler`, `ssr`, `mysql`, `redis`. Kalau `app` tidak kunjung healthy, lihat log:

```bash
docker compose logs --tail=50 app
```

Isi data awal (peran dan hak akses, pengaturan, akun Super Admin, halaman beranda dasar):

```bash
docker compose exec app php artisan db:seed --force
```

Di tengah hasilnya ada satu baris berbunyi: **Super Admin (email Anda) dibuat dengan password acak (catat sekarang, tidak ditampilkan lagi): (kata sandi)**. **Salin kata sandi itu sekarang.** Setelah itu, kosongkan isian akun awal supaya tidak tertinggal di `.env`:

```bash
setv SEED_SUPERADMIN_EMAIL ""
docker compose up -d
```

> **Aman diulang:** `db:seed` tidak menimpa konten yang sudah dibuat admin. Bila kata sandi Super Admin hilang, buat ulang lewat fitur lupa kata sandi (butuh SMTP) atau tanyakan pengembang.

## 5.7 Langkah 7: Nginx dan HTTPS untuk Dukcapil

Website hanya terbuka di `127.0.0.1:8003` (di dalam server). **Nginx** di server menerima kunjungan dari internet untuk `dukcapil.singkawangkota.go.id` lalu meneruskannya ke port itu. Satu berkas per website:

```bash
sudo tee /etc/nginx/conf.d/dukcapil.conf >/dev/null <<'EOF'
server {
    listen 80;
    server_name dukcapil.singkawangkota.go.id;

    # Dokumen PDF maks. 20 MB, gambar maks. 5 MB.
    client_max_body_size 25m;

    location / {
        proxy_pass http://127.0.0.1:8003;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;
        proxy_read_timeout 60s;

        # Header respons moso besar (cookie sesi terenkripsi, CSP, Link preload).
        # Tanpa tiga baris ini Nginx membalas 502 di halaman login.
        proxy_buffer_size 16k;
        proxy_buffers 8 16k;
        proxy_busy_buffers_size 32k;
    }
}
EOF
sudo nginx -t && sudo systemctl reload nginx
```

`nginx -t` harus menampilkan `syntax is ok` dan `test is successful`. Dua hal penting di berkas ini. Pertama, `proxy_set_header Host $host`: aplikasi hanya menerima host yang sama dengan `APP_URL`, host lain dibalas `400 Bad Request`. Kedua, tiga baris `proxy_buffer*`: respons halaman login memuat cookie sesi terenkripsi dan header keamanan yang lebih besar daripada penyangga bawaan Nginx. Tanpa baris itu halaman beranda terbuka tetapi **halaman login membalas 502** (di log Nginx: `upstream sent too big header`).

Arahkan nama `dukcapil.singkawangkota.go.id` ke IP server ini di DNS (minta ke pengelola DNS bila bukan Anda). Setelah DNS aktif, pasang HTTPS:

```bash
sudo certbot --nginx -d dukcapil.singkawangkota.go.id
```

Jawab pertanyaan certbot (email, setuju syarat) dan pilih opsi mengalihkan HTTP ke HTTPS. Certbot menambah blok HTTPS ke berkas yang sama dan memperbarui sertifikat otomatis. Bila server tidak bisa dijangkau dari internet, atau HTTPS dipegang proxy pusat Pemkot, lewati certbot dan lihat catatan di bagian 2.6.

## 5.8 Langkah 8: pemeriksaan akhir Dukcapil

Kerjakan berurutan, dari folder website (`cd /opt/moso/instances/dukcapil`):

**1. Kesehatan aplikasi.** Harus mencetak `200`:

```bash
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: dukcapil.singkawangkota.go.id" http://127.0.0.1:8003/up
```

**2. Lewat Nginx.** Harus `200` juga (membuktikan Nginx meneruskan dengan benar):

```bash
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: dukcapil.singkawangkota.go.id" http://127.0.0.1/up
```

**3. Pemeriksaan keamanan konfigurasi.** Semua baris harus **OK**, dan akhirnya "Semua pemeriksaan wajib lolos." Baris "Log tidak di level debug" bisa tampil **PERIKSA** padahal `LOG_LEVEL=warning`; itu salah baca pemeriksanya, abaikan:

```bash
docker compose exec app php artisan security:check
```

**4. Uji S3 dari aplikasi.** Ini bukti terpenting bahwa kunci, bucket, dan alamat S3 Dukcapil benar. Perintah menulis satu berkas kecil ke tiap bucket, mengujinya, lalu menghapusnya:

```bash
docker compose exec app php artisan tinker --execute '
$pub = Storage::disk("s3"); $pri = Storage::disk("s3_private");
$pub->put("cek/ok.txt", "ok"); $pri->put("cek/ok.txt", "ok");
echo "publik dibaca anonim: ", @file_get_contents($pub->url("cek/ok.txt")) === "ok" ? "YA" : "TIDAK", PHP_EOL;
echo "privat dibaca anonim: ", @file_get_contents(config("filesystems.disks.s3.endpoint")."/".config("filesystems.disks.s3_private.bucket")."/cek/ok.txt") === false ? "TIDAK (benar)" : "YA (SALAH)", PHP_EOL;
echo "privat lewat URL bertanda tangan: ", @file_get_contents($pri->temporaryUrl("cek/ok.txt", now()->addMinutes(5))) === "ok" ? "YA" : "TIDAK", PHP_EOL;
$pub->deleteDirectory("cek"); $pri->deleteDirectory("cek");'
```

Hasil yang benar tepat tiga baris:

```text
publik dibaca anonim: YA
privat dibaca anonim: TIDAK (benar)
privat lewat URL bertanda tangan: YA
```

Bila muncul `UnableToWriteFile` atau `SignatureDoesNotMatch`, kunci atau secret di `.env` tidak sama dengan yang dibuat di RustFS (periksa bagian 10).

**5. Buka di browser** `https://dukcapil.singkawangkota.go.id`. Beranda dasar tampil. Lalu buka `https://dukcapil.singkawangkota.go.id/login` dan masuk dengan email yang Anda isi di `EMAIL_ADMIN` (langkah 5.3) dan kata sandi dari langkah 5.6. Akun Super Admin wajib memakai **2FA** (kode dari aplikasi autentikator seperti Google Authenticator), jadi siapkan ponsel Anda. Setelah masuk, buka **Pengaturan** lalu isi nama, logo, kontak, dan pilih **Tema situs**.

**6. Unggah satu gambar** di panel admin, lalu pastikan tampil di halaman publik. Bila tidak tampil, periksa `AWS_URL` dan policy bucket publik.

## 5.9 Langkah 9: bersihkan dan catat

Hapus secret dari memori terminal, lalu isi lembar catatan di Lampiran A:

```bash
unset S3_SECRET KEY
```

Simpan di tempat aman: salinan `/opt/moso/instances/dukcapil/.env`, nilai `APP_KEY`, kata sandi Super Admin, dan secret S3 Dukcapil. Website Dukcapil selesai.

# Bagian 6: Website 4 — Dinkes (Dinas Kesehatan)

Kartu data website ini. Semua perintah di bagian ini sudah memakai nilai di bawah, jadi tidak perlu diganti selama nama Anda sama.

| Item                    | Nilai                                            |
| ----------------------- | ------------------------------------------------ |
| Slug (nama pendek)      | `dinkes`                                         |
| Alamat website          | `https://dinkes.singkawangkota.go.id`            |
| Port lokal              | `8004` (hanya di dalam server)                   |
| Folder di server        | `/opt/moso/instances/dinkes`                     |
| Nama proyek Docker      | `moso-dinkes`                                    |
| Database dan user MySQL | `moso_dinkes` (di container MySQL milik sendiri) |
| Redis                   | container Redis milik sendiri                    |
| Bucket S3               | `dinkes-public` dan `dinkes-private`             |
| Policy dan user S3      | `moso-dinkes`                                    |

## 6.1 Langkah 1: buat secret S3 di terminal

Secret ini adalah "kata sandi" khusus Dinkes untuk masuk ke S3. Ia dibuat sekarang karena akan dipakai dua kali: di konsol RustFS (langkah 6.2) dan di berkas `.env` (langkah 6.3). **Pakai satu terminal yang sama sampai langkah 6.3 selesai**, supaya nilainya tidak hilang.

Di terminal server aplikasi, ketik:

```bash
S3_SECRET=$(openssl rand -hex 20)
echo "$S3_SECRET"
```

Hasilnya 40 karakter acak (huruf a sampai f dan angka), misalnya `3f9a...`. **Salin dan simpan di tempat aman sekarang** (pengelola kata sandi atau catatan terenkripsi). Jangan kirim lewat chat. Bila nanti hilang, tidak ada cara melihatnya lagi; Anda hanya bisa membuat yang baru (lihat bagian 9, "Mengganti secret S3").

## 6.2 Langkah 2: buat bucket, policy, dan user di konsol RustFS

Langkahnya sama persis dengan website 1 (Bapenda), dengan nama Dinkes. Gambar ada di bagian 3.

### A. Masuk dan buat dua bucket

1. Buka konsol RustFS dan login dengan akun admin (**Key Login**).
2. Menu **Browser** → **Create Bucket** → ketik `dinkes-public` → **Create**.
3. **Create Bucket** lagi → ketik `dinkes-private` → **Create**.

### B. Izinkan baca-saja untuk umum pada bucket publik

4. Pada baris `dinkes-public` klik **Settings**. Di **Access & Sharing**, baris **Access Policy**, klik **Edit**.
5. Di jendela **Set Policy**, pilih **Policy** → **Custom**. Hapus `{}` di kotak **Policy Content**, lalu tempel JSON berikut:

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "PublicReadObjects",
            "Effect": "Allow",
            "Principal": {
                "AWS": ["*"]
            },
            "Action": ["s3:GetObject"],
            "Resource": ["arn:aws:s3:::dinkes-public/*"]
        }
    ]
}
```

Klik **Save Policy**. Kembali ke **Bucket Settings**, tanda di **Access Policy** berubah menjadi **Custom**.

### C. Buat policy untuk user aplikasi

6. Menu kiri **Policies** → **New Policy**. **Policy Name**: `moso-dinkes`. Kotak **Policy**: tempel JSON berikut, lalu **Save**.

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "BucketLevel",
            "Effect": "Allow",
            "Action": [
                "s3:ListBucket",
                "s3:GetBucketLocation",
                "s3:ListBucketMultipartUploads"
            ],
            "Resource": [
                "arn:aws:s3:::dinkes-public",
                "arn:aws:s3:::dinkes-private"
            ]
        },
        {
            "Sid": "ObjectLevel",
            "Effect": "Allow",
            "Action": [
                "s3:GetObject",
                "s3:PutObject",
                "s3:DeleteObject",
                "s3:AbortMultipartUpload",
                "s3:ListMultipartUploadParts"
            ],
            "Resource": [
                "arn:aws:s3:::dinkes-public/*",
                "arn:aws:s3:::dinkes-private/*"
            ]
        }
    ]
}
```

### D. Buat user dan pasang policy-nya

7. Menu kiri **Users** → **Add User**. **User Name**: `moso-dinkes`. **Password**: tempel secret 40 karakter dari langkah 6.1. **Groups**: kosongkan. **Policy**: pilih `moso-dinkes`, tekan **Esc**, lalu **Submit**.
8. Pastikan di daftar **Users** ada `moso-dinkes` berstatus **Enabled** dengan **Policy Name** `moso-dinkes`.

## 6.3 Langkah 3: siapkan folder dan berkas `.env` Dinkes

Berkas `.env` berisi semua pengaturan dan kata sandi satu website. Setiap website punya `.env` sendiri di folder sendiri, sehingga pengaturan dan kata sandinya tidak tercampur.

```bash
mkdir -p /opt/moso/instances/dinkes
cd /opt/moso/instances/dinkes
cp /opt/moso/app/docker/deploy/app/.env.example .env
chmod 600 .env
```

Bila ini terminal baru, ketik ulang fungsi `setv` (penjelasannya ada di bagian 3.3):

```bash
setv() { k=$1; v=$2; if grep -q "^$k=" .env; then sed -i "s|^$k=.*|$k=$v|" .env; else echo "$k=$v" >> .env; fi; }
```

Tentukan dua nilai yang dipakai di bawah. Ganti isinya dengan data Anda:

```bash
ALAMAT_S3="https://s3.singkawangkota.go.id"
EMAIL_ADMIN="admin.dinkes@singkawangkota.go.id"
```

Sekarang isi pengaturannya. Setiap baris mengganti satu pengaturan:

```bash
setv APP_NAME '"Portal Dinkes"'
setv APP_URL https://dinkes.singkawangkota.go.id
setv APP_HTTP_PORT 8004
setv MOSO_ENV_FILE /opt/moso/instances/dinkes/.env
setv DB_DATABASE moso_dinkes
setv DB_USERNAME moso_dinkes
setv DB_PASSWORD "$(openssl rand -hex 24)"
setv DB_ROOT_PASSWORD "$(openssl rand -hex 24)"
setv REDIS_PASSWORD "$(openssl rand -hex 24)"
setv AWS_ACCESS_KEY_ID moso-dinkes
setv AWS_SECRET_ACCESS_KEY "$S3_SECRET"
setv AWS_BUCKET dinkes-public
setv AWS_PRIVATE_BUCKET dinkes-private
setv AWS_ENDPOINT "$ALAMAT_S3"
setv AWS_URL "$ALAMAT_S3/dinkes-public"
setv SSO_ENABLED false
setv VITE_THEMES TemaModern,TemaSingkawang
setv SEED_SUPERADMIN_EMAIL "$EMAIL_ADMIN"
setv MAIL_FROM_ADDRESS '"noreply@singkawangkota.go.id"'
```

Dua hal yang belum terisi: **APP_KEY** (langkah 6) dan **surel (SMTP)**. Isi SMTP dengan editor `nano`:

```bash
nano .env
```

Pakai tombol panah untuk mencari baris `MAIL_HOST=`, `MAIL_PORT=`, `MAIL_USERNAME=`, `MAIL_PASSWORD=`, isi sesuai data SMTP dari Diskominfo. Simpan dengan **Ctrl+O** lalu **Enter**, keluar dengan **Ctrl+X**. Bila belum punya SMTP, lewati dulu: website tetap berjalan, hanya email (reset kata sandi) yang belum terkirim.

Periksa hasilnya tanpa menampilkan kata sandi:

```bash
grep -E '^(APP_NAME|APP_URL|APP_HTTP_PORT|MOSO_ENV_FILE|DB_DATABASE|DB_USERNAME|AWS_ACCESS_KEY_ID|AWS_BUCKET|AWS_PRIVATE_BUCKET|AWS_ENDPOINT|AWS_URL|SSO_ENABLED|VITE_THEMES)=' .env
```

Nilainya harus sesuai kartu data di atas. Periksa juga bahwa keempat isian rahasia tidak kosong: `grep -c -E '^(DB_PASSWORD|DB_ROOT_PASSWORD|REDIS_PASSWORD|AWS_SECRET_ACCESS_KEY)=.+' .env` harus menampilkan `4`.

## 6.4 Langkah 4: buat berkas `docker-compose.yml` Dinkes

Berkas kecil ini memberi nama proyek `moso-dinkes` dan menunjuk ke compose bersama di kode moso, dengan `.env` milik Dinkes. Nama proyek itulah yang membuat container, jaringan, dan volume (tempat data MySQL dan Redis) Dinkes terpisah dari website lain.

```bash
cat > docker-compose.yml <<EOF
name: moso-dinkes
include:
    - path: /opt/moso/app/docker/deploy/app/compose.yaml
      env_file: /opt/moso/instances/dinkes/.env
EOF
```

Periksa. Perintah ini tidak menjalankan apa pun; ia hanya membaca dan memeriksa isian wajib:

```bash
docker compose config --quiet && echo "konfigurasi valid"
docker compose config | grep "name: moso-dinkes"
```

Harus tampil `konfigurasi valid`, lalu baris `name: moso-dinkes` diikuti empat nama berawalan `moso-dinkes`: `moso-dinkes_default`, `moso-dinkes_mysql-data`, `moso-dinkes_redis-data`, dan `moso-dinkes_storage-logs`. Itulah bukti data Dinkes terpisah dari website lain.

## 6.5 Langkah 5: bangun image Docker

**Lewati langkah ini** bila Anda sudah membangun image di website 1 (Bapenda): `moso-app:latest` dan `moso-ssr:latest` sama untuk semua website. Cek dengan `docker images | grep -E "moso-(app|ssr)"`. Bila belum ada, jalankan `docker compose build` di folder Dinkes.

## 6.6 Langkah 6: buat APP_KEY, jalankan, isi data awal

**APP_KEY** adalah kunci enkripsi sesi dan data sensitif website. Buat, lalu masukkan ke `.env`:

```bash
KEY=$(docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show | grep "^base64:")
echo "$KEY"
setv APP_KEY "$KEY"
```

Harus tampil satu baris berawalan `base64:`. **Simpan salinannya** di tempat aman bersama `.env`: bila `APP_KEY` berubah setelah website dipakai, sesi dan data terenkripsi tidak bisa dibaca lagi.

Jalankan website. Docker membuat container MySQL dan Redis dulu, menunggu keduanya sehat, lalu menjalankan aplikasi (yang otomatis membuat tabel database), pekerja antrean, penjadwal, dan SSR:

```bash
docker compose up -d
docker compose ps
```

Ulangi `docker compose ps` tiap beberapa detik sampai `app`, `mysql`, dan `redis` berstatus **healthy** (sekitar 1 menit). Enam container harus berjalan: `app`, `worker`, `scheduler`, `ssr`, `mysql`, `redis`. Kalau `app` tidak kunjung healthy, lihat log:

```bash
docker compose logs --tail=50 app
```

Isi data awal (peran dan hak akses, pengaturan, akun Super Admin, halaman beranda dasar):

```bash
docker compose exec app php artisan db:seed --force
```

Di tengah hasilnya ada satu baris berbunyi: **Super Admin (email Anda) dibuat dengan password acak (catat sekarang, tidak ditampilkan lagi): (kata sandi)**. **Salin kata sandi itu sekarang.** Setelah itu, kosongkan isian akun awal supaya tidak tertinggal di `.env`:

```bash
setv SEED_SUPERADMIN_EMAIL ""
docker compose up -d
```

> **Aman diulang:** `db:seed` tidak menimpa konten yang sudah dibuat admin. Bila kata sandi Super Admin hilang, buat ulang lewat fitur lupa kata sandi (butuh SMTP) atau tanyakan pengembang.

## 6.7 Langkah 7: Nginx dan HTTPS untuk Dinkes

Website hanya terbuka di `127.0.0.1:8004` (di dalam server). **Nginx** di server menerima kunjungan dari internet untuk `dinkes.singkawangkota.go.id` lalu meneruskannya ke port itu. Satu berkas per website:

```bash
sudo tee /etc/nginx/conf.d/dinkes.conf >/dev/null <<'EOF'
server {
    listen 80;
    server_name dinkes.singkawangkota.go.id;

    # Dokumen PDF maks. 20 MB, gambar maks. 5 MB.
    client_max_body_size 25m;

    location / {
        proxy_pass http://127.0.0.1:8004;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;
        proxy_read_timeout 60s;

        # Header respons moso besar (cookie sesi terenkripsi, CSP, Link preload).
        # Tanpa tiga baris ini Nginx membalas 502 di halaman login.
        proxy_buffer_size 16k;
        proxy_buffers 8 16k;
        proxy_busy_buffers_size 32k;
    }
}
EOF
sudo nginx -t && sudo systemctl reload nginx
```

`nginx -t` harus menampilkan `syntax is ok` dan `test is successful`. Dua hal penting di berkas ini. Pertama, `proxy_set_header Host $host`: aplikasi hanya menerima host yang sama dengan `APP_URL`, host lain dibalas `400 Bad Request`. Kedua, tiga baris `proxy_buffer*`: respons halaman login memuat cookie sesi terenkripsi dan header keamanan yang lebih besar daripada penyangga bawaan Nginx. Tanpa baris itu halaman beranda terbuka tetapi **halaman login membalas 502** (di log Nginx: `upstream sent too big header`).

Arahkan nama `dinkes.singkawangkota.go.id` ke IP server ini di DNS (minta ke pengelola DNS bila bukan Anda). Setelah DNS aktif, pasang HTTPS:

```bash
sudo certbot --nginx -d dinkes.singkawangkota.go.id
```

Jawab pertanyaan certbot (email, setuju syarat) dan pilih opsi mengalihkan HTTP ke HTTPS. Certbot menambah blok HTTPS ke berkas yang sama dan memperbarui sertifikat otomatis. Bila server tidak bisa dijangkau dari internet, atau HTTPS dipegang proxy pusat Pemkot, lewati certbot dan lihat catatan di bagian 2.6.

## 6.8 Langkah 8: pemeriksaan akhir Dinkes

Kerjakan berurutan, dari folder website (`cd /opt/moso/instances/dinkes`):

**1. Kesehatan aplikasi.** Harus mencetak `200`:

```bash
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: dinkes.singkawangkota.go.id" http://127.0.0.1:8004/up
```

**2. Lewat Nginx.** Harus `200` juga (membuktikan Nginx meneruskan dengan benar):

```bash
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: dinkes.singkawangkota.go.id" http://127.0.0.1/up
```

**3. Pemeriksaan keamanan konfigurasi.** Semua baris harus **OK**, dan akhirnya "Semua pemeriksaan wajib lolos." Baris "Log tidak di level debug" bisa tampil **PERIKSA** padahal `LOG_LEVEL=warning`; itu salah baca pemeriksanya, abaikan:

```bash
docker compose exec app php artisan security:check
```

**4. Uji S3 dari aplikasi.** Ini bukti terpenting bahwa kunci, bucket, dan alamat S3 Dinkes benar. Perintah menulis satu berkas kecil ke tiap bucket, mengujinya, lalu menghapusnya:

```bash
docker compose exec app php artisan tinker --execute '
$pub = Storage::disk("s3"); $pri = Storage::disk("s3_private");
$pub->put("cek/ok.txt", "ok"); $pri->put("cek/ok.txt", "ok");
echo "publik dibaca anonim: ", @file_get_contents($pub->url("cek/ok.txt")) === "ok" ? "YA" : "TIDAK", PHP_EOL;
echo "privat dibaca anonim: ", @file_get_contents(config("filesystems.disks.s3.endpoint")."/".config("filesystems.disks.s3_private.bucket")."/cek/ok.txt") === false ? "TIDAK (benar)" : "YA (SALAH)", PHP_EOL;
echo "privat lewat URL bertanda tangan: ", @file_get_contents($pri->temporaryUrl("cek/ok.txt", now()->addMinutes(5))) === "ok" ? "YA" : "TIDAK", PHP_EOL;
$pub->deleteDirectory("cek"); $pri->deleteDirectory("cek");'
```

Hasil yang benar tepat tiga baris:

```text
publik dibaca anonim: YA
privat dibaca anonim: TIDAK (benar)
privat lewat URL bertanda tangan: YA
```

Bila muncul `UnableToWriteFile` atau `SignatureDoesNotMatch`, kunci atau secret di `.env` tidak sama dengan yang dibuat di RustFS (periksa bagian 10).

**5. Buka di browser** `https://dinkes.singkawangkota.go.id`. Beranda dasar tampil. Lalu buka `https://dinkes.singkawangkota.go.id/login` dan masuk dengan email yang Anda isi di `EMAIL_ADMIN` (langkah 6.3) dan kata sandi dari langkah 6.6. Akun Super Admin wajib memakai **2FA** (kode dari aplikasi autentikator seperti Google Authenticator), jadi siapkan ponsel Anda. Setelah masuk, buka **Pengaturan** lalu isi nama, logo, kontak, dan pilih **Tema situs**.

**6. Unggah satu gambar** di panel admin, lalu pastikan tampil di halaman publik. Bila tidak tampil, periksa `AWS_URL` dan policy bucket publik.

## 6.9 Langkah 9: bersihkan dan catat

Hapus secret dari memori terminal, lalu isi lembar catatan di Lampiran A:

```bash
unset S3_SECRET KEY
```

Simpan di tempat aman: salinan `/opt/moso/instances/dinkes/.env`, nilai `APP_KEY`, kata sandi Super Admin, dan secret S3 Dinkes. Website Dinkes selesai.

# Bagian 7: Website 5 — Diskominfo (Dinas Komunikasi dan Informatika)

Kartu data website ini. Semua perintah di bagian ini sudah memakai nilai di bawah, jadi tidak perlu diganti selama nama Anda sama.

| Item                    | Nilai                                                |
| ----------------------- | ---------------------------------------------------- |
| Slug (nama pendek)      | `diskominfo`                                         |
| Alamat website          | `https://diskominfo.singkawangkota.go.id`            |
| Port lokal              | `8005` (hanya di dalam server)                       |
| Folder di server        | `/opt/moso/instances/diskominfo`                     |
| Nama proyek Docker      | `moso-diskominfo`                                    |
| Database dan user MySQL | `moso_diskominfo` (di container MySQL milik sendiri) |
| Redis                   | container Redis milik sendiri                        |
| Bucket S3               | `diskominfo-public` dan `diskominfo-private`         |
| Policy dan user S3      | `moso-diskominfo`                                    |

## 7.1 Langkah 1: buat secret S3 di terminal

Secret ini adalah "kata sandi" khusus Diskominfo untuk masuk ke S3. Ia dibuat sekarang karena akan dipakai dua kali: di konsol RustFS (langkah 7.2) dan di berkas `.env` (langkah 7.3). **Pakai satu terminal yang sama sampai langkah 7.3 selesai**, supaya nilainya tidak hilang.

Di terminal server aplikasi, ketik:

```bash
S3_SECRET=$(openssl rand -hex 20)
echo "$S3_SECRET"
```

Hasilnya 40 karakter acak (huruf a sampai f dan angka), misalnya `3f9a...`. **Salin dan simpan di tempat aman sekarang** (pengelola kata sandi atau catatan terenkripsi). Jangan kirim lewat chat. Bila nanti hilang, tidak ada cara melihatnya lagi; Anda hanya bisa membuat yang baru (lihat bagian 9, "Mengganti secret S3").

## 7.2 Langkah 2: buat bucket, policy, dan user di konsol RustFS

Langkahnya sama persis dengan website 1 (Bapenda), dengan nama Diskominfo. Gambar ada di bagian 3.

### A. Masuk dan buat dua bucket

1. Buka konsol RustFS dan login dengan akun admin (**Key Login**).
2. Menu **Browser** → **Create Bucket** → ketik `diskominfo-public` → **Create**.
3. **Create Bucket** lagi → ketik `diskominfo-private` → **Create**.

### B. Izinkan baca-saja untuk umum pada bucket publik

4. Pada baris `diskominfo-public` klik **Settings**. Di **Access & Sharing**, baris **Access Policy**, klik **Edit**.
5. Di jendela **Set Policy**, pilih **Policy** → **Custom**. Hapus `{}` di kotak **Policy Content**, lalu tempel JSON berikut:

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "PublicReadObjects",
            "Effect": "Allow",
            "Principal": {
                "AWS": ["*"]
            },
            "Action": ["s3:GetObject"],
            "Resource": ["arn:aws:s3:::diskominfo-public/*"]
        }
    ]
}
```

Klik **Save Policy**. Kembali ke **Bucket Settings**, tanda di **Access Policy** berubah menjadi **Custom**.

### C. Buat policy untuk user aplikasi

6. Menu kiri **Policies** → **New Policy**. **Policy Name**: `moso-diskominfo`. Kotak **Policy**: tempel JSON berikut, lalu **Save**.

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "BucketLevel",
            "Effect": "Allow",
            "Action": [
                "s3:ListBucket",
                "s3:GetBucketLocation",
                "s3:ListBucketMultipartUploads"
            ],
            "Resource": [
                "arn:aws:s3:::diskominfo-public",
                "arn:aws:s3:::diskominfo-private"
            ]
        },
        {
            "Sid": "ObjectLevel",
            "Effect": "Allow",
            "Action": [
                "s3:GetObject",
                "s3:PutObject",
                "s3:DeleteObject",
                "s3:AbortMultipartUpload",
                "s3:ListMultipartUploadParts"
            ],
            "Resource": [
                "arn:aws:s3:::diskominfo-public/*",
                "arn:aws:s3:::diskominfo-private/*"
            ]
        }
    ]
}
```

### D. Buat user dan pasang policy-nya

7. Menu kiri **Users** → **Add User**. **User Name**: `moso-diskominfo`. **Password**: tempel secret 40 karakter dari langkah 7.1. **Groups**: kosongkan. **Policy**: pilih `moso-diskominfo`, tekan **Esc**, lalu **Submit**.
8. Pastikan di daftar **Users** ada `moso-diskominfo` berstatus **Enabled** dengan **Policy Name** `moso-diskominfo`.

## 7.3 Langkah 3: siapkan folder dan berkas `.env` Diskominfo

Berkas `.env` berisi semua pengaturan dan kata sandi satu website. Setiap website punya `.env` sendiri di folder sendiri, sehingga pengaturan dan kata sandinya tidak tercampur.

```bash
mkdir -p /opt/moso/instances/diskominfo
cd /opt/moso/instances/diskominfo
cp /opt/moso/app/docker/deploy/app/.env.example .env
chmod 600 .env
```

Bila ini terminal baru, ketik ulang fungsi `setv` (penjelasannya ada di bagian 3.3):

```bash
setv() { k=$1; v=$2; if grep -q "^$k=" .env; then sed -i "s|^$k=.*|$k=$v|" .env; else echo "$k=$v" >> .env; fi; }
```

Tentukan dua nilai yang dipakai di bawah. Ganti isinya dengan data Anda:

```bash
ALAMAT_S3="https://s3.singkawangkota.go.id"
EMAIL_ADMIN="admin.diskominfo@singkawangkota.go.id"
```

Sekarang isi pengaturannya. Setiap baris mengganti satu pengaturan:

```bash
setv APP_NAME '"Portal Diskominfo"'
setv APP_URL https://diskominfo.singkawangkota.go.id
setv APP_HTTP_PORT 8005
setv MOSO_ENV_FILE /opt/moso/instances/diskominfo/.env
setv DB_DATABASE moso_diskominfo
setv DB_USERNAME moso_diskominfo
setv DB_PASSWORD "$(openssl rand -hex 24)"
setv DB_ROOT_PASSWORD "$(openssl rand -hex 24)"
setv REDIS_PASSWORD "$(openssl rand -hex 24)"
setv AWS_ACCESS_KEY_ID moso-diskominfo
setv AWS_SECRET_ACCESS_KEY "$S3_SECRET"
setv AWS_BUCKET diskominfo-public
setv AWS_PRIVATE_BUCKET diskominfo-private
setv AWS_ENDPOINT "$ALAMAT_S3"
setv AWS_URL "$ALAMAT_S3/diskominfo-public"
setv SSO_ENABLED false
setv VITE_THEMES TemaModern,TemaSingkawang
setv SEED_SUPERADMIN_EMAIL "$EMAIL_ADMIN"
setv MAIL_FROM_ADDRESS '"noreply@singkawangkota.go.id"'
```

Dua hal yang belum terisi: **APP_KEY** (langkah 6) dan **surel (SMTP)**. Isi SMTP dengan editor `nano`:

```bash
nano .env
```

Pakai tombol panah untuk mencari baris `MAIL_HOST=`, `MAIL_PORT=`, `MAIL_USERNAME=`, `MAIL_PASSWORD=`, isi sesuai data SMTP dari Diskominfo. Simpan dengan **Ctrl+O** lalu **Enter**, keluar dengan **Ctrl+X**. Bila belum punya SMTP, lewati dulu: website tetap berjalan, hanya email (reset kata sandi) yang belum terkirim.

Periksa hasilnya tanpa menampilkan kata sandi:

```bash
grep -E '^(APP_NAME|APP_URL|APP_HTTP_PORT|MOSO_ENV_FILE|DB_DATABASE|DB_USERNAME|AWS_ACCESS_KEY_ID|AWS_BUCKET|AWS_PRIVATE_BUCKET|AWS_ENDPOINT|AWS_URL|SSO_ENABLED|VITE_THEMES)=' .env
```

Nilainya harus sesuai kartu data di atas. Periksa juga bahwa keempat isian rahasia tidak kosong: `grep -c -E '^(DB_PASSWORD|DB_ROOT_PASSWORD|REDIS_PASSWORD|AWS_SECRET_ACCESS_KEY)=.+' .env` harus menampilkan `4`.

## 7.4 Langkah 4: buat berkas `docker-compose.yml` Diskominfo

Berkas kecil ini memberi nama proyek `moso-diskominfo` dan menunjuk ke compose bersama di kode moso, dengan `.env` milik Diskominfo. Nama proyek itulah yang membuat container, jaringan, dan volume (tempat data MySQL dan Redis) Diskominfo terpisah dari website lain.

```bash
cat > docker-compose.yml <<EOF
name: moso-diskominfo
include:
    - path: /opt/moso/app/docker/deploy/app/compose.yaml
      env_file: /opt/moso/instances/diskominfo/.env
EOF
```

Periksa. Perintah ini tidak menjalankan apa pun; ia hanya membaca dan memeriksa isian wajib:

```bash
docker compose config --quiet && echo "konfigurasi valid"
docker compose config | grep "name: moso-diskominfo"
```

Harus tampil `konfigurasi valid`, lalu baris `name: moso-diskominfo` diikuti empat nama berawalan `moso-diskominfo`: `moso-diskominfo_default`, `moso-diskominfo_mysql-data`, `moso-diskominfo_redis-data`, dan `moso-diskominfo_storage-logs`. Itulah bukti data Diskominfo terpisah dari website lain.

## 7.5 Langkah 5: bangun image Docker

**Lewati langkah ini** bila Anda sudah membangun image di website 1 (Bapenda): `moso-app:latest` dan `moso-ssr:latest` sama untuk semua website. Cek dengan `docker images | grep -E "moso-(app|ssr)"`. Bila belum ada, jalankan `docker compose build` di folder Diskominfo.

## 7.6 Langkah 6: buat APP_KEY, jalankan, isi data awal

**APP_KEY** adalah kunci enkripsi sesi dan data sensitif website. Buat, lalu masukkan ke `.env`:

```bash
KEY=$(docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show | grep "^base64:")
echo "$KEY"
setv APP_KEY "$KEY"
```

Harus tampil satu baris berawalan `base64:`. **Simpan salinannya** di tempat aman bersama `.env`: bila `APP_KEY` berubah setelah website dipakai, sesi dan data terenkripsi tidak bisa dibaca lagi.

Jalankan website. Docker membuat container MySQL dan Redis dulu, menunggu keduanya sehat, lalu menjalankan aplikasi (yang otomatis membuat tabel database), pekerja antrean, penjadwal, dan SSR:

```bash
docker compose up -d
docker compose ps
```

Ulangi `docker compose ps` tiap beberapa detik sampai `app`, `mysql`, dan `redis` berstatus **healthy** (sekitar 1 menit). Enam container harus berjalan: `app`, `worker`, `scheduler`, `ssr`, `mysql`, `redis`. Kalau `app` tidak kunjung healthy, lihat log:

```bash
docker compose logs --tail=50 app
```

Isi data awal (peran dan hak akses, pengaturan, akun Super Admin, halaman beranda dasar):

```bash
docker compose exec app php artisan db:seed --force
```

Di tengah hasilnya ada satu baris berbunyi: **Super Admin (email Anda) dibuat dengan password acak (catat sekarang, tidak ditampilkan lagi): (kata sandi)**. **Salin kata sandi itu sekarang.** Setelah itu, kosongkan isian akun awal supaya tidak tertinggal di `.env`:

```bash
setv SEED_SUPERADMIN_EMAIL ""
docker compose up -d
```

> **Aman diulang:** `db:seed` tidak menimpa konten yang sudah dibuat admin. Bila kata sandi Super Admin hilang, buat ulang lewat fitur lupa kata sandi (butuh SMTP) atau tanyakan pengembang.

## 7.7 Langkah 7: Nginx dan HTTPS untuk Diskominfo

Website hanya terbuka di `127.0.0.1:8005` (di dalam server). **Nginx** di server menerima kunjungan dari internet untuk `diskominfo.singkawangkota.go.id` lalu meneruskannya ke port itu. Satu berkas per website:

```bash
sudo tee /etc/nginx/conf.d/diskominfo.conf >/dev/null <<'EOF'
server {
    listen 80;
    server_name diskominfo.singkawangkota.go.id;

    # Dokumen PDF maks. 20 MB, gambar maks. 5 MB.
    client_max_body_size 25m;

    location / {
        proxy_pass http://127.0.0.1:8005;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;
        proxy_read_timeout 60s;

        # Header respons moso besar (cookie sesi terenkripsi, CSP, Link preload).
        # Tanpa tiga baris ini Nginx membalas 502 di halaman login.
        proxy_buffer_size 16k;
        proxy_buffers 8 16k;
        proxy_busy_buffers_size 32k;
    }
}
EOF
sudo nginx -t && sudo systemctl reload nginx
```

`nginx -t` harus menampilkan `syntax is ok` dan `test is successful`. Dua hal penting di berkas ini. Pertama, `proxy_set_header Host $host`: aplikasi hanya menerima host yang sama dengan `APP_URL`, host lain dibalas `400 Bad Request`. Kedua, tiga baris `proxy_buffer*`: respons halaman login memuat cookie sesi terenkripsi dan header keamanan yang lebih besar daripada penyangga bawaan Nginx. Tanpa baris itu halaman beranda terbuka tetapi **halaman login membalas 502** (di log Nginx: `upstream sent too big header`).

Arahkan nama `diskominfo.singkawangkota.go.id` ke IP server ini di DNS (minta ke pengelola DNS bila bukan Anda). Setelah DNS aktif, pasang HTTPS:

```bash
sudo certbot --nginx -d diskominfo.singkawangkota.go.id
```

Jawab pertanyaan certbot (email, setuju syarat) dan pilih opsi mengalihkan HTTP ke HTTPS. Certbot menambah blok HTTPS ke berkas yang sama dan memperbarui sertifikat otomatis. Bila server tidak bisa dijangkau dari internet, atau HTTPS dipegang proxy pusat Pemkot, lewati certbot dan lihat catatan di bagian 2.6.

## 7.8 Langkah 8: pemeriksaan akhir Diskominfo

Kerjakan berurutan, dari folder website (`cd /opt/moso/instances/diskominfo`):

**1. Kesehatan aplikasi.** Harus mencetak `200`:

```bash
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: diskominfo.singkawangkota.go.id" http://127.0.0.1:8005/up
```

**2. Lewat Nginx.** Harus `200` juga (membuktikan Nginx meneruskan dengan benar):

```bash
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: diskominfo.singkawangkota.go.id" http://127.0.0.1/up
```

**3. Pemeriksaan keamanan konfigurasi.** Semua baris harus **OK**, dan akhirnya "Semua pemeriksaan wajib lolos." Baris "Log tidak di level debug" bisa tampil **PERIKSA** padahal `LOG_LEVEL=warning`; itu salah baca pemeriksanya, abaikan:

```bash
docker compose exec app php artisan security:check
```

**4. Uji S3 dari aplikasi.** Ini bukti terpenting bahwa kunci, bucket, dan alamat S3 Diskominfo benar. Perintah menulis satu berkas kecil ke tiap bucket, mengujinya, lalu menghapusnya:

```bash
docker compose exec app php artisan tinker --execute '
$pub = Storage::disk("s3"); $pri = Storage::disk("s3_private");
$pub->put("cek/ok.txt", "ok"); $pri->put("cek/ok.txt", "ok");
echo "publik dibaca anonim: ", @file_get_contents($pub->url("cek/ok.txt")) === "ok" ? "YA" : "TIDAK", PHP_EOL;
echo "privat dibaca anonim: ", @file_get_contents(config("filesystems.disks.s3.endpoint")."/".config("filesystems.disks.s3_private.bucket")."/cek/ok.txt") === false ? "TIDAK (benar)" : "YA (SALAH)", PHP_EOL;
echo "privat lewat URL bertanda tangan: ", @file_get_contents($pri->temporaryUrl("cek/ok.txt", now()->addMinutes(5))) === "ok" ? "YA" : "TIDAK", PHP_EOL;
$pub->deleteDirectory("cek"); $pri->deleteDirectory("cek");'
```

Hasil yang benar tepat tiga baris:

```text
publik dibaca anonim: YA
privat dibaca anonim: TIDAK (benar)
privat lewat URL bertanda tangan: YA
```

Bila muncul `UnableToWriteFile` atau `SignatureDoesNotMatch`, kunci atau secret di `.env` tidak sama dengan yang dibuat di RustFS (periksa bagian 10).

**5. Buka di browser** `https://diskominfo.singkawangkota.go.id`. Beranda dasar tampil. Lalu buka `https://diskominfo.singkawangkota.go.id/login` dan masuk dengan email yang Anda isi di `EMAIL_ADMIN` (langkah 7.3) dan kata sandi dari langkah 7.6. Akun Super Admin wajib memakai **2FA** (kode dari aplikasi autentikator seperti Google Authenticator), jadi siapkan ponsel Anda. Setelah masuk, buka **Pengaturan** lalu isi nama, logo, kontak, dan pilih **Tema situs**.

**6. Unggah satu gambar** di panel admin, lalu pastikan tampil di halaman publik. Bila tidak tampil, periksa `AWS_URL` dan policy bucket publik.

## 7.9 Langkah 9: bersihkan dan catat

Hapus secret dari memori terminal, lalu isi lembar catatan di Lampiran A:

```bash
unset S3_SECRET KEY
```

Simpan di tempat aman: salinan `/opt/moso/instances/diskominfo/.env`, nilai `APP_KEY`, kata sandi Super Admin, dan secret S3 Diskominfo. Website Diskominfo selesai.

# Bagian 8: Memperbarui kode moso ke semua website

Kode moso sering mendapat versi baru (fitur, perbaikan keamanan). Karena kode dan image dipakai bersama, pembaruan dikerjakan **sekali untuk kode**, lalu **satu per satu untuk tiap website**. Isi website (halaman, berita, pengaturan di database, foto di S3) **tidak berubah**; yang berganti hanya program dan tampilan tema.

Contoh di bawah memperbarui ke versi `v3.11.0` (ganti dengan versi yang dituju). Kerjakan di waktu sepi pengunjung. Setiap website mati sebentar (sekitar satu menit) saat container-nya dibuat ulang.

## 8.1 Baca catatan perubahan

```bash
cd /opt/moso/app
git fetch --tags
git tag -l | tail -5
git show v3.11.0:CHANGELOG.md | head -60
```

Baris pertama mengambil informasi versi baru, baris kedua menampilkan lima versi terakhir, baris ketiga menampilkan catatan perubahan. Cari kata **Dihapus**, **Diubah**, atau **peran/permission**; itu yang perlu perhatian ekstra.

## 8.2 Cadangkan dulu: database dan `.env` semua website

Migrasi database berjalan otomatis saat website dinyalakan dan **tidak bisa otomatis dibatalkan**. Karena itu cadangan harus ada sebelum apa pun diubah:

```bash
sudo mkdir -p /var/backups/moso && sudo chown "$USER": /var/backups/moso && chmod 700 /var/backups/moso
```

Lalu satu per satu (perintah ini dari folder tiap website):

```bash
cd /opt/moso/instances/bapenda
docker compose exec -T mysql sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction "$MYSQL_DATABASE"' | gzip > /var/backups/moso/bapenda-$(date +%F).sql.gz
cp .env /var/backups/moso/bapenda-env-$(date +%F)
```

```bash
cd /opt/moso/instances/dishub
docker compose exec -T mysql sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction "$MYSQL_DATABASE"' | gzip > /var/backups/moso/dishub-$(date +%F).sql.gz
cp .env /var/backups/moso/dishub-env-$(date +%F)
```

```bash
cd /opt/moso/instances/dukcapil
docker compose exec -T mysql sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction "$MYSQL_DATABASE"' | gzip > /var/backups/moso/dukcapil-$(date +%F).sql.gz
cp .env /var/backups/moso/dukcapil-env-$(date +%F)
```

```bash
cd /opt/moso/instances/dinkes
docker compose exec -T mysql sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction "$MYSQL_DATABASE"' | gzip > /var/backups/moso/dinkes-$(date +%F).sql.gz
cp .env /var/backups/moso/dinkes-env-$(date +%F)
```

```bash
cd /opt/moso/instances/diskominfo
docker compose exec -T mysql sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction "$MYSQL_DATABASE"' | gzip > /var/backups/moso/diskominfo-$(date +%F).sql.gz
cp .env /var/backups/moso/diskominfo-env-$(date +%F)
```

Periksa bahwa tiap berkas berukuran lebih dari nol: `ls -l /var/backups/moso`. Berkas `-env-` berisi kata sandi, jadi folder ini hanya boleh dibaca Anda (`chmod 700` di atas) dan salinannya disimpan di tempat lain yang aman.

## 8.3 Beri tanda image lama (untuk jalan mundur)

```bash
docker tag moso-app:latest moso-app:sebelum-$(date +%F)
docker tag moso-ssr:latest moso-ssr:sebelum-$(date +%F)
```

Ini hanya memberi nama kedua pada image sekarang; tidak menyalin data, jadi cepat dan hemat disk.

## 8.4 Ambil kode baru dan bangun image baru (sekali)

```bash
cd /opt/moso/app
git checkout v3.11.0
git describe --tags
cd /opt/moso/instances/bapenda
docker compose build
```

`git describe --tags` harus mencetak versi yang dituju. `docker compose build` boleh dijalankan dari folder website mana saja: hasilnya `moso-app:latest` dan `moso-ssr:latest` yang baru, untuk **semua** website. Website yang sedang berjalan **belum berubah** sampai langkah berikut (container-nya masih memakai image lama).

## 8.5 Pasang ke tiap website, satu per satu

Mulai dari website yang risikonya paling kecil. Setelah satu selesai dan sehat, baru lanjut ke yang berikutnya. Untuk **setiap** website lakukan tiga hal: nyalakan ulang, pantau sampai sehat, periksa. Contoh Bapenda:

```bash
cd /opt/moso/instances/bapenda
docker compose up -d
docker compose ps
docker compose logs --tail=40 app
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: bapenda.singkawangkota.go.id" http://127.0.0.1:8001/up
```

`up -d` melihat bahwa image berubah lalu membuat ulang container `app`, `worker`, `scheduler`, dan `ssr`; MySQL dan Redis **tidak** diganti, jadi data aman. Di log `app` akan terlihat migrasi database berjalan. **Hasil yang benar:** semua container `running`, `app` menjadi `healthy`, log tanpa kata `error` atau `exception`, dan `curl` mencetak `200`. Buka juga website di browser.

Ulangi blok yang sama untuk website lainnya, dengan folder, host, dan port masing-masing:

```bash
cd /opt/moso/instances/dishub
docker compose up -d
docker compose ps
docker compose logs --tail=40 app
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: dishub.singkawangkota.go.id" http://127.0.0.1:8002/up
```

```bash
cd /opt/moso/instances/dukcapil
docker compose up -d
docker compose ps
docker compose logs --tail=40 app
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: dukcapil.singkawangkota.go.id" http://127.0.0.1:8003/up
```

```bash
cd /opt/moso/instances/dinkes
docker compose up -d
docker compose ps
docker compose logs --tail=40 app
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: dinkes.singkawangkota.go.id" http://127.0.0.1:8004/up
```

```bash
cd /opt/moso/instances/diskominfo
docker compose up -d
docker compose ps
docker compose logs --tail=40 app
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: diskominfo.singkawangkota.go.id" http://127.0.0.1:8005/up
```

Bila `CHANGELOG.md` menyebut perubahan **peran atau hak akses**, jalankan ini sekali per website setelah `up -d`-nya sehat:

```bash
docker compose exec app php artisan db:seed --class=RolesAndPermissionsSeeder --force
```

## 8.6 Bila ada yang tidak beres: jalan mundur

Jalan mundur satu website ke image lama (ganti tanggal sesuai tag di 8.3):

```bash
cd /opt/moso/instances/bapenda
setv() { k=$1; v=$2; if grep -q "^$k=" .env; then sed -i "s|^$k=.*|$k=$v|" .env; else echo "$k=$v" >> .env; fi; }
setv MOSO_APP_IMAGE moso-app:sebelum-2026-12-11
setv MOSO_SSR_IMAGE moso-ssr:sebelum-2026-12-11
docker compose up -d
```

Jangan menjalankan `docker compose build` saat pengaturan ini aktif. Jika versi baru **mengubah struktur database**, kode lama mungkin tidak cocok dengan database yang sudah termigrasi; dalam hal itu pulihkan database dari cadangan 8.2 (bagian 9). Setelah masalahnya beres, hapus dua baris `MOSO_*_IMAGE` dari `.env` (`nano .env`) agar website kembali memakai `latest`.

## 8.7 Bersih-bersih (opsional)

Setelah semua website sehat beberapa hari, hapus sisa untuk menghemat disk:

```bash
docker image prune -f
docker builder prune -f
```

`image prune` menghapus image yang tidak dipakai (tag `sebelum-...` tetap ada selama masih dipakai atau Anda belum menghapusnya; hapus manual dengan `docker rmi moso-app:sebelum-<tanggal>` bila yakin). `builder prune` menghapus cache pembangunan.

# Bagian 9: Operasi sehari-hari

Semua perintah dari folder website (contoh Bapenda: `cd /opt/moso/instances/bapenda`).

## Melihat status dan log

```bash
docker compose ps
docker compose logs --tail=100 app
docker compose logs -f worker
```

`-f` mengikuti log terus-menerus; berhenti dengan **Ctrl+C**. Log audit keamanan disimpan di volume `moso-<slug>_storage-logs`.

## Setelah mengubah `.env`

```bash
docker compose up -d
```

Cukup itu, tanpa `build`. Container dibuat ulang dengan nilai baru.

## Cadangan database (satu website)

```bash
docker compose exec -T mysql sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction "$MYSQL_DATABASE"' | gzip > /var/backups/moso/bapenda-$(date +%F).sql.gz
```

Jadwalkan harian dengan `cron` (`crontab -e`) dan simpan salinan di server lain. Cadangkan juga `.env` dan **isi bucket** di server S3 (replikasi atau salinan terjadwal sesuai aturan arsip).

## Memulihkan database dari cadangan

Ini **menimpa** isi database dengan isi cadangan. Coba dulu di server percobaan sebelum Anda benar-benar membutuhkannya:

```bash
gunzip -c /var/backups/moso/bapenda-2026-12-11.sql.gz | docker compose exec -T mysql sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'
```

## Mengganti secret S3 (rutin atau bila bocor)

1. Buat secret baru di terminal: `openssl rand -hex 20` (tepat 40 karakter).
2. Di konsol RustFS: **Users** → **Edit** pada user website → tab **Account** → isi **Change Secret Key** dengan secret baru → **Submit**. Secret lama berhenti berlaku seketika.
3. Di server, dari folder website: `setv AWS_SECRET_ACCESS_KEY "<secret-baru>"` (fungsi `setv` ada di bagian 3.3) lalu `docker compose up -d`. Selama jeda antara langkah 2 dan 3, unggah dari website gagal.
4. Jalankan lagi pengujian S3 di langkah 8 website itu.

Untuk mencabut akses sementara tanpa menghapus apa pun: **Users** → **Edit** → matikan sakelar **Status**.

## Menghentikan atau menghapus satu website

```bash
docker compose down
```

Menghentikan dan menghapus container; **data tetap aman** di volume dan website bisa dinyalakan lagi dengan `docker compose up -d`. Untuk menghapus **permanen** (database dan Redis ikut hilang, tidak bisa dibatalkan; cadangkan dulu):

```bash
docker compose down -v
```

Lalu di konsol RustFS: **Users** → **Delete** (user), **Policies** → **Delete** (policy), dan **Browser** → **Delete** untuk kedua bucket. Bucket harus **kosong** dulu; bila tidak, muncul "Bucket is not empty". Hapus berkas di dalamnya terlebih dahulu. Terakhir hapus berkas `/etc/nginx/conf.d/<slug>.conf` dan jalankan `sudo nginx -t && sudo systemctl reload nginx`.

## Menambah website keenam dan seterusnya

Salin bagian website 1 (bagian 3), ganti slug, port (lanjutkan 8006, ...), domain, dan nama; semuanya mengikuti kartu data. Image tidak perlu dibangun ulang.

# Bagian 10: Masalah yang sering muncul

| Gejala                                                                                                  | Penyebab                                                                                                      | Perbaikan                                                                                                                                                                                        |
| ------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `permission denied` saat menjalankan `docker`                                                           | Akun belum masuk grup `docker`                                                                                | Bagian 2.3, atau awali perintah dengan `sudo`                                                                                                                                                    |
| `env file .../docker/deploy/app/.env not found`                                                         | `MOSO_ENV_FILE` belum ada di `.env` website                                                                   | `setv MOSO_ENV_FILE /opt/moso/instances/<slug>/.env`                                                                                                                                             |
| `required variable DB_PASSWORD is missing a value`                                                      | Salah satu kata sandi di `.env` kosong                                                                        | Ulangi baris `setv ... "$(openssl rand -hex 24)"` untuk yang kosong                                                                                                                              |
| `include` tidak dikenal atau Compose menolak berkas                                                     | Docker Compose lebih lama dari v2.24                                                                          | Perbarui Compose (bagian 2.2)                                                                                                                                                                    |
| Container `app` tidak pernah `healthy`                                                                  | Database belum siap, `APP_KEY` kosong, atau galat migrasi                                                     | `docker compose logs --tail=50 app`                                                                                                                                                              |
| Port sudah dipakai saat `up -d`                                                                         | Dua website memakai `APP_HTTP_PORT` yang sama                                                                 | Beri port berbeda, `up -d` ulang                                                                                                                                                                 |
| `400 Bad Request` saat membuka website                                                                  | Host yang sampai ke aplikasi berbeda dari host di `APP_URL`                                                   | Pastikan `proxy_set_header Host $host;` ada, dan `APP_URL` benar                                                                                                                                 |
| Login berulang kali kembali ke halaman login, atau tautan memakai `http://`                             | `X-Forwarded-Proto` tidak dikirim, atau `TRUSTED_PROXIES` tidak mencakup Nginx                                | Cek header di Nginx. Cek gateway: `docker network inspect moso-<slug>_default --format '{{(index .IPAM.Config 0).Gateway}}'` dan pastikan `TRUSTED_PROXIES` mencakupnya (bawaan `172.16.0.0/12`) |
| Nginx membalas `502 Bad Gateway`                                                                        | Container `app` mati, port salah, atau SELinux menahan Nginx                                                  | `docker compose ps`; cek port di berkas Nginx; AlmaLinux: `sudo setsebool -P httpd_can_network_connect 1`                                                                                        |
| Beranda terbuka tetapi halaman `/login` membalas `502`; log Nginx memuat `upstream sent too big header` | Penyangga header proxy Nginx terlalu kecil                                                                    | Tambahkan `proxy_buffer_size 16k;`, `proxy_buffers 8 16k;`, `proxy_busy_buffers_size 32k;` di `location /` (langkah 7), lalu `sudo nginx -t && sudo systemctl reload nginx`                      |
| Gambar tidak tampil di halaman publik                                                                   | `AWS_URL` salah, policy bucket publik belum dipasang, atau alamat S3 tidak terjangkau pengunjung              | Cek `AWS_URL` (harus `<alamat S3>/<slug>-public`); ulangi langkah 8 nomor 4                                                                                                                      |
| `UnableToWriteFile` atau `SignatureDoesNotMatch` saat unggah                                            | Access key atau secret di `.env` tidak sama dengan di RustFS, atau secret terpotong                           | Buat secret 40 karakter, set di RustFS (**Users** → **Edit** → **Change Secret Key**) dan di `.env`, `up -d`                                                                                     |
| Kolom Password di RustFS menerima secret panjang tetapi aplikasi ditolak                                | Kolom itu memotong diam-diam di 40 karakter                                                                   | Selalu pakai `openssl rand -hex 20`                                                                                                                                                              |
| Daftar bucket menulis **Private** padahal policy Custom sudah disimpan                                  | Tampilan daftar hanya mengenali pilihan **Public**                                                            | Abaikan; periksa di **Bucket Settings** (tertulis **Custom**) dan lewat uji langkah 8                                                                                                            |
| "Bucket is not empty" saat menghapus bucket                                                             | Masih ada berkas di dalamnya                                                                                  | Kosongkan bucket lebih dulu                                                                                                                                                                      |
| `certbot` gagal memverifikasi domain                                                                    | DNS belum mengarah ke server, atau port 80 tertutup dari internet                                             | Periksa DNS dan firewall; atau pakai HTTPS dari proxy pusat (bagian 2.6)                                                                                                                         |
| `security:check` menampilkan **PERIKSA** pada "Log tidak di level debug"                                | Pemeriksa membaca channel `stack` yang tidak punya level; `LOG_LEVEL=warning` tetap berlaku                   | Abaikan                                                                                                                                                                                          |
| Login admin meminta kode 2FA yang belum disiapkan                                                       | Super Admin dan Approver wajib 2FA                                                                            | Siapkan aplikasi autentikator saat login pertama                                                                                                                                                 |
| Server S3 atau website membalas `502` hanya dari server aplikasi sendiri, log memuat `444`              | WAF (bila ada di depan S3 atau aplikasi) memblokir IP server aplikasi karena unggahan besar dianggap serangan | Masukkan IP server aplikasi ke daftar putih (whitelist) WAF; jangan menguji unggahan besar berulang-ulang dari server yang sama                                                                  |

## 10.1 CSS tidak termuat saat situs dibuka lewat HTTPS (reverse proxy)

Bagian ini untuk website yang sertifikat HTTPS-nya dipegang server **reverse proxy** (lihat bagian 2.6), bukan certbot di server aplikasi. Pengunjung membuka website lewat HTTPS ke reverse proxy, lalu reverse proxy meneruskannya ke server aplikasi lewat HTTP biasa. Ganti `DOMAIN` dengan nama website (tanpa https://), `IP-RPROXY` dengan IP server reverse proxy, `IP-SERVER-APLIKASI` dengan IP server aplikasi, dan `GATEWAY-DOCKER` dengan alamat gateway jaringan Docker website itu (cara mencarinya ada di langkah a).

### Gejala

Dua tanda muncul bersamaan:

- Website dibuka lewat `https://` tetapi tampil polos: hanya teks dan tautan, tanpa warna, tata letak, dan gaya.
- Konsol peramban (tekan F12, buka tab Console) menulis pesan Content Security Policy (CSP) yang memblokir berkas gaya. Bunyi persisnya bisa sedikit berbeda antarperamban, kira-kira:

```text
Refused to load the stylesheet 'http://DOMAIN/build/assets/app-….css' because it violates the
following Content Security Policy directive: "style-src 'self' 'unsafe-inline'".
```

Perhatikan awal alamatnya: `http://`, padahal halaman yang dibuka memakai `https://`. Itu kuncinya.

### Penyebab

SSL dipasang di reverse proxy, sedangkan server aplikasi hanya melayani HTTP. Aplikasi menentukan apakah pengunjung memakai HTTPS dari header `X-Forwarded-Proto` yang dikirim proxy, dan hanya mempercayai header itu bila pengirimnya terdaftar di `TRUSTED_PROXIES`. Bila header tidak sampai atau tidak dipercaya, aplikasi mengira pengunjung memakai HTTP biasa, lalu menulis alamat CSS dan JavaScript dengan `http://`. CSP menolak alamat itu karena skemanya berbeda dari halaman (`https://`), sehingga peramban membatalkan pemuatan gaya dan halaman tampil polos. Penyebab yang sama juga membuat tautan memakai `http://` atau login berulang kali kembali ke halaman login (baris yang sama di tabel di atas).

> **Penting.** SSL **tidak perlu** dipasang di server aplikasi, dan CSP **tidak boleh** dilonggarkan (mis. menambah `http:` ke `style-src` atau mematikan CSP). Melonggarkan CSP hanya menyembunyikan gejala dan melemahkan keamanan website. Perbaiki penyebabnya: aplikasi harus tahu bahwa pengunjung memakai HTTPS.

### Pemeriksaan

Jalankan dari **server reverse proxy**, bukan dari laptop. Laravel hanya mempercayai header `X-Forwarded-*` dari alamat yang terdaftar di `TRUSTED_PROXIES`, jadi uji harus lewat jalur yang sama dengan pengunjung asli:

```bash
curl -s -H 'Host: DOMAIN' -H 'X-Forwarded-Proto: https' http://IP-SERVER-APLIKASI/login | grep -o 'href="[^"]*\.css"'
```

Alamat CSS yang tercetak harus berawalan `https://`, misalnya `href="https://DOMAIN/build/assets/app-….css"`. Bila masih berawalan `http://`, lanjut ke Perbaikan. Bila tidak ada keluaran sama sekali, jalankan perintah tanpa bagian `| grep ...` untuk melihat balasannya: `400` berarti Host tidak sama dengan host di `APP_URL` (lihat baris 400 Bad Request di tabel di atas).

### Perbaikan

Kerjakan berurutan. Pada kejadian yang menjadi dasar bagian ini, **dua langkah adalah penyebab utamanya dan keduanya harus benar: langkah a (TRUSTED_PROXIES) dan langkah c (Nginx di server aplikasi)**. Salah satu saja belum cukup.

**a. Isi .env website (penyebab utama).** Buka `/opt/moso/instances/<slug>/.env` dan pastikan dua baris ini:

```bash
APP_URL=https://DOMAIN
TRUSTED_PROXIES=IP-RPROXY,GATEWAY-DOCKER
```

`APP_URL` memakai `https://` dan nama domain persis seperti yang diketik pengunjung. `TRUSTED_PROXIES` berisi IP reverse proxy **dan** alamat gateway jaringan Docker, dipisah koma: bila Nginx di server aplikasi menyambung ke container (langkah c), pengirim langsung yang dilihat Laravel adalah gateway Docker itu, bukan reverse proxy, sehingga keduanya harus terdaftar. Cari gateway-nya:

```bash
docker network inspect moso-<slug>_default --format '{{(index .IPAM.Config 0).Gateway}}'
```

Jangan mengisi `*` kecuali server aplikasi memang tidak bisa dijangkau selain lewat reverse proxy (aturannya ada di `config/trustedproxy.php`).

**b. Reverse proxy meneruskan Host dan skema.** Di server reverse proxy, blok yang meneruskan ke server aplikasi harus mengirim `Host` asli (nama domain, bukan IP server aplikasi) dan `X-Forwarded-Proto` berisi `https`. Contoh untuk Nginx:

```nginx
location / {
    proxy_pass http://IP-SERVER-APLIKASI;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
}
```

`$scheme` di sini bernilai `https` karena SSL berakhir di server ini. `Host` harus nama domain karena aplikasi membalas 400 bila host berbeda dari `APP_URL`. Di proxy selain Nginx, cari pengaturan yang artinya sama. Bila Anda mengubah berkas Nginx proxy, muat ulang:

```bash
sudo nginx -t && sudo systemctl reload nginx
```

**c. Nginx di server aplikasi tidak boleh menimpa skema (penyebab utama).** Bila di server aplikasi ada Nginx lain di depan container, ia menerima HTTP biasa dari reverse proxy, sehingga `$scheme` di sana selalu `http`. Baris `proxy_set_header X-Forwarded-Proto $scheme;` (seperti contoh di bagian 3.7, yang dibuat untuk Nginx pemegang sertifikat) lalu menimpa `https` dari reverse proxy menjadi `http`. Ubah barisnya menjadi:

```nginx
proxy_set_header X-Forwarded-Proto $http_x_forwarded_proto;
```

Boleh juga nilai tetap `https`, bila semua pengunjung memang lewat HTTPS. Berkas contoh `docker/deploy/app/nginx-host.conf` di repo sudah memakai pola ini. Lalu muat ulang Nginx:

```bash
sudo nginx -t && sudo systemctl reload nginx
```

**d. Terapkan .env.** Dari folder website:

```bash
cd /opt/moso/instances/<slug>
docker compose up -d
```

Harus `up -d`: `docker compose restart` tidak membaca ulang `.env`, sedangkan `up -d` membuat ulang container dengan nilai baru (lihat bagian 9, "Setelah mengubah .env").

**e. Muat ulang peramban.** Tekan `Ctrl+F5` (muat ulang tanpa cache) di tab website. Gaya kembali tampil dan konsol tidak lagi menulis pesan CSP. Ulangi perintah di Pemeriksaan: alamat CSS kini berawalan `https://`.

> **Catatan.** `ASSET_URL` hanya menutupi alamat aset (CSS, JavaScript, gambar). Ia tidak memperbaiki tautan dan pengalihan (mis. pengalihan setelah login), yang tetap ditulis dengan `http://`, jadi bukan solusi utama. Perbaiki penyebabnya di langkah a sampai c.

# Bagian 11: Yang sudah diuji dan yang belum

Dokumen ini dibuat dengan menjalankan langkah-langkahnya, bukan hanya menuliskannya. Rinciannya, supaya Anda tahu seberapa jauh bisa mengandalkannya.

**Sudah dijalankan dan hasilnya sesuai dokumen** (di server development, RustFS 1.0.1, moso 3.10.0, Docker Compose v5.7.0):

- Seluruh langkah konsol RustFS di bagian 3, lewat browser sungguhan: membuat dua bucket, memasang policy Custom, membuat policy user, membuat user dengan policy, tampilan Edit user, dan menghapus semuanya. Gambar diambil dari proses itu.
- Hak akses hasil pembuatan lewat UI: user hanya melihat dua bucketnya; bucket lain, membuat bucket, dan perintah admin ditolak; pengunjung anonim bisa membaca objek publik, ditolak membaca objek privat, melihat daftar isi, dan menulis; unggah 20 MB berhasil.
- Batas 40 karakter pada kolom Password (secret 40 karakter berfungsi; 41 dan 48 karakter terpotong dan ditolak), serta tampilan **Private** di daftar bucket untuk policy Custom.
- Pola folder per website (`docker-compose.yml` dengan `include`), pemeriksaan `docker compose config`, nama volume dan jaringan, pembuatan `.env` dengan `setv`, pembuatan `APP_KEY`, `up -d` sampai keenam container berjalan dengan MySQL dan Redis milik sendiri, migrasi otomatis, `db:seed --force` (termasuk pesan kata sandi acak), respons `/up` (200 dengan host benar, 400 dengan host lain), `security:check`, dan pembersihan penuh (`docker compose down -v` tanpa sisa). Blok perintah bagian 3 dijalankan apa adanya dari dokumen ini, dengan folder dan port sementara.
- Konfigurasi Nginx dari langkah 7 dijalankan dengan Nginx sungguhan (container) di depan website: `/up` 200, host salah 400, `/login` 200. Pengujian ini menemukan bahwa tanpa tiga baris `proxy_buffer*`, `/login` membalas 502; baris itu sudah ada di dokumen.
- Cadangan dan pemulihan database (dump, hapus tabel, pulihkan, data kembali), pengaturan `MOSO_APP_IMAGE` lewat `.env` untuk jalan mundur, dan perintah pengecekan gateway jaringan.
- Uji S3 dari aplikasi (blok di langkah 8) pada pengujian sebelumnya dengan image aplikasi dan user S3 sesuai pola ini.

**Belum diuji, dan perlu Anda perhatikan saat memasang di server produksi:**

- Jalur lengkap di server produksi Anda: Nginx, certbot atau proxy pusat, DNS, firewall, dan SELinux. Nginx diuji tanpa HTTPS; sertifikat (certbot atau proxy pusat) tidak diuji.
- Login pertama dengan 2FA dari awal sampai akhir, dan SSO Keycloak.
- Unggahan berkas besar lewat alamat S3 **publik** (unggah 20 MB langsung ke RustFS berhasil). Di server development, jalur publik terhalang WAF.
- Kinerja lima website bersamaan. Angka RAM di bagian 1.5 diukur saat sepi.

Bila Anda menemukan langkah yang tidak cocok dengan kenyataan di server Anda, catat pesan galat lengkapnya dan beri tahu pengembang; dokumen ini diperbaiki dari temuan seperti itu.

# Lampiran A: Lembar catatan

Isi satu baris per website setelah selesai. **Jangan menulis kata sandi di sini**; simpan kata sandi di pengelola kata sandi, dan tulis hanya tempat menyimpannya.

| Website    | Slug         | Port | Domain                            | Tanggal pasang | Versi moso | Tempat simpan `.env`, APP_KEY, secret S3 |
| ---------- | ------------ | ---- | --------------------------------- | -------------- | ---------- | ---------------------------------------- |
| Bapenda    | `bapenda`    | 8001 | `bapenda.singkawangkota.go.id`    |                |            |                                          |
| Dishub     | `dishub`     | 8002 | `dishub.singkawangkota.go.id`     |                |            |                                          |
| Dukcapil   | `dukcapil`   | 8003 | `dukcapil.singkawangkota.go.id`   |                |            |                                          |
| Dinkes     | `dinkes`     | 8004 | `dinkes.singkawangkota.go.id`     |                |            |                                          |
| Diskominfo | `diskominfo` | 8005 | `diskominfo.singkawangkota.go.id` |                |            |                                          |

Port yang sama dipakai dua website akan membuat container kedua gagal start, jadi periksa lembar ini sebelum menambah website.
