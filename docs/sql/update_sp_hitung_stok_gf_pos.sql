-- =====================================================================
-- UPDATE SP HITUNG STOK -> setara dengan gf_pos_new  (dibuat 2026-12-22)
-- Gabungan dari 4 file:
--   index_tanggal_hitung_stok.sql
--   sp_hitung_stok_masuk_by_barang_harga_mutasi.sql
--   sp_hitung_stok_by_barang_cepat.sql
--   sp_get_data_by_closing_order_cepat.sql
--
-- Sebelum menjalankan:
--   1. BACKUP database dulu.
--   2. Pastikan database di bawah benar (default: gf_pos).
--   3. Rollback: jalankan sp_hitung_stok_masuk_by_barang_ASLI.sql,
--      sp_hitung_stok_by_barang_ASLI.sql, sp_get_data_by_closing_order_ASLI.sql
--      (index boleh dibiarkan, tidak mengubah hasil).
-- Catatan: ini hanya mengganti SP/index. Data stok yang sudah tersimpan
-- baru berubah setelah stok dihitung ulang.
-- =====================================================================
USE [gf_pos]
GO

PRINT '1/4 Index tanggal (mempercepat hitung stok)'
GO
-- ---------- index_tanggal_hitung_stok.sql ----------
-- Index tanggal untuk tabel sumber stok: SP hitung stok mencari transaksi per tanggal, sedangkan index lama dimulai dari kode (jadi harus scan seluruh tabel)
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IX_mutasi_tgl' AND object_id = OBJECT_ID('mutasi'))
	CREATE NONCLUSTERED INDEX IX_mutasi_tgl ON mutasi (tgl_mutasi) INCLUDE (tujuan, asal, g_status)
GO
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IX_terima_tgl' AND object_id = OBJECT_ID('terima'))
	CREATE NONCLUSTERED INDEX IX_terima_tgl ON terima (tgl_terima) INCLUDE (gudang_kode)
GO
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IX_stok_opname_tgl' AND object_id = OBJECT_ID('stok_opname'))
	CREATE NONCLUSTERED INDEX IX_stok_opname_tgl ON stok_opname (tanggal) INCLUDE (gudang_kode)
GO
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IX_adjin_tgl' AND object_id = OBJECT_ID('adjin'))
	CREATE NONCLUSTERED INDEX IX_adjin_tgl ON adjin (tgl_adjin) INCLUDE (gudang_kode)
GO
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IX_adjout_tgl' AND object_id = OBJECT_ID('adjout'))
	CREATE NONCLUSTERED INDEX IX_adjout_tgl ON adjout (tgl_adjout) INCLUDE (gudang_kode)
GO
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IX_closing_order_tgl' AND object_id = OBJECT_ID('closing_order'))
	CREATE NONCLUSTERED INDEX IX_closing_order_tgl ON closing_order (tanggal) INCLUDE (branch_kode)
GO
-- Index untuk pencarian layer stok per item pada satu header (pengurangan FIFO, hapus, hitung ulang)
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IX_stok_header_item' AND object_id = OBJECT_ID('stok'))
	CREATE NONCLUSTERED INDEX IX_stok_header_item ON stok (id_header, item_kode) INCLUDE (sisa_stok)
GO

PRINT '2/4 sp_hitung_stok_masuk_by_barang (harga mutasi dari gudang ASAL) - mengubah HASIL'
GO
-- ---------- sp_hitung_stok_masuk_by_barang_harga_mutasi.sql ----------
ALTER PROCEDURE [dbo].[sp_hitung_stok_masuk_by_barang] @barang varchar(10), @tgl_transaksi date, @gudang varchar(10), @id_stok_tanggal int
AS 
SET NOCOUNT ON 
SET ANSI_WARNINGS OFF

--DECLARE @id_stok_tanggal int
DECLARE @tot_jumlah decimal(15, 2) = 0, @tot_harga decimal(15, 2) = 0
DECLARE @harga_rata decimal(10, 2) = 0
DECLARE @stk_kode varchar(10), @stk_gudang varchar(10), @stk_tanggal date, @stk_item_kode varchar(10), @stk_jumlah decimal(15, 2), @stk_sisa_stok decimal(15, 2), @stk_harga decimal(10, 2), @stk_total_harga_rata decimal(15, 2), @stk_tbl_name varchar(100)

declare @d_stok table (
	kode varchar(10),
	gudang varchar(10),
	tanggal date,
	item_kode varchar(10),
	jumlah decimal(15, 2),
	sisa_stok decimal(15, 2),
	harga decimal(10, 2),
	total_harga_rata decimal(15, 2),
	tbl_name varchar(100)
)

