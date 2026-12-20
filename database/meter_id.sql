/* @author enoch.nartey */
/*
 * Prepaid meter number on settings.
 *
 * MERGE NOTE (integration of backend-vincent and main):
 * settings.meter_id now ships in PowerWatch__final_database.sql. This file used
 * to add it, and failed with "Duplicate column name 'meter_id'" once the two
 * schemas were combined.
 *
 * Nothing is left to do here. The file is kept so that
 * api/tracker/meter-id.php, which tells the user to import it when it meets a
 * missing-column error (SQLSTATE 42S22), still points at a real file.
 *
 * DO returns no result set, so running this before another import is safe.
 */

DO 1;
