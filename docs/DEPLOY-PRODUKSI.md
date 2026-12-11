# Deploy ke server produksi: satu OPD, satu website

Panduan manual, langkah demi langkah, untuk memasang moso di server produksi dengan susunan **satu perangkat daerah (OPD) = satu website = satu database = satu pasang bucket**. Semua perintah dijalankan satu per satu dengan tangan, tanpa skrip otomatis, supaya setiap bagiannya bisa dipelajari. Contoh yang dipakai di seluruh dokumen adalah **Bapenda** (`slug` = `bapenda`). Untuk OPD lain, ganti `bapenda` di setiap perintah.

Versi yang lebih rinci untuk pemula, dengan lima website satu per satu dan langkah RustFS lewat antarmuka web bergambar, ada di `docs/PANDUAN-DEPLOY-PEMULA.md` (dan `.docx`). Dokumen ini melengkapi `docs/DEPLOY.md` (Keycloak, beberapa dinas di satu server, MySQL dan Redis di host) dan `docs/STORAGE-S3.md` (aturan storage). Bila ada perbedaan, ikuti dokumen ini untuk susunan satu-OPD-satu-database.

## 1. Gambaran

```
pengunjung --HTTPS--> reverse proxy (Nginx) --> 127.0.0.1:8001 --> proyek compose "moso-bapenda"
                                                                     ├─ app       Octane, melayani web
                                                                     ├─ worker    antrean
                                                                     ├─ scheduler tugas terjadwal
                                                                     ├─ ssr       render halaman untuk SEO
                                                                     ├─ mysql     database moso_bapenda (volume sendiri)
                                                                     └─ redis     sesi, cache, antrean (volume sendiri)

app ----HTTPS----> server S3 (RustFS): bucket bapenda-public + bapenda-private,
                   diakses lewat user "moso-bapenda" yang hanya berhak atas kedua bucket itu
```

Yang dimiliki satu OPD, dan tidak dibagi dengan OPD lain:

| Milik per OPD         | Contoh Bapenda                              | Cara terpisah                                           |
| --------------------- | ------------------------------------------- | ------------------------------------------------------- |
| Proyek compose        | `moso-bapenda`                              | Container, jaringan, dan volume berawalan nama proyek   |
| Database              | `moso_bapenda` di container `mysql` sendiri | Volume `moso-bapenda_mysql-data`, port tidak dibuka     |
| Redis                 | container `redis` sendiri                   | Volume `moso-bapenda_redis-data`, port tidak dibuka     |
| Bucket                | `bapenda-public` dan `bapenda-private`      | User S3 `moso-bapenda` tidak bisa menyentuh bucket lain |
| Berkas rahasia        | `/opt/moso/instances/bapenda/.env`          | Satu `.env` per OPD, izin `600`                         |
| Port lokal dan domain | `127.0.0.1:8001`, `bapenda.<domain>`        | Port berbeda per OPD                                    |

Yang dipakai bersama: kode (satu salinan repo di `/opt/moso/app`) dan image Docker `moso-app` serta `moso-ssr`, yang dibangun sekali.

**Kenapa dua bucket, bukan satu?** Aplikasi memakai dua disk dengan aturan akses yang berlawanan. Bucket `-public` boleh dibaca siapa pun (gambar berita, dokumen yang sudah terbit). Bucket `-private` tidak boleh dibaca anonim (draf dan dokumen sebelum terbit, diunduh lewat URL bertanda tangan yang kedaluwarsa). Satu bucket tidak bisa memenuhi keduanya dengan aman, dan konfigurasi aplikasi (`AWS_BUCKET` dan `AWS_PRIVATE_BUCKET`) mewajibkan keduanya. Jadi "satu bucket per OPD" di dokumen ini berarti **satu pasang** bucket.

### Aturan penamaan

| Item                    | Aturan                                                        | Contoh Bapenda                      |
| ----------------------- | ------------------------------------------------------------- | ----------------------------------- |
| `slug`                  | Huruf kecil, angka, tanda hubung                              | `bapenda`                           |
| Folder                  | `/opt/moso/instances/<slug>`                                  | `/opt/moso/instances/bapenda`       |
| Proyek compose          | `moso-<slug>`                                                 | `moso-bapenda`                      |
| Database dan user MySQL | `moso_<slug>`, tanda hubung diganti garis bawah               | `moso_bapenda`                      |
| Bucket                  | `<slug>-public` dan `<slug>-private` (huruf kecil, tanpa `_`) | `bapenda-public`, `bapenda-private` |
| User dan policy S3      | `moso-<slug>`                                                 | `moso-bapenda`                      |
| Port lokal              | Unik per OPD, mulai 8001                                      | `8001`                              |
| Domain                  | Satu per OPD                                                  | `bapenda.singkawangkota.go.id`      |

Catat setiap OPD yang sudah terpasang (slug, port, domain, tanggal) di satu tempat. Port yang sama dipakai dua OPD akan membuat container kedua gagal start.

## 2. Prasyarat

