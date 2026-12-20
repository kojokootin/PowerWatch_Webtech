/* @author enoch.nartey */
/*
 * Appliance categories.
 *
 * MERGE NOTE (integration of backend-vincent and main):
 * appliances.category now ships in PowerWatch__final_database.sql, which
 * creates the table with the column already in place. This migration used to
 * add it, and failed with "Duplicate column name 'category'" once the two
 * schemas were combined.
 *
 * Nothing is left to do here. The file is kept so that
 * api/lib/appliances.php, which tells the user to import it when it meets a
 * missing-column error (SQLSTATE 42S22), still points at a real file.
 */

DO 1;
