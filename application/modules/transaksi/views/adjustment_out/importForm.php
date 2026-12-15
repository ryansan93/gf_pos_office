<div class="modal-header">
	<span class="modal-title"><b>IMPORT EXCEL ADJUSTMENT OUT</b></span>
	<button type="button" class="close" data-dismiss="modal">&times;</button>
</div>
<div class="modal-body" style="padding-bottom: 0px;">
	<div class="row detailed">
		<div class="col-xs-12 detailed no-padding">
			<form role="form" class="form-horizontal">
				<div class="col-xs-12 no-padding" style="margin-bottom: 5px;">
					<small>
						Kolom file (baris pertama judul kolom): <b><?php echo implode(', ', $arr_header); ?></b>.<br>
						Baris dengan TANGGAL, GUDANG dan KETERANGAN yang sama disimpan menjadi satu dokumen ADJUSTMENT OUT.
					</small>
				</div>
				<div class="col-xs-12 no-padding" style="margin-bottom: 5px;">
					<div class="col-xs-3 no-padding">Lampirkan File Excel</div>
					<div class="col-xs-1 no-padding text-center">:</div>
					<div class="col-xs-8 no-padding" style="padding-top: 2px;">
						<a name="dokumen" class="text-right hide" target="_blank" style="padding-right: 10px;"><i class="fa fa-file"></i></a>
						<label class="" style="margin-bottom: 0px;">
							<input style="display: none;" placeholder="Dokumen" class="file_lampiran no-check" type="file" accept=".xlsx" onchange="adjout.showNameFileImport(this)" data-name="name">
							<i class="glyphicon glyphicon-paperclip cursor-p" title="Attachment"></i>
						</label>
					</div>
				</div>
				<div class="col-xs-12 no-padding hasil_cek"></div>
				<div class="col-xs-12 no-padding"><hr style="margin-top: 10px; margin-bottom: 10px;"></div>
				<div class="col-xs-12 no-padding text-right">
					<button type="button" class="btn btn-default" onclick="window.open('transaksi/AdjustmentOut/downloadTemplateImport')"><i class="fa fa-download"></i> Download Template</button>
					|
					<button type="button" class="btn btn-warning" onclick="adjout.cekImport(this)"><i class="fa fa-check-square-o"></i> Cek Data</button>
					|
					<button type="button" class="btn btn-primary btn-import" onclick="adjout.importExcel(this)" disabled="disabled"><i class="fa fa-save"></i> Import</button>
				</div>
			</form>
		</div>
	</div>
</div>