-- BARANG MASUK --
-- Satu item: pakai filter item langsung (tanpa OR 'all') supaya index bisa dipakai; mode 'all' tetap memakai kueri aslinya
IF ( @barang like 'all' )
BEGIN
insert into @d_stok
select kode, gudang, tanggal, item_kode, jumlah, sisa_stok, harga, total_harga_rata, tbl_name from
(
	-- STOK TANGGAL SEBELUM --
	select * from
	(
		select 
			s.kode_trans as kode, 
			s.gudang_kode as gudang, 
			s.tanggal as tanggal, 
			s.item_kode,
			s.jumlah as jumlah,
			s.sisa_stok as sisa_stok,
			s.harga_beli as harga,
			(s.sisa_stok * isnull(sh.harga, 0)) as total_harga_rata,
			s.tbl_name as tbl_name,
			1 as urut
		from stok s
		right join
			(select * from stok_tanggal where gudang_kode = @gudang and tanggal = FORMAT(DATEADD(day,-1, @tgl_transaksi), 'yyyy-MM-dd')) st
			on
				s.id_header = st.id
		left join
			stok_harga sh
			on
				st.id = sh.id_header and
				s.item_kode = sh.item_kode
		where
			/*
			s.id_header in (
				select top 1 id from stok_tanggal where gudang_kode = @gudang and tanggal = FORMAT(DATEADD(day,-1, @tgl_transaksi), 'yyyy-MM-dd')
			) and
			*/
			(s.item_kode = @barang or @barang like 'all') and
			s.sisa_stok > 0
	) d_stok
	WHERE
		NOT EXISTS(
			select so.* from stok_opname_det sod 
			right join
				(
					select max(id) as id, tanggal, gudang_kode from stok_opname where tanggal = @tgl_transaksi and gudang_kode = @gudang group by tanggal, gudang_kode
				) so
				on
					sod.id_header = so.id
			where
				(sod.item_kode = @barang or @barang like 'all') and
				(sod.jumlah > 0 or sod.harga > 0)
		)
	-- END - STOK TANGGAL SEBELUM --
		
	union all
	
	-- STOK OPNAME --
	select
		so.kode_stok_opname as kode, 
		so.gudang_kode as gudang, 
		so.tanggal as tanggal, 
		sod.item_kode, 
		(sod.jumlah * sod.pengali) as jumlah,
		(sod.jumlah * sod.pengali) as sisa_stok,
		CASE
			WHEN sod.harga > 0 and sod.pengali > 0 THEN
				(sod.harga / sod.pengali)
			ELSE
				0
		END as harga,
		(sod.jumlah * sod.harga) as total_harga_rata,
		'stok_opname' as tbl_name,
		1 as urut
	from stok_opname_det sod 
	right join
		(
			select so1.* from stok_opname so1
			right join
				(select max(id) as id, tanggal, gudang_kode from stok_opname where tanggal = @tgl_transaksi and gudang_kode = @gudang group by tanggal, gudang_kode) so2
				on
					so1.id = so2.id
		) so
		on
			sod.id_header = so.id
	where
		(sod.item_kode = @barang or @barang like 'all') and
		(sod.jumlah > 0 or sod.harga > 0)
	-- END - STOK OPNAME --
		
	union all
	
	-- TERIMA --
	select
		t.kode_terima as kode, 
		t.gudang_kode as gudang, 
		t.tgl_terima as tanggal, 
		ti.item_kode,
		sum(ti.jumlah_terima * ti.pengali) as jumlah,
		sum(ti.jumlah_terima * ti.pengali) as sisa_stok,
		CASE
			WHEN sum(ti.jumlah_terima * ti.harga) > 0 and sum(ti.jumlah_terima * ti.pengali) > 0 THEN
				(sum(ti.jumlah_terima * ti.harga) / sum(ti.jumlah_terima * ti.pengali))
			ELSE
				0
		END as harga,
		sum(ti.jumlah_terima * ti.harga) as total_harga_rata,
		'terima' as tbl_name,
		2 as urut
	from terima_item ti
	right join
		(
			select
				t.kode_terima, 
				t.gudang_kode, 
				t.tgl_terima
			from terima t
			where
				t.gudang_kode = @gudang and
				t.tgl_terima = @tgl_transaksi
		) t
		on
			ti.terima_kode = t.kode_terima
	where
		ti.item_kode = @barang or @barang like 'all'
	group by
		t.kode_terima, 
		t.gudang_kode, 
		t.tgl_terima, 
		ti.item_kode
	-- END - TERIMA --
	
	union all
	
	-- MUTASI --
	select
		m.kode_mutasi as kode, 
		m.tujuan as gudang, 
		m.tgl_mutasi as tanggal, 
		mi.item_kode,
		sum(mi.jumlah * mi.pengali) as jumlah,
		sum(mi.jumlah * mi.pengali) as sisa_stok,
		isnull(sa.harga, sh.harga) as harga,
		(sum(mi.jumlah * mi.pengali) * isnull(sa.harga, sh.harga)) as total_harga_rata,
		'mutasi' as tbl_name,
		3 as urut
	from mutasi_item mi
	right join
		(
			select
				m.kode_mutasi, 
				m.tujuan, 
				m.tgl_mutasi,
				m.asal
			from mutasi m
			where
				m.g_status = 3 and
				m.tujuan = @gudang and
				m.tgl_mutasi = @tgl_transaksi
		) m
		on
			mi.mutasi_kode = m.kode_mutasi
	left join
		(
			select * from stok_harga
			where 
				(item_kode = @barang or @barang like 'all') and 
				id_header in (
					select top 1 id from stok_tanggal where gudang_kode = @gudang and tanggal = FORMAT(DATEADD(day,-1, @tgl_transaksi), 'yyyy-MM-dd')
				)
		) sh
		on
			sh.item_kode = mi.item_kode 
	-- harga dari gudang ASAL (harga terakhir <= tanggal mutasi); kalau gudang asal tidak punya harga, pakai harga gudang tujuan (perilaku lama)
	outer apply
		(
			select top 1
				sa1.harga
			from stok_harga sa1
			join stok_tanggal ta1
				on ta1.id = sa1.id_header
			where
				ta1.gudang_kode = m.asal and
				ta1.tanggal <= m.tgl_mutasi and
				sa1.item_kode = mi.item_kode and
				sa1.harga > 0
			order by
				ta1.tanggal desc, sa1.id desc
		) sa
	where
		mi.item_kode = @barang or @barang like 'all'
	group by
		m.kode_mutasi, 
		m.tujuan, 
		m.tgl_mutasi, 
		mi.item_kode,
		sh.harga,
		sa.harga
	-- END - MUTASI --
		
	union all
	
	-- ADJIN --
	select
		a.kode_adjin as kode, 
		a.gudang_kode as gudang, 
		a.tgl_adjin as tanggal, 
		ai.item_kode,
		sum(ai.jumlah * ai.pengali) as jumlah,
		sum(ai.jumlah * ai.pengali) as sisa_stok,
		CASE
			WHEN sum(ai.jumlah * ai.harga) > 0 and sum(ai.jumlah * ai.pengali) > 0 THEN
				(sum(ai.jumlah * ai.harga) / sum(ai.jumlah * ai.pengali))
			ELSE
				0
		END as harga,
		sum(ai.jumlah * ai.harga) as total_harga_rata,
		'adjin' as tbl_name,
		4 as urut
	from adjin_item ai
	right join
		(
			select
				a.kode_adjin, 
				a.gudang_kode, 
				a.tgl_adjin
			from adjin a
			where
				a.gudang_kode = @gudang and
				a.tgl_adjin = @tgl_transaksi
		) a
		on
			ai.adjin_kode = a.kode_adjin
	where
		ai.item_kode = @barang or @barang like 'all'
	group by
		a.kode_adjin, 
		a.gudang_kode, 
		a.tgl_adjin, 
		ai.item_kode
	-- END - ADJIN --
) data
-- END - BARANG MASUK --
END
ELSE
BEGIN
insert into @d_stok
select kode, gudang, tanggal, item_kode, jumlah, sisa_stok, harga, total_harga_rata, tbl_name from
(
	-- STOK TANGGAL SEBELUM --
	select * from
	(
		select 
			s.kode_trans as kode, 
			s.gudang_kode as gudang, 
			s.tanggal as tanggal, 
			s.item_kode,
			s.jumlah as jumlah,
			s.sisa_stok as sisa_stok,
			s.harga_beli as harga,
			(s.sisa_stok * isnull(sh.harga, 0)) as total_harga_rata,
			s.tbl_name as tbl_name,
			1 as urut
		from stok s
		right join
			(select * from stok_tanggal where gudang_kode = @gudang and tanggal = FORMAT(DATEADD(day,-1, @tgl_transaksi), 'yyyy-MM-dd')) st
			on
				s.id_header = st.id
		left join
			stok_harga sh
			on
				st.id = sh.id_header and
				s.item_kode = sh.item_kode
		where
			/*
			s.id_header in (
				select top 1 id from stok_tanggal where gudang_kode = @gudang and tanggal = FORMAT(DATEADD(day,-1, @tgl_transaksi), 'yyyy-MM-dd')
			) and
			*/
			(s.item_kode = @barang) and
			s.sisa_stok > 0
	) d_stok
	WHERE
		NOT EXISTS(
			select so.* from stok_opname_det sod 
			right join
				(
					select max(id) as id, tanggal, gudang_kode from stok_opname where tanggal = @tgl_transaksi and gudang_kode = @gudang group by tanggal, gudang_kode
				) so
				on
					sod.id_header = so.id
			where
				(sod.item_kode = @barang) and
				(sod.jumlah > 0 or sod.harga > 0)
		)
	-- END - STOK TANGGAL SEBELUM --
		
	union all
	
	-- STOK OPNAME --
	select
		so.kode_stok_opname as kode, 
		so.gudang_kode as gudang, 
		so.tanggal as tanggal, 
		sod.item_kode, 
		(sod.jumlah * sod.pengali) as jumlah,
		(sod.jumlah * sod.pengali) as sisa_stok,
		CASE
			WHEN sod.harga > 0 and sod.pengali > 0 THEN
				(sod.harga / sod.pengali)
			ELSE
				0
		END as harga,
		(sod.jumlah * sod.harga) as total_harga_rata,
		'stok_opname' as tbl_name,
		1 as urut
	from stok_opname_det sod 
	right join
		(
			select so1.* from stok_opname so1
			right join
				(select max(id) as id, tanggal, gudang_kode from stok_opname where tanggal = @tgl_transaksi and gudang_kode = @gudang group by tanggal, gudang_kode) so2
				on
					so1.id = so2.id
		) so
		on
			sod.id_header = so.id
	where
		(sod.item_kode = @barang) and
		(sod.jumlah > 0 or sod.harga > 0)
	-- END - STOK OPNAME --
		
	union all
	
	-- TERIMA --
	select
		t.kode_terima as kode, 
		t.gudang_kode as gudang, 
		t.tgl_terima as tanggal, 
		ti.item_kode,
		sum(ti.jumlah_terima * ti.pengali) as jumlah,
		sum(ti.jumlah_terima * ti.pengali) as sisa_stok,
		CASE
			WHEN sum(ti.jumlah_terima * ti.harga) > 0 and sum(ti.jumlah_terima * ti.pengali) > 0 THEN
				(sum(ti.jumlah_terima * ti.harga) / sum(ti.jumlah_terima * ti.pengali))
			ELSE
				0
		END as harga,
		sum(ti.jumlah_terima * ti.harga) as total_harga_rata,
		'terima' as tbl_name,
		2 as urut
	from terima_item ti
	right join
		(
			select
				t.kode_terima, 
				t.gudang_kode, 
				t.tgl_terima
			from terima t
			where
				t.gudang_kode = @gudang and
				t.tgl_terima = @tgl_transaksi
		) t
		on
			ti.terima_kode = t.kode_terima
	where
		(ti.item_kode = @barang)
	group by
		t.kode_terima, 
		t.gudang_kode, 
		t.tgl_terima, 
		ti.item_kode
	-- END - TERIMA --
	
	union all
	
	-- MUTASI --
	select
		m.kode_mutasi as kode, 
		m.tujuan as gudang, 
		m.tgl_mutasi as tanggal, 
		mi.item_kode,
		sum(mi.jumlah * mi.pengali) as jumlah,
		sum(mi.jumlah * mi.pengali) as sisa_stok,
		isnull(sa.harga, sh.harga) as harga,
		(sum(mi.jumlah * mi.pengali) * isnull(sa.harga, sh.harga)) as total_harga_rata,
		'mutasi' as tbl_name,
		3 as urut
	from mutasi_item mi
	right join
		(
			select
				m.kode_mutasi, 
				m.tujuan, 
				m.tgl_mutasi,
				m.asal
			from mutasi m
			where
				m.g_status = 3 and
				m.tujuan = @gudang and
				m.tgl_mutasi = @tgl_transaksi
		) m
		on
			mi.mutasi_kode = m.kode_mutasi
	left join
		(
			select * from stok_harga
			where 
				(item_kode = @barang) and 
				id_header in (
					select top 1 id from stok_tanggal where gudang_kode = @gudang and tanggal = FORMAT(DATEADD(day,-1, @tgl_transaksi), 'yyyy-MM-dd')
				)
		) sh
		on
			sh.item_kode = mi.item_kode 
	-- harga dari gudang ASAL (harga terakhir <= tanggal mutasi); kalau gudang asal tidak punya harga, pakai harga gudang tujuan (perilaku lama)
	outer apply
		(
			select top 1
				sa1.harga
			from stok_harga sa1
			join stok_tanggal ta1
				on ta1.id = sa1.id_header
			where
				ta1.gudang_kode = m.asal and
				ta1.tanggal <= m.tgl_mutasi and
				sa1.item_kode = mi.item_kode and
				sa1.harga > 0
			order by
				ta1.tanggal desc, sa1.id desc
		) sa
	where
		(mi.item_kode = @barang)
	group by
		m.kode_mutasi, 
		m.tujuan, 
		m.tgl_mutasi, 
		mi.item_kode,
		sh.harga,
		sa.harga
	-- END - MUTASI --
		
	union all
	
	-- ADJIN --
	select
		a.kode_adjin as kode, 
		a.gudang_kode as gudang, 
		a.tgl_adjin as tanggal, 
		ai.item_kode,
		sum(ai.jumlah * ai.pengali) as jumlah,
		sum(ai.jumlah * ai.pengali) as sisa_stok,
		CASE
			WHEN sum(ai.jumlah * ai.harga) > 0 and sum(ai.jumlah * ai.pengali) > 0 THEN
				(sum(ai.jumlah * ai.harga) / sum(ai.jumlah * ai.pengali))
			ELSE
				0
		END as harga,
		sum(ai.jumlah * ai.harga) as total_harga_rata,
		'adjin' as tbl_name,
		4 as urut
	from adjin_item ai
	right join
		(
			select
				a.kode_adjin, 
				a.gudang_kode, 
				a.tgl_adjin
			from adjin a
			where
				a.gudang_kode = @gudang and
				a.tgl_adjin = @tgl_transaksi
		) a
		on
			ai.adjin_kode = a.kode_adjin
	where
		(ai.item_kode = @barang)
	group by
		a.kode_adjin, 
		a.gudang_kode, 
		a.tgl_adjin, 
		ai.item_kode
	-- END - ADJIN --
) data
-- END - BARANG MASUK --
END
		
