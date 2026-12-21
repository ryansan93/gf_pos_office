-- Daftarkan menu Laporan > Cost per Menu (report/CostMenu).
-- Hak akses (view) diberikan ke grup yang sekarang punya akses lihat Bill Of Material,
-- karena laporan ini menampilkan HPP. Aman dijalankan berulang. Setelah dijalankan, login ulang.

IF NOT EXISTS (SELECT 1 FROM detail_fitur WHERE path_detfitur = 'report/CostMenu')
    INSERT INTO detail_fitur (id_detfitur, nama_detfitur, path_detfitur, id_fitur)
    VALUES ('DFT2612901', 'Cost per Menu', 'report/CostMenu', 'FTR1906001');

INSERT INTO detail_group (id_detgroup, id_group, id_detfitur, a_view, a_submit, a_edit, a_delete, a_ack, a_approve)
SELECT
    'DGR2612' + CAST(900 + ROW_NUMBER() OVER (ORDER BY g.id_group) AS varchar(3)),
    g.id_group, f.id_detfitur, 1, 0, 0, 0, 0, 0
FROM
    (
        SELECT DISTINCT dg.id_group
        FROM detail_group dg
        JOIN detail_fitur df ON df.id_detfitur = dg.id_detfitur
        WHERE df.path_detfitur = 'parameter/BillOfMaterial' AND dg.a_view = 1
    ) g
    CROSS JOIN (SELECT id_detfitur FROM detail_fitur WHERE path_detfitur = 'report/CostMenu') f
WHERE NOT EXISTS (SELECT 1 FROM detail_group x WHERE x.id_group = g.id_group AND x.id_detfitur = f.id_detfitur);