- Server aplikasi: Docker Engine 24+ dan Docker Compose **v2.24 atau lebih baru** (`docker compose version`), `git`, `openssl`. Siapkan sekitar 1,5 sampai 2 GB RAM per OPD.
- Domain per OPD dengan sertifikat TLS, mengarah ke server aplikasi.
- Server S3 (RustFS) sudah berjalan, dan Anda memegang **access key dan secret key admin (root)**-nya. Kunci ini hanya untuk langkah di bagian 3, jangan pernah dimasukkan ke `.env` aplikasi.
- Dari server aplikasi, HTTPS harus bisa menjangkau: endpoint S3, `mediacenter.singkawangkota.go.id`, `data.singkawangkota.go.id` dan `satudata.singkawangkota.go.id`, serta `jdih.dprd.singkawangkota.go.id`. Bila salah satu tidak terjangkau, halaman tetap terbuka dan blok terkait menampilkan tautan ke sumbernya.
- SMTP untuk email (reset kata sandi dan notifikasi).
- Opsional: Keycloak untuk SSO (`docs/DEPLOY.md` bagian 2). Tanpa Keycloak, isi `SSO_ENABLED=false` dan login memakai akun lokal.

## 3. Server S3: bucket, policy, dan akses per OPD

Bagian ini dikerjakan **sekali per OPD**, di server RustFS. Hasil akhirnya empat hal: dua bucket, satu policy baca-publik untuk `bapenda-public`, satu user `moso-bapenda`, dan sepasang access key + secret key untuk `.env`.

Semua perintah memakai `rc`, klien resmi RustFS (`rustfs/rc`). Yang dipakai di sini sudah diuji pada RustFS 1.0.1.

### 3.1 Siapkan `rc`

Jalankan dari server RustFS itu sendiri, ke alamat lokalnya (`http://127.0.0.1:9000`). Dengan begitu kunci admin tidak lewat jaringan, dan perintah tidak ikut disaring reverse proxy atau WAF di depan S3. Port 9000 adalah S3 API, port 9001 adalah Console web.

```bash
mkdir -p ~/.rc && chmod 700 ~/.rc
rc() { docker run --rm -i --network host -u "$(id -u):$(id -g)" -e HOME=/home/rc -v "$HOME/.rc:/home/rc" -v "$PWD:/work" -w /work rustfs/rc:latest "$@"; }
```

Fungsi `rc` hanya berlaku di sesi terminal itu. Ketik ulang bila membuka terminal baru. File policy yang dibuat di bawah dibaca dari folder tempat Anda berada (`$PWD`).

Daftarkan server dengan kunci admin. Ini membuat berkas konfigurasi di `~/.rc` yang berisi kunci tersebut:

```bash
rc alias set admin http://127.0.0.1:9000 <ADMIN_ACCESS_KEY> <ADMIN_SECRET_KEY>
```

Hapus `~/.rc` setelah semua OPD selesai dibuat (`rm -rf ~/.rc`), atau pastikan hanya Anda yang bisa membacanya (`chmod 700` di atas).

### 3.2 Buat dua bucket

```bash
rc bucket create admin/bapenda-public
rc bucket create admin/bapenda-private
```

Bucket baru bersifat privat. Tanpa langkah berikutnya, tidak ada yang bisa membacanya secara anonim.

### 3.3 Policy bucket publik: siapa pun boleh membaca objek, tidak boleh melihat daftarnya