IF (
	EXISTS (
		select
			*
		from @d_stok
	)
)
BEGIN
	insert into stok_harga (id_header, item_kode, harga)
	select
		@id_stok_tanggal as id_stok_tanggal,
		s.item_kode,
		s.harga
	from
	(
		select
			item_kode,
			isnull(sum(sisa_stok), 0) as jumlah,
			case
				when isnull(sum(sisa_stok), 0) > 0 and isnull(sum(total_harga_rata), 0) > 0 then
					sum(total_harga_rata) / sum(sisa_stok)
				else
					max(harga)
			end as harga,
			isnull(sum(total_harga_rata), 0) as total
		from @d_stok
		where
			(item_kode = @barang or @barang like 'all')

		group by
			item_kode
	) s
	
	insert into stok (id_header, tgl_trans, tanggal, kode_trans, gudang_kode, item_kode, harga_beli, harga_jual, jumlah, sisa_stok, tbl_name)
	SELECT @id_stok_tanggal, GETDATE(), tanggal, kode, gudang, item_kode, harga, harga, jumlah, sisa_stok, tbl_name from @d_stok
END

--EXEC sp_hitung_stok_keluar_by_barang @barang, @tgl_transaksi, @gudang, @id_stok_tanggal
GO

PRINT '3/4 sp_hitung_stok_by_barang (versi cepat, hasil sama)'
GO
-- ---------- sp_hitung_stok_by_barang_cepat.sql ----------
ALTER PROCEDURE [dbo].[sp_hitung_stok_by_barang] @barang varchar(max), @tgl_transaksi date, @gudang varchar(max)
AS 
SET NOCOUNT ON 
SET ANSI_WARNINGS OFF

