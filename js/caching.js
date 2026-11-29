var caching_startupStatus = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text();
    if (colvar == "FAILED"){
        colvar = i18n.t('failed')
    }
    col.text(colvar)
}

var caching_regStatus = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text();
    if (colvar == "1"){
        colvar = i18n.t('caching.registered')
    } else if (colvar == "0"){
        colvar = i18n.t('caching.not_registered')
    } else if (colvar == "-1"){
        colvar = i18n.t('error')
    } else {
        colvar = colvar
    }
    col.text(colvar)
}

var caching_fileSize = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text();
    col.text(fileSize(parseInt(colvar), 2))
}

var caching_percentage = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text();
    var pressureClass = 'success';
    if (colvar > 75) {
        pressureClass = 'danger';
    } else if (colvar > 50) {
        pressureClass = 'warning';
    } else if (colvar > 25) {
        pressureClass = 'info';
    }
    col.html('<span class="label label-'+pressureClass+'">'+colvar+'%</span>');
}