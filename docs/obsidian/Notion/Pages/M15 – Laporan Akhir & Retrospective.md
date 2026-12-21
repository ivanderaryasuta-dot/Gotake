# M15 – Laporan Akhir & Retrospective

[Sumber di Notion](https://app.notion.com/p/43861b197acf81aebe3fcb1be8a4ad40)

## Executive Summary

GoTake dikembangkan untuk memusatkan proses peminjaman barang di Politeknik Negeri Malang. Mahasiswa dapat melihat katalog dan stok barang, mengajukan peminjaman, serta memantau statusnya. Admin dapat mengelola inventaris, menyetujui pengajuan, mencatat pengembalian, dan melihat laporan. Pada versi 3.2.0, katalog dapat diakses sebelum pengguna masuk, dan tim menyiapkan lima data pinjaman terlambat untuk menguji notifikasi di Lab JTI. [M14b – Papan Eksekusi (Kanban)](<M14b – Papan Eksekusi (Kanban).md>) mencatat **26 dari 26 paket kerja WBS berstatus Selesai**.

Hasil UAT, tautan demo final, tanggal serah terima, dan pihak penerima hasil proyek masih perlu dilengkapi.

## Capaian dan Milestone

Jadwal di bawah menampilkan tanggal rencana untuk kegiatan A, H, dan O. Pemetaan ke milestone CP-1 sampai CP-4 serta tanggal selesai aktual masih perlu dikonfirmasi.

| Kegiatan | Jadwal rencana | Bukti yang tercatat |
| --- | --- | --- |
| A — Demo kepada stakeholder | 11 November 2026 | Governance Log mencatat masukan setelah demo, termasuk kebutuhan laporan tentang siapa yang meminjam pada periode tertentu. [Add a csv report with who borrowed the item in set time](<../Entries/Add a csv report with who borrowed the item in set time.md>) |
| H — Perbaikan verifikasi dan pengembalian | 23–27 November 2026 | Changelog v3.0.0 mencatat perbaikan bug yang membuat status Pay Soon terbaca sebagai Paid. |
| O — Dokumentasi akhir dan presentasi demo | 8–12 Desember 2026 | Paket penyiapan dokumentasi dan presentasi berstatus Selesai di [M14b – Papan Eksekusi (Kanban)](<M14b – Papan Eksekusi (Kanban).md>). Bukti pelaksanaan demo final masih perlu ditambahkan. |






- [View of Schedule](<../Databases/View of Schedule.md>)



## Realisasi Anggaran

Anggaran rencana mengacu pada [M11_Budget Plan](<M11_Budget Plan.md>).

| Pos | Rencana | Realisasi |
| --- | --- | --- |
| Domain dan hosting ([Domain (optional, 1 year)](<../Entries/Domain (optional, 1 year).md>), [Free hosting for final demo (free tier)](<../Entries/Free hosting for final demo (free tier).md>)) | Rp150.000 | Rp17.000 |
| [Contingency reserve](<../Entries/Contingency reserve.md>) | Rp100.000 | Rp0 |
| [Team labor (internal, 5 members over approximately 24 working days)](<../Entries/Team labor (internal, 5 members over approximately 24 working days).md>) dan perangkat lunak ([M09A_Resource Plan](<../Databases/M09A_Resource Plan.md>)) | Rp0 | Rp0 |
| **Total** | **Rp250.000** | **Rp17.000** |

Pengeluaran tercatat **Rp233.000 di bawah anggaran**, atau **93,2% lebih rendah dari rencana**. Pos domain dan hosting digabung karena catatan tim menyebut Rp17.000 sebagai biaya domain pada rincian dan sebagai biaya hosting satu bulan pada baris total. Kategori pengeluaran masih perlu dikonfirmasi.

## Risiko yang Terjadi

| Risiko | Kejadian atau bukti | Respons dan verifikasi |
| --- | --- | --- |
| [Anggota tim sakit atau sibuk dengan tugas mata kuliah lain di masa kritis](<../Entries/Anggota tim sakit atau sibuk dengan tugas mata kuliah lain di masa k.md>) | Satu anggota berhalangan mengikuti diskusi dan mengerjakan tugasnya karena mengalami musibah. | PM mencari dua orang untuk membantu mengambil alih pekerjaan yang terdampak. Pembagian peran mengacu pada [M09B_Accountability (RACI)](<../Databases/M09B_Accountability (RACI).md>). |
| [Bug kritis baru ditemukan saat uji regresi atau validasi ulang setelah banyak perbaikan paralel](<../Entries/Bug kritis baru ditemukan saat uji regresi atau validasi ulang setel.md>) | Changelog v3.0.0 mencatat bug yang membuat status Pay Soon terbaca sebagai Paid dan perbaikannya. | Tingkat dampak, waktu penemuan, dan hasil uji ulang masih perlu diverifikasi. |
| [Volume masukan stakeholder lebih besar dari estimasi sehingga perbaikan (F, G, H, I) molor dan cadangan 4 hari habis](<../Entries/Volume masukan stakeholder lebih besar dari estimasi sehingga perbai.md>) | Beberapa rilis memuat revisi besar. | Bandingkan jadwal rencana dengan tanggal aktual untuk memeriksa dampak masukan stakeholder dan penggunaan cadangan empat hari. |

## Retrospective

| Berjalan Baik | Perlu Diperbaiki | Tindakan untuk Proyek Berikutnya |
| --- | --- | --- |
| Tim berdiskusi setiap minggu dan membagi ulang pekerjaan saat ada anggota yang berhalangan. | Kehadiran di kelas tidak selalu lengkap. Pengganti baru dicari setelah muncul kendala. | Jadwalkan rapat daring mingguan, bagikan notulen maksimal 24 jam setelah rapat, dan tetapkan PIC cadangan untuk tugas kritis. [Regular meeting](<../Entries/Regular meeting.md>) |
| Perbaikan Pay Soon tercatat di changelog. | Lengkapi bukti uji ulang dan periksa mengapa status Paid sempat terbawa. | Jalankan uji regresi Pay Now dan Pay Soon untuk status denda, kwitansi, dan pelepasan jaminan sebelum rilis. |
| Tim menyiapkan lima data pinjaman terlambat untuk uji notifikasi Lab JTI. | Lengkapi hasil uji dari sisi mahasiswa dan admin lokasi. | Catat hasil lulus atau gagal dan tautkan bukti uji untuk kedua peran. |
| [CR-001](<../Entries/CR-001.md>) mencatat perubahan dari admin terpusat ke akses per lokasi. | Konfirmasi siapa yang meminta dan menyetujui perubahan serta kapan keputusan diambil. | Catat persetujuan dan dampaknya di [M05B_GOVERNANCE LOG](<M05B_GOVERNANCE LOG.md>), lalu perbarui [M07B_ Scope Statement Of GoTake](<M07B_ Scope Statement Of GoTake.md>) dan kasus uji hak akses. |

Untuk tindak lanjut yang disepakati, tetapkan PIC, tenggat, dan bukti penyelesaian.
