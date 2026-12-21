<div class="row content-panel">
	<div class="col-lg-12 detailed">
		<form role="form" class="form-horizontal" onsubmit="return false;">
			<div class="col-xs-12 no-padding">
				<div class="col-xs-12 no-padding" style="margin-bottom: 5px;">
					<div class="col-xs-12 no-padding">
						<label class="control-label">Resto</label>
					</div>
					<div class="col-xs-12 no-padding">
						<select class="form-control branch" data-required="1">
							<option value="all">ALL</option>
							<?php foreach ($branch as $value): ?>
								<option value="<?php echo $value['kode_branch']; ?>"><?php echo $value['nama']; ?></option>
							<?php endforeach ?>
						</select>
					</div>
				</div>

				<div class="col-xs-6 no-padding" style="margin-bottom: 5px; padding-right: 5px;">
					<div class="col-xs-12 no-padding">
						<label class="control-label">Tgl Awal</label>
					</div>
					<div class="col-xs-12 no-padding">
						<div class="input-group date datetimepicker" name="startDate" id="StartDate">
							<input type="text" class="form-control text-center" placeholder="Tanggal" data-required="1" />
							<span class="input-group-addon">
								<span class="glyphicon glyphicon-calendar"></span>
							</span>
						</div>
					</div>
				</div>

				<div class="col-xs-6 no-padding" style="margin-bottom: 5px; padding-left: 5px;">
					<div class="col-xs-12 no-padding">
						<label class="control-label">Tgl Akhir</label>
					</div>
					<div class="col-xs-12 no-padding">
						<div class="input-group date datetimepicker" name="endDate" id="EndDate">
							<input type="text" class="form-control text-center" placeholder="Tanggal" data-required="1" />
							<span class="input-group-addon">
								<span class="glyphicon glyphicon-calendar"></span>
							</span>
						</div>
					</div>
				</div>

				<div class="col-xs-12 no-padding" style="margin-bottom: 5px;">
					<label class="control-label"><input type="checkbox" class="semua_menu"> Tampilkan juga menu aktif yang tidak terjual</label>
				</div>

				<div class="col-xs-6 no-padding" style="margin-bottom: 5px; padding-right: 5px;">
					<button type="button" class="col-xs-12 btn btn-primary" onclick="cm.getLists()"><i class="fa fa-search"></i> Tampilkan</button>
				</div>
				<div class="col-xs-6 no-padding" style="margin-bottom: 5px; padding-left: 5px;">
					<button type="button" class="col-xs-12 btn btn-warning" onclick="cm.exportExcel()"><i class="fa fa-download"></i> Export Excel</button>
				</div>
			</div>
			<div class="col-xs-12 no-padding"><hr style="margin-top: 10px; margin-bottom: 10px;"></div>
			<div class="col-xs-12 no-padding report">
				<h4>Pilih resto dan periode, lalu klik Tampilkan.</h4>
			</div>
		</form>
	</div>
</div>
