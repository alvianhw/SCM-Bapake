-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               4.1.7-log - Source distribution
-- Server OS:                    Win95/Win98
-- HeidiSQL Version:             12.11.0.7065
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for toko_1_3
CREATE DATABASE IF NOT EXISTS `toko_1_3` /*!40100 DEFAULT CHARACTER SET latin1 */;
USE `toko_1_3`;

-- Dumping structure for table toko_1_3.barang
CREATE TABLE IF NOT EXISTS `barang` (
  `kode` varchar(25) NOT NULL default '',
  `nama` varchar(100) default NULL,
  `kategori` varchar(50) default NULL,
  `golongan` varchar(50) default NULL,
  `kelas_abc` char(1) default NULL COMMENT 'Klasifikasi ABC (A, B, C)',
  `subgolongan1` varchar(50) default NULL,
  `subgolongan2` varchar(50) default NULL,
  `satuanbeli` varchar(25) default 'PCS',
  `satuan` varchar(25) default 'PCS',
  `satuan2` varchar(25) default NULL,
  `satuan3` varchar(25) default NULL,
  `satuan4` varchar(25) default NULL,
  `isi` decimal(15,2) default '1.00',
  `isi2` decimal(15,2) default '1.00',
  `isi3` decimal(15,2) default '1.00',
  `isi4` decimal(15,2) default '1.00',
  `elektrik` varchar(5) default 'False',
  `sn` varchar(5) default 'False',
  `master` varchar(15) default NULL,
  `tr_saldo` varchar(5) default 'False',
  `nol_price` varchar(5) default 'False',
  `nol_price_diskon` varchar(5) default 'False',
  `toko` decimal(15,2) default '0.00',
  `gudang` decimal(15,2) default '0.00',
  `hpp` decimal(15,2) default '0.00',
  `harga_toko` decimal(15,2) default '0.00',
  `harga_toko2` decimal(15,2) default '0.00',
  `harga_toko3` decimal(15,2) default '0.00',
  `harga_toko4` decimal(15,2) default '0.00',
  `harga_partai` decimal(15,2) default '0.00',
  `harga_partai2` decimal(15,2) default '0.00',
  `harga_partai3` decimal(15,2) default '0.00',
  `harga_partai4` decimal(15,2) default '0.00',
  `harga_cabang` decimal(15,2) default '0.00',
  `harga_cabang2` decimal(15,2) default '0.00',
  `harga_cabang3` decimal(15,2) default '0.00',
  `harga_cabang4` decimal(15,2) default '0.00',
  `diskon` decimal(10,2) default '0.00',
  `point` decimal(10,2) default '0.00',
  `point_m` decimal(10,2) default '0.00',
  `jenis` varchar(25) default 'BARANG',
  `sinkron` varchar(5) default 'False',
  `stokmin` decimal(15,2) default '0.00',
  `stokmax` decimal(15,2) default '0.00',
  `warningstok` decimal(15,2) default '0.00',
  `jenis_point` varchar(10) default 'Standart',
  `point_k1` decimal(10,2) default '0.00',
  `point_k2` decimal(10,2) default '0.00',
  `gambar` varchar(200) default NULL,
  `harga_karyawan` decimal(15,2) default '0.00',
  `harga_member` decimal(15,2) default '0.00',
  `ukuran` varchar(15) default NULL,
  `supplier` varchar(15) default NULL,
  `pajak` varchar(15) default NULL,
  `kode_barcode` varchar(25) default NULL,
  `kode_barcode2` varchar(25) default NULL,
  `kode_barcode3` varchar(25) default NULL,
  `kode_barcode4` varchar(25) default NULL,
  `diskon2` decimal(15,2) default '0.00',
  `gambar2` varchar(200) default NULL,
  `margin_toko` decimal(3,2) default '0.00',
  `margin_toko2` decimal(15,2) default '0.00',
  `margin_toko3` decimal(15,2) default '0.00',
  `margin_toko4` decimal(15,2) default '0.00',
  `margin_partai` decimal(3,2) default '0.00',
  `margin_partai2` decimal(15,2) default '0.00',
  `margin_partai3` decimal(15,2) default '0.00',
  `margin_partai4` decimal(15,2) default '0.00',
  `margin_cabang` decimal(3,2) default '0.00',
  `margin_cabang2` decimal(15,2) default '0.00',
  `margin_cabang3` decimal(15,2) default '0.00',
  `margin_cabang4` decimal(15,2) default '0.00',
  `tgl_terakhir` date default NULL,
  `tampil` char(1) default '0',
  `diskon_beli` varchar(15) default '0',
  `warna` varchar(25) default NULL,
  `sudah_ppn` varchar(5) default 'False',
  `nilaippn` decimal(15,2) default '0.00',
  `expired` date default NULL,
  `ket` varchar(200) default NULL,
  `ada_expired_date` varchar(5) default 'False',
  `paket` varchar(5) default 'False',
  `diskon_toko` varchar(15) default '0',
  `diskon_partai` varchar(15) default '0',
  `diskon_cabang` varchar(15) default '0',
  `komisi_spg` varchar(5) default 'True',
  `lokasi` varchar(25) default NULL,
  `merk` varchar(15) default NULL,
  `cek` varchar(5) default 'False',
  `tipe_disc_member` varchar(15) default NULL,
  `jum_diskon_member` decimal(15,2) default '0.00',
  `jum_komisi_sales` decimal(15,2) default '0.00',
  `harga_terakhir` decimal(15,2) default '0.00',
  `keterangan_foto` varchar(35) default NULL,
  `nama2` varchar(50) default NULL,
  `nama3` varchar(50) default NULL,
  `nama4` varchar(50) default NULL,
  `toko_rusak` decimal(15,2) default '0.00',
  `gudang_rusak` decimal(15,2) default '0.00',
  `stokmin_gudang` decimal(15,2) default '0.00',
  `stokmax_gudang` decimal(15,2) default '0.00',
  `sisa_average` decimal(15,2) default '0.00',
  `harga_lain` decimal(15,2) default '0.00',
  `harga_lain2` decimal(15,2) default '0.00',
  `harga_lain3` decimal(15,2) default '0.00',
  `margin_lain` decimal(15,2) default '0.00',
  `margin_lain2` decimal(15,2) default '0.00',
  `margin_lain3` decimal(15,2) default '0.00',
  `margin_lain4` decimal(15,2) default '0.00',
  `harga_lain4` decimal(15,2) default '0.00',
  `diskon_lain` decimal(15,2) default '0.00',
  `stok_by_ukuran_warna` varchar(5) default 'False',
  `ket_tambahan` text,
  `item_description` text,
  `tampil_diwebsite` varchar(5) default 'False',
  `format_sms` varchar(35) default NULL,
  `no_hp_server` varchar(20) default NULL,
  `master_elektrik` varchar(25) default NULL,
  `input_awal_dari_pembelian` varchar(25) default '--',
  `pending_do` decimal(15,2) default '-1.00',
  `toko2` decimal(15,2) default '0.00',
  `toko3` decimal(15,2) default '0.00',
  `toko4` decimal(15,2) default '0.00',
  `toko5` decimal(15,2) default '0.00',
  `resep_persen` decimal(15,2) default '0.00',
  `resep_rupiah` decimal(15,2) default '0.00',
  `tuslah` decimal(15,2) default '0.00',
  `toko6` decimal(15,2) default '0.00',
  `toko7` decimal(15,2) default '0.00',
  `toko8` decimal(15,2) default '0.00',
  `toko9` decimal(15,2) default '0.00',
  `toko10` decimal(15,2) default '0.00',
  `toko11` decimal(15,2) default '0.00',
  `toko12` decimal(15,2) default '0.00',
  `toko13` decimal(15,2) default '0.00',
  `toko14` decimal(15,2) default '0.00',
  `toko15` decimal(15,2) default '0.00',
  `shu_koperasi` decimal(15,2) default '0.00',
  `shu_anggota` decimal(15,2) default '0.00',
  `barcode5` varchar(25) default NULL,
  `barcode6` varchar(25) default NULL,
  `barcode7` varchar(25) default NULL,
  `barcode8` varchar(25) default NULL,
  `barcode9` varchar(25) default NULL,
  `barcode10` varchar(25) default NULL,
  `barcode11` varchar(25) default NULL,
  `barcode12` varchar(25) default NULL,
  `barcode13` varchar(25) default NULL,
  `barcode14` varchar(25) default NULL,
  PRIMARY KEY  (`kode`),
  KEY `kode_barcode` (`kode_barcode`),
  KEY `kode_barcode2` (`kode_barcode2`),
  KEY `kode_barcode3` (`kode_barcode3`),
  KEY `kode_barcode4` (`kode_barcode4`),
  KEY `kategori` (`kategori`),
  KEY `supplier` (`supplier`),
  KEY `golongan` (`golongan`),
  KEY `jenis` (`jenis`),
  KEY `pending_do` (`pending_do`),
  KEY `barcode5` (`barcode5`),
  KEY `barcode6` (`barcode6`),
  KEY `barcode7` (`barcode7`),
  KEY `barcode8` (`barcode8`),
  KEY `barcode9` (`barcode9`),
  KEY `idx_barang_nama_kode` (`nama`,`kode`),
  KEY `idx_barang_jenis_nama_kode` (`jenis`,`nama`,`kode`),
  KEY `idx_kelas_abc` (`kelas_abc`),
  KEY `idx_kpi_dashboard` (`hpp`,`toko`,`gudang`),
  KEY `idx_stok_habis` (`toko`,`gudang`),
  KEY `idx_hpp` (`hpp`),
  FULLTEXT KEY `nama` (`nama`),
  FULLTEXT KEY `ket` (`ket`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.biaya
CREATE TABLE IF NOT EXISTS `biaya` (
  `kode` varchar(15) NOT NULL default '',
  `nama` varchar(25) default NULL,
  `saldo` decimal(10,2) default '0.00',
  PRIMARY KEY  (`kode`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.itemkoreksi
CREATE TABLE IF NOT EXISTS `itemkoreksi` (
  `kode` varchar(25) default NULL,
  `kode_barang` varchar(25) default NULL,
  `nama_barang` varchar(50) default NULL,
  `satuan` varchar(15) default NULL,
  `stok_lalu` decimal(15,2) default NULL,
  `stok_kini` decimal(15,2) default '0.00',
  `alasan` varchar(25) default NULL,
  `selisih` decimal(15,2) default '0.00',
  `hpp` decimal(15,2) default '0.00',
  KEY `kode` (`kode`),
  KEY `kode_barang` (`kode_barang`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.itempembelian
CREATE TABLE IF NOT EXISTS `itempembelian` (
  `kode` varchar(25) default NULL,
  `kode_barang` varchar(25) default NULL,
  `nama_barang` varchar(100) default NULL,
  `satuan` varchar(25) default NULL,
  `qty` decimal(15,2) default '0.00',
  `harga_beli` decimal(15,2) default '0.00',
  `harga_toko` decimal(15,2) default '0.00',
  `harga_cabang` decimal(15,2) default '0.00',
  `harga_partai` decimal(15,2) default '0.00',
  `subtotal` decimal(15,2) default '0.00',
  `isi` decimal(15,2) default '1.00',
  `qty_terima` decimal(15,2) default '0.00',
  `diskon` varchar(15) default '0',
  `expired` date default NULL,
  `diskon_toko` varchar(15) default '0',
  `diskon_partai` varchar(15) default '0',
  `diskon_cabang` varchar(15) default '0',
  `nourut` tinyint(4) default NULL,
  `harga_setelah_diskon` decimal(15,2) default '0.00',
  `stok_by_ukuran_warna` varchar(5) default 'False',
  `ukuran` varchar(25) default NULL,
  `warna` varchar(25) default NULL,
  `master_elektrik` varchar(25) default NULL,
  `no_timbang` varchar(25) default NULL,
  `kualitas_buah` varchar(25) default NULL,
  `no_plat` varchar(25) default NULL,
  `pengemudi` int(11) default NULL,
  `bruto` decimal(15,2) default '0.00',
  `tare` decimal(15,2) default '0.00',
  `sortirasi` decimal(15,2) default '0.00',
  `sortirasi_rp` decimal(15,2) default '0.00',
  `netto` decimal(15,2) default '0.00',
  `ket_harga` varchar(25) default NULL,
  `biaya_angkut` decimal(15,2) default '0.00',
  `biaya_panen` decimal(15,2) default '0.00',
  `ongkos_bongkar` decimal(15,2) default '0.00',
  `ongkos_bongkar_rp` decimal(15,2) default '0.00',
  `penerima` varchar(25) default NULL,
  KEY `kode` (`kode`),
  KEY `kode_barang` (`kode_barang`),
  KEY `idx_itempembelian_kode_barang` (`kode_barang`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.itempenjualan
CREATE TABLE IF NOT EXISTS `itempenjualan` (
  `nourut` tinyint(4) default '0',
  `kode` varchar(25) default NULL,
  `kode_barang` varchar(25) default NULL,
  `kd_barang_paket` varchar(25) default NULL,
  `nama_barang` varchar(100) default NULL,
  `satuan` varchar(25) default NULL,
  `qty` decimal(15,3) default '0.000',
  `harga` decimal(15,2) default '0.00',
  `diskon` varchar(15) default '0',
  `subtotal` decimal(15,2) default '0.00',
  `point` varchar(5) default NULL,
  `point_m` decimal(15,2) default '0.00',
  `barang_tambahan` varchar(5) default 'False',
  `ket_detail` varchar(15) default NULL,
  `saldo` decimal(15,2) default NULL,
  `hpp` decimal(15,2) default '0.00',
  `satuanbeli` varchar(5) default 'KECIL',
  `isi` decimal(15,2) default '1.00',
  `qty_terima` decimal(15,2) default '0.00',
  `ppn` varchar(5) default 'False',
  `diskon_rupiah` decimal(15,2) default '0.00',
  `jumlah_ppn` decimal(15,2) default '0.00',
  `no_po` varchar(25) default NULL,
  `expired` date default '0000-00-00',
  `komisi_spg` varchar(5) default 'False',
  `posting` tinyint(3) default '-1',
  `detail_deb_cc` decimal(15,6) default '0.000000',
  `detail_disc_global` decimal(15,6) default '0.000000',
  `detail_tax` decimal(15,6) default '0.000000',
  `komisi_sales` decimal(15,2) default '0.00',
  `lokasistok` varchar(25) default NULL,
  `stok_by_ukuran_warna` varchar(5) default 'False',
  `ukuran` varchar(25) default NULL,
  `warna` varchar(25) default NULL,
  `detail_ongkir` decimal(15,2) default '0.00',
  `master_elektrik` varchar(25) default NULL,
  `resep` decimal(15,2) default '0.00',
  `tuslah` decimal(15,2) default '0.00',
  `dpp_satuan` decimal(15,2) default '0.00',
  `dpp_subtotal` decimal(15,2) default '0.00',
  `ppn_satuan` decimal(15,2) default '0.00',
  `ppn_subtotal` decimal(15,2) default '0.00',
  `shu_koperasi` decimal(15,2) default '0.00',
  `shu_anggota` decimal(15,2) default '0.00',
  KEY `kode` (`kode`),
  KEY `kode_barang` (`kode_barang`),
  KEY `idx_barang_kode` (`kode_barang`,`kode`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.kategori
CREATE TABLE IF NOT EXISTS `kategori` (
  `kode` varchar(50) NOT NULL default '',
  `point_member` varchar(5) default 'True',
  `diskon_global_persentase` decimal(15,2) default '0.00',
  `description` varchar(200) default NULL,
  `title` varchar(200) default NULL,
  PRIMARY KEY  (`kode`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.koreksi
CREATE TABLE IF NOT EXISTS `koreksi` (
  `kode` varchar(25) NOT NULL default '',
  `tanggal` date default NULL,
  `jumlah` decimal(15,2) default '0.00',
  `operator` varchar(25) default NULL,
  `lokasistok` varchar(10) default 'TOKO',
  `jenis` varchar(25) default 'KOREKSI STOK',
  PRIMARY KEY  (`kode`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.labarugi
CREATE TABLE IF NOT EXISTS `labarugi` (
  `tanggal` date default NULL,
  `kode` varchar(25) default NULL,
  `kode_barang` varchar(15) default NULL,
  `nama_barang` varchar(100) default NULL,
  `penjualan` decimal(15,2) default '0.00',
  `hpp` decimal(15,2) default '0.00',
  `diskon` decimal(15,2) default '0.00',
  `labarugi` decimal(15,2) default '0.00',
  `operator` varchar(25) default NULL,
  `keterangan` varchar(35) default NULL,
  `jt` decimal(5,2) default '0.00',
  `pelanggan` varchar(50) default NULL,
  `nama_pelanggan` varchar(50) default NULL,
  KEY `kode` (`kode`),
  KEY `tanggal` (`tanggal`),
  KEY `kode_barang` (`kode_barang`),
  KEY `pelanggan` (`pelanggan`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.log_opname
CREATE TABLE IF NOT EXISTS `log_opname` (
  `id_log` int(11) NOT NULL auto_increment,
  `sesi_opname_id` varchar(50) default NULL COMMENT 'ID unik untuk sesi opname',
  `tanggal_cek` timestamp NOT NULL default CURRENT_TIMESTAMP,
  `id_user_cek` int(11) default NULL,
  `username_cek` varchar(50) default NULL,
  `kode_barang` varchar(255) NOT NULL default '',
  `nama_barang` varchar(255) default NULL,
  `satuan` varchar(50) default NULL,
  `lokasi_cek` varchar(10) default NULL COMMENT 'Lokasi stok (Toko/Gudang)',
  `stok_db` int(11) default '0',
  `stok_lapangan` int(11) default '0',
  `selisih` int(11) default '0',
  PRIMARY KEY  (`id_log`),
  KEY `idx_sesi` (`sesi_opname_id`),
  KEY `idx_tanggal` (`tanggal_cek`),
  KEY `idx_barang` (`kode_barang`),
  KEY `idx_user_tanggal` (`id_user_cek`,`tanggal_cek`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.log_penyesuaian_stok
CREATE TABLE IF NOT EXISTS `log_penyesuaian_stok` (
  `id_penyesuaian` int(11) NOT NULL auto_increment,
  `waktu_penyesuaian` timestamp NOT NULL default CURRENT_TIMESTAMP,
  `id_admin` int(11) default NULL,
  `username_admin` varchar(50) default NULL,
  `kode_barang` varchar(255) NOT NULL default '',
  `lokasi_disesuaikan` varchar(10) default NULL COMMENT 'toko/gudang',
  `stok_sebelum` int(11) default NULL COMMENT 'Stok di tabel barang SEBELUM diubah',
  `stok_sesudah` int(11) default NULL COMMENT 'Stok di tabel barang SESUDAH diubah (hasil opname)',
  `id_log_opname_ref` int(11) default NULL COMMENT 'ID log opname yg jadi referensi',
  `kode_koreksi_ref` varchar(25) default NULL COMMENT 'Kode KS-DDMMYYNNN yg digenerate',
  PRIMARY KEY  (`id_penyesuaian`),
  KEY `idx_admin` (`id_admin`),
  KEY `idx_barang_penyesuaian` (`kode_barang`),
  KEY `idx_waktu_penyesuaian` (`waktu_penyesuaian`),
  KEY `idx_log_opname` (`id_log_opname_ref`),
  KEY `idx_kode_koreksi` (`kode_koreksi_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.pembelian
CREATE TABLE IF NOT EXISTS `pembelian` (
  `kode` varchar(25) NOT NULL default '',
  `tanggal` date default NULL,
  `supplier` varchar(15) default NULL,
  `kode_kas` varchar(15) default NULL,
  `keterangan` varchar(50) default NULL,
  `diskon` decimal(15,2) default '0.00',
  `tax` decimal(15,2) default '0.00',
  `jumlah` decimal(15,2) default '0.00',
  `operator` varchar(15) default NULL,
  `jt` decimal(15,2) default '0.00',
  `lunas` varchar(5) default NULL,
  `visa` varchar(15) default NULL,
  `nomor_visa` varchar(25) default NULL,
  `nama_visa` varchar(25) default NULL,
  `hutang` decimal(15,2) default '0.00',
  `po` varchar(5) default 'False',
  `receive` varchar(5) default 'True',
  `jasakirim` varchar(50) default NULL,
  `biayakirim` decimal(15,2) default '0.00',
  `lokasistok` varchar(10) default 'toko',
  `pr` varchar(25) default NULL,
  `kode_deposit_giro` varchar(15) default NULL,
  `count_dep_giro` decimal(15,2) default '0.00',
  `kekurangan_deposit` decimal(15,2) default '0.00',
  `penggunaan_deposit` decimal(15,2) default '0.00',
  `kekurangan_sdh_dibayar` varchar(5) default 'False',
  `jum_tax` decimal(15,2) default '0.00',
  `jenis` varchar(25) default 'PEMBELIAN BARANG',
  `hutang_ke` varchar(25) default 'supplier',
  PRIMARY KEY  (`kode`),
  KEY `tanggal` (`tanggal`),
  KEY `supplier` (`supplier`),
  KEY `kode_kas` (`kode_kas`),
  KEY `idx_pembelian_supplier` (`supplier`),
  KEY `idx_pembelian_tanggal` (`tanggal`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.penjualan
CREATE TABLE IF NOT EXISTS `penjualan` (
  `kode` varchar(25) NOT NULL default '',
  `tanggal` date default NULL,
  `pelanggan` varchar(200) default '--',
  `nama_pelanggan` varchar(50) default 'Tanpa Nama',
  `alamat_pelanggan` varchar(200) default 'Tanpa Alamat',
  `member` varchar(5) default 'False',
  `kode_kas` varchar(15) default NULL,
  `keterangan` varchar(50) default NULL,
  `angsuran` int(11) default '0',
  `subtotal` decimal(15,2) default '0.00',
  `diskon` varchar(25) default '0',
  `diskon_rupiah` decimal(15,2) default '0.00',
  `tax` varchar(25) default '0',
  `tax_rupiah` decimal(15,2) default '0.00',
  `jumlah` decimal(15,2) default '0.00',
  `bayar` decimal(15,2) default '0.00',
  `kembali` decimal(15,2) default '0.00',
  `operator` varchar(50) default NULL,
  `point_penjualan` decimal(15,2) default '0.00',
  `jt` decimal(15,2) default '0.00',
  `lunas` varchar(5) default NULL,
  `visa` varchar(15) default NULL,
  `nomor_visa` varchar(25) default NULL,
  `nama_visa` varchar(25) default NULL,
  `jenis` varchar(25) default NULL,
  `piutang` decimal(15,2) default '0.00',
  `po` varchar(5) default 'False',
  `receive` varchar(5) default 'False',
  `jasakirim` varchar(50) default NULL,
  `biayakirim` decimal(15,2) default '0.00',
  `pelanggan_visa` varchar(25) default NULL,
  `kasir` varchar(25) default NULL,
  `tahan` varchar(5) default 'False',
  `status` varchar(25) default 'BELUM DIKIRIM',
  `spg` varchar(25) default NULL,
  `jam` time default NULL,
  `pembulatan` decimal(15,2) default '0.00',
  `status_pengiriman` varchar(15) default 'PENDING',
  `card` decimal(15,2) default '0.00',
  `card_rupiah` decimal(15,2) default '0.00',
  `cashout` decimal(15,2) default '0.00',
  `sales` varchar(25) default NULL,
  `shif` varchar(4) default '1',
  `pr` varchar(25) default 'BEBAS',
  `dicetak` varchar(5) default 'True',
  `hrg_termasuk_pajak` varchar(5) default 'False',
  `no_faktur_pajak` varchar(50) default NULL,
  `pajak_jumhrgjual` decimal(15,2) default '0.00',
  `pajak_jumpotongan` decimal(15,2) default '0.00',
  `pajak_totdpp` decimal(15,2) default '0.00',
  `pajak_jumpajak` decimal(15,2) default '0.00',
  `trx_vcr` varchar(5) default 'False',
  `kd_vcr` varchar(50) default NULL,
  `jum_vcr` decimal(15,2) default '0.00',
  `bayar_instansi_kode` varchar(50) default NULL,
  `bayar_instansi_sejumlah` decimal(15,2) default '0.00',
  `kode_pemasukan` varchar(25) default NULL,
  `bunga_angs_rp` decimal(15,2) default '0.00',
  `bunga_angs` decimal(15,2) default '0.00',
  `masuk_tabungan` decimal(15,2) default '0.00',
  `agen` varchar(50) default NULL,
  `tabungan_otomatis_plggn` decimal(15,2) default '0.00',
  `tanggal_kirim` date default NULL,
  `jam_kirim` time default NULL,
  `no_resi_pengiriman` varchar(100) default NULL,
  `keterangan_pengiriman` text,
  `alamat_pengiriman` text,
  `telp_pelanggan` varchar(50) default NULL,
  `card_kode_kas` varchar(35) default NULL,
  `nama_toko` varchar(50) default NULL,
  `maintenance_sd` date default NULL,
  `ket_tambahan` text,
  `labelsid` varchar(5) default 'True',
  `fitur_giro` varchar(5) default 'False',
  `alamat_pelanggan2` varchar(200) default 'False',
  `alamat_pelanggan3` varchar(200) default 'False',
  `alamat_toko` text,
  `kota` varchar(50) default NULL,
  `komisi_sales` decimal(15,2) default '0.00',
  PRIMARY KEY  (`kode`),
  KEY `pelanggan` (`pelanggan`),
  KEY `tanggal` (`tanggal`),
  KEY `kode_kas` (`kode_kas`),
  KEY `jumlah` (`jumlah`),
  KEY `pembulatan` (`pembulatan`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

-- Dumping structure for table toko_1_3.supplier
CREATE TABLE IF NOT EXISTS `supplier` (
  `kode` varchar(25) NOT NULL default '',
  `nama` varchar(50) default NULL,
  `alamat` varchar(200) default NULL,
  `saldo_piutang` decimal(15,2) default '0.00',
  `tgl_saldo` date default NULL,
  `nomor` varchar(50) default NULL,
  `telp` varchar(25) default NULL,
  `fax` varchar(25) default NULL,
  `email` varchar(50) default NULL,
  `no_npwp` varchar(50) default NULL,
  `tampil` varchar(5) default 'False',
  `kdgrouphrg` varchar(25) default NULL,
  `kota` varchar(50) default NULL,
  `alamat2` varchar(200) default NULL,
  `contact` varchar(50) default NULL,
  `saldo_deposit` decimal(15,2) default '0.00',
  PRIMARY KEY  (`kode`),
  KEY `kdgrouphrg` (`kdgrouphrg`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Data exporting was unselected.

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