DECLARE @return_stok_masuk varchar(10)
DECLARE @item_kode varchar(10)
DECLARE @gudang_kode varchar(10)
DECLARE @today date = GETDATE()
-- DECLARE @today date = '2026-01-03'

DECLARE @sk_kode varchar(15), @sk_gudang varchar(10), @sk_tanggal date, @sk_item_kode varchar(10), @sk_jumlah decimal(15, 2), @sk_tbl_name varchar(100)

DECLARE @id_stok_tanggal int
DECLARE @id_stok int
DECLARE @sisa_stok decimal(15, 2)

DECLARE @jml_stok_tanggal int

DECLARE gdg_cursor CURSOR LOCAL FOR
	SELECT value FROM STRING_SPLIT(@gudang, ',')

OPEN gdg_cursor

FETCH NEXT FROM gdg_cursor INTO
    @gudang_kode
	
WHILE @@FETCH_STATUS = 0
BEGIN	
	WHILE ( @tgl_transaksi <= @today )
		BEGIN			
			delete from temp_closing_order_item
			
			IF ( EXISTS(
--				select
--					*
--				from closing_order clo
--				right join
--					gudang g 
--					on
--						clo.branch_kode = g.branch_kode
--				where
--					clo.tanggal between cast(@tgl_transaksi as varchar(10))+' 00:00:00.000' and cast(@tgl_transaksi as varchar(10))+' 23:59:59.999' and
--					g.kode_gudang = @gudang_kode
					
				select top 1
					clo.*
				from closing_order clo
				left join 
					branch brc
					on
						clo.branch_kode = brc.kode_branch
				left join
					gudang g 
					on
						brc.kode_branch = g.branch_kode
				where
					clo.tanggal between cast(@tgl_transaksi as varchar(10))+' 00:00:00.000' and cast(@tgl_transaksi as varchar(10))+' 23:59:59.999' and
					g.kode_gudang = @gudang_kode
			) )
			BEGIN				
				DECLARE @kode_clo varchar(10)
				
