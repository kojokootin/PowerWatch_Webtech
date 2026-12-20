/* @author enoch.nartey */
/*
 * Appliance tracking.
 *
 * MERGE NOTE (integration of backend-vincent and main):
 * The appliances table now ships in PowerWatch__final_database.sql. This file
 * used to create it with a `wattage` column; the merged schema calls that
 * column `rated_power_w` and constrains it to 1..10000 whole watts, which is
 * what api/appliances/*.php and api/tracker/appliances.php both read and write.
 *
 * Creating the old shape here would give the endpoints a table they cannot
 * use, so this migration no longer creates anything. The file is kept so that
 * api/lib/appliances.php, which tells the user to import it when it meets a
 * missing-table error (SQLSTATE 42S02), still points at a real file.
 */

DO 1;