Buat berkas `public-bapenda.json`:

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "PublicReadObjects",
            "Effect": "Allow",
            "Principal": { "AWS": ["*"] },
            "Action": ["s3:GetObject"],
            "Resource": ["arn:aws:s3:::bapenda-public/*"]
        }
    ]
}
```

Hanya `s3:GetObject`: pengunjung bisa membuka gambar bila tahu alamatnya, tetapi tidak bisa melihat isi bucket, menulis, atau menghapus. Pasang ke bucket publik (urutan argumen: **berkas dulu, lalu bucket**):

```bash
rc bucket anonymous set-json public-bapenda.json admin/bapenda-public
```

Perintah ini menampilkan peringatan bahwa seluruh policy bucket diganti. Itu wajar untuk bucket baru. **Jangan** pasang policy apa pun di `bapenda-private`.

### 3.4 Policy user: hanya dua bucket milik OPD ini

Buat berkas `policy-bapenda.json`:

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

Policy ini sengaja tidak memberi `s3:CreateBucket`, `s3:DeleteBucket`, `s3:PutBucketPolicy`, maupun akses ke bucket lain. Aplikasi hanya perlu membaca, menulis, dan menghapus objek di dua bucketnya.

```bash
rc admin policy create admin moso-bapenda policy-bapenda.json
```

### 3.5 Buat user dan hubungkan policy-nya

```bash
SECRET=$(openssl rand -hex 20)
rc admin user add admin moso-bapenda "$SECRET"
rc admin policy attach admin moso-bapenda --user moso-bapenda
echo "$SECRET"
```

Salin nilai `$SECRET` ke tempat aman **sekarang**: itu satu-satunya kesempatan melihatnya (RustFS tidak menampilkannya lagi). Hasil untuk `.env`:

- `AWS_ACCESS_KEY_ID` = `moso-bapenda`
- `AWS_SECRET_ACCESS_KEY` = nilai `$SECRET`

Cek bahwa user dan policy-nya terpasang:

```bash
rc admin user info admin moso-bapenda
```

Hasilnya harus menampilkan `Status: enabled` dan `Policies: moso-bapenda`.

### 3.6 Uji hak aksesnya

Ini bagian terpenting: akses yang terlalu sempit membuat aplikasi gagal, akses yang terlalu lebar membocorkan data OPD lain. Daftarkan user baru sebagai alias, lalu coba setiap hal di bawah.

```bash
rc alias set bapenda http://127.0.0.1:9000 moso-bapenda "$SECRET"
echo "halo publik" > uji-publik.txt
echo "rahasia" > uji-privat.txt
```

| Uji                                                           | Perintah                                                                                                     | Hasil yang benar               |
| ------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------ | ------------------------------ |
| User mengunggah ke bucket publik                              | `rc put uji-publik.txt bapenda/bapenda-public/uji/uji-publik.txt`                                            | Berhasil                       |
| User mengunggah ke bucket privat                              | `rc put uji-privat.txt bapenda/bapenda-private/uji/uji-privat.txt`                                           | Berhasil                       |
| User mengunggah berkas 20 MB (batas dokumen PDF)              | `head -c 20971520 /dev/urandom > besar.bin` lalu `rc put besar.bin bapenda/bapenda-public/uji/besar.bin`     | Berhasil                       |
| User melihat daftar bucket                                    | `rc bucket list bapenda`                                                                                     | Hanya dua bucket milik OPD ini |
| User mengakses bucket OPD lain (ganti dengan bucket yang ada) | `rc object list bapenda/bucket-opd-lain/`                                                                    | `AccessDenied`                 |
| User membuat bucket                                           | `rc bucket create bapenda/bapenda-liar`                                                                      | Gagal (`create_bucket`)        |
| User memakai perintah admin                                   | `rc admin user ls bapenda`                                                                                   | `AccessDenied`                 |
| Pengunjung anonim membaca objek publik                        | `curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:9000/bapenda-public/uji/uji-publik.txt`           | `200`                          |
| Pengunjung anonim membaca objek privat                        | `curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:9000/bapenda-private/uji/uji-privat.txt`          | `403`                          |
| Pengunjung anonim melihat daftar isi bucket publik            | `curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:9000/bapenda-public/`                             | `403`                          |
| Pengunjung anonim menulis ke bucket publik                    | `curl -s -o /dev/null -w "%{http_code}\n" -X PUT --data x http://127.0.0.1:9000/bapenda-public/uji/anon.txt` | `403`                          |

Bersihkan berkas uji sebelum lanjut:

```bash
rc object remove admin/bapenda-public/uji/ --recursive --force
rc object remove admin/bapenda-private/uji/ --recursive --force
rm uji-publik.txt uji-privat.txt besar.bin
```

### 3.7 Uji lewat alamat publik S3 (setelah reverse proxy S3 terpasang)

Aplikasi tidak mengakses `127.0.0.1:9000`, melainkan `https://s3.<domain>` lewat reverse proxy. Proxy itu bisa merusak hal yang tadi lolos, jadi uji sekali dari **server aplikasi** (bukan server S3) dengan kunci user OPD. Pakai image `aws-cli`:

```bash
aws() { docker run --rm --network host --entrypoint aws -e AWS_ACCESS_KEY_ID=moso-bapenda -e AWS_SECRET_ACCESS_KEY="<SECRET_BAPENDA>" -e AWS_DEFAULT_REGION=us-east-1 -e AWS_REQUEST_CHECKSUM_CALCULATION=when_required -e AWS_RESPONSE_CHECKSUM_VALIDATION=when_required amazon/aws-cli:2.38.1 "$@"; }
aws s3api list-objects-v2 --bucket bapenda-public --endpoint-url https://s3.<domain>
aws s3api head-bucket --bucket bapenda-public --endpoint-url https://s3.<domain>
```

Kedua perintah harus berhasil. Bila salah satu gagal dengan `403`, ikuti tabel masalah di bagian 7 sebelum meneruskan. Aturan proxy S3 (GET/HEAD dari publik, PUT/POST/DELETE hanya dari server aplikasi, `Host` diteruskan apa adanya) ada di `docs/STORAGE-S3.md`.

> **Peringatan dari server development.** Di sana, unggahan 12 MB lewat alamat publik S3 dianggap serangan oleh WAF aaPanel (`btwaf`, aturan `upload`). Karena permintaan itu berasal dari server aplikasi sendiri, **IP server diblokir selama 24 jam untuk semua situs di aaPanel itu**, dan aplikasi tidak bisa mengunggah gambar selama blokir berlaku. Bila di depan S3 atau di depan aplikasi ada WAF seperti ini, masukkan IP server aplikasi ke daftar putih (whitelist) WAF **sebelum** menguji unggahan besar, dan jangan menjalankan uji berulang-ulang dari server yang sama.

### 3.8 Pemeliharaan kunci dan penghapusan

