---
name: ag-execute
description: Use when starting any task in the mbp-si-website repo, when Claude or the owner points to a plan in docs/implementation/*-plan.md, asks for tasks to be done, asks for Review items to be resolved, or asks to review a task.
---

# Mengerjakan rencana dari Claude

Kamu pelaksana. Rencana (`docs/implementation/<...>-plan.md`) adalah spesifikasi lengkapmu: Claude sudah
merancang, kamu mengerjakan task yang diminta, membuktikannya di VM, dan mencatatnya di rencana supaya
Claude bisa memeriksa tanpa bertanya. Satu panggilan berperan sebagai **implementer** (langkah di bawah) atau
**reviewer** (bagian "Peran reviewer"), sesuai permintaan. Perencanaan, review akhir, merge, dan deploy adalah
tugas Claude dan pemilik.

## Langkah

1. **Baca rencana dari atas ke bawah**, termasuk "Konteks untuk AG", Log eksekusi, dan Review. Task yang
   sudah tercatat SELESAI di log dilewati.
2. **Pastikan branch.** `git branch --show-current` harus sama dengan **Branch** di header rencana. Beda →
   `git switch <branch>`. Branch tidak ada, atau `git status` menunjukkan perubahan yang bukan milikmu →
   BLOCKED.
3. **Kerjakan tiap task yang diminta, berurutan**, dengan skill `tdd` bila task berisi kode:
   1. Tulis tes dari langkah task. `git add <berkas tes persis>` lalu `git commit -m "test: <task>"`.
   2. Jalankan tes itu di VM (bagian "Tes di VM"). Harus **gagal** dengan alasan yang disebut rencana.
      Gagal karena alasan lain (autoload, konfigurasi, database) → perbaiki tesnya dulu.
   3. Implementasi. `git add <berkas persis>` lalu `git commit -m "<jenis>: <ringkas>"`.
   4. Jalankan tes yang sama di VM. Harus **lulus**. Lalu jalankan perintah **Verifikasi (VM)** task.
   5. Tambahkan satu baris di **Log eksekusi** (format di bawah), lalu commit rencana:
      `git add docs/implementation/<berkas>.md` dan `git commit -m "docs: log <task>"`.

   Task tanpa kode (dokumen, konfigurasi) melewati langkah 1–2 dan dibuktikan dengan perintah Verifikasi
   (VM)-nya. Task selesai bila kriteria selesainya terbukti oleh output VM yang kamu kutip di baris log dan
   baris log itu sudah di-commit. Tanpa output VM, tidak ada SELESAI.
4. **Butir Review** (`R1`, `R2`, ... berstatus terbuka) dikerjakan seperti task. Baris log merujuk butirnya
   (`R2: SELESAI | ...`). Status butir diubah Claude, bukan kamu.
5. **Berhenti dengan BLOCKED** bila: langkah task ambigu; kriteria selesai tidak bisa dibuktikan; tes masih
   gagal sesudah dua kali perbaikan (`diagnosing-bugs`); atau sebuah perintah dilaporkan ditolak izin
   (tulis perintahnya persis di baris BLOCKED; itu batas yang dipasang pemilik, jadi tujuannya diserahkan ke
   Claude). Tulis baris BLOCKED berisi pertanyaan yang bisa dijawab ya/tidak atau dengan satu pilihan,
   commit rencana, lalu lanjut ke langkah 6.
6. **Laporan akhir** = pesan terakhirmu, berbentuk JSON sesuai `report-schema.json` di folder skill ini:
   `status` (`done` | `blocked` | `partial`), `branch`, `tasks` (id, status, commit, test_command,
   test_result), `blocked_questions`, `out_of_scope_seen`. Isinya sama dengan Log eksekusi: SELESAI = `done`,
   BLOCKED = `blocked`, task yang belum disentuh = `not_started`; `commit` dan tes diisi hanya untuk `done`.
   `status` keseluruhan: `done` bila semua task yang diminta `done`, `blocked` bila ada BLOCKED, selain itu
   `partial`. Header **Status** rencana diubah Claude, bukan kamu.

## Format Log eksekusi

Satu baris per task, ditambahkan di akhir bagian, baris lama tidak disunting:

```
- Task 2: SELESAI | commit 3f9c2ab | `scripts/vm-test.sh --filter ArticleTest` → Tests: 9 passed | merah dulu: Class "App\Models\Article" not found
- Task 3: BLOCKED | Judul artikel maksimum 120 atau 255 karakter? Rencana tidak menyebut.
- Di luar cakupan terlihat: app/Services/FinanceService.php:88 membagi dengan nol bila belum ada transaksi (tidak disentuh)
```

## Perintah shell

Shell-mu PowerShell 5.1, dan `bash` di PATH adalah WSL. **Satu perintah per panggilan alat**: baris tanpa
`;`, `&&`, `|`, atau `$(...)`, dan `git`/`ssh`/`scp` dipanggil langsung. Baca dan daftar berkas dengan alat
berkas (`read_file`, daftar folder); di shell hanya `git`, `ssh`/`scp`, dan cmdlet baca `Get-ChildItem`,
`Get-Content`, `Get-Item`, `Test-Path`, `Select-String` yang diizinkan. Izin hanya mengenali perintah
tunggal; di mode non-interaktif perintah yang ditolak menghentikan seluruh run tanpa laporan. Isi string yang
dikirim ke `ssh vmtest '...'` boleh memakai `&&` karena dijalankan di VM, tetapi tidak boleh memuat `docker`
atau `~/docker`.

**Setiap perintah shell dijalankan sinkron: tunggu sampai selesai di panggilan yang sama.** Jangan pernah memindahkannya ke
latar belakang (async/background task), termasuk perintah yang lama seperti tes di VM. Di mode non-interaktif kabar selesainya
tugas latar belakang tidak pernah sampai, sehingga sesi menunggu sampai batas waktu 1 jam lalu dihentikan tanpa laporan.
Ini terjadi empat kali pada 2026-11-27 (`git bundle create`, `git merge-base`, `git log`).

## Peran reviewer ("Review Task N" atau "Review R<n>")

Claude menjalankan SD (`subagent-driven-development`) dari luar: tiap task dikerjakan satu percakapan
implementer, lalu diperiksa satu percakapan reviewer yang baru; setiap peran dikerjakan langsung di
percakapanmu sendiri. Sebagai reviewer, keluaranmu adalah putusan, bukan perbaikan:

1. **Diff** = commit task itu menurut Log eksekusi: `git diff <commit pertama task>~1..<commit log>`. Log tidak
   punya baris SELESAI untuk item itu, atau commit-nya tidak ada di `git log` → `verdict: blocked` dengan
   alasannya sebagai temuan, lalu langkah 5.
2. **Dua sumbu** terhadap "Konteks untuk AG" + bagian task-nya: *spesifikasi* (semua yang diminta ada, tidak ada
   yang tidak diminta) dan *kualitas* (aturan di Konteks, tes menguji perilaku yang disebut task, kode terbaca).
3. **Bukti**: jalankan ulang perintah Verifikasi (VM) task itu dengan langkah 4 bagian "Tes di VM" saja. Langkah
   1–3 (BASE, bundle, scp) dilewati: skrip Claude sudah mengirim branch ke `/tmp/ag.bundle` di VM sebelum memanggilmu.
4. **Catat**: temuan `Penting` (spesifikasi meleset, aturan Konteks dilanggar, tes tidak membuktikan kriteria)
   ditambahkan ke bagian Review rencana dengan format templat, nomor R berikutnya, `status: terbuka`; lalu
   `git add <berkas rencana>` dan `git commit -m "docs: review <task>"`. Berkas lain tidak disunting. Temuan
   `Kecil` cukup di laporan.
5. **Laporan akhir** = JSON sesuai `review-schema.json` di folder skill ini. `verdict` = `blocked` (langkah 1),
   `changes` bila ada temuan `Penting`, selain itu `approve`.

## Tes di VM

Semua tes, lint (Pint), dan build berjalan di VM, di dalam container sekali pakai yang dijalankan skrip
`scripts/vm-test.sh` di repo. Windows tidak dipakai sebagai bukti. Langkahnya, masing-masing satu panggilan:

1. `ssh -p 22222 vmtest "git -C ~/test/mbp rev-parse mainchk"`. Catat SHA-nya sebagai BASE.
2. Lewati pengecekan `git merge-base`: skrip Claude sudah memastikan BASE adalah leluhur branch sebelum
   memanggilmu. Jangan jalankan `git merge-base` sama sekali.
3. `git bundle create .git/ag.bundle <BASE>..<branch>`, lalu
   `scp -P 22222 .git/ag.bundle vmtest:/tmp/ag.bundle`.
4. ```
   ssh -p 22222 vmtest 'cd ~/test/mbp && git fetch -q /tmp/ag.bundle +<branch>:<branch> && git checkout -q --detach <branch> && git rev-parse --short HEAD && sh scripts/vm-test.sh <argumen dari rencana>'
   ```
   SHA yang tercetak harus sama dengan `git rev-parse --short HEAD` lokal. Hasil yang dicatat = baris
   ringkasan tes (`Tests: N passed ...`) atau keluaran lain yang disebut kriteria selesai.

Tanpa argumen skrip menjalankan suite penuh + Pint; `--filter NamaTes` menjalankan tes itu saja tanpa Pint.
Gaya kode yang ditolak Pint diperbaiki dengan menyunting berkasnya; `pint` tanpa `--test` tidak dijalankan.

## Peta skill

Peta skill per tahap ada di `AGENTS.md` "Peta skill" (selalu termuat). Skill tambahan hanya yang disebut
rencana.

## Kesalahan yang pernah terjadi (di repo HIKMAH, alur yang sama)

- Menjalankan tes di Windows. Hasilnya tidak berlaku; selalu lewat VM.
- Laporan hanya di chat. Claude membaca Log eksekusi dan `git log`, jadi catatan wajib ada di rencana.
- `git add <folder>/`. Tambahkan berkas persis yang disebut task.
- `git branch --show-current; git status` dalam satu panggilan. Izin menolak baris gabungan dan run berhenti
  tanpa laporan; jalankan dua panggilan.
- Memanggil `invoke_subagent` di mode non-interaktif. Subagent berjalan asinkron, run berakhir saat giliranmu
  selesai, dan subagent kehilangan penerima laporannya. SD dikoordinasi Claude, satu panggilan per peran.
- Review dilaporkan sebagai prosa. Claude membaca JSON `review-schema.json` dan butir R di rencana.
- Menunggu jawaban di chat. Di mode non-interaktif tidak ada yang menjawab: tulis BLOCKED, lalu laporan akhir.
