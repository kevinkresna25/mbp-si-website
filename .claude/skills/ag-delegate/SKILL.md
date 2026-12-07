---
name: ag-delegate
description: Use when mbp-si-website implementation work should be done by Antigravity (AG) through T3 Code `delegate_task` instead of Claude, or when the owner says "pakai AG", "delegasikan", "suruh AG", or asks to check, review, or fix AG's work on a branch.
---

# Delegasi ke AG (Claude = perancang, koordinator SD, pemeriksa; AG = implementer dan reviewer)

Pemilik membagi kerja demi hemat token Claude: **Claude merancang dan memeriksa, AG menulis kode, menjalankan
tes, dan mereview per task.** AG tidak memuat CLAUDE.md; ia memuat `AGENTS.md`, skill `ag-execute`
(`.agents/skills/ag-execute/`), dan **rencana yang kamu tulis**. Rencana adalah satu-satunya jalur konteks ke
AG, jadi rencana harus lengkap.

Pelaksanaannya `superpowers:subagent-driven-development` (SD) dengan Claude sebagai koordinator: tiap task
dikerjakan satu child AG baru (implementer), lalu diperiksa satu child AG baru lagi (reviewer). AG dipanggil
lewat alat T3 Code `delegate_task` (keputusan pemilik 2026-12-08, menggantikan skrip `run-sd.ps1` + CLI `agy`).
Child baru per peran menjaga konteks tiap percakapan kecil.

## Pembagian tugas

| Claude | AG |
|---|---|
| Grilling, keputusan desain, ADR, rencana | Membaca rencana, bertanya lewat BLOCKED |
| Membuat branch dari `main` | Bekerja di branch itu saja |
| Memanggil `delegate_task` per peran, menunggu tanpa menyentuh working tree | Implementer: TDD per task, tes di VM, commit, baris Log eksekusi |
| Membaca laporan JSON, menjawab BLOCKED (keputusan produk → tanya pemilik) | Reviewer: spesifikasi + kualitas per task, ulang tes di VM, butir R `Penting` ke rencana, putusan JSON |
| Review akhir diff + verifikasi ulang di VM, status butir R | Menyelesaikan butir Review R1, R2, ... |
| code-review, review keamanan, merge, deploy uji (skill `autopilot`), bagian Status di CLAUDE.md | — |

## Langkah

1. **Gerbang.** Grilling tahap ini selesai dengan persetujuan pemilik (itu persetujuan rencananya, skill
   `autopilot`); `git status -sb` bersih; branch kerja dibuat dari `main` dan sedang aktif;
   `git config core.pager` mencetak `cat` (bila kosong, setel: pager git membuat perintah AG tidak pernah selesai).
   Selesai bila keempatnya benar.

   Biaya Claude per panggilan alat sebanding dengan panjang sesi, jadi delegasi paling hemat dari sesi Claude
   yang baru: bila sesi ini sudah panjang, sarankan pemilik membuka sesi baru untuk rencana ini.
2. **Tulis rencana** dari [`plan-template.md`](plan-template.md) ke
   `docs/implementation/<YYYY-MM-DD>-<slug>-plan.md`, daftarkan barisnya di `docs/README.md`, lalu commit.
   Tiap task punya kriteria selesai yang bisa dicek dan perintah verifikasi VM persis, dan muat dalam satu
   percakapan implementer (< 30 menit). Aturan repo yang relevan (CLAUDE.md "Aturan") ditulis di "Konteks
   untuk AG".
