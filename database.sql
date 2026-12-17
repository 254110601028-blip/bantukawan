CREATE DATABASE IF NOT EXISTS db_bantukawan;
USE db_bantukawan;

-- Tabel Kampanye Donasi
CREATE TABLE kampanye (
    id_kampanye INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    deskripsi TEXT NOT NULL,
    target_dana BIGINT NOT NULL,
    dana_terkumpul BIGINT DEFAULT 0,
    batas_waktu DATE NOT NULL,
    status ENUM('Aktif', 'Selesai') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Transaksi Donasi
CREATE TABLE donasi (
    id_donasi INT AUTO_INCREMENT PRIMARY KEY,
    id_kampanye INT NOT NULL,
    nama_donatur VARCHAR(100) NOT NULL,
    nim_atau_instansi VARCHAR(50) DEFAULT '-',
    nominal BIGINT NOT NULL,
    pesan_doa TEXT,
    bukti_transfer VARCHAR(255) NOT NULL,
    status_verifikasi ENUM('Menunggu', 'Terverifikasi', 'Ditolak') DEFAULT 'Menunggu',
    tanggal_donasi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kampanye) REFERENCES kampanye(id_kampanye) ON DELETE CASCADE
);

-- Tabel Laporan Penyaluran Dana (Transparansi)
CREATE TABLE penyaluran (
    id_penyaluran INT AUTO_INCREMENT PRIMARY KEY,
    id_kampanye INT NOT NULL,
    judul_penyaluran VARCHAR(150) NOT NULL,
    nominal_disalurkan BIGINT NOT NULL,
    keterangan TEXT NOT NULL,
    tanggal_salur DATE NOT NULL,
    FOREIGN KEY (id_kampanye) REFERENCES kampanye(id_kampanye) ON DELETE CASCADE
);

-- Data Awal Contoh
INSERT INTO kampanye (judul, kategori, deskripsi, target_dana, dana_terkumpul, batas_waktu, status) VALUES
('Peduli Banjir Bandang & Longsor Wilayah Banyumas Raya', 'Bencana Alam', 'Penggalangan dana darurat oleh mahasiswa untuk kebutuhan logistik makanan siap saji, selimut, dan obat-obatan bagi warga terdampak bencana.', 15000000, 6250000, '2026-12-30', 'Aktif'),
('Bantuan Biaya Pengobatan & Rawat Inap Mahasiswa Terdampak Kecelakaan', 'Medis & Kesehatan', 'Solidaritas mahasiswa membantu meringankan biaya operasi rekan mahasiswa semester 3 yang mengalami kecelakaan lalu lintas.', 10000000, 4500000, '2026-12-25', 'Aktif'),
('Beasiswa Darurat UKT Mahasiswa Kurang Mampu', 'Pendidikan', 'Bantuan pelunasan UKT bagi mahasiswa tingkat akhir agar tetap dapat mengikuti ujian akhir semester.', 8000000, 8000000, '2026-12-15', 'Selesai');

INSERT INTO donasi (id_kampanye, nama_donatur, nim_atau_instansi, nominal, pesan_doa, bukti_transfer, status_verifikasi) VALUES
(1, 'Hamba Allah', 'Mahasiswa Informatika', 500000, 'Semoga lekas pulih dan diberi ketabahan.', 'contoh_bukti.jpg', 'Terverifikasi'),
(1, 'UKM KSR Kampus', 'Organisasi Mahasiswa', 5750000, 'Dari hasil penggalangan dana turun ke jalan.', 'contoh_bukti.jpg', 'Terverifikasi'),
(2, 'Rina Putri', '254110601099', 4500000, 'Cepat sembuh kawan, tetap semangat!', 'contoh_bukti.jpg', 'Terverifikasi');

INSERT INTO penyaluran (id_kampanye, judul_penyaluran, nominal_disalurkan, keterangan, tanggal_salur) VALUES
(1, 'Penyaluran Paket Sembako & Obat Tahap 1', 3500000, 'Diserahkan langsung ke posko pengungsian berupa 50 paket sembako dan obat-obatan dasar.', '2026-12-08');