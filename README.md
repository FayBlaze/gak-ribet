<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# Gak Ribet

## Database
```markdown
# Skema Database Final

## Ringkasan Tabel

| Tabel | Fungsi |
|---|---|
| `buildings` | Data gedung |
| `admins` | Akun admin (super atau biasa) |
| `users` | Data peminjam (NIM) |
| `rooms` | Data aula dan kelas |
| `borrowings` | Header peminjaman |
| `borrowings_detail` | Detail ruangan per peminjaman |

## Tabel `buildings`

| Kolom | Tipe | Null | Key | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Tidak | PK | Auto increment |
| uid | VARCHAR(2) | Tidak | UNIQUE | Kode gedung, contoh "12" |
| nama | VARCHAR(255) | Tidak | | |
| created_at | TIMESTAMP | Ya | | |
| updated_at | TIMESTAMP | Ya | | |

## Tabel `admins`

| Kolom | Tipe | Null | Key | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Tidak | PK | Auto increment |
| uid | VARCHAR(18) | Tidak | UNIQUE | NIP |
| nama | VARCHAR(255) | Tidak | | |
| peran | ENUM('super', 'biasa') | Tidak | | |
| buildings_id | BIGINT UNSIGNED | Ya | FK | Wajib untuk admin biasa, NULL untuk super |
| password | VARCHAR(255) | Tidak | | Hash |
| remember_token | VARCHAR(100) | Ya | | |
| created_at | TIMESTAMP | Ya | | |
| updated_at | TIMESTAMP | Ya | | |

## Tabel `users`

| Kolom | Tipe | Null | Key | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Tidak | PK | Auto increment |
| uid | VARCHAR(20) | Tidak | UNIQUE | NIM |
| nama | VARCHAR(255) | Tidak | | |
| instansi | VARCHAR(255) | Tidak | | Organisasi atau fakultas |
| created_at | TIMESTAMP | Ya | | |
| updated_at | TIMESTAMP | Ya | | |

## Tabel `rooms`

| Kolom | Tipe | Null | Key | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Tidak | PK | Auto increment |
| uid | VARCHAR(6) | Tidak | UNIQUE | Kode ruangan, 6 digit |
| buildings_id | BIGINT UNSIGNED | Tidak | FK | |
| nama | VARCHAR(255) | Tidak | | |
| jenis | ENUM('aula', 'kelas') | Tidak | | |
| kapasitas | INT UNSIGNED | Tidak | | |
| sound | BOOLEAN | Tidak | | Default false |
| projector | BOOLEAN | Tidak | | Default false |
| videotron | BOOLEAN | Tidak | | Default false |
| perlu_validasi | BOOLEAN | Tidak | | Hanya relevan untuk aula, default false |
| status | ENUM('tersedia', 'maintenance') | Tidak | | Berlaku untuk aula dan kelas, default 'tersedia' |
| foto | VARCHAR(255) | Ya | | |
| created_at | TIMESTAMP | Ya | | |
| updated_at | TIMESTAMP | Ya | | |
| deleted_at | TIMESTAMP | Ya | | Soft delete |

## Tabel `borrowings`

| Kolom | Tipe | Null | Key | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Tidak | PK | Auto increment |
| kode | VARCHAR(20) | Tidak | UNIQUE | Kode peminjaman |
| jenis | ENUM('aula', 'kelas') | Tidak | | |
| users_id | BIGINT UNSIGNED | Tidak | FK | |
| admins_id | BIGINT UNSIGNED | Tidak | FK | |
| keperluan | VARCHAR(255) | Tidak | | |
| created_at | TIMESTAMP | Ya | | |
| updated_at | TIMESTAMP | Ya | | |
| deleted_at | TIMESTAMP | Ya | | Soft delete |

## Tabel `borrowings_detail`

| Kolom | Tipe | Null | Key | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Tidak | PK | Auto increment |
| borrowings_id | BIGINT UNSIGNED | Tidak | FK | |
| rooms_id | BIGINT UNSIGNED | Tidak | FK | |
| tanggal | DATE | Ya | | Kelas |
| jam_mulai | TIME | Ya | | Kelas |
| jam_selesai | TIME | Ya | | Kelas |
| tanggal_mulai | DATE | Ya | | Aula |
| tanggal_selesai | DATE | Ya | | Aula |
| validasi | BOOLEAN | Tidak | | Default false |
| created_at | TIMESTAMP | Ya | | |
| updated_at | TIMESTAMP | Ya | | |
| deleted_at | TIMESTAMP | Ya | | Soft delete |

## Relasi Antar Tabel

```
buildings ──1:N──> admins
buildings ──1:N──> rooms
users ──1:N──> borrowings
admins ──1:N──> borrowings
borrowings ──1:N──> borrowings_detail
rooms ──1:N──> borrowings_detail
```

## Status Ruangan (Dihitung, Tidak Disimpan)

| Kondisi | Aula | Kelas |
|---|---|---|
| `status` = maintenance | Tidak bisa dipesan | Tidak bisa dipesan |
| Ada detail aktif pada tanggal hari ini | Dipakai | Dihitung per jam |
| Selain di atas | Tersedia | Tersedia |
```