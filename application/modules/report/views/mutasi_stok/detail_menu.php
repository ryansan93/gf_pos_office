<?php
	$total_resep = 0;
	foreach ($menu_pakai as $v_menu) {
		$total_resep += $v_menu['total'];
	}
	$cocok = abs($total_resep - $terpotong) < 0.01;
?>
<div style="margin-bottom: 10px;">
	<div><b><?php echo htmlspecialchars($item_nama); ?></b> (<?php echo htmlspecialchars($item_kode); ?>)</div>
	<div>Terpotong di stok: <b><?php echo angkaDecimal($terpotong).' '.htmlspecialchars($satuan); ?></b></div>
</div>

<table class="table table-bordered" style="margin-bottom: 0px;">
	<thead>
		<tr>
			<th>Menu</th>
			<th class="text-center">Jml Menu</th>
			<th class="text-center">Pakai per Porsi</th>
			<th class="text-center">Total Pakai</th>
		</tr>
	</thead>
	<tbody>
		<?php if ( !empty($menu_pakai) ): ?>
			<?php foreach ($menu_pakai as $v_menu): ?>
				<tr>
					<td><?php echo htmlspecialchars($v_menu['nama']); ?></td>
					<td class="text-right"><?php echo angkaDecimal($v_menu['jumlah']); ?></td>
					<td class="text-right"><?php echo angkaDecimal($v_menu['per_porsi']); ?></td>
					<td class="text-right"><?php echo angkaDecimal($v_menu['total']); ?></td>
				</tr>
			<?php endforeach ?>
			<tr>
				<td colspan="3" class="text-right"><b>Total menurut resep</b></td>
				<td class="text-right"><b><?php echo angkaDecimal($total_resep); ?></b></td>
			</tr>
		<?php else: ?>
			<tr>
				<td colspan="4">Tidak ada menu di transaksi ini yang resepnya memuat barang tersebut.</td>
			</tr>
		<?php endif ?>
	</tbody>
</table>

<?php if ( !$cocok ): ?>
	<div class="alert alert-warning" style="margin: 10px 0px 0px;">
		Hitungan resep tidak sama dengan stok yang terpotong. Kemungkinan resep menu sudah diubah setelah transaksi ini.
	</div>
	<?php if ( !empty($menu_lain) ): ?>
		<div style="margin-top: 10px;">Menu lain di transaksi ini:</div>
		<ul style="margin-bottom: 0px;">
			<?php foreach ($menu_lain as $v_menu): ?>
				<li><?php echo htmlspecialchars($v_menu['nama']).' x '.angkaDecimal($v_menu['jumlah']); ?></li>
			<?php endforeach ?>
		</ul>
	<?php endif ?>
<?php endif ?>
