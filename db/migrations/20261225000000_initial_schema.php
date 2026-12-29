<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * The schema the old installer (install/helioviewer/db.py plus the install/database
 * patches) created, as MySQL 8.0 prints it with SHOW CREATE TABLE. Captured from one
 * run of that installer against mysql:8.0 on 2026-12-25; the only edit is the JSON
 * defaults written as expressions, DEFAULT ('{}'), which MySQL 8 requires.
 *
 * Raw SQL on purpose: this migration must create exactly what exists today. Later
 * schema changes are ordinary Phinx migrations on top of it.
 */
final class InitialSchema extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE `client_states` (
              `id` char(64) NOT NULL,
              `state` json NOT NULL DEFAULT (_utf8mb4'{}'),
              `created` datetime DEFAULT CURRENT_TIMESTAMP,
              `updated` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `corrupt` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              `filename` varchar(255) NOT NULL,
              `note` varchar(255) DEFAULT '',
              PRIMARY KEY (`id`),
              UNIQUE KEY `filename_idx` (`filename`),
              KEY `timestamp_index` (`filename`,`timestamp`) USING BTREE
            ) ENGINE=InnoDB DEFAULT CHARSET=ascii;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `data` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `filepath` varchar(255) NOT NULL,
              `filename` varchar(255) NOT NULL,
              `date` datetime DEFAULT NULL,
              `date_end` datetime DEFAULT NULL,
              `sourceId` smallint unsigned NOT NULL,
              `scale` float DEFAULT NULL,
              `width` int DEFAULT NULL,
              `height` int DEFAULT NULL,
              `refPixelX` float DEFAULT NULL,
              `refPixelY` float DEFAULT NULL,
              `layeringOrder` int DEFAULT NULL,
              `DSUN_OBS` float DEFAULT NULL,
              `SOLAR_R` float DEFAULT NULL,
              `RADIUS` float DEFAULT NULL,
              `CDELT1` float DEFAULT NULL,
              `CDELT2` float DEFAULT NULL,
              `CRVAL1` float DEFAULT NULL,
              `CRVAL2` float DEFAULT NULL,
              `CRPIX1` float DEFAULT NULL,
              `CRPIX2` float DEFAULT NULL,
              `XCEN` float DEFAULT NULL,
              `YCEN` float DEFAULT NULL,
              `CROTA1` float DEFAULT NULL,
              `process` tinyint(1) DEFAULT '0',
              `groupOne` int NOT NULL DEFAULT '0',
              `groupTwo` int DEFAULT NULL,
              `groupThree` int DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `filename_idx` (`filename`),
              KEY `date_index` (`sourceId`,`date`) USING BTREE,
              KEY `process` (`process`),
              KEY `sourceId` (`sourceId`),
              KEY `date_group` (`date`,`groupOne`) USING BTREE,
              KEY `date` (`date`),
              KEY `groupOne` (`groupOne`) USING BTREE,
              KEY `groupThree` (`groupThree`),
              KEY `groupTwo` (`groupTwo`),
              KEY `date_2` (`date`,`groupTwo`),
              KEY `date_3` (`date`,`groupThree`),
              KEY `group_one_date` (`groupOne`,`date`),
              KEY `group_two_date` (`groupTwo`,`date`),
              KEY `group_three_date` (`groupThree`,`date`)
            ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `data_coverage_30_min` (
              `date` datetime NOT NULL,
              `sourceId` int unsigned NOT NULL,
              `count` int unsigned NOT NULL DEFAULT '0',
              PRIMARY KEY (`date`,`sourceId`),
              KEY `index1` (`date`),
              KEY `index2` (`sourceId`),
              KEY `index3` (`sourceId`,`date`),
              KEY `index4` (`date`,`sourceId`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `datasource_property` (
              `sourceId` smallint unsigned NOT NULL,
              `label` varchar(16) NOT NULL,
              `name` varchar(255) NOT NULL,
              `fitsName` varchar(255) NOT NULL,
              `description` varchar(255) NOT NULL,
              `uiOrder` tinyint unsigned NOT NULL,
              KEY `sourceId` (`sourceId`),
              KEY `label` (`label`),
              KEY `name` (`name`),
              KEY `fitsName` (`fitsName`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `datasources` (
              `id` smallint unsigned NOT NULL,
              `name` varchar(127) NOT NULL,
              `description` varchar(255) DEFAULT NULL,
              `units` varchar(20) DEFAULT NULL,
              `layeringOrder` tinyint unsigned NOT NULL,
              `enabled` tinyint unsigned NOT NULL,
              `sourceIdGroup` varchar(256) DEFAULT '',
              `displayOrder` tinyint NOT NULL DEFAULT '0',
              `groupOne` int DEFAULT '0',
              `groupTwo` int NOT NULL DEFAULT '0',
              `groupThree` int NOT NULL DEFAULT '0',
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `events` (
              `id` bigint NOT NULL AUTO_INCREMENT,
              `kb_archivid` varchar(128) DEFAULT NULL,
              `frm_name` varchar(128) DEFAULT NULL,
              `concept` varchar(128) DEFAULT NULL,
              `frm_specificid` varchar(128) DEFAULT NULL,
              `event_starttime` datetime DEFAULT NULL,
              `event_endtime` datetime DEFAULT NULL,
              `event_peaktime` datetime DEFAULT NULL,
              `event_type` varchar(32) DEFAULT NULL,
              `event_before` varchar(128) DEFAULT NULL,
              `event_after` varchar(128) DEFAULT NULL,
              `hpc_boundcc` text,
              `hv_labels_formatted` text,
              `hv_poly_url` varchar(256) DEFAULT NULL,
              `hv_event_starttime` datetime DEFAULT NULL,
              `hv_event_endtime` datetime DEFAULT NULL,
              `hv_rot_hpc_time_base` datetime DEFAULT NULL,
              `hv_rot_hpc_time_targ` datetime DEFAULT NULL,
              `hv_hpc_x_notscaled_rot` decimal(20,16) DEFAULT NULL,
              `hv_hpc_y_notscaled_rot` decimal(20,16) DEFAULT NULL,
              `hv_hpc_x_rot_delta_notscaled` decimal(20,16) DEFAULT NULL,
              `hv_hpc_y_rot_delta_notscaled` decimal(20,16) DEFAULT NULL,
              `hv_hpc_x_scaled_rot` decimal(20,16) DEFAULT NULL,
              `hv_hpc_y_scaled_rot` decimal(20,16) DEFAULT NULL,
              `hv_hpc_y_final` decimal(20,16) DEFAULT NULL,
              `hv_hpc_x_final` decimal(20,16) DEFAULT NULL,
              `hv_hpc_r_scaled` decimal(20,16) DEFAULT NULL,
              `hv_poly_hpc_x_final` decimal(20,16) DEFAULT NULL,
              `hv_poly_hpc_y_final` decimal(20,16) DEFAULT NULL,
              `hv_poly_hpc_x_ul_scaled_rot` decimal(20,16) DEFAULT NULL,
              `hv_poly_hpc_y_ul_scaled_rot` decimal(20,16) DEFAULT NULL,
              `hv_poly_hpc_x_ul_scaled_norot` decimal(20,16) DEFAULT NULL,
              `hv_poly_hpc_y_ul_scaled_norot` decimal(20,16) DEFAULT NULL,
              `hv_poly_width_max_zoom_pixels` decimal(20,16) DEFAULT NULL,
              `hv_poly_height_max_zoom_pixels` decimal(20,16) DEFAULT NULL,
              `hv_marker_offset_x` float NOT NULL DEFAULT '0',
              `hv_marker_offset_y` float NOT NULL DEFAULT '0',
              `event_json` longtext,
              PRIMARY KEY (`id`),
              UNIQUE KEY `kb_archivid` (`kb_archivid`) USING BTREE,
              KEY `concept` (`concept`),
              KEY `event_type` (`event_type`),
              KEY `event_starttime` (`event_starttime`),
              KEY `event_endtime` (`event_endtime`),
              KEY `event_starttime_2` (`event_starttime`,`event_endtime`),
              KEY `frm_name` (`frm_name`),
              KEY `frm_name_2` (`frm_name`,`event_type`)
            ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `events_coverage` (
              `date` datetime NOT NULL,
              `period` varchar(4) NOT NULL DEFAULT '30m',
              `event_type` varchar(32) NOT NULL,
              `frm_name` varchar(128) NOT NULL DEFAULT '',
              `count` int NOT NULL DEFAULT '0',
              PRIMARY KEY (`date`,`period`,`event_type`,`frm_name`),
              KEY `event_type` (`event_type`),
              KEY `period` (`period`,`event_type`),
              KEY `date` (`date`,`period`,`event_type`)
            ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `flare_datasets` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `name` varchar(255) NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `flare_predictions` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `dataset_id` int unsigned NOT NULL,
              `start_window` datetime NOT NULL,
              `end_window` datetime NOT NULL,
              `issue_time` datetime NOT NULL,
              `c` float DEFAULT NULL,
              `m` float DEFAULT NULL,
              `x` float DEFAULT NULL,
              `cplus` float DEFAULT NULL,
              `mplus` float DEFAULT NULL,
              `latitude` float NOT NULL,
              `longitude` float NOT NULL,
              `hpc_x` float DEFAULT NULL,
              `hpc_y` float DEFAULT NULL,
              `sha256` varchar(64) NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `sha256` (`sha256`),
              KEY `dataset_id` (`dataset_id`),
              KEY `issue_time_idx` (`issue_time`),
              CONSTRAINT `flare_predictions_ibfk_1` FOREIGN KEY (`dataset_id`) REFERENCES `flare_datasets` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `movieFormats` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `movieId` int unsigned NOT NULL,
              `format` varchar(255) NOT NULL,
              `status` varchar(255) NOT NULL,
              `procTime` smallint unsigned DEFAULT NULL,
              `modified` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `format` (`format`),
              KEY `movieId` (`movieId`,`format`),
              KEY `movieId_2` (`movieId`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `movies` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `reqStartDate` datetime NOT NULL,
              `reqEndDate` datetime NOT NULL,
              `reqObservationDate` datetime DEFAULT NULL,
              `imageScale` float unsigned NOT NULL,
              `regionOfInterest` polygon NOT NULL,
              `maxFrames` smallint unsigned NOT NULL,
              `watermark` tinyint unsigned NOT NULL,
              `dataSourceString` varchar(255) NOT NULL,
              `dataSourceBitMask` bigint unsigned DEFAULT NULL,
              `eventSourceString` varchar(1024) DEFAULT NULL,
              `eventsLabels` tinyint unsigned NOT NULL DEFAULT '0',
              `eventsState` json NOT NULL DEFAULT (_utf8mb4'{}'),
              `movieIcons` tinyint unsigned NOT NULL DEFAULT '0',
              `followViewport` tinyint(1) DEFAULT '0',
              `scale` tinyint unsigned NOT NULL DEFAULT '0',
              `scaleType` varchar(12) DEFAULT 'earth',
              `scaleX` float DEFAULT '0',
              `scaleY` float DEFAULT '0',
              `numLayers` tinyint unsigned DEFAULT NULL,
              `queueNum` smallint unsigned DEFAULT NULL,
              `frameRate` float unsigned DEFAULT NULL,
              `movieLength` float unsigned DEFAULT NULL,
              `startDate` datetime DEFAULT NULL,
              `endDate` datetime DEFAULT NULL,
              `numFrames` int unsigned DEFAULT NULL,
              `width` smallint unsigned DEFAULT NULL,
              `height` smallint unsigned DEFAULT NULL,
              `buildTimeStart` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              `buildTimeEnd` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              `size` tinyint NOT NULL DEFAULT '0',
              `switchSources` tinyint(1) NOT NULL DEFAULT '0',
              `celestialBodiesLabels` varchar(372) NOT NULL,
              `celestialBodiesTrajectories` varchar(372) NOT NULL,
              PRIMARY KEY (`id`),
              KEY `startDate` (`startDate`),
              KEY `endDate` (`endDate`),
              KEY `startDate_2` (`startDate`,`endDate`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `movies_jpx` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `reqStartDate` datetime NOT NULL,
              `reqEndDate` datetime NOT NULL,
              `sourceId` int unsigned DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `sourceId` (`sourceId`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `rate_limit_exceeded` (
              `datetime` datetime NOT NULL,
              `identifier` varchar(39) NOT NULL,
              `count` int unsigned NOT NULL,
              PRIMARY KEY (`datetime`,`identifier`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `redis_stats` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `datetime` datetime NOT NULL,
              `action` varchar(32) NOT NULL,
              `count` int unsigned NOT NULL,
              `device` varchar(64) DEFAULT 'x',
              PRIMARY KEY (`id`),
              KEY `dates` (`datetime`),
              KEY `devices` (`device`,`action`,`datetime`),
              KEY `actions` (`action`,`datetime`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `screenshots` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              `observationDate` datetime NOT NULL,
              `imageScale` float unsigned DEFAULT NULL,
              `regionOfInterest` polygon NOT NULL,
              `watermark` tinyint unsigned DEFAULT '1',
              `dataSourceString` varchar(255) NOT NULL,
              `dataSourceBitMask` bigint unsigned DEFAULT NULL,
              `eventSourceString` varchar(1024) DEFAULT NULL,
              `eventsLabels` tinyint unsigned NOT NULL,
              `eventsState` json NOT NULL DEFAULT (_utf8mb4'{}'),
              `movieIcons` tinyint unsigned NOT NULL DEFAULT '0',
              `scale` tinyint unsigned NOT NULL DEFAULT '0',
              `scaleType` varchar(12) DEFAULT 'earth',
              `scaleX` float DEFAULT '0',
              `scaleY` float DEFAULT '0',
              `numLayers` tinyint unsigned NOT NULL DEFAULT '1',
              `switchSources` tinyint(1) NOT NULL DEFAULT '0',
              `celestialBodiesLabels` varchar(372) DEFAULT NULL,
              `celestialBodiesTrajectories` varchar(372) DEFAULT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `youtube` (
              `id` int unsigned NOT NULL AUTO_INCREMENT,
              `movieId` int unsigned NOT NULL,
              `youtubeId` varchar(16) DEFAULT NULL,
              `timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              `title` varchar(100) NOT NULL,
              `description` varchar(5000) NOT NULL,
              `keywords` varchar(500) NOT NULL,
              `thumbnail` varchar(512) DEFAULT NULL,
              `shared` tinyint unsigned NOT NULL,
              `checked` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `movieid_idx` (`movieId`),
              KEY `shared` (`shared`),
              KEY `movieId` (`movieId`,`shared`),
              KEY `youtubeId` (`youtubeId`),
              KEY `youtubeId_2` (`youtubeId`,`shared`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;;
SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS `youtube`');
        $this->execute('DROP TABLE IF EXISTS `screenshots`');
        $this->execute('DROP TABLE IF EXISTS `redis_stats`');
        $this->execute('DROP TABLE IF EXISTS `rate_limit_exceeded`');
        $this->execute('DROP TABLE IF EXISTS `movies_jpx`');
        $this->execute('DROP TABLE IF EXISTS `movies`');
        $this->execute('DROP TABLE IF EXISTS `movieFormats`');
        $this->execute('DROP TABLE IF EXISTS `flare_predictions`');
        $this->execute('DROP TABLE IF EXISTS `flare_datasets`');
        $this->execute('DROP TABLE IF EXISTS `events_coverage`');
        $this->execute('DROP TABLE IF EXISTS `events`');
        $this->execute('DROP TABLE IF EXISTS `datasources`');
        $this->execute('DROP TABLE IF EXISTS `datasource_property`');
        $this->execute('DROP TABLE IF EXISTS `data_coverage_30_min`');
        $this->execute('DROP TABLE IF EXISTS `data`');
        $this->execute('DROP TABLE IF EXISTS `corrupt`');
        $this->execute('DROP TABLE IF EXISTS `client_states`');
    }
}
