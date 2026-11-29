<?php

/**
 * Caching_controller class
 *
 * @package munkireport
 * @author @tuxudo
 **/
class Caching_controller extends Module_controller
{
    public function __construct()
    {
        // No authentication, the client needs to get here

        // Store module path
        $this->module_path = dirname(__FILE__);
    }

    /**
     * Default method
     *
     * @author AvB
     **/
    public function index()
    {
        echo "You've loaded the caching report module!";
    }

    /**
     * Get data for scroll widget — reachable caching server host:port values
     *
     * @return void
     * @author tuxudo
     **/
    public function get_reachable_cache_name()
    {
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        // One status row per machine (metric history rows have null reachability)
        $sql = "SELECT serial_number, reachability
                FROM caching
                LEFT JOIN reportdata USING (serial_number)
                WHERE reachability IS NOT NULL
                AND reachability <> ''
                ".get_machine_group_filter('AND');

        $queryobj = new Caching_model;
        $counts = [];
        foreach ($queryobj->query($sql) as $row) {
            // Values may be a single host:port or "host:port, host:port" from implode
            $parts = preg_split('/\s*,\s*/', $row->reachability);
            $seen = [];
            foreach ($parts as $hostport) {
                $hostport = trim($hostport);
                if ($hostport === '' || isset($seen[$hostport])) {
                    continue;
                }
                $seen[$hostport] = true;
                if (! isset($counts[$hostport])) {
                    $counts[$hostport] = 0;
                }
                $counts[$hostport]++;
            }
        }

        // Optional prefix filter (e.g. ?prefix=192.168.)
        if (isset($_GET['prefix']) && $_GET['prefix']) {
            $prefix = $_GET['prefix'];
            $counts = array_filter(
                $counts,
                function ($hostport) use ($prefix) {
                    return strpos($hostport, $prefix) === 0;
                },
                ARRAY_FILTER_USE_KEY
            );
        }

        arsort($counts);
        $out = [];
        foreach ($counts as $reachability => $count) {
            $out[] = (object) [
                'reachability' => $reachability,
                'count' => $count,
            ];
        }

        jsonView($out);
    }