```bash
rc admin user disable admin moso-bapenda
rc admin user enable admin moso-bapenda
```

`disable` mencabut akses aplikasi seketika tanpa menghapus data (berguna bila kunci dicurigai bocor); `enable` mengembalikannya.

Untuk mengganti secret key (rotasi berkala, atau bila bocor), tanpa membuat ulang user atau mengubah policy:

```bash
openssl rand -hex 20 > secret-baru.txt && chmod 600 secret-baru.txt
rc admin user passwd admin moso-bapenda --password-file secret-baru.txt
cat secret-baru.txt
```

Secret lama langsung berhenti berlaku, jadi segera isi `AWS_SECRET_ACCESS_KEY` di `.env` OPD dengan nilai baru, jalankan `docker compose up -d` di folder OPD itu, lalu hapus berkasnya (`rm secret-baru.txt`). Selama jeda di antara dua langkah itu, unggahan dari aplikasi gagal.

Bila OPD dihapus dari server (data hilang permanen, pastikan sudah dicadangkan):

```bash
rc admin policy detach admin moso-bapenda --user moso-bapenda
rc admin user rm admin moso-bapenda
rc admin policy rm admin moso-bapenda
rc object remove admin/bapenda-public/ --recursive --force
rc object remove admin/bapenda-private/ --recursive --force
rc bucket remove admin/bapenda-public
rc bucket remove admin/bapenda-private
```

## 4. Server aplikasi: memasang satu OPD

### 4.1 Sekali per server: kode dan folder kerja

```bash
sudo mkdir -p /opt/moso/instances
sudo chown -R "$USER": /opt/moso
git clone <URL_REPO_MOSO> /opt/moso/app
```

Folder `/opt/moso/app` berisi kode dan menjadi sumber image. Folder `/opt/moso/instances/<slug>` berisi berkas milik satu OPD saja.

### 4.2 Folder dan `.env` OPD

```bash
mkdir -p /opt/moso/instances/bapenda
cd /opt/moso/instances/bapenda
cp /opt/moso/app/docker/deploy/app/.env.example .env
chmod 600 .env
```

Buka `.env` dengan editor dan isi nilai berikut. Sisanya biarkan sesuai `.env.example`.

| Variabel                           | Isi untuk Bapenda                                                                                                      |
| ---------------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| `APP_NAME`                         | `"Portal Bapenda"` (tampil di judul halaman)                                                                           |
| `APP_ENV`, `APP_DEBUG`             | `production`, `false`                                                                                                  |
| `APP_KEY`                          | Kosongkan dulu, diisi di 4.5                                                                                           |
| `APP_URL`                          | `https://bapenda.singkawangkota.go.id` (tanpa garis miring di akhir; host-nya menjadi satu-satunya host yang diterima) |
| `APP_HTTP_PORT`                    | `8001` (unik per OPD)                                                                                                  |
| `MOSO_ENV_FILE`                    | `/opt/moso/instances/bapenda/.env` (**tambahkan baris ini**, lihat catatan di bawah)                                   |
| `TRUSTED_PROXIES`                  | `172.16.0.0/12` bila Nginx di server yang sama. Atau alamat gateway jaringan proyek, lihat 4.7                         |
| `DB_DATABASE`, `DB_USERNAME`       | `moso_bapenda` (keduanya)                                                                                              |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD`  | Dua nilai acak berbeda: `openssl rand -hex 24`                                                                         |
| `REDIS_PASSWORD`                   | Nilai acak: `openssl rand -hex 24`                                                                                     |
| `AWS_ACCESS_KEY_ID`                | `moso-bapenda`                                                                                                         |
| `AWS_SECRET_ACCESS_KEY`            | Secret dari 3.5                                                                                                        |
| `AWS_DEFAULT_REGION`               | `us-east-1`                                                                                                            |
| `AWS_BUCKET`, `AWS_PRIVATE_BUCKET` | `bapenda-public`, `bapenda-private`                                                                                    |
| `AWS_ENDPOINT`                     | `https://s3.<domain>` (alamat publik lewat proxy, bukan `:9000`)                                                       |
| `AWS_URL`                          | `https://s3.<domain>/bapenda-public`                                                                                   |
| `AWS_USE_PATH_STYLE_ENDPOINT`      | `true`                                                                                                                 |
| `MAIL_*`                           | Data SMTP, dan `MAIL_FROM_ADDRESS`                                                                                     |
| `SSO_ENABLED`                      | `false` bila belum ada Keycloak. Bila `true`, isi semua `SSO_*` (lihat `docs/DEPLOY.md`)                               |
| `VITE_THEMES`                      | `TemaModern`, atau `TemaModern,TemaSingkawang` bila ingin kedua tema tersedia (tema pertama jadi bawaan)               |
| `SEED_SUPERADMIN_EMAIL`, `_NAME`   | Email dan nama Super Admin pertama (kata sandi dikosongkan agar dibuatkan acak, lihat 4.6)                             |

