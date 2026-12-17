<?php

// Do not YAML-ize this file. It needs the PHP goodnesss to show different views based on config

// Add local config
configAppendFile(__DIR__ . '/config.php');

if (!conf('caching_show_itemized')) {

    return array(
        'client_tabs' => array(
            'caching-tab' => array('view' => 'caching_tab', 'i18n' => 'caching.client_tab_title'),
        ),
        'listings' => array(
            'caching' => array('view' => 'caching_listing', 'i18n' => 'caching.listing_title'),
        ),
        'widgets' => array(
            'caching' => array('view' => 'caching_widget'),
            'caching_media' => array('view' => 'caching_media_widget'),
            'caching_icloud' => array('view' => 'caching_icloud_widget'),
            'caching_software' => array('view' => 'caching_software_widget'),
            'caching_graph' => array('view' => 'caching_graph_widget'),
            'caching_usage' => array('view' => 'caching_usage_widget'),
            'caching_reachable_servers' => array('view' => 'caching_reachable_servers_widget'),
            'caching_enabled_devices' => array('view' => 'caching_enabled_devices_widget'),
        ),
        'reports' => array(
            'caching' => array('view' => 'caching_report', 'i18n' => 'caching.reporttitle'),
        ),
    );
} else {

    return array(
        'client_tabs' => array(
            'caching-tab' => array('view' => 'caching_tab', 'i18n' => 'caching.client_tab_title'),
        ),
        'listings' => array(
            'caching' => array('view' => 'caching_listing', 'i18n' => 'caching.listing_title'),
            'caching_legacy' => array('view' => 'caching_legacy_listing', 'i18n' => 'caching.listing_title_legacy'),
        ),
        'widgets' => array(
            'caching' => array('view' => 'caching_widget'),
            'caching_media' => array('view' => 'caching_media_widget'),
            'caching_icloud' => array('view' => 'caching_icloud_widget'),
            'caching_software' => array('view' => 'caching_software_widget'),
            'caching_graph' => array('view' => 'caching_graph_widget'),
            'caching_usage' => array('view' => 'caching_usage_widget'),
            'caching_reachable_servers' => array('view' => 'caching_reachable_servers_widget'),
            'caching_enabled_devices' => array('view' => 'caching_enabled_devices_widget'),
        ),
        'reports' => array(
            'caching' => array('view' => 'caching_report', 'i18n' => 'caching.reporttitle'),
        ),
    );
}