     /**
     * Retrieve data in json format for client tab
     *
     * @return void
     * @author tuxudo
     **/
    public function get_client_tab_data($serial_number = '')
    {
        // Remove non-serial number characters
        $serial_number = preg_replace("/[^A-Za-z0-9_\-]/", '', $serial_number);

        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        $queryobj = new Caching_model();

        // Check which version of data to return
        $sqlcheck = "SELECT startupstatus, expirationdate
                        FROM caching
                        WHERE serial_number = ?";

        $caching_check = $queryobj->query($sqlcheck, [$serial_number]);

        if ( ! empty($caching_check[0]->startupstatus) && ! $caching_check[0]->expirationdate == -1) {
            // If column startupstatus is not empty/null, run SQL query for new dataset
            $sql = "SELECT ' ' AS 'groupdate',
                            activated AS 'activated',
                            active AS 'active',
                            cachestatus AS 'cachestatus',
                            startupstatus AS 'startupstatus',
                            reachability AS 'reachability',
                            cachefree AS 'cachefree',
                            cacheused AS 'cacheused',
                            cachelimit AS 'cachelimit',
                            macsoftware AS 'macsoftware',
                            appletvsoftware AS 'appletvsoftware',
                            iossoftware AS 'iossoftware',
                            iclouddata AS 'iclouddata',
                            booksdata AS 'booksdata',
                            itunesudata AS 'itunesudata',
                            moviesdata AS 'moviesdata',
                            musicdata AS 'musicdata',
                            otherdata AS 'otherdata',
                            personalcachefree AS 'personalcachefree',
                            personalcacheused AS 'personalcacheused',
                            personalcachelimit AS 'personalcachelimit',
                            publicaddress AS 'publicaddress',
                            privateaddresses AS 'privateaddresses',
                            port AS 'port', 
                            registrationstatus AS 'registrationstatus',
                            registrationerror AS 'registrationerror',
                            registrationresponsecode AS 'registrationresponsecode',
                            restrictedmedia AS 'restrictedmedia',
                            serverguid AS 'serverguid',
                            totalbytesreturnedtoclients AS 'totalbytesreturnedtoclients',
                            totalbytesreturnedtochildren AS 'totalbytesreturnedtochildren',
                            totalbytesreturnedtopeers AS 'totalbytesreturnedtopeers',
                            totalbytesstoredfromorigin AS 'totalbytesstoredfromorigin',
                            totalbytesstoredfromparents AS 'totalbytesstoredfromparents',
                            totalbytesstoredfrompeers AS 'totalbytesstoredfrompeers',
                            totalbytesdropped AS 'totalbytesdropped',
                            totalbytesimported AS 'totalbytesimported',
                            max_cache_pressure_last_1_hour AS 'max_cache_pressure_last_1_hour'
                            FROM caching 
                            WHERE serial_number = ?
                            ORDER BY collectiondateepoch DESC";

            $caching_tab = $queryobj->query($sql, [$serial_number]);

        } else if ( ! empty($caching_check[0]->startupstatus) && $caching_check[0]->expirationdate == -1) {
            // If column startupstatus is not empty/null and expirationdate is flagged, run SQL queries for new dataset
            $sql = "SELECT '' AS 'groupdate',
                            activated AS 'activated',
                            active AS 'active',
                            cachestatus AS 'cachestatus',
                            startupstatus AS 'startupstatus',
                            reachability AS 'reachability',
                            cachefree AS 'cachefree',
                            cacheused AS 'cacheused',
                            cachelimit AS 'cachelimit',
                            macsoftware AS 'macsoftware',
                            appletvsoftware AS 'appletvsoftware',
                            iossoftware AS 'iossoftware',
                            iclouddata AS 'iclouddata',
                            booksdata AS 'booksdata',
                            itunesudata AS 'itunesudata',
                            moviesdata AS 'moviesdata',
                            musicdata AS 'musicdata',
                            otherdata AS 'otherdata',
                            personalcachefree AS 'personalcachefree',
                            personalcacheused AS 'personalcacheused',
                            personalcachelimit AS 'personalcachelimit',
                            publicaddress AS 'publicaddress',
                            privateaddresses AS 'privateaddresses',
                            port AS 'port',
                            registrationstatus AS 'registrationstatus',
                            registrationerror AS 'registrationerror',
                            registrationresponsecode AS 'registrationresponsecode',
                            restrictedmedia AS 'restrictedmedia',
                            serverguid AS 'serverguid',
                            totalbytesreturnedtoclients AS 'totalbytesreturnedtoclients',
                            totalbytesreturnedtochildren AS 'totalbytesreturnedtochildren',
                            totalbytesreturnedtopeers AS 'totalbytesreturnedtopeers',
                            totalbytesstoredfromorigin AS 'totalbytesstoredfromorigin',
                            totalbytesstoredfromparents AS 'totalbytesstoredfromparents',
                            totalbytesstoredfrompeers AS 'totalbytesstoredfrompeers',
                            totalbytesdropped AS 'totalbytesdropped',
                            totalbytesimported AS 'totalbytesimported',
                            max_cache_pressure_last_1_hour AS 'max_cache_pressure_last_1_hour'
                            FROM caching
                            WHERE serial_number = ? AND activated <> ''";

            // Get the new 10.13+ data
            $caching_tab_new = $queryobj->query($sql, [$serial_number]);

            $sql = "SELECT substr(collectiondate,1,10) AS 'groupdate',
                            SUM(bytesfromcachetoclients) AS 'bytesfromcachetoclients',
                            SUM(bytesfromorigintoclients) AS 'bytesfromorigintoclients',
                            SUM(bytesfrompeerstoclients) AS 'bytesfrompeerstoclients',
                            SUM(bytesfromcachetopeers) AS 'bytesfromcachetopeers',
                            SUM(bytesfromorigintopeers) AS 'bytesfromorigintopeers',
                            SUM(requestsfromclients) AS 'requestsfromclients',
                            SUM(requestsfrompeers) AS 'requestsfrompeers',
                            MAX(bytespurgedyoungerthan1day) AS 'bytespurgedyoungerthan1day',
                            MAX(bytespurgedyoungerthan7days) AS 'bytespurgedyoungerthan7days',
                            MAX(bytespurgedyoungerthan30days) AS 'bytespurgedyoungerthan30days',
                            SUM(bytespurgedtotal) AS 'bytespurgedtotal',
                            SUM(bytesdropped) AS 'bytesdropped',
                            SUM(repliesfromcachetoclients) AS 'repliesfromcachetoclients',
                            SUM(repliesfromorigintoclients) AS 'repliesfromorigintoclients',
                            SUM(repliesfrompeerstoclients) AS 'repliesfrompeerstoclients',
                            SUM(repliesfromcachetopeers) AS 'repliesfromcachetopeers',
                            SUM(repliesfromorigintopeers) AS 'repliesfromorigintopeers',
                            SUM(bytesimportedbyhttp) AS 'bytesimportedbyhttp',
                            SUM(bytesimportedbyxpc) AS 'bytesimportedbyxpc',
                            SUM(importsbyhttp) AS 'importsbyhttp',
                            SUM(importsbyxpc) AS 'importsbyxpc'
                            FROM caching
                            WHERE serial_number = ? AND collectiondate <> '' 
                            GROUP BY groupdate
                            ORDER BY groupdate ASC";

            // Get the legacy/10.13.4+ data
            $caching_tab_legacy = $queryobj->query($sql, [$serial_number]);

            if (array_key_exists(0, $caching_tab_new)){
                // Push the new 10.13+ data into the legacy/10.13.4+ array if we have 10.13+ data
                array_push($caching_tab_legacy,$caching_tab_new[0]);
            }

            // Reverse the array so that the 10.13+ data is at the top
            $caching_tab = array_reverse($caching_tab_legacy);

        } else {

            // Else run legacy SQL query
            $sql = "SELECT substr(collectiondate,1,10) AS 'groupdate',
                            SUM(bytesfromcachetoclients) AS 'bytesfromcachetoclients',
                            SUM(bytesfromorigintoclients) AS 'bytesfromorigintoclients',
                            SUM(bytesfrompeerstoclients) AS 'bytesfrompeerstoclients',
                            SUM(bytesfromcachetopeers) AS 'bytesfromcachetopeers',
                            SUM(bytesfromorigintopeers) AS 'bytesfromorigintopeers',
                            SUM(requestsfromclients) AS 'requestsfromclients',
                            SUM(requestsfrompeers) AS 'requestsfrompeers',
                            MAX(bytespurgedyoungerthan1day) AS 'bytespurgedyoungerthan1day',
                            MAX(bytespurgedyoungerthan7days) AS 'bytespurgedyoungerthan7days',
                            MAX(bytespurgedyoungerthan30days) AS 'bytespurgedyoungerthan30days',
                            SUM(bytespurgedtotal) AS 'bytespurgedtotal',
                            SUM(bytesdropped) AS 'bytesdropped',
                            SUM(repliesfromcachetoclients) AS 'repliesfromcachetoclients',
                            SUM(repliesfromorigintoclients) AS 'repliesfromorigintoclients',
                            SUM(repliesfrompeerstoclients) AS 'repliesfrompeerstoclients',
                            SUM(repliesfromcachetopeers) AS 'repliesfromcachetopeers',
                            SUM(repliesfromorigintopeers) AS 'repliesfromorigintopeers',
                            SUM(bytesimportedbyhttp) AS 'bytesimportedbyhttp',
                            SUM(bytesimportedbyxpc) AS 'bytesimportedbyxpc',
                            SUM(importsbyhttp) AS 'importsbyhttp',
                            SUM(importsbyxpc) AS 'importsbyxpc'
                            FROM caching 
                            WHERE serial_number = ?
                            GROUP BY groupdate
                            ORDER BY groupdate DESC";

            $caching_tab = $queryobj->query($sql, [$serial_number]);

        }

        // Build an aggregated "Last 30 days" section (totals over recent metrics)
        // Use collectiondateepoch to filter the last ~31 days
        $pastThirtyOne = (time() - 2678400); // 31 days in seconds

        // Calculate total purged: bytespurgedtotal represents purge per time period (60 min)
        // SUM per day to get daily total, then sum all days
        $cachingdata = new Caching_model();
        switch ($cachingdata->get_driver()) {
            case 'sqlite':
                $sql_daily = "SELECT strftime('%Y-%m-%d', collectiondateepoch, 'unixepoch', 'utc') AS date,
                                    sum(bytespurgedtotal) AS daily_purged
                             FROM caching
                             WHERE serial_number = ?
                             AND collectiondateepoch > ?
                             GROUP BY date";
                break;
            case 'mysql':
                $sql_daily = "SELECT DATE(CONVERT_TZ(FROM_UNIXTIME(collectiondateepoch), @@session.time_zone, '+00:00')) AS date,
                                    sum(bytespurgedtotal) AS daily_purged
                             FROM caching
                             WHERE serial_number = ?
                             AND collectiondateepoch > ?
                             GROUP BY date";
                break;
            default:
                die('Unknown database driver');
        }
        
        // Sum all daily purge amounts (bytespurgedtotal is per time period, not cumulative)
        $total_purged_30days = 0;
        foreach ($cachingdata->query($sql_daily, [$serial_number, $pastThirtyOne]) as $day) {
            $total_purged_30days += $day->daily_purged;
        }

        $sql_totals = "SELECT 'Last 30 days' AS 'groupdate',
                            SUM(bytesfromcachetoclients) AS 'bytesfromcachetoclients',
                            SUM(bytesfromorigintoclients) AS 'bytesfromorigintoclients',
                            SUM(bytesfrompeerstoclients) AS 'bytesfrompeerstoclients',
                            SUM(bytesfromcachetopeers) AS 'bytesfromcachetopeers',
                            SUM(bytesfromorigintopeers) AS 'bytesfromorigintopeers',
                            SUM(requestsfromclients) AS 'requestsfromclients',
                            SUM(requestsfrompeers) AS 'requestsfrompeers',
                            MAX(bytespurgedyoungerthan1day) AS 'bytespurgedyoungerthan1day',
                            MAX(bytespurgedyoungerthan7days) AS 'bytespurgedyoungerthan7days',
                            MAX(bytespurgedyoungerthan30days) AS 'bytespurgedyoungerthan30days',
                            SUM(bytespurgedtotal) AS 'bytespurgedtotal',
                            SUM(bytesdropped) AS 'bytesdropped',
                            SUM(repliesfromcachetoclients) AS 'repliesfromcachetoclients',
                            SUM(repliesfromorigintoclients) AS 'repliesfromorigintoclients',
                            SUM(repliesfrompeerstoclients) AS 'repliesfrompeerstoclients',
                            SUM(repliesfromcachetopeers) AS 'repliesfromcachetopeers',
                            SUM(repliesfromorigintopeers) AS 'repliesfromorigintopeers',
                            SUM(bytesimportedbyhttp) AS 'bytesimportedbyhttp',
                            SUM(bytesimportedbyxpc) AS 'bytesimportedbyxpc',
                            SUM(importsbyhttp) AS 'importsbyhttp',
                            SUM(importsbyxpc) AS 'importsbyxpc'
                        FROM caching
                        WHERE serial_number = ?
                          AND collectiondateepoch > ?";

        $last30 = $queryobj->query($sql_totals, [$serial_number, $pastThirtyOne]);
        
        // Replace the incorrect cumulative sum with the calculated delta total
        if ($last30 && array_key_exists(0, $last30)) {
            $last30[0]->bytespurgedtotal = $total_purged_30days;
        }
        if ($last30 && array_key_exists(0, $last30)) {
            // Only prepend if at least one numeric field is non-zero
            $row = (array) $last30[0];
            $hasData = false;
            foreach ($row as $key => $value) {
                if ($key !== 'groupdate' && is_numeric($value) && intval($value) > 0) {
                    $hasData = true;
                    break;
                }
            }
            if ($hasData) {
                // Insert the aggregated row in second position (index 1),
                // keeping the original first block at the top
                if (is_array($caching_tab) && count($caching_tab) > 0) {
                    array_splice($caching_tab, 1, 0, [$last30[0]]);
                } else {
                    // If there is no data, just add it as the first row
                    $caching_tab = [$last30[0]];
                }
            }
        }

        $obj->view('json', array('msg' => current(array('msg' => $caching_tab))));
    }

