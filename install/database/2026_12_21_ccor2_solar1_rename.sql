-- Rename SWFO-L1 to SOLAR-1 for CCOR-2 (sourceId 133)
UPDATE datasources SET name = REPLACE(name, 'SWFO-L1', 'SOLAR-1') WHERE id = 133;
UPDATE datasource_property
   SET name = 'SOLAR-1', fitsName = 'SOLAR-1', description = 'SOLAR-1 Observatory'
 WHERE sourceId = 133 AND label = 'Observatory';
