# Governance Log

GoTake memusatkan peminjaman barang kampus Politeknik Negeri Malang. Sumber konteks: [Item Lending Website di Notion](https://app.notion.com/p/3ce61b197acf80748d2eee4da16ccaed).

## Keputusan proyek (M05B)

Keputusan dan alasan dipertahankan dalam bahasa sumber. [Governance Log di Notion](https://app.notion.com/p/3f361b197acf8055acfef408da5df239)

| Tanggal | Keputusan | Pengambil keputusan | Kategori | Status | Alasan |
| --- | --- | --- | --- | --- | --- |
| 2026-11-11 | [add some Icon in slide bar](https://app.notion.com/p/41d61b197acf80558807c8cfd8bc4efc) | Ivander | quality | Disetujui | the student recomend us to add Icon for every navigator |
| 2026-11-11 | [Add a csv report with who borrowed the item in set time](https://app.notion.com/p/41d61b197acf80daa2dde1e7ed27c64c) | firman | quality | Disetujui | After we demo they want in report we more focusses about who borrowed at set time and what most item was borrowed |
| 2026-11-10 | [demo about our website with Student and leader staff at aa building](https://app.notion.com/p/41d61b197acf80c1ae46e0350822bd4b) | firman | technical | Disetujui | We need opinion about our website , is they comfort or what will we add in our website |
| 2026-11-03 | [decide who stakeholder going to demo about our website](https://app.notion.com/p/40d61b197acf802c8b3cc6d6609c8a9c) | firman | technical | Disetujui | We need Information about with who we will demo about our website |
| 2026-10-27 | [Add the items photo in 4 side](https://app.notion.com/p/41d61b197acf802f8f47dcb1d7495ec3) | Ivander | technical | Disetujui | So the stakeholder is more easyto look information about the items |
| 2026-10-14 | [Add Super admin Role](https://app.notion.com/p/41d61b197acf8023b410e5fb61e0e05b) | firman | technical | Ditolak | we can use this system more widespread (not just jti and aa building) |
| 2026-09-30 | [Adding a collateral field (KTM/KTP) to the database schema](https://app.notion.com/p/3f761b197acf80b591f7dded81512bea) | dicky | UI UX | Disetujui | The wireframe already includes a “Collateral” column for each item and each application, but the ERD does not yet include it. Without this field, the interface and the database will not be in sync, creating the risk that the schema will have to be overhauled in the middle of development. |
| 2026-09-30 | [The student dashboard uses a top navigation bar (instead of a sidebar); the “My Activity” and “Account Settings” menus have been removed](https://app.notion.com/p/3f761b197acf802d84c7cdaac9245eb6) | dicky | UI UX | Disetujui | The navigation layout is consistent with the Item Catalog and My Borrowings pages so that users won’t get confused. These two menus overlap with the Recent Activity panel on the dashboard and the My Profile page. |
| 2026-09-30 | [Add wireframes for the Return Process (admin view) and My Borrowings (student view)](https://app.notion.com/p/3f761b197acf8010b923e21a7db3bb0b) | dicky | UI UX | Disetujui | Tracking returned items and student borrowing history are core features, but there are currently no screens for them at all. Without both, it’s impossible to fully visualize the borrowing-to-return workflow in the design. |
| 2026-09-24 | [Determine the account creation process: self-registration (Sign up) or creation by an admin (Add user), or both](https://app.notion.com/p/3f761b197acf80498c54f68f252ae7e1) | dicky | UI UX | Disetujui | The Login page has a “Sign Up” button, while the User Data page has an “Add User” button, so the main workflow is not yet clear. This decision affects the features listed in the Scope Statement and the number of pages that need to be built. |
| 2026-09-24 | [Establish 3 quality standards in the Project Charter: data integrity for 6 entities, a maximum search response time of 2 seconds (up to 200 items), and no critical bugs on any of the main pages](https://app.notion.com/p/3f761b197acf8000b859ede9bab1f4ed) | farrij | quality | Disetujui | The Embed Quality Principle: measurable standards are established at the outset as benchmarks for the final result, rather than after the product is completed. Three standards were selected because each can be tested: data integrity, search speed, and freedom from critical bugs. |
| 2026-09-17 | [The amount of the fine or compensation is entered manually by the administrator; it is not calculated automatically by the system](https://app.notion.com/p/3f761b197acf807496e1d671ee1fab3c) | firman | scope | Disetujui | In practice, sanctions take the form of compensation negotiated on a case-by-case basis—sometimes involving the supervising instructor and the 2nd or 3rd Deputy Director—rather than standard fines. An automated formula does not align with current practices. |
| 2026-09-17 | [The formal letter-writing process for requesting a loan from the Deputy Director 2 remains manual and outside the system; GoTake only records the request after approval is obtained](https://app.notion.com/p/3f761b197acf80169d1edd051bd82a34) | firman | scope | Disetujui | The results of an interview with the Chief of Administrative Staff indicate that the approval is an administrative matter between campus departments, outside the technical control of the project. The system must not appear to supersede the authority of the Deputy Director 2. |
| 2026-09-16 | [All items are managed by a single, centralized administrator role; separate dashboards and access rights for each management unit are excluded from the scope](https://app.notion.com/p/3f761b197acf801cb063f03c82b29d2b) | firman | scope | Disetujui | There wasn’t enough time to interview all management units before the proposal was submitted, and the ERD uses a “location” field for each item rather than a “management unit” entity. It is more realistic to complete one Admin role within 16 weeks. |
| 2026-09-16 | [Using a 6-entity ERD design (Item_Category, Item, User, Loan, Loan_Details, Return) to replace the initial 3-entity sketch](https://app.notion.com/p/3f761b197acf806c9c39f8599c682c56) | farrij | technical | Disetujui | A single loan should be able to include multiple items at once, so a Detail_Peminjaman table is needed. The return process (item condition, status, fines) also requires its own entity to reflect the actual workflow in the field. |

## Permintaan perubahan (M14a)

Status mengikuti [Change Request Log di Notion](https://app.notion.com/p/43861b197acf818dbad1fad110d44270). Versi yang disebut di bawah berasal dari changelog yang dirujuk Notion dan belum dicocokkan dengan commit di cabang utama GitHub.

### CR-001 — Tambahkan beberapa admin dan batasi akses berdasarkan lokasi penyimpanan

- **Status** — Belum terverifikasi
- **Dampak** — Scope bertambah dari satu Admin terpusat ke akses per lokasi. Jadwal perlu mencakup pengujian izin, notifikasi, dan persetujuan lintas lokasi. Biaya tambahan belum tercatat.
- **Keputusan dan tindak lanjut** — Tercatat di v2.0.0 (6–9 Des 2026). Perubahan ini menyimpang dari baseline Admin terpusat. Konfirmasi persetujuan perubahan dan revisi Scope Statement jika disahkan.
- **Sumber** — [Entri Notion](https://app.notion.com/p/43861b197acf81df9ed3ff518063c21f)

### CR-002 — Izinkan unggah surat pendukung PDF atau DOCX pada pengajuan pinjaman

- **Status** — Disetujui
- **Dampak** — Scope mencakup lampiran opsional dan akses privat. Jadwal perlu mencakup pengujian unggah dan izin baca. Dampak biaya bergantung pada kebutuhan penyimpanan dan belum tercatat.
- **Keputusan dan tindak lanjut** — Tercatat di v2.0.0 (6–9 Des 2026). Surat pendukung berfungsi sebagai lampiran pengajuan. Persetujuan resmi Wadir 2 tetap mengikuti prosedur manual.
- **Sumber** — [Entri Notion](https://app.notion.com/p/43861b197acf81bc94d0c98add0265f5)

### CR-003 — Kunci KTM/KTP yang sedang ditahan dan tambahkan alur denda Pay Now / Pay Soon

- **Status** — Disetujui
- **Dampak** — Scope mencakup validasi jaminan, bukti bayar, kwitansi, dan notifikasi. Jadwal perlu mencakup pengujian skenario denda lunas dan belum lunas. Biaya tambahan belum tercatat.
- **Keputusan dan tindak lanjut** — Tercatat di v3.0.0 (10–12 Des 2026). Jaminan dilepas setelah pembayaran dicatat lunas. Untuk Pay Soon, admin memverifikasi bukti bayar sebelum jaminan dilepas.
- **Sumber** — [Entri Notion](https://app.notion.com/p/43861b197acf810d9b5bdf86529fe48e)

### CR-004 — Kurangi stok saat pinjaman disetujui atau di aprove oleh  admin

- **Status** — Disetujui
- **Dampak** — Scope mengubah waktu reservasi stok dari serah terima ke persetujuan. Jadwal perlu mencakup pengujian bentrok jadwal, serah terima, dan penolakan. Biaya tambahan belum tercatat.
- **Keputusan dan tindak lanjut** — Tercatat di v3.0.0 (10–12 Des 2026) untuk mencegah barang yang telah disetujui dialokasikan lagi sebelum diambil.
- **Sumber** — [Entri Notion](https://app.notion.com/p/43861b197acf8111b91fd0e8ef76bea4)

### CR-005 — Tambahkan notifikasi keterlambatan serta tindakan Remind, Follow-up, dan Suspend

- **Status** — Belum terverifikasi
- **Dampak** — Scope mencakup pengingat harian dan tindak lanjut admin lokasi. Jadwal perlu mencakup pengujian notifikasi untuk peminjam dan admin. Biaya tambahan belum tercatat.
- **Keputusan dan tindak lanjut** — Fitur tercatat di v3.0.0 (10–12 Des 2026). Lima kasus uji lokal Lab JTI ditambahkan di v3.2.0 (14 Des 2026). Hasil uji belum tercatat di changelog.
- **Sumber** — [Entri Notion](https://app.notion.com/p/43861b197acf81ca8c89f1a9d4db7267)

### CR-006 — Jadikan Item Catalog sebagai halaman awal untuk pengunjung yang belum login

- **Status** — Ditunda
- **Dampak** — Scope mencakup akses katalog publik dan perubahan halaman awal PWA. Jadwal perlu mencakup pengujian jalur masuk dan pembatasan transaksi bagi pengunjung. Biaya tambahan belum tercatat.
- **Keputusan dan tindak lanjut** — Guest Mode tercatat di v3.0.0 (10–12 Des 2026). Pengalihan halaman awal dan penghapusan tombol ganda tercatat di v3.2.0 (14 Des 2026).
- **Sumber** — [Entri Notion](https://app.notion.com/p/43861b197acf81509f71e011fc7a137f)

### CR-007 — Simulasi: tambahkan pengingat keterlambatan otomatis via WhatsApp

- **Status** — Simulasi — Ditunda
- **Dampak** — Scope bertambah karena WhatsApp otomatis dikecualikan dari baseline. Jadwal perlu mencakup integrasi dan pengujian pengiriman. Layanan pesan dapat menambah biaya operasional.
- **Keputusan dan tindak lanjut** — Keputusan simulasi: tunda ke tahap berikutnya untuk menjaga jadwal dan anggaran. Gunakan notifikasi dalam aplikasi untuk siklus berjalan.
- **Sumber** — [Entri Notion](https://app.notion.com/p/43861b197acf81a18a43e0d72caf5e2d)

## Aktivitas GitHub

- **21 Desember 2026** — Vault, Governance Log, dan formulir feedback digabungkan ke cabang utama. [PR #1](https://github.com/ivanderaryasuta-dot/Gotake/pull/1)
- **1 Desember 2026** — Perubahan desain dan fitur pada pengajuan, detail peminjaman, laporan, profil, dan pengaturan. [Commit 1bdf614](https://github.com/ivanderaryasuta-dot/Gotake/commit/1bdf614)
- **19 November 2026** — Ekspor laporan, proses pengembalian, dan foto item dari beberapa sisi termasuk dalam perubahan. [Commit 4e7cdc5](https://github.com/ivanderaryasuta-dot/Gotake/commit/4e7cdc5)
- **3 November 2026** — Tiga commit berjudul “troli”. [04378ad](https://github.com/ivanderaryasuta-dot/Gotake/commit/04378ad), [c439c65](https://github.com/ivanderaryasuta-dot/Gotake/commit/c439c65), [ff310c1](https://github.com/ivanderaryasuta-dot/Gotake/commit/ff310c1)

Saat diperiksa, GitHub Issues sudah aktif dan belum berisi laporan pengguna.

## Cara menambah keputusan

1. Untuk masukan atau masalah, gunakan [Project feedback](https://github.com/ivanderaryasuta-dot/Gotake/issues/new/choose).
2. Catat tanggal, keputusan, kategori, pengambil keputusan, status, alasan, dan tindak lanjut. Tambahkan tautan Issue atau PR jika tersedia.
3. Gunakan pesan commit yang menjelaskan perubahan, misalnya `Catat keputusan triase masukan (#17)`.