    /**
     * REST API for retrieving caching data for chart
     * @tuxudo
     *
     **/
    public function caching_graph()
    {
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        $cachingdata = new Caching_model();
        $pastThirtyOne = (time()-2678400);

        // bytespurgedtotal represents purge amount per time period (60 min), so SUM per machine per day
        // Then sum across machines for each day
        // Only include machines that are currently active cache servers
        switch ($cachingdata->get_driver()) {
            case 'sqlite':
                $sql = "SELECT strftime('%Y-%m-%d', c.collectiondateepoch, 'unixepoch', 'utc') AS date,
                               c.serial_number,
                               sum(c.bytesfromcachetoclients) AS daily_cache,
                               sum(c.bytesfromorigintoclients) AS daily_origin,
                               sum(c.bytespurgedtotal) AS daily_purged_per_machine
                        FROM caching c
                        LEFT JOIN reportdata USING (serial_number)
                        WHERE c.collectiondateepoch > ".$pastThirtyOne."
                        AND c.serial_number IN (
                            SELECT DISTINCT serial_number
                            FROM caching
                            WHERE (activated = 1 OR active = 1)
                        )
                        ".get_machine_group_filter('AND')."
                        GROUP BY date, c.serial_number
                        ORDER BY date, c.serial_number";
                break;
            case 'mysql':
                $sql = "SELECT DATE(CONVERT_TZ(FROM_UNIXTIME(c.collectiondateepoch), @@session.time_zone, '+00:00')) AS date,
                               c.serial_number,
                               sum(c.bytesfromcachetoclients) AS daily_cache,
                               sum(c.bytesfromorigintoclients) AS daily_origin,
                               sum(c.bytespurgedtotal) AS daily_purged_per_machine
                        FROM caching c
                        LEFT JOIN reportdata USING (serial_number)
                        WHERE c.collectiondateepoch > ".$pastThirtyOne."
                        AND c.serial_number IN (
                            SELECT DISTINCT serial_number
                            FROM caching
                            WHERE (activated = 1 OR active = 1)
                        )
                        ".get_machine_group_filter('AND')."
                        GROUP BY date, c.serial_number
                        ORDER BY date, c.serial_number";
                break;
            default:
                die('Unknown database driver');
        }
        
        // Aggregate by date: sum cache/origin across machines, sum purge per machine per day
        $dates = array();
        $cache = array();
        $origin = array();
        $purged = array();
        $date_data = array();
        
        foreach ($cachingdata->query($sql) as $event) {
            $date = $event->date;
            if (!isset($date_data[$date])) {
                $date_data[$date] = array('cache' => 0, 'origin' => 0, 'purged' => 0);
            }
            $date_data[$date]['cache'] += $event->daily_cache;
            $date_data[$date]['origin'] += $event->daily_origin;
            // Sum purge per machine per day (bytespurgedtotal is per time period, not cumulative)
            $date_data[$date]['purged'] += $event->daily_purged_per_machine;
        }
        
        ksort($date_data);
        foreach ($date_data as $date => $data) {
            $dates[] = $date;
            $cache[] = $data['cache'];
            $origin[] = $data['origin'];
            $purged[] = $data['purged'];
        }

        // Note: Removed tomorrow padding as it was showing future dates in the graph

        // range(1, 0) is [1, 0]. Indexing an empty series then warns, and those
        // warnings are prepended to the JSON so the chart cannot parse it.
        if (!$dates) {
            $obj->view('json', array('msg' => array(
                'dates' => array(),
                'cache' => new stdClass(),
                'origin' => new stdClass(),
                'purged' => new stdClass(),
            )));
            return;
        }

        $numbervar = range(1,count($dates));

        $cacheassoc = array();
        foreach ($numbervar as $i => $value) {
            $cacheassoc[$value] = intval($cache[$i]);
        }

        $originassoc = array();
        foreach ($numbervar as $i => $value) {
            $originassoc[$value] = intval($origin[$i]);
        }

        $purgedassoc = array();
        foreach ($numbervar as $i => $value) {
            $purgedassoc[$value] = intval($purged[$i]);
        }

        $obj->view('json', array('msg' => array('dates' => $dates, 'cache' => $cacheassoc, 'origin' => $originassoc, 'purged' => $purgedassoc)));
    }