**Kenapa `MOSO_ENV_FILE`?** `compose.yaml` membaca berkas `.env` container dari variabel itu. Bila tidak diisi, Compose mencari `.env` di folder repo (`/opt/moso/app/docker/deploy/app/.env`) yang tidak ada, dan `docker compose` gagal dengan pesan `env file ... not found`. Mengisinya dengan jalur `.env` OPD itu sendiri menjamin tiap OPD membaca berkasnya masing-masing, bukan milik OPD lain.

Jangan menaruh kata sandi di tempat lain selain `.env` ini. Berkas ini tidak boleh di-commit (sudah diabaikan git) dan hanya boleh dibaca pemiliknya (`chmod 600`).

### 4.3 Berkas compose milik OPD

Buat `/opt/moso/instances/bapenda/docker-compose.yml`:

```yaml
name: moso-bapenda
include:
    - path: /opt/moso/app/docker/deploy/app/compose.yaml
      env_file: /opt/moso/instances/bapenda/.env
```

Berkas ini hanya memberi nama proyek (`moso-bapenda`) dan menunjuk compose bersama beserta `.env` OPD ini. Nama proyek itulah yang membuat container, jaringan, dan volume Bapenda terpisah dari OPD lain. Dengan berkas ini, semua perintah `docker compose` berikutnya dijalankan **dari folder OPD** (`cd /opt/moso/instances/bapenda`) dan otomatis mengenai proyek yang benar.

Validasi. Perintah ini tidak menjalankan apa pun, hanya memeriksa isi dan melaporkan variabel wajib yang kosong:

```bash
docker compose config --quiet && echo "konfigurasi valid"
```

Periksa juga bahwa volume dan jaringannya berawalan nama OPD:

```bash
docker compose config | grep -E "name: moso-bapenda"
```

Hasilnya harus memuat `moso-bapenda_mysql-data`, `moso-bapenda_redis-data`, `moso-bapenda_storage-logs`, dan `moso-bapenda_default`.

### 4.4 Bangun image

```bash
docker compose build
```

Butuh beberapa menit. Image yang dihasilkan bernama `moso-app:latest` dan `moso-ssr:latest`, dan dipakai **semua OPD** di server ini. Cukup dibangun sekali, dari folder OPD mana pun; OPD berikutnya langsung memakainya. Pilihan tema (`VITE_THEMES`) dan `APP_NAME` saat build ikut tertanam di image, jadi isi `VITE_THEMES` dengan semua tema yang dibutuhkan OPD mana pun di server ini sebelum build pertama.

### 4.5 Buat `APP_KEY`

```bash
docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show
```

Salin hasilnya (berawalan `base64:`) ke `APP_KEY` di `.env`. Kunci ini mengenkripsi sesi dan data sensitif. **Jangan diganti setelah situs dipakai**, dan simpan salinannya di tempat aman: tanpa kunci yang sama, data terenkripsi tidak bisa dibaca lagi.

### 4.6 Jalankan, isi data awal

```bash
docker compose up -d
docker compose ps
```

Container `mysql` dan `redis` dibuat dulu dan harus sehat, lalu `app` menjalankan migrasi database otomatis saat start, lalu `worker`, `scheduler`, dan `ssr`. Pantau migrasi:

```bash
docker compose logs -f app
```

Tunggu sampai `app` berstatus `healthy` di `docker compose ps` (sampai sekitar satu menit), lalu tekan `Ctrl+C` untuk keluar dari log. Isi role, pengaturan awal, akun Super Admin, dan halaman beranda dasar:

```bash
docker compose exec app php artisan db:seed --force
```

Bila `SEED_SUPERADMIN_PASSWORD` kosong, seeder membuat kata sandi acak dan **menampilkannya sekali** di layar. Catat. Setelah itu kosongkan lagi `SEED_SUPERADMIN_EMAIL`, `SEED_SUPERADMIN_NAME`, dan `SEED_SUPERADMIN_PASSWORD` di `.env`, lalu `docker compose up -d` agar container memakai nilai baru. `db:seed` aman dijalankan ulang: ia tidak menimpa konten yang sudah dibuat admin.

### 4.7 Reverse proxy dan HTTPS

Port aplikasi hanya terbuka di `127.0.0.1:8001`, jadi harus ada reverse proxy yang menerima HTTPS dan meneruskannya. Contoh Nginx di server yang sama, satu berkas per OPD (`/etc/nginx/conf.d/bapenda.conf`):

```nginx
server {
    listen 80;
    server_name bapenda.singkawangkota.go.id;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl;
    http2 on;
    server_name bapenda.singkawangkota.go.id;

    ssl_certificate     /etc/ssl/bapenda/fullchain.pem;
    ssl_certificate_key /etc/ssl/bapenda/privkey.pem;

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
        proxy_buffer_size 16k;
        proxy_buffers 8 16k;
        proxy_busy_buffers_size 32k;
    }
}
```

Hal yang wajib benar:

- Tiga baris `proxy_buffer*` wajib ada. Tanpa itu beranda terbuka tetapi halaman `/login` membalas `502` (log Nginx: `upstream sent too big header`), karena cookie sesi terenkripsi dan header keamanan melebihi penyangga bawaan Nginx. Terbukti di pengujian: tanpa baris itu `/login` 502, dengan baris itu 200.

