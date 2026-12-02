# abot

Server chatbot sederhana untuk pembelajaran. Client mengirim pertanyaan lewat parameter GET `input` beserta API key pada parameter `key`, lalu server membalas dengan JSON berisi jawaban dari basis pengetahuan `data.json` yang paling cocok dengan pertanyaan. Jika tidak ada yang cukup cocok, bot membalas dengan jawaban cadangan ("belum paham").

Kalau `index.php` dibuka di browser tanpa parameter, yang tampil adalah antarmuka chat ala WhatsApp.

## Struktur file

| File        | Peran                                                                                                  |
| ----------- | ------------------------------------------------------------------------------------------------------ |
| `index.php` | Endpoint HTTP (API server) sekaligus penyaji antarmuka chat web                                        |
| `funcs.php` | Logika inti: baca data, normalisasi teks, hitung kecocokan, pilih jawaban                              |
| `data.json` | Basis pengetahuan berupa daftar `input` → beberapa `response` (sekitar 10 variasi jawaban per entri)   |
| `test.php`  | Klien uji berbasis terminal (CLI), bukan bagian dari server                                            |

## Cara pakai

### Antarmuka chat (browser)

Buka lewat server PHP, misalnya:

```
http://localhost/abot/index.php
```

Halaman chat muncul jika method `GET` dan **tidak ada** parameter `key` maupun `input`. Halaman ini memanggil API di `index.php` yang sama.

> **Catatan:** API key ikut tertanam di halaman chat, sehingga terlihat oleh siapa pun yang membuka halaman. Key ini hanya cocok untuk keperluan belajar, bukan untuk data sensitif.

### API

Endpoint: `GET index.php`

| Parameter | Wajib | Keterangan                     |
| --------- | ----- | ------------------------------ |
| `key`     | Ya    | API key. Saat ini: `qna-st407` |
| `input`   | Ya    | Pertanyaan dari user           |

Contoh:

```
GET /index.php?key=qna-st407&input=halo
```

```json
{
  "timestamp": "2026-12-02 10:00:00",
  "message": "OK",
  "input": "halo",
  "response": "Hai!"
}
```

Dengan `curl`:

```
curl "http://localhost/abot/index.php?key=qna-st407&input=halo"
```

Jika pertanyaan tidak cocok dengan data apa pun, `message` tetap `OK` dan `response` berisi salah satu jawaban cadangan, misalnya "Maaf, aku belum paham maksudmu. Coba tanya dengan kata lain ya."

### Respons error

| Kondisi                                      | HTTP | `message`                                         |
| -------------------------------------------- | ---- | ------------------------------------------------- |
| Method bukan GET                             | 405  | `Method not allowed. Use GET.`                    |
| Hanya salah satu dari `key` / `input` dikirim | 400  | `Missing required parameters: 'key' and 'input'.` |
| `key` salah                                  | 401  | `API Key is not valid.`                           |
| `data.json` gagal dimuat                     | 500  | `Failed to load knowledge base.`                  |

Catatan: jika `key` dan `input` **sama-sama tidak dikirim** lewat `GET`, server menampilkan halaman chat, bukan error 400.

## Alur request di `index.php`

1. **Header CORS**: mengizinkan semua origin, method `GET`/`OPTIONS`, dan header `Content-Type`, supaya bisa dipanggil dari app/browser lain.
2. **Preflight OPTIONS**: kalau method `OPTIONS`, langsung balas `204` dan berhenti.
3. **Muat `funcs.php`** dan tetapkan API key server (di-hardcode: `$_API_KEY = "qna-st407"`).
4. **Antarmuka chat**: jika `GET` tanpa `key` dan tanpa `input`, kirim halaman HTML chat lalu berhenti.
5. **Siapkan output default**: `$output` berisi `timestamp`, `message`, `input`, `response`.
6. **Validasi berlapis**:
   - Bukan `GET` → **405**
   - `key` atau `input` tidak ada → **400**
   - `key` salah → **401**
   - `key` benar → muat `data.json`:
     - gagal/tidak valid → **500**
     - berhasil → `message = "OK"`, `input` dikembalikan, dan `response` diisi hasil `get_response()`.