    /**
     * REST API for retrieving caching data for chart (device-specific)
     * @tuxudo
     *
     **/
    public function get_client_graph_data($serial_number = '')
    {
        // Remove non-serial number characters
        $serial_number = preg_replace("/[^A-Za-z0-9_\-]/", '', $serial_number);
        
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        $cachingdata = new Caching_model();
        $pastThirtyOne = (time()-2678400);

        // bytespurgedtotal represents purge amount per time period (60 min), so SUM per day
        // This matches the test script's Method 1 which gives correct results
        switch ($cachingdata->get_driver()) {
            case 'sqlite':
                $sql = "SELECT strftime('%Y-%m-%d', collectiondateepoch, 'unixepoch', 'utc') AS date,
                               sum(bytesfromcachetoclients) AS fromcache,
                               sum(bytesfromorigintoclients) AS fromorigin,
                               sum(bytespurgedtotal) AS daily_purged
                        FROM caching
                        WHERE serial_number = ?
                        AND collectiondateepoch > ?
                        GROUP BY date
                        ORDER BY date";
                break;
            case 'mysql':
                $sql = "SELECT DATE(CONVERT_TZ(FROM_UNIXTIME(collectiondateepoch), @@session.time_zone, '+00:00')) AS date,
                               sum(bytesfromcachetoclients) AS fromcache,
                               sum(bytesfromorigintoclients) AS fromorigin,
                               sum(bytespurgedtotal) AS daily_purged
                        FROM caching
                        WHERE serial_number = ?
                        AND collectiondateepoch > ?
                        GROUP BY date
                        ORDER BY date";
                break;
            default:
                die('Unknown database driver');
        }
        $dates = array();
        $cache = array();
        $origin = array();
        $purged = array();

        foreach ($cachingdata->query($sql, [$serial_number, $pastThirtyOne]) as $event) {
            $dates[] = $event->date;
            $cache[] = $event->fromcache;
            $origin[] = $event->fromorigin;
            // Use SUM per day (bytespurgedtotal is per time period, not cumulative)
            $purged[] = $event->daily_purged;
        }

        // Note: Removed tomorrow padding as it was showing future dates in the graph

        if (!$dates) {
            $obj->view('json', array('msg' => array(
                'dates' => array(),
                'cache' => new stdClass(),
                'origin' => new stdClass(),
                'purged' => new stdClass(),
            )));
            return;
        }

        $numbervar = range(1,count($dates));

        $cacheassoc = array();
        foreach ($numbervar as $i => $value) {
            $cacheassoc[$value] = intval($cache[$i]);
        }

        $originassoc = array();
        foreach ($numbervar as $i => $value) {
            $originassoc[$value] = intval($origin[$i]);
        }

        $purgedassoc = array();
        foreach ($numbervar as $i => $value) {
            $purgedassoc[$value] = intval($purged[$i]);
        }

        $obj->view('json', array('msg' => array('dates' => $dates, 'cache' => $cacheassoc, 'origin' => $originassoc, 'purged' => $purgedassoc)));
    }