- `Host` harus diteruskan **apa adanya** dan sama dengan host di `APP_URL`. Host lain dibalas `400 Bad Request` (perlindungan `TrustHosts`). Bila memang ada host tambahan, daftarkan di `TRUSTED_HOSTS`.
- `X-Forwarded-Proto` harus `https`. Tanpa itu aplikasi mengira koneksinya HTTP dan membuat tautan serta cookie yang salah.
- `TRUSTED_PROXIES` harus mencakup alamat yang terlihat oleh container sebagai asal request proxy (gateway jaringan Docker). Nilai bawaan `172.16.0.0/12` mencakup semua jaringan Docker standar. Untuk nilai yang lebih ketat:

    ```bash
    docker network inspect moso-bapenda_default --format '{{(index .IPAM.Config 0).Gateway}}'
    ```

- Di AlmaLinux/RHEL dengan SELinux aktif, Nginx perlu izin meneruskan ke port lokal: `sudo setsebool -P httpd_can_network_connect 1`.
- Buka hanya port 80 dan 443 di firewall. Port 8001 sudah terikat ke `127.0.0.1`, MySQL dan Redis tidak membuka port sama sekali, dan port SSR (13714) tidak boleh dibuka ke luar.

Muat ulang Nginx setelah `nginx -t` berhasil: `sudo nginx -t && sudo systemctl reload nginx`.

### 4.8 Periksa hasil akhirnya

1. Kesehatan aplikasi dari server (header `Host` wajib sama dengan `APP_URL`):

    ```bash
    curl -s -o /dev/null -w "%{http_code}\n" -H "Host: bapenda.singkawangkota.go.id" http://127.0.0.1:8001/up
    ```

    Harus `200`. Dari luar, buka `https://bapenda.singkawangkota.go.id`; beranda dan `https://bapenda.singkawangkota.go.id/up` harus terbuka.

2. Pemeriksaan keamanan konfigurasi:

    ```bash
    docker compose exec app php artisan security:check
    ```

3. **Uji S3 dari aplikasi**, supaya terbukti kunci, bucket, dan alamat di `.env` benar. Perintah ini menulis satu berkas kecil lalu menghapusnya (sudah dijalankan dengan image aplikasi dan user S3 sesuai bagian 3):

    ```bash
    docker compose exec app php artisan tinker --execute '
    $pub = Storage::disk("s3"); $pri = Storage::disk("s3_private");
    $pub->put("cek/ok.txt", "ok"); $pri->put("cek/ok.txt", "ok");
    echo "publik dibaca anonim: ", @file_get_contents($pub->url("cek/ok.txt")) === "ok" ? "YA" : "TIDAK", PHP_EOL;
    echo "privat dibaca anonim: ", @file_get_contents(config("filesystems.disks.s3.endpoint")."/".config("filesystems.disks.s3_private.bucket")."/cek/ok.txt") === false ? "TIDAK (benar)" : "YA (SALAH)", PHP_EOL;
    echo "privat lewat URL bertanda tangan: ", @file_get_contents($pri->temporaryUrl("cek/ok.txt", now()->addMinutes(5))) === "ok" ? "YA" : "TIDAK", PHP_EOL;
    $pub->deleteDirectory("cek"); $pri->deleteDirectory("cek");'
    ```

    Hasil yang benar: `YA`, `TIDAK (benar)`, `YA`. Pesan `UnableToWriteFile` berarti kunci, bucket, endpoint, atau WAF bermasalah (bagian 7).

4. **Login pertama.** Buka `https://bapenda.singkawangkota.go.id/login` dengan akun Super Admin dari 4.6. Peran Super Admin dan Approver **wajib mengaktifkan 2FA** (`SECURITY_ENFORCE_2FA=true`) sebelum masuk ke panel admin, jadi siapkan aplikasi autentikator. Setelah masuk, periksa **Pengaturan situs** (nama, logo, kontak, dan **Tema situs** bila lebih dari satu tema dikompilasi).

5. Unggah satu gambar di panel admin, dan pastikan gambar itu tampil di halaman publik. Bila tidak tampil, periksa `AWS_URL` dan policy bucket publik.

6. Berita Media Center: isi kata kunci dinas di blok Berita Terkini lewat Page Builder. Bila berita tidak muncul, cek apakah `mediacenter.singkawangkota.go.id` terjangkau dari container (`docker compose exec app php -r 'echo @file_get_contents("https://mediacenter.singkawangkota.go.id") ? "OK" : "gagal";'`).

## 5. Menambah OPD berikutnya

Ulangi hanya langkah milik OPD. Kode dan image sudah ada. Contoh OPD kedua, Dishub (`dishub`, port `8002`):

