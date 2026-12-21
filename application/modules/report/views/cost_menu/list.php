<?php
	$rows = $data['rows'];
	$sum = $data['sum'];
	$rp = function ($v) { return ($v === null) ? '-' : angkaDecimal($v); };
	$persen = function ($v) { return ($v === null) ? '-' : angkaDecimal($v).' %'; };
?>
<?php if ( empty($rows) ): ?>
	<h4>Data tidak ditemukan.</h4>
<?php else: ?>
	<div class="col-xs-12 search left-inner-addon no-padding" style="padding-bottom: 10px;">
		<i class="fa fa-search"></i><input class="form-control" type="search" data-table="tbl_cost" placeholder="Search" onkeyup="filter_all(this)">
	</div>
	<div class="col-xs-12 no-padding" style="overflow-x: auto;">
		<small>
			<table class="table table-bordered tbl_cost" style="margin-bottom: 5px;">
				<thead>
					<tr>
						<th>Resto</th>
						<th>Menu</th>
						<th title="HPP rata-rata per porsi">HPP / Porsi</th>
						<th title="Sudah termasuk PPN dan service">Harga Jual</th>
						<th title="Tanpa PPN dan service">Harga Bersih</th>
						<th title="HPP dibagi penjualan bersih">Cost %</th>
						<th>Qty</th>
						<th>Penjualan Bersih</th>
						<th>Total HPP</th>
						<th>Margin</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($rows as $v): ?>
						<tr class="search data">
							<td><?php echo $v['resto']; ?></td>
							<td>
								<?php echo htmlspecialchars($v['menu_nama']); ?>
								<?php if ( !empty($v['ket']) ): ?>
									<br><i class="text-muted"><?php echo $v['ket']; ?></i>
								<?php endif ?>
							</td>
							<td class="text-right"><?php echo $rp($v['hpp']).($v['kurang'] ? ' *' : ''); ?></td>
							<td class="text-right"><?php echo $rp($v['harga']); ?></td>
							<td class="text-right"><?php echo $rp($v['harga_bersih']); ?></td>
							<td class="text-right" <?php echo ($v['cost'] > 100) ? 'style="color: #d9534f; font-weight: bold;"' : null; ?>><?php echo $persen($v['cost']); ?></td>
							<td class="text-right"><?php echo angkaRibuan($v['qty']); ?></td>
							<td class="text-right"><?php echo angkaDecimal($v['bersih']); ?></td>
							<td class="text-right"><?php echo $rp($v['total_hpp']); ?></td>
							<td class="text-right"><?php echo $rp($v['margin']); ?></td>
						</tr>
					<?php endforeach ?>
				</tbody>
				<tfoot>
					<tr>
						<th colspan="5" class="text-right">Total menu yang punya BOM</th>
						<th class="text-right"><?php echo $persen($sum['cost']); ?></th>
						<th class="text-right"><?php echo angkaRibuan($sum['qty']); ?></th>
						<th class="text-right"><?php echo angkaDecimal($sum['bersih_hpp']); ?></th>
						<th class="text-right"><?php echo angkaDecimal($sum['total_hpp']); ?></th>
						<th class="text-right"><?php echo angkaDecimal($sum['margin']); ?></th>
					</tr>
				</tfoot>
			</table>
			<?php if ( $sum['tanpa_bom'] > 0 ): ?>
				<div><?php echo $sum['tanpa_bom']; ?> menu belum punya BOM (penjualan bersih <?php echo angkaDecimal($sum['penjualan_tanpa_bom']); ?>), tidak ikut dalam total. Qty di total tetap mencakup semua menu.</div>
			<?php endif ?>
			<?php if ( $sum['kurang'] > 0 ): ?>
				<div>* <?php echo $sum['kurang']; ?> menu punya bahan tanpa harga atau konversi satuan, HPP-nya lebih kecil dari seharusnya.</div>
			<?php endif ?>
		</small>
	</div>
<?php endif ?>