     /**
     * REST API for retrieving caching data for widget
     * @tuxudo
     *
     **/
     public function caching_widget()
     {
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        $queryobj = new Caching_model();
        $pastThirtyOne = (time()-2678400);

        // bytespurgedtotal represents purge amount per time period (60 min), so SUM per machine per day
        // Then sum across all machines and days
        // Only include machines that are currently active cache servers
        switch ($queryobj->get_driver()) {
            case 'sqlite':
                $sql = "SELECT strftime('%Y-%m-%d', c.collectiondateepoch, 'unixepoch', 'utc') AS date,
                               c.serial_number,
                               sum(c.bytesfromcachetoclients) AS daily_cache,
                               sum(c.bytesfromorigintoclients) AS daily_origin,
                               sum(c.bytespurgedtotal) AS daily_purged_per_machine
                        FROM caching c
                        LEFT JOIN reportdata USING (serial_number)
                        WHERE c.collectiondateepoch > ".$pastThirtyOne."
                        AND c.serial_number IN (
                            SELECT DISTINCT serial_number
                            FROM caching
                            WHERE (activated = 1 OR active = 1)
                        )
                        ".get_machine_group_filter('AND')."
                        GROUP BY date, c.serial_number";
                break;
            case 'mysql':
                $sql = "SELECT DATE(CONVERT_TZ(FROM_UNIXTIME(c.collectiondateepoch), @@session.time_zone, '+00:00')) AS date,
                               c.serial_number,
                               sum(c.bytesfromcachetoclients) AS daily_cache,
                               sum(c.bytesfromorigintoclients) AS daily_origin,
                               sum(c.bytespurgedtotal) AS daily_purged_per_machine
                        FROM caching c
                        LEFT JOIN reportdata USING (serial_number)
                        WHERE c.collectiondateepoch > ".$pastThirtyOne."
                        AND c.serial_number IN (
                            SELECT DISTINCT serial_number
                            FROM caching
                            WHERE (activated = 1 OR active = 1)
                        )
                        ".get_machine_group_filter('AND')."
                        GROUP BY date, c.serial_number";
                break;
            default:
                die('Unknown database driver');
        }

        // Sum all values: sum cache/origin across all machines/days, sum purge per machine per day
        $total_cache = 0;
        $total_origin = 0;
        $total_purged = 0;
        
        foreach ($queryobj->query($sql) as $event) {
            $total_cache += $event->daily_cache;
            $total_origin += $event->daily_origin;
            // Sum purge per machine per day (bytespurgedtotal is per time period, not cumulative)
            $total_purged += $event->daily_purged_per_machine;
        }

        $result = array(
            'fromcache' => $total_cache,
            'fromorigin' => $total_origin,
            'purgedbytes' => $total_purged
        );

        $obj->view('json', array('msg' => $result));
     }