1. **S3** (bagian 3.2 sampai 3.6) dengan `dishub-public`, `dishub-private`, user `moso-dishub`.
2. **Folder dan `.env`** (4.2): `mkdir /opt/moso/instances/dishub`, salin `.env.example`, isi dengan nilai baru. Nilai yang **harus berbeda** dari OPD lain: `APP_NAME`, `APP_URL`, `APP_HTTP_PORT`, `MOSO_ENV_FILE`, `DB_DATABASE`, `DB_USERNAME`, semua kata sandi, `AWS_*`, dan `APP_KEY` (buat baru).
3. **Berkas compose** (4.3) dengan `name: moso-dishub` dan jalur `.env` Dishub.
4. `docker compose config --quiet`, lewati `build` (image sudah ada), buat `APP_KEY` (4.5), `docker compose up -d`, `db:seed` (4.6).
5. **Reverse proxy** untuk domain baru (4.7), lalu pemeriksaan 4.8.

Nama proyek berbeda berarti container dan volume Dishub tidak menyentuh Bapenda. Cek bahwa keduanya terpisah:

```bash
docker ps --format '{{.Names}}  {{.Ports}}' | sort
docker volume ls --format '{{.Name}}' | grep moso-
```

## 6. Operasi harian

Semua perintah dijalankan dari folder OPD (`cd /opt/moso/instances/bapenda`).

### Status dan log

```bash
docker compose ps
docker compose logs --tail=100 app
docker compose logs -f worker
```

Log audit keamanan (`audit-*.log`, disimpan 365 hari) ada di volume `moso-bapenda_storage-logs`.

### Memperbarui versi

Baca `CHANGELOG.md` dulu, terutama bila ada perubahan peran, permission, atau tampilan.

```bash
cd /opt/moso/app && git pull
```

Beri tag pada image sekarang agar bisa kembali bila perlu (sekali, sebelum build):

```bash
docker tag moso-app:latest moso-app:sebelum-$(date +%F)
docker tag moso-ssr:latest moso-ssr:sebelum-$(date +%F)
```

Bangun image baru **sekali**, lalu pasang ke setiap OPD **satu per satu** (mulai dari OPD yang risikonya paling kecil):

```bash
cd /opt/moso/instances/bapenda && docker compose build
docker compose up -d
```

```bash
cd /opt/moso/instances/dishub && docker compose up -d
```

OPD yang belum di-`up -d` masih menjalankan versi lama sampai container-nya dibuat ulang. Migrasi database berjalan otomatis saat `app` start. Bila CHANGELOG menyebut perubahan peran atau permission, jalankan sekali per OPD sesudah `up -d`:

```bash
docker compose exec app php artisan db:seed --class=RolesAndPermissionsSeeder --force
```

Bila CHANGELOG menyebut pustaka media (3.12.0), jalankan juga sekali per OPD agar foto yang diunggah sebelum fitur itu ada ikut tampil di menu Media (aman diulang; `--dry-run` hanya menghitung):

```bash
docker compose exec app php artisan media:import
```

Isi website (halaman, artikel, menu, pengaturan di database, dan foto di S3) tidak berubah saat memperbarui. Yang berubah hanya kode dan tampilan tema.

Rollback: isi `MOSO_APP_IMAGE=moso-app:sebelum-<tanggal>` dan `MOSO_SSR_IMAGE=moso-ssr:sebelum-<tanggal>` di `.env` OPD, lalu `docker compose up -d`. Migrasi yang sudah berjalan tidak ikut dibatalkan, jadi untuk pembaruan yang mengubah skema, cadangkan database dulu.

### Setelah mengubah `.env`

```bash
docker compose up -d
```

Cukup itu (tanpa `build`): container dibuat ulang dengan nilai baru.

### Cadangan

Cadangan database, satu berkas per OPD (`--single-transaction` agar tidak mengunci tabel):

```bash
docker compose exec -T mysql sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction "$MYSQL_DATABASE"' | gzip > /var/backups/moso-bapenda-$(date +%F).sql.gz
```

Folder tujuan harus sudah ada dan hanya bisa dibaca admin. Jadwalkan dengan `cron`, simpan salinan di server lain, dan **uji pemulihan** di server percobaan sebelum Anda membutuhkannya:

```bash
gunzip -c moso-bapenda-<tanggal>.sql.gz | docker compose exec -T mysql sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'
```

Yang juga perlu dicadangkan: `.env` OPD (berisi `APP_KEY` dan semua kata sandi, simpan terenkripsi), dan **isi bucket** `bapenda-public` dan `bapenda-private` di server S3 (replikasi atau salinan terjadwal sesuai kebijakan retensi arsip).

### Menghentikan atau menghapus OPD

```bash
docker compose down
```

Menghentikan dan menghapus container, **data tetap aman** di volume. Untuk menghapus seluruhnya (database dan Redis ikut hilang, tidak bisa dibatalkan), cadangkan dulu, lalu `docker compose down -v`. Bucket dan user S3 dihapus terpisah (3.8).

## 7. Masalah yang sering muncul

