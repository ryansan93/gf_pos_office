var cm = {
	startUp: function () {
		cm.settingUp();
	}, // end - startUp

	settingUp: function() {
		$("#StartDate").datetimepicker({
			locale: 'id',
			format: 'DD MMM Y'
		});
		$("#EndDate").datetimepicker({
			locale: 'id',
			format: 'DD MMM Y'
		});

		$('.branch').select2();
	}, // end - settingUp

	getParams: function() {
		var err = 0;

		$.map( $('[data-required=1]'), function(ipt) {
			if ( empty($(ipt).val()) ) {
				$(ipt).parent().addClass('has-error');
				err++;
			} else {
				$(ipt).parent().removeClass('has-error');
			}
		});

		if ( err > 0 ) {
			bootbox.alert('Harap lengkapi data terlebih dahulu.');
			return null;
		}

		var params = {
			'start_date': dateSQL($('#StartDate').data('DateTimePicker').date()),
			'end_date': dateSQL($('#EndDate').data('DateTimePicker').date()),
			'branch': $('.branch').val(),
			'semua_menu': $('.semua_menu').is(':checked') ? 1 : 0
		};

		if ( params.start_date > params.end_date ) {
			bootbox.alert('Tgl Awal tidak boleh lebih besar dari Tgl Akhir.');
			return null;
		}

		return params;
	}, // end - getParams

	getLists: function() {
		var params = cm.getParams();

		if ( params ) {
			$.ajax({
				url: 'report/CostMenu/getLists',
				data: params,
				type: 'GET',
				dataType: 'HTML',
				beforeSend: function() { showLoading(); },
				success: function(html) {
					hideLoading();

					$('.report').html( html );
				},
				error: function() {
					hideLoading();
					bootbox.alert('Laporan gagal dimuat.');
				}
			});
		}
	}, // end - getLists

	exportExcel: function() {
		var params = cm.getParams();

		if ( params ) {
			window.location = 'report/CostMenu/exportExcel?' + $.param(params);
		}
	}, // end - exportExcel
};

cm.startUp();