     /**
     * REST API for retrieving caching data for widget (device-specific)
     * @tuxudo
     *
     **/
     public function get_client_widget_data($serial_number = '')
     {
        // Remove non-serial number characters
        $serial_number = preg_replace("/[^A-Za-z0-9_\-]/", '', $serial_number);
        
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        $queryobj = new Caching_model();
        $pastThirtyOne = (time()-2678400);

        $sql = "SELECT sum(bytesfromcachetoclients) AS fromcache,
                        sum(bytespurgedtotal) AS purgedbytes,
                        sum(bytesfromorigintoclients) AS fromorigin
                        FROM caching
                        WHERE serial_number = ?
                        AND collectiondateepoch > ?";

        $caching_array = $queryobj->query($sql, [$serial_number, $pastThirtyOne]);

        $obj->view('json', array('msg' => current(array('msg' => $caching_array[0]))));
     }

     

     /**
     * REST API for retrieving media caching data for media widget
     * @tuxudo
     *
     **/
     public function caching_media_widget()
     {
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        $queryobj = new Caching_model();

        $sql = "SELECT sum(booksdata) AS books,
                        sum(musicdata) AS music,
                        sum(moviesdata) AS movies
                        FROM caching
                        LEFT JOIN reportdata USING (serial_number)
                        WHERE serial_number IN (
                            SELECT DISTINCT serial_number
                            FROM caching
                            WHERE (activated = 1 OR active = 1)
                        )
                        ".get_machine_group_filter('AND');

        $caching_array = $queryobj->query($sql);

        $obj->view('json', array('msg' => current(array('msg' => $caching_array[0]))));
     }

