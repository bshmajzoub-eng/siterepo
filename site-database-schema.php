<?php
require_once __DIR__.'/analytics-context.php';
require_once __DIR__.'/traffic.php';
function site_prepare_database($db) {
    foreach([
        'CREATE TABLE IF NOT EXISTS page_visits (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,visitor_ip VARCHAR(45) NOT NULL,visit_time DATETIME NOT NULL,INDEX visitor_time(visitor_ip,visit_time)) ENGINE=InnoDB',
        'CREATE TABLE IF NOT EXISTS clicks (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,button_type VARCHAR(100) NOT NULL,click_time DATETIME NOT NULL,INDEX click_time_idx(click_time)) ENGINE=InnoDB',
        'CREATE TABLE IF NOT EXISTS daily_visits (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,visit_date DATE NOT NULL UNIQUE,visit_count BIGINT UNSIGNED NOT NULL DEFAULT 0) ENGINE=InnoDB',
        'CREATE TABLE IF NOT EXISTS daily_clicks (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,button_type VARCHAR(100) NOT NULL,click_date DATE NOT NULL,click_count BIGINT UNSIGNED NOT NULL DEFAULT 0,UNIQUE KEY daily_button(button_type,click_date)) ENGINE=InnoDB',
        'CREATE TABLE IF NOT EXISTS general_setting (Key_s VARCHAR(100) NOT NULL PRIMARY KEY,value BIGINT NOT NULL DEFAULT 0) ENGINE=InnoDB',
        "INSERT IGNORE INTO general_setting(Key_s,value) VALUES ('counter',0)"
    ] as $sql)$db->query($sql);
    analytics_upgrade_schema($db);traffic_schema($db);
}
