var item = {
	start_up: function () {
		// Kolom Pengali: hanya boleh angka (blok huruf saat diketik)
		$(document).on('keypress', '.tbl_satuan .pengali', function(e) {
			var charCode = (e.which) ? e.which : e.keyCode;
			var charStr = String.fromCharCode(charCode);

			if ( !/[0-9.,]/.test(charStr) ) {
				e.preventDefault();
				return false;
			}
		});

		// Beri highlight error saat diketik, bila Satuan diisi angka saja
		$(document).on('input', '.tbl_satuan .satuan', function() {
			var val = $.trim( $(this).val() );

			if ( val !== '' && !isNaN(val) ) {
				$(this).parent().addClass('has-error').attr('title', 'Satuan tidak boleh berupa angka saja');
			} else {
				$(this).parent().removeClass('has-error').removeAttr('title');
			}
		});

		// Beri highlight error saat diketik, bila Pengali bukan angka / tidak valid
		$(document).on('input', '.tbl_satuan .pengali', function() {
			var raw = $.trim( $(this).val() );
			var val = numeral.unformat(raw);

			if ( raw !== '' && ( isNaN(val) || val <= 0 ) ) {
				$(this).parent().addClass('has-error').attr('title', 'Pengali harus berupa angka');
			} else {
				$(this).parent().removeClass('has-error').removeAttr('title');
			}
		});
	}, // end - start_up

	addRow: function (elm) {
		var tr = $(elm).closest('tr');
		var tbody = $(tr).closest('tbody');

		var tr_clone = $(tr).clone();
		$(tr_clone).find('input').val('');

		$(tr_clone).find('[data-tipe=integer],[data-tipe=angka],[data-tipe=decimal], [data-tipe=decimal3],[data-tipe=decimal4], [data-tipe=number]').each(function(){
			// $(this).priceFormat(Config[$(this).data('tipe')]);
			priceFormat( $(this) );
		});

		$(tbody).append( $(tr_clone) );
	}, // end - addRow

	removeRow: function (elm) {
		var tr = $(elm).closest('tr');
		var tbody = $(tr).closest('tbody');

		if ( $(tbody).find('tr').length > 1 ) {
			$(tr).remove();
		}
	}, // end - removeRow

	validateSatuan: function (div) {
		var errMsg = null;

		$(div).find('.tbl_satuan tbody tr').each(function() {
			var satuanVal = $.trim( $(this).find('input.satuan').val() );
			var pengaliVal = $.trim( $(this).find('input.pengali').val() );
			var pengaliNum = numeral.unformat(pengaliVal);

			if ( satuanVal !== '' && !isNaN(satuanVal) ) {
				errMsg = 'Kolom Satuan tidak boleh diisi angka (' + satuanVal + '). Periksa kembali, kemungkinan tertukar dengan kolom Pengali.';
				return false;
			}

			if ( pengaliVal !== '' && ( isNaN(pengaliNum) || pengaliNum <= 0 ) ) {
				errMsg = 'Kolom Pengali harus diisi angka, bukan "' + pengaliVal + '". Periksa kembali, kemungkinan tertukar dengan kolom Satuan.';
				return false;
			}
		});

		return errMsg;
	}, // end - validateSatuan

	modalAddForm: function () {
		$('.modal').modal('hide');

        $.get('parameter/Item/modalAddForm',{
        },function(data){
            var _options = {
                className : 'large',
                message : data,
                addClass : 'form',
                onEscape: true,
            };
            bootbox.dialog(_options).bind('shown.bs.modal', function(){
                $(this).find('.modal-header').css({'padding-top': '0px'});
                $(this).find('.modal-dialog').css({'width': '70%', 'max-width': '100%'});

                $(this).find('[data-tipe=integer],[data-tipe=angka],[data-tipe=decimal], [data-tipe=decimal3],[data-tipe=decimal4], [data-tipe=number]').each(function(){
					// $(this).priceFormat(Config[$(this).data('tipe')]);
					priceFormat( $(this) );
				});

		        $(this).find('textarea').addClass('uppercase');
            });
        },'html');
	}, // end - modalAddForm

	modalEditForm: function (elm) {
		var tr = $(elm).closest('tr');

		$('.modal').modal('hide');

        $.get('parameter/Item/modalEditForm',{
        	'kode': $(tr).data('kode')
        },function(data){
            var _options = {
                className : 'large',
                message : data,
                addClass : 'form',
                onEscape: true,
            };
            bootbox.dialog(_options).bind('shown.bs.modal', function(){
                $(this).find('.modal-header').css({'padding-top': '0px'});
                $(this).find('.modal-dialog').css({'width': '70%', 'max-width': '100%'});

                $(this).find('[data-tipe=integer],[data-tipe=angka],[data-tipe=decimal], [data-tipe=decimal3],[data-tipe=decimal4], [data-tipe=number]').each(function(){
					// $(this).priceFormat(Config[$(this).data('tipe')]);
					priceFormat( $(this) );
				});
            });
        },'html');
	}, // end - modalEditForm

	save: function() {
		var div = $('.modal');

		var err = 0;
		$.map( $(div).find('[data-required=1]'), function(ipt) {
			if ( empty($(ipt).val()) ) {
				$(ipt).parent().addClass('has-error');
				err++;
			} else {
				$(ipt).parent().removeClass('has-error');
			}
		});

		var errSatuan = item.validateSatuan(div);

		if ( err > 0 ) {
			bootbox.alert('Harap lengkapi data terlebih dahulu.');
		} else if ( errSatuan ) {
			bootbox.alert(errSatuan);
		} else {
			bootbox.confirm('Apakah anda yakin ingin menyimpan data ?', function(result) {
				if ( result ) {
					var satuan = $.map( $(div).find('.tbl_satuan tbody tr'), function (tr) {
						var _satuan = {
							'satuan': $(tr).find('input.satuan').val().toUpperCase(),
							'pengali': numeral.unformat($(tr).find('input.pengali').val())
						};

						return _satuan;
					});

					var data = {
						'kode': $(div).find('.kode').val().toUpperCase(),
						'nama': $(div).find('.nama').val().toUpperCase(),
						'brand': $(div).find('.brand').val().toUpperCase(),
						'group': $(div).find('.group').val(),
						'keterangan': $(div).find('.keterangan').val(),
						'satuan': satuan
					};

			        $.ajax({
			            url: 'parameter/Item/save',
			            data: {
			                'params': data
			            },
			            type: 'POST',
			            dataType: 'JSON',
			            beforeSend: function() { showLoading(); },
			            success: function(data) {
			                hideLoading();
			                if ( data.status == 1 ) {
			                	bootbox.alert(data.message, function() {
			                		location.reload();
			                	});
			                } else {
			                    bootbox.alert(data.message);
			                }
			            }
			        });
				}
			});
		}
	}, // end - save

	edit: function(elm) {
		var div = $('.modal');

		var err = 0;
		$.map( $(div).find('[data-required=1]'), function(ipt) {
			if ( empty($(ipt).val()) ) {
				$(ipt).parent().addClass('has-error');
				err++;
			} else {
				$(ipt).parent().removeClass('has-error');
			}
		});

		var errSatuan = item.validateSatuan(div);

		if ( err > 0 ) {
			bootbox.alert('Harap lengkapi data terlebih dahulu.');
		} else if ( errSatuan ) {
			bootbox.alert(errSatuan);
		} else {
			bootbox.confirm('Apakah anda yakin ingin meng-ubah data ?', function(result) {
				if ( result ) {
					var satuan = $.map( $(div).find('.tbl_satuan tbody tr'), function (tr) {
						var _satuan = {
							'satuan': $(tr).find('input.satuan').val().toUpperCase(),
							'pengali': numeral.unformat($(tr).find('input.pengali').val())
						};

						return _satuan;
					});

					var data = {
						'kode': $(div).find('.kode').val().toUpperCase(),
						'nama': $(div).find('.nama').val().toUpperCase(),
						'brand': $(div).find('.brand').val().toUpperCase(),
						'group': $(div).find('.group').val(),
						'keterangan': $(div).find('.keterangan').val(),
						'satuan': satuan
					};

			        $.ajax({
			            url: 'parameter/Item/edit',
			            data: {
			                'params': data
			            },
			            type: 'POST',
			            dataType: 'JSON',
			            beforeSend: function() { showLoading(); },
			            success: function(data) {
			                hideLoading();
			                if ( data.status == 1 ) {
			                	bootbox.alert(data.message, function() {
			                		location.reload();
			                	});
			                } else {
			                    bootbox.alert(data.message);
			                }
			            }
			        });
				}
			});
		}
	}, // end - edit

	delete: function(elm) {
		var tr = $(elm).closest('tr');

		bootbox.confirm('Apakah anda yakin ingin meng-hapus data ?', function(result) {
			if ( result ) {
				kode = $(tr).data('kode');

		        $.ajax({
		            url: 'parameter/Item/delete',
		            data: {
		                'kode': kode
		            },
		            type: 'POST',
		            dataType: 'JSON',
		            beforeSend: function() { showLoading(); },
		            success: function(data) {
		                hideLoading();
		                if ( data.status == 1 ) {
		                	bootbox.alert(data.message, function() {
		                		location.reload();
		                	});
		                } else {
		                    bootbox.alert(data.message);
		                }
		            }
		        });
			}
		});
    }, // end - delete
};

item.start_up();