     /**
     * REST API for retrieving software caching data for software widget
     * @tuxudo
     *
     **/
     public function caching_software_widget()
     {
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        $queryobj = new Caching_model();

        $sql = "SELECT sum(appletvsoftware) AS appletv,
                        sum(macsoftware) AS mac,
                        sum(iossoftware) AS ios
                        FROM caching
                        LEFT JOIN reportdata USING (serial_number)
                        WHERE serial_number IN (
                            SELECT DISTINCT serial_number
                            FROM caching
                            WHERE (activated = 1 OR active = 1)
                        )
                        ".get_machine_group_filter('AND');

        $caching_array = $queryobj->query($sql);

        $obj->view('json', array('msg' => current(array('msg' => $caching_array[0]))));
     }

     /**
     * REST API for retrieving icloud caching data for iCloud widget
     * @tuxudo
     *
     **/
     public function caching_icloud_widget()
     {
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        $queryobj = new Caching_model();

        $sql = "SELECT sum(iclouddata) AS icloud,
                        sum(itunesudata) AS itunesu,
                        sum(otherdata) AS other
                        FROM caching
                        LEFT JOIN reportdata USING (serial_number)
                        WHERE serial_number IN (
                            SELECT DISTINCT serial_number
                            FROM caching
                            WHERE (activated = 1 OR active = 1)
                        )
                        ".get_machine_group_filter('AND');

        $caching_array = $queryobj->query($sql);

        $obj->view('json', array('msg' => current(array('msg' => $caching_array[0]))));
     }