--				select top 1
--					@kode_clo = cast(clo.kode as varchar(10))
--				from closing_order clo
--				right join
--					gudang g 
--					on
--						clo.branch_kode = g.branch_kode
--				where
--					clo.tanggal between cast(@tgl_transaksi as varchar(10))+' 00:00:00.000' and cast(@tgl_transaksi as varchar(10))+' 23:59:59.999' and
--					g.kode_gudang = @gudang_kode
--				order by
--					clo.kode desc
				
				select top 1
					@kode_clo = cast(clo.kode as varchar(10))
				from closing_order clo
				left join 
					branch brc
					on
						clo.branch_kode = brc.kode_branch
				left join
					gudang g 
					on
						brc.kode_branch = g.branch_kode
				where
					clo.tanggal between cast(@tgl_transaksi as varchar(10))+' 00:00:00.000' and cast(@tgl_transaksi as varchar(10))+' 23:59:59.999' and
					g.kode_gudang = @gudang_kode
					
				-- EXEC sp_kurang_stok @kode_clo, 'closing_order', 0
					
				EXEC sp_get_data_by_closing_order @kode_clo, @gudang_kode
			END
--
			IF ( NOT EXISTS(select * from stok_tanggal where tanggal = @tgl_transaksi and gudang_kode = @gudang_kode) )
			BEGIN
				insert into stok_tanggal (tanggal, gudang_kode) values
				(@tgl_transaksi, @gudang_kode)
			END
			ELSE
			BEGIN
				select 
					@jml_stok_tanggal = cast(count(*) as int) 
				from stok_tanggal where tanggal = @tgl_transaksi and gudang_kode = @gudang_kode

				IF ( @jml_stok_tanggal > 1 )
				BEGIN
					select top 1
						@id_stok_tanggal = cast(min(st.id) as int)
					from stok_tanggal st
					where 
						st.tanggal = @tgl_transaksi and 
						st.gudang_kode = @gudang_kode

					-- dipisah supaya pencarian per item bisa memakai index (tanpa OR yang memaksa scan seluruh header stok)
					IF ( @barang like 'all' )
					BEGIN
						delete from stok_trans where id_header in (select id from stok where id_header in (@id_stok_tanggal))
						delete from stok where id_header in (@id_stok_tanggal)
						delete from stok_harga where id_header in (@id_stok_tanggal)
					END
					ELSE
					BEGIN
						delete from stok_trans where id_header in (select id from stok where id_header = @id_stok_tanggal and item_kode = @item_kode)
						delete from stok where id_header = @id_stok_tanggal and item_kode = @item_kode
						delete from stok_harga where id_header = @id_stok_tanggal and item_kode = @item_kode
					END
					delete from stok_tanggal where id in (@id_stok_tanggal)
				END
			END
			
			select top 1
				@id_stok_tanggal = cast(st.id as int)
			from stok_tanggal st
			where 
				st.tanggal = @tgl_transaksi and 
				st.gudang_kode = @gudang_kode
			order by
				st.id desc			
				
			DECLARE brg_cursor CURSOR LOCAL FOR
				SELECT value FROM STRING_SPLIT(@barang, ',')
			
			OPEN brg_cursor
			
			FETCH NEXT FROM brg_cursor INTO
			    @item_kode
				
			WHILE @@FETCH_STATUS = 0
			BEGIN				
				-- dipisah supaya pencarian per item bisa memakai index (tanpa OR yang memaksa scan seluruh header stok)
				IF ( @barang like 'all' )
				BEGIN
					delete from stok_trans where id_header in (select id from stok where id_header in (@id_stok_tanggal))
					delete from stok where id_header in (@id_stok_tanggal)
					delete from stok_harga where id_header in (@id_stok_tanggal)
				END
				ELSE
				BEGIN
					delete from stok_trans where id_header in (select id from stok where id_header = @id_stok_tanggal and item_kode = @item_kode)
					delete from stok where id_header = @id_stok_tanggal and item_kode = @item_kode
					delete from stok_harga where id_header = @id_stok_tanggal and item_kode = @item_kode
				END
				
				EXEC sp_hitung_stok_masuk_by_barang @item_kode, @tgl_transaksi, @gudang_kode, @id_stok_tanggal
					
				DECLARE stok_keluar_cursor CURSOR LOCAL FOR
					select kode, gudang, tanggal, item_kode, jumlah, tbl_name from
					(
						-- MUTASI --
						select
							m.kode_mutasi as kode, 
							m.asal as gudang, 
							m.tgl_mutasi as tanggal, 
							mi.item_kode,
							sum(mi.jumlah * mi.pengali) as jumlah,
							'mutasi' as tbl_name,
							1 as urut
						from mutasi_item mi
						right join
							(
								select
									m.kode_mutasi, 
									m.asal, 
									m.tgl_mutasi
								from mutasi m
								where
									m.g_status = 3 and
									m.asal = @gudang_kode and
									m.tgl_mutasi = @tgl_transaksi
							) m
							on
								mi.mutasi_kode = m.kode_mutasi
						where
							mi.item_kode = @item_kode or @barang like 'all'
						group by
							m.kode_mutasi, 
							m.asal, 
							m.tgl_mutasi, 
							mi.item_kode
						-- END - MUTASI --
											
						union all
										
						-- ADJOUT --
						select
							a.kode_adjout as kode, 
							a.gudang_kode as gudang, 
							a.tgl_adjout as tanggal, 
							ai.item_kode,
							sum(ai.jumlah * ai.pengali) as jumlah,
							'adjout' as tbl_name,
							2 as urut
						from adjout_item ai
						right join
							(
								select
									a.kode_adjout, 
									a.gudang_kode, 
									a.tgl_adjout
								from adjout a
								where
									a.gudang_kode = @gudang_kode and
									a.tgl_adjout = @tgl_transaksi
							) a
							on
								ai.adjout_kode = a.kode_adjout
						where
							ai.item_kode = @item_kode or @barang like 'all'
						group by
							a.kode_adjout, 
							a.gudang_kode, 
							a.tgl_adjout, 
							ai.item_kode
						-- END - ADJOUT --
							
						union all
						
						-- CLOSING ORDER --		
						select
							co.kode_trans as kode, 
							co.gudang_kode as gudang, 
							@tgl_transaksi as tanggal, 
							co.item_kode,
							co.jumlah as jumlah,
							'closing_order' as tbl_name,
							3 as urut
						from temp_closing_order_item co
						where
							co.gudang_kode = @gudang_kode and
							co.item_kode = @item_kode or @barang like 'all'
						-- END - CLOSING ORDER --
					) data
					order by
						data.urut asc,
						data.kode asc
								
				OPEN stok_keluar_cursor
								
				FETCH NEXT FROM stok_keluar_cursor INTO
					@sk_kode, @sk_gudang, @sk_tanggal, @sk_item_kode, @sk_jumlah, @sk_tbl_name
									
				WHILE @@FETCH_STATUS = 0
				BEGIN							
					WHILE ( @sk_jumlah > 0 )
						BEGIN
							IF EXISTS (select * from stok s where s.id_header = @id_stok_tanggal and s.item_kode = @sk_item_kode and s.sisa_stok > 0)
								BEGIN 
									select top 1
										@id_stok = cast(s.id as int),
										@sisa_stok = cast(s.sisa_stok as decimal(15, 2))
									from stok s 
									where
										s.id_header = @id_stok_tanggal and
										s.item_kode = @sk_item_kode and
										s.sisa_stok > 0
									order by
										s.id asc
														
									IF ( @sk_jumlah <= @sisa_stok )
										BEGIN								
											SET @sisa_stok = @sisa_stok - @sk_jumlah
															
											insert into stok_trans (id_header, kode_trans, jumlah, tbl_name) values
											(@id_stok, @sk_kode, @sk_jumlah, @sk_tbl_name)
															
											update stok set sisa_stok = @sisa_stok where id = @id_stok
															
											SET @sk_jumlah = 0
										END
									ELSE
										BEGIN																			
											insert into stok_trans (id_header, kode_trans, jumlah, tbl_name) values
											(@id_stok, @sk_kode, @sisa_stok, @sk_tbl_name)
															
											update stok set sisa_stok = 0 where id = @id_stok
															
											SET @sk_jumlah = @sk_jumlah - @sisa_stok
											SET @sisa_stok = 0
										END
								END
							ELSE
								BEGIN 
									SET @sk_jumlah = 0
								END
						END
									
					FETCH NEXT FROM stok_keluar_cursor INTO
						@sk_kode, @sk_gudang, @sk_tanggal, @sk_item_kode, @sk_jumlah, @sk_tbl_name
				END
								
				CLOSE stok_keluar_cursor
				DEALLOCATE stok_keluar_cursor
				
				FETCH NEXT FROM brg_cursor INTO
					@item_kode
			END
			
			CLOSE brg_cursor
			DEALLOCATE brg_cursor
			
			SET @tgl_transaksi = DATEADD(DD, 1, @tgl_transaksi)
		END	
	
	FETCH NEXT FROM gdg_cursor INTO
		@gudang_kode