3. **Jalankan SD.** Sekali di awal: BASE = `ssh -p 22222 vmtest "git -C ~/test/mbp rev-parse mainchk"`, dan
   `git merge-base --is-ancestor <BASE> HEAD` harus lulus (AG tidak menjalankan pengecekan ini); gagal → kirim
   `main` dan geser `mainchk` (skill `vm-test`), lalu ulangi.

   **Akun AG** (pemilik memasang beberapa akun; jumlahnya bisa bertambah): daftar akun = provider di
   `orchestrator_capabilities` dengan `driverKind: "antigravity"` tanpa constraint "disabled", urut
   `antigravity`, `antigravity_2`, `antigravity_3`, ... Daftar dibaca ulang tiap kali langkah 3 dimulai. Akun
   aktif mulai dari yang pertama dan dipakai untuk semua peran sampai ia gagal (langkah 5, "kuota atau galat").

   Lalu per item, berurutan. `<item>` = `Task N` untuk task, `R<n>` untuk butir Review; `<slug>` = bagian nama
   berkas rencana antara tanggal dan `-plan`.
   a. Catat `git rev-parse HEAD` sebagai HEAD awal item.
   b. **Implementer:** `delegate_task` dengan
      - `target`: `{providerInstanceId: "<akun aktif>", model: "gemini-4-neon", options: {thought_level: "xhigh"}}`
        (model keputusan pemilik 2026-12-02);
      - `role: "implementation"`, `title: "<slug> <item> impl"`, tanpa `isolation`, `runtimeMode`, atau
        `interactionMode` (child bekerja di checkout ini);
      - `task`: `Baca dan ikuti .agents/skills/ag-execute/SKILL.md. Rencana: docs/implementation/<berkas>.md. Kerjakan Task N.`
        (butir Review: `... Selesaikan butir Review R<n>.`).
   c. **Tunggu** (langkah 4), lalu `task_status({taskId})` dengan `taskId` dari hasil `delegate_task`. Baca hasilnya
      dengan langkah 5; lanjut ke d hanya bila implementer `done` dan commit-nya cocok.
   d. **Kirim branch untuk reviewer** (`<branch>` = header **Branch** rencana):
      `git bundle create -q .git/ag.bundle <BASE>..<branch>` lalu
      `scp -q -P 22222 .git/ag.bundle vmtest:/tmp/ag.bundle`.
   e. **Reviewer:** `delegate_task` dengan `target` sama, `role: "review"`, `title: "<slug> <item> review"`,
      `task`: `Baca dan ikuti .agents/skills/ag-execute/SKILL.md. Rencana: docs/implementation/<berkas>.md. Review <item>. Commit item ini: <HEAD awal>..<HEAD sekarang>. Pesan terakhirmu hanya JSON sesuai .agents/skills/ag-execute/review-schema.json.`
   f. Tunggu dan baca seperti c. `verdict` `approve` tanpa temuan `Penting` → item berikutnya. Selain itu → langkah 5.

   Selesai bila semua item yang diminta lulus review, atau satu item berhenti di langkah 5.
4. **Tunggu notifikasi selesai.** Akhiri giliran; notifikasi selesai membangunkan thread. Selama child berjalan,
   working tree milik AG (satu penulis per waktu): berkas, branch, dan commit repo ini dibiarkan. `task_status`
   hanya dipanggil sesudah notifikasi datang, tanpa `sleep` atau pemantau.