     /**
     * REST API for retrieving caching data for usage widget
     * @tuxudo
     *
     **/
     public function caching_usage_widget()
     {
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        $queryobj = new Caching_model();

        $sql = "SELECT SUM(cachefree) AS cachefree,
                        SUM(cachelimit) AS cachelimit,
                        SUM(cacheused) AS cacheused
                        FROM caching
                        LEFT JOIN reportdata USING (serial_number)
                        WHERE serial_number IN (
                            SELECT DISTINCT serial_number
                            FROM caching
                            WHERE (activated = 1 OR active = 1)
                        )
                        ".get_machine_group_filter('AND');
        $caching_array = $queryobj->query($sql);

        $obj->view('json', array('msg' => current(array('msg' => $caching_array[0]))));
     }

     /**
      * Scrollbox: List all devices with Asset Cache enabled (activated = 1)
      * Shows device names and links to client detail
      */
     public function caching_enabled_devices()
     {
         $obj = new View();
         if (! $this->authorized()) {
             $obj->view('json', array('msg' => 'Not authorized'));
             return;
         }

        // Use Eloquent for reliability and built-in group filtering
        $rows = Machine_model::select('machine.serial_number', 'machine.computer_name')
            ->join('caching', 'caching.serial_number', '=', 'machine.serial_number')
            ->where(function($q){
                $q->where('caching.activated', 1)->orWhere('caching.active', 1);
            })
            ->where('machine.os_version', '>=', 110000) // macOS 11+
            ->filter() // honors machine group/archive filters
            ->orderBy('machine.computer_name')
            ->get()
            ->toArray();

        $out = array_map(function($row){
            return [
                // Append anchor to deep-link directly to caching tab
                'serial_number' => $row['serial_number'] . '#tab_caching-tab',
                'computer_name' => $row['computer_name'] ?: 'Unknown',
            ];
        }, $rows);

        // Return a top-level array for scrollbox consumption
        jsonView($out);
     }

    /**
     * Retrieve data in json format
     *
     * @return void
     * @author tuxudo
     **/
    public function get_data($serial_number = '')
    {
        $obj = new View();

        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        $caching = new Caching_model;
        $obj->view('json', array('msg' => $caching->retrieve_records($serial_number)));
    }
} // END class Caching_controller