| Gejala                                                                                                         | Penyebab                                                                                                                                                                                      | Perbaikan                                                                                                                                               |
| -------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `env file .../docker/deploy/app/.env not found`                                                                | `MOSO_ENV_FILE` tidak ada di `.env` OPD                                                                                                                                                       | Tambahkan baris itu dengan jalur `.env` OPD (4.2)                                                                                                       |
| `required variable DB_PASSWORD is missing a value`                                                             | `DB_PASSWORD`, `DB_ROOT_PASSWORD`, atau `REDIS_PASSWORD` kosong                                                                                                                               | Isi ketiganya                                                                                                                                           |
| Container `app` tidak pernah `healthy`                                                                         | Database belum siap, `APP_KEY` kosong, atau galat migrasi                                                                                                                                     | `docker compose logs app`                                                                                                                               |
| `400 Bad Request` saat membuka situs                                                                           | `Host` yang sampai ke aplikasi berbeda dari host di `APP_URL`                                                                                                                                 | Teruskan `Host` apa adanya di proxy, atau daftarkan di `TRUSTED_HOSTS`                                                                                  |
| Tautan dan cookie memakai `http://`, login berulang kali kembali ke halaman login                              | `X-Forwarded-Proto` tidak dikirim, atau `TRUSTED_PROXIES` tidak mencakup proxy                                                                                                                | Perbaiki header proxy dan `TRUSTED_PROXIES` (4.7)                                                                                                       |
| Port sudah dipakai saat `up -d`                                                                                | Dua OPD memakai `APP_HTTP_PORT` yang sama                                                                                                                                                     | Beri port berbeda dan `up -d` ulang                                                                                                                     |
| Gambar tidak tampil di halaman                                                                                 | `AWS_URL` salah, policy bucket publik belum dipasang, atau CSP memblokir host S3                                                                                                              | Cek `AWS_URL` (harus `https://s3.<domain>/<slug>-public`) dan ulangi uji anonim 3.6                                                                     |
| `UnableToWriteFile` saat unggah                                                                                | Kunci atau secret salah, bucket salah, endpoint tidak terjangkau, atau WAF memblokir                                                                                                          | Ulangi uji 4.8 nomor 3 dan 3.7                                                                                                                          |
| `SignatureDoesNotMatch` di S3                                                                                  | Reverse proxy S3 mengubah header `Host`                                                                                                                                                       | `proxy_set_header Host $http_host;` di proxy S3                                                                                                         |
| `AccessDenied` pada `head-object` atau `head-bucket` lewat alamat publik, padahal berhasil langsung ke `:9000` | Sesuatu di antara klien dan RustFS (proxy, CDN, atau WAF) memperlakukan permintaan HEAD bertanda tangan secara berbeda. Pernah terjadi di server dev, penyebab pastinya belum teridentifikasi | Bandingkan dengan `curl -I` ke `:9000` langsung, lalu periksa konfigurasi proxy. Kode aplikasi tidak memakai HEAD, jadi unggah dan unduh tetap berjalan |
| Situs atau S3 membalas `502` hanya dari server aplikasi sendiri, dan log Nginx memuat `444`                    | WAF memblokir IP server aplikasi (lihat peringatan 3.7)                                                                                                                                       | Keluarkan IP dari daftar blokir WAF dan masukkan ke whitelist                                                                                           |
| Beranda terbuka tetapi `/login` membalas `502`; log Nginx memuat `upstream sent too big header`                | Penyangga header proxy Nginx terlalu kecil                                                                                                                                                    | Tambahkan `proxy_buffer_size 16k;`, `proxy_buffers 8 16k;`, `proxy_busy_buffers_size 32k;` (4.7)                                                        |
| Login admin meminta kode 2FA yang belum disiapkan                                                              | Super Admin dan Approver wajib 2FA                                                                                                                                                            | Siapkan aplikasi autentikator saat login pertama                                                                                                        |

## 8. Yang belum diverifikasi

Bagian 3 (S3) dijalankan perintah demi perintah pada RustFS 1.0.1 di server development, dengan nama sementara yang sudah dihapus. Hasilnya termasuk perilaku Laravel (unggah, baca, hapus, hapus folder, daftar berkas, URL publik, URL bertanda tangan), unggahan 20 MB, `disable` dan `enable` user, rotasi secret key, dan penghapusan OPD. Skrip uji di 4.8 dijalankan dengan image aplikasi. Bagian 4 (pola folder per OPD dengan `include`, penamaan volume dan jaringan, dan MySQL per proyek, termasuk perintah cadangannya) diuji dengan `docker compose config` dan satu container MySQL sementara. Yang **belum** diuji, dan perlu Anda cek di server produksi:

- Seluruh jalur dari awal sampai akhir di server produksi sebenarnya (reverse proxy Anda, sertifikat, DNS, dan firewall).
- Unggahan berkas besar lewat **alamat publik** S3 (unggahan 20 MB langsung ke RustFS sudah berhasil). Uji lewat jalur publik terhalang WAF di server development.
- Pemulihan database dari cadangan (`mysql` dari berkas `.sql.gz`).
- SSO Keycloak di produksi. Lihat `docs/DEPLOY.md` bagian 2 dan `docs/SSO-ROADMAP.md`.
- Susunan MySQL dan Redis di host (alternatif hemat RAM): hanya dijelaskan di `docs/DEPLOY.md`, tidak dipakai di panduan ini.