END

CLOSE gdg_cursor
DEALLOCATE gdg_cursor
	
select 'berhasil'
GO

PRINT '4/4 sp_get_data_by_closing_order (versi cepat, hasil sama)'
GO
-- ---------- sp_get_data_by_closing_order_cepat.sql ----------
ALTER PROCEDURE [dbo].[sp_get_data_by_closing_order] @kode varchar(10), @kode_gudang varchar(10)
AS
SET NOCOUNT ON 

DECLARE @tanggal date, @gudang_kode varchar(10)

select top 1
	@tanggal = cast(clo.tanggal as date),
	@gudang_kode = cast(g.kode_gudang as varchar(10))
from closing_order clo
left join 
	branch brc
	on
		clo.branch_kode = brc.kode_branch
left join
	gudang g 
	on
		brc.kode_branch = g.branch_kode
where
	clo.kode = @kode and
	g.kode_gudang is not null

IF ( @kode_gudang is not null and @kode_gudang <> @gudang_kode )
BEGIN
	SET @gudang_kode = @kode_gudang
END
	
IF ( @tanggal is not null and @gudang_kode is not null )
	BEGIN
		-- Satu perintah set-based (sebelumnya cursor bertingkat: menu -> BOM -> insert satu per satu).
		-- Hasil sama: tiap baris menu closing order dikalikan BOM terbaru yang berlaku pada tanggal itu.
		DECLARE @id_awal int
		select @id_awal = isnull(max(id), 0) from temp_closing_order_item

		insert into temp_closing_order_item (id, gudang_kode, bom_id, item_kode, jumlah, kode_trans)
		select
			@id_awal + row_number() over (order by (select 0)),
			@gudang_kode,
			x.bom_id,
			x.item_kode,
			x.jumlah,
			x.kode_trans
		from
		(
			select
				com.bom_id as bom_id,
				bd.item_kode as item_kode,
				cast(((cast(bd.jumlah as decimal(15, 2)) * cast(bd.pengali as decimal(10, 2))) / b.jml_porsi) * cast(com.jumlah as decimal(15, 2)) as decimal(15, 2)) as jumlah,
				com.kode_trans as kode_trans
			from closing_order_menu com
			cross apply
				(
					select max(b1.id) as id, b1.jml_porsi
					from bom b1
					where
						b1.menu_kode = com.menu_kode and
						b1.tgl_berlaku = (select max(b2.tgl_berlaku) from bom b2 where b2.menu_kode = com.menu_kode and b2.tgl_berlaku <= @tanggal)
					group by b1.menu_kode, b1.tgl_berlaku, b1.jml_porsi
				) b
			left join bom_det bd
				on bd.id_header = b.id
			where
				com.closing_order_kode = @kode
		) x
	END

GO

PRINT 'SELESAI: 4 langkah sudah dijalankan.'
GO
