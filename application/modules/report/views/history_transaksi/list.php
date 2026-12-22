<?php if ( !empty($data) && count($data) > 0 ): ?>
	<?php $label_data = array('jual' => 'Bill', 'pesanan' => 'Pesanan', 'bayar' => 'Pembayaran'); ?>
	<?php
		$bayar_dihapus = array();
		foreach ($data as $v_data) {
			if ( $v_data['tbl_name'] == 'bayar' && $v_data['_action'] == 'delete' ) {
				$bayar_dihapus[ $v_data['tbl_id'] ] = true;
			}
		}
	?>
	<?php foreach ($data as $k_data => $v_data): ?>
		<?php
			$deskripsi = $v_data['deskripsi'];
			$keterangan = !empty($v_data['keterangan']) ? $v_data['keterangan'] : $label_data[ $v_data['tbl_name'] ];
			if ( empty($v_data['keterangan']) && !empty($v_data['rincian_bayar']) ) {
				$keterangan = 'Pembayaran: '.$v_data['rincian_bayar'];

				// catatan lama menulis edit sebagai submit: edit = ada pembayaran sebelumnya yang tidak dihapus
				if ( $v_data['_action'] == 'insert' && !empty($v_data['id_bayar_sebelum']) && !isset($bayar_dihapus[ $v_data['id_bayar_sebelum'] ]) ) {
					$deskripsi = str_replace('di-submit', 'di-update', $deskripsi);
					$keterangan = 'Edit pembayaran: '.$v_data['rincian_sebelum'].' -> '.$v_data['rincian_bayar'];
				}
			}

			// tanpa rincian: tulis apa yang dikerjakan, misalnya "Bill dibuat"
			if ( empty($v_data['keterangan']) && $v_data['tbl_name'] != 'bayar' ) {
				$kata_kerja = array('di-submit' => 'dibuat', 'di-simpan' => 'dibuat', 'di-update' => 'diubah', 'di-delete' => 'dihapus', 'di-gabung' => 'digabung', 'di-split' => 'di-split');
				$awalan = current(explode(' ', $deskripsi));
				if ( isset($kata_kerja[ $awalan ]) ) {
					$keterangan .= ' '.$kata_kerja[ $awalan ];
				}
			}

			// faktur lama yang diganti faktur baru saat pesanan diedit, bukan benar-benar dihapus
			if ( !empty($v_data['faktur_pengganti']) && strpos($deskripsi, 'di-delete') === 0 ) {
				$deskripsi = str_replace('di-delete', 'di-update', $deskripsi);
				$keterangan = 'Bill diganti dengan '.$v_data['faktur_pengganti'];
			}
		?>
		<tr class="search">
			<td class="text-center"><?php echo $v_data['pesanan_kode'] ?></td>
			<td class="text-center"><?php echo !empty($v_data['kode_faktur']) ? $v_data['kode_faktur'] : '-'; ?></td>
			<td>
				<?php echo $deskripsi.' pada '.tglIndonesia($v_data['waktu'], '-', ' ').' '.substr($v_data['waktu'], 11, 5); ?>
			</td>
			<td>
				<?php echo htmlspecialchars($keterangan, ENT_QUOTES, 'ISO-8859-1'); ?>
			</td>
		</tr>
	<?php endforeach ?>
<?php else: ?>
	<tr>
		<td colspan="4">Data tidak ditemukan.</td>
	</tr>
<?php endif ?>