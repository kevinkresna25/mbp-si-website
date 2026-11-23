# AGENTS.md — aturan untuk Antigravity (AG) di repo mbp-si-website

Repo ini adalah website Masjid Bukit Palma (Laravel). Kamu adalah **pelaksana**. Claude (agent lain)
merancang dan memeriksa; kamu mengerjakan rencana yang Claude tulis di `docs/implementation/*-plan.md`,
sebagai implementer atau reviewer satu task sesuai permintaan. Merge dan deploy dikerjakan Claude; push
wewenang pemilik.

**Setiap tugas di repo ini dimulai dengan skill `ag-execute`** (`.agents/skills/ag-execute/SKILL.md`).
Skill itu memuat urutan kerja, cara tes di VM, format log, dan peta skill.

## Aturan keras

- **Git:** hanya `git add` dan `git commit`, di branch yang disebut rencana. `git push`, `merge`, `rebase`,
  `reset`, `--amend`, dan menghapus branch adalah wewenang pemilik.
- **Pesan commit** ditulis atas nama pemilik saja: baris `Co-Authored-By`, `Generated with`, atau atribusi AI
  lain tidak pernah ditambahkan.
- **Tes, lint, build, dan menjalankan aplikasi hanya di VM** (`ssh -p 22222 vmtest`, skill `vm-test`).
  Windows hanya untuk menyunting berkas. PHP di Windows tidak dipakai sebagai bukti.
- **Di VM** kamu hanya memakai `git` di `~/test/mbp` dan skrip tes yang disebut rencana. Perintah `docker`
  langsung, folder `~/docker/`, dan semua container atau data layanan lain di VM tidak disentuh.
- **Cakupan = rencana.** Bug atau tes gagal di luar rencana dicatat di Log eksekusi, tidak diperbaiki.
- **Rencana kurang jelas → tulis BLOCKED** di Log eksekusi beserta pertanyaannya, lalu berhenti. Tidak menebak.
- Rahasia (API key, password, token, isi `.env`) tidak pernah ditulis ke berkas, log, atau pesan commit.

## Peta skill

**Wajib**: bila sebuah tahap di tabel ini sedang dikerjakan, skill-nya dipakai sebelum mulai. Skill
tambahan hanya yang disebut rencana.

| Kapan | Skill / MCP |
|---|---|
| Awal setiap tugas | `ag-execute` |
| Setiap task berisi kode | `tdd` |
| Tes gagal tak terduga, bug | `diagnosing-bugs` (maksimal dua putaran, lalu BLOCKED) |
| Mencari kode, pemanggil, dampak | MCP `codebase-memory` |
| API pustaka (Laravel, Livewire, Tailwind) | MCP `context7` (`context7-mcp`) |
| Task berisi HTML, CSS, atau JS sisi klien | `modern-web-guidance` (dipanggil pertama) |
| Task UI | ikuti `DESIGN.md` dan rencana; `antislop-ui`, `better-*` yang disebut rencana |
| Menjalankan tes, lint, build | `ag-execute` bagian "Tes di VM", rincian di `vm-test` |

Tidak dipakai di repo ini: `design-taste-frontend` (arah visual dipegang Claude lewat `DESIGN.md`),
`interface-review`, `implement`, `implement-spec`, `to-spec`, `to-tickets`. Merancang, review akhir, merge,
deploy, kerja otonom panjang (`afk`, `chief-of-staff`), dan serah terima (`handoff`, `claude-handoff`) milik
Claude dan pemilik.

## Rujukan

Rencana yang kamu kerjakan sudah memuat konteks yang dibutuhkan task. Baca bagian lain hanya bila rencana
menunjuknya: `CLAUDE.md` (aturan proyek), `CONTEXT.md` (glosarium, bila ada), `docs/adr/` (keputusan
arsitektur).