7. **Kirim JSON**: `Content-Type: application/json`, lalu `json_encode` (UTF-8, karakter unicode tidak di-escape).

## Alur di `funcs.php`

### `load_data($file_name)`

Cek file ada, baca isinya, lalu `json_decode(..., true)` menjadi array asosiatif. Kalau file tidak ada → `false`; kalau JSON rusak → `null` (ditangani sebagai error 500 di `index.php`).

### `normalize($input)`

1. `trim` dan ubah ke huruf kecil (`mb_strtolower`).
2. Buang semua karakter selain huruf, angka, dan spasi (tanda baca hilang).
3. Rapikan spasi berlebih menjadi satu spasi.

Spasi **tidak dihapus**, sehingga kemiripan dihitung per kata. Contoh: `" Halo, apa kabar? "` menjadi `"halo apa kabar"`.

### `match_score($a, $b)`

Menghitung skor kecocokan 0-100 antara dua teks yang sudah dinormalisasi:

- **Skor huruf**: persentase `similar_text()`.
- **Skor kata** (Dice): `2 × jumlah kata sama ÷ (jumlah kata a + jumlah kata b) × 100`.
- **Kata kunci**: kata yang sama dikurangi kata umum (`stopwords()`: apa, itu, ini, yang, di, ke, dan, aku, kamu, saya, nih, dong, sih, ya, deh, untuk, pakai, bisa, atau).

Aturannya:

- Jika **tidak ada kata kunci yang sama**, teks hanya diterima kalau skor huruf ≥ 80 (untuk typo, misalnya `hlo` ≈ `halo`); skor yang dipakai adalah skor huruf. Selain itu skornya 0.
- Jika ada kata kunci yang sama, skor akhir = `0.5 × skor kata + 0.5 × skor huruf`.

Dengan aturan ini, "apa itu php" tidak lagi dijawab dengan "apa itu cursor" hanya karena hurufnya mirip.

### `fallback_responses()`

Daftar jawaban cadangan yang dipakai ketika tidak ada entri yang cukup cocok.

### `get_response($input, $qna, $threshold = 50)`

1. Normalisasi input user.
2. Loop semua entri di `data.json`, hitung `match_score()` terhadap tiap `input` pola (yang juga dinormalisasi).
3. Simpan entri dengan skor tertinggi.
4. Jika skor tertinggi < `$threshold` (default **50**) atau tidak ada yang cocok, pilih dari `fallback_responses()`. Selain itu, pakai `response` milik entri terbaik.
5. Pilih **satu jawaban secara acak** dengan `random_int()`.

Turunkan `$threshold` jika bot terlalu sering menjawab "belum paham"; naikkan jika sering salah nyambung.

### `scoredump($input, $qna)`

Helper debug: mencetak skor kecocokan input terhadap semua entri. **Tidak dipakai** oleh `index.php`.

## Format `data.json`

Array objek, tiap objek:

```json
{
  "input": "halo",
  "response": ["Halo! Ada yang bisa aku bantu?", "Hai!", "Halo, senang bertemu denganmu."]
}
```

Satu pertanyaan pola punya beberapa variasi jawaban agar bot tidak monoton. Untuk menambah pengetahuan bot, tambahkan objek baru (atau tambahkan variasi di `response`), lalu simpan.

## `test.php`

`test.php` adalah klien uji berbasis CLI (`abot-client`) untuk memastikan daftar pertanyaan-jawaban di `data.json` berjalan dengan baik.

- Membaca `data.json` **lokal** dari folder yang sama (bukan URL remote).
- Loop `readline("Me: ")`; input kosong dilewati; `/exit` keluar.
- Mencetak hasil `get_response()`, jadi ini hanya untuk mencoba logika tanpa lewat HTTP.

Jalankan dengan:

```
php test.php
```
