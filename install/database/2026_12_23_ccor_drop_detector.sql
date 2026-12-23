-- CCOR-1/2 instrument == detector; drop the redundant Detector level (like EIT/AIA).
-- Ingestion sets detector = instrument for CCOR so the detector leaf is skipped,
-- and the API skips repeated names so legacy [GOES,CCOR-1,CCOR-1,white-light] strings still resolve.
DELETE FROM datasource_property WHERE sourceId IN (132, 133) AND label = 'Detector';
UPDATE datasource_property SET uiOrder = 3 WHERE sourceId IN (132, 133) AND label = 'Measurement';
