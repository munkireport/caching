<h2 data-i18n="caching.client_tab_title"></h2>

<div id="caching-tab-content">
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading" data-container="body" data-i18n="[title]caching.tooltips.graph">
                <h3 class="panel-title"><i class="fa fa-line-chart"></i>
                    <span data-i18n="caching.widget_title"></span>
                </h3>
            </div>
            <div class="panel-body" id="caching-graph-container">
                <svg id="cachingchart-client" style="width: 100%; height: 400px"></svg>
                <div id="caching-stats-box" style="text-align: center; margin-top: 10px;"></div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div id="caching-table-container"></div>
    </div>
</div>
</div>

<style>
#caching-tab-content {
    max-width: 680px;
}

/* Ensure tables fit the column */
#caching-table-container .table-responsive {
    max-width: 100% !important;
}

/* Ensure tooltips are not clipped */
#caching-graph-container {
    overflow: visible !important;
}
</style>

<script>
$(document).on('appReady', function() {
    var graphPayload = null;
    var chart = null;
    var chartCreating = false;
    var chartResizeTimer = null;

    function getGraphPayload(data) {
        return (data && data.msg) ? data.msg : data;
    }

    function isCachingTabActive() {
        return $('#caching-tab').hasClass('active') && $('#caching-tab').is(':visible');
    }

    function buildSeriesData() {
        if (!graphPayload || !graphPayload.dates || graphPayload.dates.length === 0) {
            return null;
        }

        var cache = [],
            origin = [],
            purged = [],
            datelength = graphPayload.dates.length;

        for (var i = 0; i < datelength; i++) {
            var dateStr = graphPayload.dates[i];
            var dateParts = dateStr.split('-');
            var dateObj = new Date(parseInt(dateParts[0], 10), parseInt(dateParts[1], 10) - 1, parseInt(dateParts[2], 10));
            var dataIndex = i + 1;
            origin.push({x: dateObj, y: Number((graphPayload.origin && graphPayload.origin[dataIndex]) || 0)});
            purged.push({x: dateObj, y: Number((graphPayload.purged && graphPayload.purged[dataIndex]) || 0)});
            cache.push({x: dateObj, y: Number((graphPayload.cache && graphPayload.cache[dataIndex]) || 0)});
        }

        return [
            {
                values: cache,
                key: i18n.t("caching.from_cache"),
                color: "#04E61A",
                strokeWidth: 3
            },
            {
                values: origin,
                key: i18n.t("caching.from_origin"),
                color: "#FF0066",
                strokeWidth: 3
            },
            {
                values: purged,
                key: i18n.t("caching.purgedbytes"),
                color: "#FF7F0E",
                strokeWidth: 3
            }
        ];
    }

    function getChartSize() {
        var container = document.getElementById('caching-graph-container');
        if (!container) {
            return null;
        }

        var width = Math.floor(container.getBoundingClientRect().width);
        if (width <= 0) {
            return null;
        }

        return {
            width: width,
            height: 400
        };
    }

    function applyGridTickSize(size) {
        if (!chart || !size) {
            return;
        }

        var innerWidth = Math.max(0, size.width - chart.margin().left - chart.margin().right);
        var innerHeight = Math.max(0, size.height - chart.margin().top - chart.margin().bottom);
        chart.xAxis.tickSize(-innerHeight, 0);
        chart.yAxis.tickSize(-innerWidth, 0);
    }

    function createChart(size, seriesData) {
        if (chart || chartCreating) {
            return;
        }

        chartCreating = true;

        nv.addGraph(function() {
            chart = nv.models.lineChart()
                .useInteractiveGuideline(false)
                .duration(0);

            chart.xAxis.tickFormat(function(d, e) {
                if (e === undefined) { return d; }
                return moment(d).format("MMMM DD");
            });

            chart.yAxis.tickFormat(function(d, e) {
                if (e === undefined) { return d; }
                return fileSize(d, 2);
            });

            chart.xAxis.showMaxMin(false);
            chart.yAxis.showMaxMin(false);

            chart.width(size.width).height(size.height);
            applyGridTickSize(size);

            d3.select('#cachingchart-client')
                .datum(seriesData)
                .call(chart);

            nv.utils.windowResize(function() {
                if (chartResizeTimer) {
                    clearTimeout(chartResizeTimer);
                }

                chartResizeTimer = setTimeout(function() {
                    if (isCachingTabActive()) {
                        renderChartWithRetry(4, 100);
                    }
                }, 120);
            });

            // One extra delayed update helps nvd3 finalize grid placement
            setTimeout(function() {
                if (chart) {
                    chart.update();
                }
            }, 120);

            chartCreating = false;
            return chart;
        });
    }

    function renderChart() {
        var seriesData = buildSeriesData();
        var size = getChartSize();
        if (!seriesData || !size || !isCachingTabActive()) {
            return false;
        }

        if (!chart) {
            createChart(size, seriesData);
            return false;
        }

        chart.width(size.width).height(size.height);
        applyGridTickSize(size);
        d3.select('#cachingchart-client')
            .datum(seriesData)
            .call(chart);

        chart.update();
        setTimeout(function() {
            if (chart) {
                chart.update();
            }
        }, 120);

        return true;
    }

    function renderChartWithRetry(attemptsLeft, delay) {
        if (renderChart()) {
            return;
        }

        if (attemptsLeft > 0) {
            setTimeout(function() {
                renderChartWithRetry(attemptsLeft - 1, delay);
            }, delay);
        }
    }

    $.getJSON(appUrl + '/module/caching/get_client_widget_data/' + serialNumber, function(widgetData) {
        if (widgetData && !widgetData.error) {
            var statsBox = $('#caching-stats-box');
            statsBox.empty();
            
            var legend = '<div style="font-size: 12px;">';
            
            if(widgetData.fromcache != "0" || widgetData.fromcache){
                legend += '<span style="display: inline-block; margin-right: 15px;"><span style="display: inline-block; width: 12px; height: 12px; background-color: #04E61A; margin-right: 5px; vertical-align: middle;"></span><strong>'+i18n.t('caching.from_cache')+':</strong> '+fileSize(widgetData.fromcache, 2)+'</span>';
            }
            
            if(widgetData.fromorigin != "0" || widgetData.fromorigin){
                legend += '<span style="display: inline-block; margin-right: 15px;"><span style="display: inline-block; width: 12px; height: 12px; background-color: #FF0066; margin-right: 5px; vertical-align: middle;"></span><strong>'+i18n.t('caching.from_origin')+':</strong> '+fileSize(widgetData.fromorigin, 2)+'</span>';
            }
            
            if(widgetData.purgedbytes != "0" || widgetData.purgedbytes){
                legend += '<span style="display: inline-block;"><span style="display: inline-block; width: 12px; height: 12px; background-color: #FF7F0E; margin-right: 5px; vertical-align: middle;"></span><strong>'+i18n.t('caching.purgedbytes')+':</strong> '+fileSize(widgetData.purgedbytes, 2)+'</span>';
            }
            
            legend += '</div>';
            statsBox.append(legend);
        }
    });

    var url = appUrl + '/module/caching/get_client_graph_data/' + serialNumber;

    d3.json(url, function(err, data){
        graphPayload = getGraphPayload(data);

        if (err || !graphPayload || !graphPayload.dates || graphPayload.dates.length === 0) {
            return;
        }

        renderChartWithRetry(8, 120);
    });

    $(document)
        .off('shown.bs.tab.cachingChart')
        .on('shown.bs.tab.cachingChart', 'a[data-toggle="tab"]', function() {
            var target = $(this).attr('href') || $(this).data('target');
            if (target !== '#caching-tab') {
                return;
            }

            requestAnimationFrame(function() {
                renderChartWithRetry(10, 100);
            });
        });

    $.getJSON(appUrl + '/module/caching/get_client_tab_data/' + serialNumber, function(data){
        var skipThese = ['groupdate'];
        $.each(data, function(i,d){
            var rows = ''
            for (var prop in d){
                if(skipThese.indexOf(prop) == -1){
                    if (d[prop] == '' && d[prop] !== 0){
                       // Skip empty
                    } else if(prop.indexOf('bytes') > -1 || ['personalcacheused','personalcachelimit','personalcachefree','cacheused','cachelimit','cachefree','otherdata','musicdata','moviesdata','itunesudata','booksdata','iossoftware','iclouddata','macsoftware','appletvsoftware'].indexOf(prop) > -1){
                       rows += '<tr><th>'+i18n.t('caching.'+prop)+'</th><td>'+fileSize(d[prop], 2)+'</td></tr>';
                    } else if(prop == 'activated' || prop == 'active' || prop == 'registrationstatus' || prop == 'restrictedmedia'){
                       rows += '<tr><th>'+i18n.t('caching.'+prop)+'</th><td>'+(d[prop] == 1 ? i18n.t('yes') : i18n.t('no'))+'</td></tr>';
                    } else if(prop == 'registrationerror' && d[prop] == "NOT_ACTIVATED"){
                       rows += '<tr><th>'+i18n.t('caching.'+prop)+'</th><td>'+i18n.t('caching.not_activated')+'</td></tr>';
                    } else if(prop == 'startupstatus' && d[prop] == "FAILED"){
                       rows += '<tr><th>'+i18n.t('caching.'+prop)+'</th><td>'+i18n.t('failed')+'</td></tr>';
                    } else if(prop == 'max_cache_pressure_last_1_hour'){
                       var pressureClass = d[prop] > 75 ? 'danger' : (d[prop] > 50 ? 'warning' : (d[prop] > 25 ? 'info' : 'success'));
                       rows += '<tr><th>'+i18n.t('caching.'+prop)+'</th><td><span class="label label-'+pressureClass+'">'+d[prop]+'%</span></td></tr>';
                    } else {
                       rows += '<tr><th>'+i18n.t('caching.'+prop)+'</th><td>'+d[prop]+'</td></tr>';
                    }
                }
            }
            if (i !== 0) {
                $('#caching-table-container')
                    .append($('<h4>').append($('<i>').addClass('fa fa-database')).append(' '+d.groupdate));
            }
            
            $('#caching-table-container')
                .append($('<div>').addClass('table-responsive').append($('<table>').addClass('table table-striped table-condensed').append($('<tbody>').append(rows))))
        })
    });
});
</script>