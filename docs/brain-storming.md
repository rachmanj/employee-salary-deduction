App Name: Employee Advance App

stacks: Laravel 12, mysql, DaisyUI (reactJs via inertia)

Purpose:

1. Administrasi potongan gaji karyawan.
2. masing-masing Karyawan bisa memperoleh informasi mengenai potongan gaji bulan tertentu secara mandiri (via api)
3. upload laporan Rekapitulasi Gaji,
4.

Fitur:

1. Mencatat detail potongan yang dibebankan kepeda masing-masing karyawan, sesuai besaran dan berapa kali potongan yang disetujui,
2. data karyawan diambil dari aplikasi ARKA-HERO (via api)[ARKA-HERO](HERO-api-reference-update2.md). secara berkala dilakukan singkronisasi data karyawan dengan ARKA-HERO secara otomatis (php artisan schedule:list)
3. Kategori potongan:
   A. ON-SLIP (yang muncul di slip gaji), contoh: tiket beban pribadi, Tagihan telpon beban pribadi, Goodeva. bisa create opsi baru,
   B. OFF-SLIP (yang tidak muncul di slip gaji), dibagi menjadi:
    1. Potongan Pribadi lainnya, contoh: BNI Simponi, Cicilan Rumah, Sumbangan Sukarela, bisa create opsi baru,
    2. Potongan Koperasi: data diperoleh dari koperasi MAJU (next development bisa koneksi via api Koperasi)
4. menyediakan api yang dapat digunakan oleh aplikasi lain untuk memperoleh informasi detail potongan masing-masing karyawan. siapkan juga manual penggunakan api sebagai panduan,
5. bisa rekap potongan karyawan dan dieksport ke excel,
6. bisa upload laporan pembayaran gaji, contoh laporan yang akan diupload seperti ini:

| PROJECT        | CLASIFIKASI          | GAJI               | KOMPENSASI      | PAJAK           | TOTAL              |
| -------------- | -------------------- | ------------------ | --------------- | --------------- | ------------------ |
| 000H           | Staff                | 812,728,569        |                 | 84,140,165      | 896,868,734        |
| 000H           | Non Staff            | 67,405,557         | 1,940,722       | 315,158         | 69,661,437         |
| 000H           | Daily Casual         | 23,902,000         |                 |                 | 23,902,000         |
| 000H           | Magang               | 1,458,333          |                 |                 | 1,458,333          |
| 000H           | Arka Life            | 10,000,000         |                 |                 | 10,000,000         |
| **000H**       | **TOTAL**            | **915,494,459**    | **1,940,722**   | **84,455,323**  | **1,001,890,505**  |
| 001H           | Staff                | 564,713,131        |                 | 89,363,813      | 654,076,944        |
| 001H           | Non Staff            | 26,343,950         |                 | 33,185          | 26,377,135         |
| 001H           | Daily Casual         | 11,900,000         |                 |                 | 11,900,000         |
| **001H**       | **TOTAL**            | **602,957,081**    |                 | **89,396,998**  | **692,354,079**    |
| 017C           | Staff                | 565,636,577        | 2,919,583       | 32,541,395      | 601,097,555        |
| 017C           | Non Staff            | 1,782,969,250      | 32,936,417      | 71,311,060      | 1,887,216,727      |
| 017C           | Daily Casual         | 1,500,000          |                 |                 | 1,500,000          |
| 017C           | Magang               |                    |                 |                 | -                  |
| 017C           | OJT Prasasta         | 8,000,000          |                 |                 | 8,000,000          |
| **017C**       | **TOTAL**            | **2,358,105,827**  | **35,856,000**  | **103,852,455** | **2,497,814,282**  |
| 021C           | Staff                | 325,736,534        |                 | 15,102,936      | 340,839,470        |
| 021C           | Non Staff            | 1,380,385,252      | 31,351,898      | 26,989,459      | 1,438,726,608      |
| 021C           | Daily Casual         | 2,500,000          |                 |                 | 2,500,000          |
| 021C           | Magang               | 1,330,000          |                 |                 | 1,330,000          |
| 021C           | BMC                  | 6,708,333          |                 |                 | 6,708,333          |
| 021C           | OJT Prasasta         |                    |                 |                 | -                  |
| **021C**       | **TOTAL**            | **1,716,660,119**  | **31,351,898**  | **42,092,395**  | **1,790,104,412**  |
| 022C           | Staff                | 711,581,058        | 18,152,667      | 35,719,678      | 765,453,402        |
| 022C           | Non Staff            | 2,745,644,902      | 119,803,435     | 104,446,106     | 2,969,894,443      |
| 022C           | Daily Casual         | 31,950,000         |                 |                 | 31,950,000         |
| 022C           | OJT Prasasta         |                    |                 |                 | -                  |
| **022C**       | **TOTAL**            | **3,489,175,959**  | **137,956,102** | **140,165,784** | **3,767,297,845**  |
| 025C           | Staff                | 186,655,371        | 8,418,333       | 2,485,004       | 197,558,709        |
| 025C           | Non Staff            | 524,363,482        | 2,819,785       | 440,342         | 527,623,609        |
| 025C           | Daily Casual         | 2,080,000          |                 |                 | 2,080,000          |
| 025C           | OJT Prasasta         | 5,100,000          |                 |                 | 5,100,000          |
| **025C**       | **TOTAL**            | **718,198,853**    | **11,238,118**  | **2,925,346**   | **732,362,318**    |
| APS            | Staff                | 167,119,188        |                 | 5,655,715       | 172,774,903        |
| APS            | Non Staff            | 535,032,451        | 22,784,651      | 7,686,063       | 565,503,165        |
| APS            | Daily Casual         | 4,025,500          |                 |                 | 4,025,500          |
| APS            | BMC                  | 3,000,000          |                 |                 | 3,000,000          |
| APS            | OJT Prasasta         | 4,000,000          |                 |                 | 4,000,000          |
| APS            | Magang               | 3,925,532          |                 |                 | 3,925,532          |
| **APS**        | **TOTAL**            | **717,102,672**    | **22,784,651**  | **13,341,778**  | **753,229,100**    |
|                | **TOTAL SELURUHNYA** | **10,517,694,971** | **241,127,491** | **476,230,079** | **11,235,052,541** |
| ADIKARA NS     | Staff                | 4,512,000          |                 |                 | 4,512,000          |
| ADIKARA NS     | Non Staff            | 28,623,900         |                 |                 | 28,623,900         |
| **ADIKARA NS** | **TOTAL**            | **33,135,900**     |                 |                 | **33,135,900**     |

7. dari laporan rekap pembayaran gaji tersebut disediakan dashboard yang bisa memperlihatkan pembayaran gaji bulanan atau tahunan with nice charts and table,
8. Aplikasi lain juga bisa mengakses data laporan rekap pembayaran gaji via api,
9. Data untuk table project dan department dapat diambil dari ARKA-HERO via api[ARKA-HERO](HERO-api-reference-update2.md),
10. sediakan api key untuk aplikasi dapat mengakses data-data dari aplikasi ini,

UI

- DaisyUI,
- dark theme capable
- sidebar, collapsable
- navbar, on righ-top show user's name, project and role
- user bisa login menggunakan username atau email,
- toast for notification and confirmation
