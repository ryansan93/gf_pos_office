<?php
	// daftar satuan tiap item, untuk mengisi pilihan satuan pada baris yang sudah ada
	$satuan_item = array();
	if ( !empty($item) ) {
		foreach ($item as $v_item) {
			$satuan_item[ $v_item['kode'] ] = $v_item['satuan'];
		}
	}
?>
<input type="hidden" class="kode_adjin" value="<?php echo $data['kode_adjin']; ?>">

<div class="col-xs-12 no-padding" style="margin-bottom: 5px;">
	<div class="col-xs-12 no-padding">
		<label class="control-label">No. Adjustment</label>
	</div>
	<div class="col-xs-12 no-padding">
		<label class="control-label"><?php echo $data['kode_adjin']; ?></label>
	</div>
</div>

<div class="col-xs-12 no-padding" style="margin-bottom: 5px;">
	<div class="col-xs-12 no-padding">
		<label class="control-label">Gudang</label>
	</div>
	<div class="col-xs-12 no-padding">
		<select class="form-control gudang" data-required="1">
			<option value="">Pilih Gudang</option>
			<?php if ( !empty($gudang) ): ?>
				<?php foreach ($gudang as $key => $value): ?>
					<option value="<?php echo $value['kode_gudang']; ?>" <?php echo ($value['kode_gudang'] == $data['gudang_kode']) ? 'selected' : ''; ?> ><?php echo $value['nama']; ?></option>
				<?php endforeach ?>
			<?php endif ?>
		</select>
	</div>
</div>

<div class="col-xs-12 no-padding" style="margin-bottom: 5px;">
	<div class="col-xs-12 no-padding">
		<label class="control-label">Tgl Adjust</label>
	</div>
	<div class="col-xs-12 no-padding">
		<div class="input-group date datetimepicker" name="tglAdjust" id="TglAdjust">
	        <input type="text" class="form-control text-center" placeholder="Tanggal" data-required="1" data-tgl="<?php echo substr($data['tgl_adjin'], 0, 10); ?>" />
	        <span class="input-group-addon">
	            <span class="glyphicon glyphicon-calendar"></span>
	        </span>
	    </div>
	</div>
</div>

<div class="col-xs-12 no-padding" style="margin-bottom: 5px;">
	<div class="col-xs-12 no-padding">
		<label class="control-label">Keterangan</label>
	</div>
	<div class="col-xs-12 no-padding">
		<textarea class="form-control keterangan" data-required="1"><?php echo $data['keterangan']; ?></textarea>
	</div>
</div>

<div class="col-xs-12 no-padding"><hr style="margin-top: 10px; margin-bottom: 10px;"></div>

<div class="col-xs-12 no-padding" style="margin-bottom: 5px;">
	<small>
		<table class="table table-bordered" style="margin-bottom: 0px;">
			<thead>
				<tr>
					<th class="col-xs-2">Item</th>
					<th class="col-xs-1">Satuan</th>
					<th class="col-xs-1">Jumlah</th>
					<th class="col-xs-1">Harga Satuan (Rp.)</th>
					<th class="col-xs-1">Total</th>
					<th class="col-xs-1">Action</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($data['detail'] as $k_det => $v_det): ?>
					<tr>
						<td>
							<select class="form-control item" data-required="1">
								<option value="">-- Pilih Item --</option>
								<?php if ( !empty($item) ): ?>
									<?php foreach ($item as $k_item => $v_item): ?>
										<option value="<?php echo $v_item['kode']; ?>" data-satuan='<?php echo json_encode($v_item['satuan']); ?>' <?php echo ($v_item['kode'] == $v_det['item_kode']) ? 'selected' : ''; ?> ><?php echo strtoupper($v_item['nama']); ?></option>
									<?php endforeach ?>
								<?php endif ?>
							</select>
						</td>
						<td>
							<select class="form-control satuan" data-required="1">
								<option value="">Pilih Satuan</option>
								<?php if ( !empty($satuan_item[ $v_det['item_kode'] ]) ): ?>
									<?php foreach ($satuan_item[ $v_det['item_kode'] ] as $v_sat): ?>
										<option value="<?php echo $v_sat['satuan']; ?>" data-pengali="<?php echo $v_sat['pengali']; ?>" <?php echo ($v_sat['satuan'] == $v_det['satuan']) ? 'selected' : ''; ?> ><?php echo $v_sat['satuan']; ?></option>
									<?php endforeach ?>
								<?php endif ?>
							</select>
						</td>
						<td>
							<input type="text" class="form-control text-right jumlah uppercase" placeholder="Jumlah" data-tipe="decimal" data-required="1" maxlength="10" value="<?php echo angkaDecimal($v_det['jumlah']); ?>" onblur="adjin.hitTotal(this)">
						</td>
					<td>
						<input type="text" class="form-control text-right harga uppercase" placeholder="Harga" data-tipe="decimal" data-required="1" maxlength="15" value="<?php echo angkaDecimal($v_det['harga']); ?>" onblur="adjin.hitTotal(this)">
					</td>
					<td>
						<input type="text" class="form-control text-right total uppercase" placeholder="Total" data-tipe="decimal" data-required="1" value="<?php echo angkaDecimal($v_det['jumlah'] * $v_det['harga']); ?>" disabled>
					</td>
						<td>
							<div class="col-sm-6 no-padding" style="display: flex; justify-content: center; align-items: center;">
								<button type="button" class="btn btn-danger" onclick="adjin.removeRow(this);"><i class="fa fa-minus"></i></button>
							</div>
							<div class="col-sm-6 no-padding" style="display: flex; justify-content: center; align-items: center;">
								<button type="button" class="btn btn-primary" onclick="adjin.addRow(this);"><i class="fa fa-plus"></i></button>
							</div>
						</td>
					</tr>
				<?php endforeach ?>
			</tbody>
		</table>
	</small>
</div>

<div class="col-xs-12 no-padding"><hr></div>

<div class="col-xs-12 no-padding">
	<button type="button" class="btn btn-primary pull-right" onclick="adjin.edit()"><i class="fa fa-save"></i> Simpan Perubahan</button>
</div>