5. **Baca hasil.** Urutannya: galat child dulu (status akhir dan teks `summary` dari `task_status`), lalu
   `git status -sb` dan `git log --oneline <HEAD awal>..HEAD`, lalu JSON di `summary`. AG kadang mencetak JSON dua
   kali atau menempelkannya di ujung kalimat: pakai objek JSON terakhir yang terurai utuh. Hasil sah = JSON sesuai
   skema **dan** setiap hash `commit` di JSON ada di `git log <HEAD awal>..HEAD`. Kasus berhenti:
   - implementer `blocked` → jawab baris BLOCKED di rencana (keputusan produk → tanya pemilik), commit,
     jalankan lagi item itu;
   - implementer `partial`, `done` tetapi commit tidak cocok, atau tanpa JSON terurai → baca Log eksekusi dan
     `git log`, tulis butir R untuk yang kurang (langkah 7) atau kerjakan sendiri bila kecil;
   - review `changes` → reviewer sudah menulis dan meng-commit butir R `Penting` di rencana; baca butirnya, lalu
     langsung langkah 3 dengan item `R<n>` itu sebelum task berikutnya (langkah 6 tetap sekali di akhir);
   - review `blocked` → reviewer tidak bisa menentukan diff (baris log atau commit task hilang); baca alasannya
     di `findings`, perbaiki rencana atau log, jalankan lagi;
   - **kuota atau galat**: child berakhir dengan galat provider tanpa laporan JSON (mis. "Individual quota
     reached", 503, gagal login) → ganti akun tanpa bertanya.
     1. Buang sisa tak ter-commit child itu menurut `git status --short`: `??` → `git clean -f -- <berkas>`;
        `M`/`D` di kolom mana pun → `git restore --staged --worktree -- <berkas>`. Ulangi sampai
        `git status -sb` bersih. Commit yang sudah masuk dibiarkan.
     2. Galat kuota menandai akun itu **habis** sampai langkah 3 dimulai ulang; akun habis dilewati.
     3. Akun aktif = akun berikutnya yang belum habis di daftar (sesudah yang terakhir kembali ke yang pertama).
        Tiap akun boleh gagal paling banyak sekali per item dan peran; percobaan yang berhasil tidak dihitung.
     4. Jalankan lagi peran yang gagal untuk item itu. Bila implementer yang gagal sudah meninggalkan commit,
        tambahkan di akhir `task`: `Lanjutan: commit <HEAD awal>..<HEAD sekarang> dibuat percakapan sebelumnya yang terhenti.`
        (keduanya hash);
   - tidak ada akun tersisa untuk item dan peran itu → berhenti total (langkah 6–8 tidak dijalankan) dan lapor
     pemilik di pesan akhir giliran: item dan peran yang terhenti, HEAD awalnya, item yang tersisa, commit yang
     sudah masuk, galat per akun. Tanpa coba ulang terjadwal (keputusan pemilik 2026-12-08). Sesudah pemilik
     bilang lanjut, langkah 3 dimulai ulang dari akun pertama;
   - child tidak kunjung selesai (lebih dari 45 menit tanpa notifikasi; pola macet agy: menunggu perintah yang
     sudah selesai) → berhenti dan tanya pemilik; `task_cancel` atas izinnya.
6. **Periksa**, semua butir, dengan bukti sendiri:
   - `git log --oneline main..HEAD` dan `git status -sb`: commit per task, tree bersih, tidak ada push.
   - `git log --format=%B main..HEAD`: tanpa `Co-Authored-By`, `Generated`, atau atribusi AI lain.
   - `git diff --stat main..HEAD`: hanya berkas yang disebut rencana. Perubahan lain = butir Review "kembalikan".
   - Baca diff terhadap kriteria selesai tiap task dan CLAUDE.md "Aturan".
   - Jalankan ulang verifikasi di VM sendiri, jangan mengutip angka AG: resep di skill `vm-test`, dengan nama
     bundle `claude-check.bundle` (bukan `ag.bundle`). SHA yang tercetak di VM harus sama dengan
     `git rev-parse --short HEAD` lokal.
   - Log eksekusi berisi baris untuk tiap task yang diklaim selesai.
   Selesai bila setiap butir punya bukti lulus atau menjadi butir Review.
7. **Putaran perbaikan.** Butir R dari reviewer AG atau dari pemeriksaanmu (format di templat, commit dulu),
   lalu langkah 3 dengan item `R1`, `R2`, ...: tiap butir dikerjakan implementer baru lalu direview reviewer
   baru. Butir yang gagal dua putaran → diagnosis sendiri (`mattpocock-skills:diagnosing-bugs`), tulis langkah
   perbaikan yang lebih rinci, atau kerjakan sendiri bila lebih murah. Status butir R diubah Claude.
8. **Tutup.** Suite penuh di VM pada head terakhir, `mattpocock-skills:code-review`, review keamanan untuk
   area di CLAUDE.md "Review keamanan", ubah Status rencana, lalu lanjut ke langkah merge skill `autopilot`
   (tanpa bertanya). Laporan akhir tahap (apa yang AG kerjakan, angka tes dari VM, butir Review dan
   statusnya) dikirim di langkah terakhir `autopilot`.

## Peta skill

Peta skill Claude per tahap ada di `CLAUDE.md` "Peta skill" (selalu termuat); peta AG di `AGENTS.md`.
AG tidak punya `impeccable` dan `verification-before-completion`; untuk task UI sebut di rencana skill AG
yang dibutuhkan (`modern-web-guidance`, `antislop-ui`, `better-*`) dan rujuk `DESIGN.md`.

## Jebakan

- `bash` di PATH Windows adalah **WSL**, bukan Git Bash. AG dan Claude memanggil `ssh`/`scp`/`git` langsung.
- Pager git menunggu tombol di shell AG dan perintahnya tidak pernah selesai. Repo ini memakai
  `git config core.pager cat` (lokal, di `.git/config`); di clone baru setel lagi sebelum delegasi pertama.
- `interactionMode: "plan"` membuat AG menulis berkas rencananya sendiri lalu macet; jangan dipakai.
- `npx modern-web-guidance` menggantung di sesi AG (2026-11-23, dua kali; dari Claude jalan normal; penyebab
  belum dicari). Sampai diperbaiki, rencana dengan task UI menulis "`modern-web-guidance` dilewati; review UI
  oleh Claude" di Batasan global, dan Claude memanggil skill itu sendiri saat review.
- Child T3 mewarisi mode runtime sesi Claude (`full-access`, dicek 2026-12-08), tanpa daftar izin per perintah. Larangan `docker`,
  `~/docker`, `git push`, `merge`, `reset` hanya dijaga `AGENTS.md` dan pemeriksaanmu di langkah 6.
- Sesi AG interaktif pemilik (bila sedang terbuka) berbagi working tree yang sama: tanyakan pemilik
  sebelum delegasi bila `git status` menunjukkan perubahan yang bukan milikmu.
