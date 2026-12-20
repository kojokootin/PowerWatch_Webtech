/* @author enoch.nartey */
/*
 * Smart reader support (task 15).
 *
 * MERGE NOTE (integration of backend-vincent and main):
 * The devices table, readings.source and readings.reading_at already ship in
 * PowerWatch__final_database.sql, because task 10.3 added them. This file used
 * to CREATE devices and ADD those two columns, which failed with
 * "Duplicate column name 'source'" once the two schemas were combined.
 * It now only adds what the base schema does not already have.
 */

-- One paired reader per account. The base schema indexes user_id but does not
-- make it unique; api/reader/pair.php relies on the uniqueness.
ALTER TABLE devices
    DROP INDEX idx_devices_user,
    ADD UNIQUE KEY uq_devices_user (user_id);

ALTER TABLE readings
    -- A reader reports watt-hours, so readings need three decimals.
    MODIFY COLUMN kwh DECIMAL(11,3) NOT NULL,
    -- Microsecond precision: a reader can report several times a minute.
    MODIFY COLUMN reading_at DATETIME(6) NULL,
    ADD COLUMN reader_device_id INT UNSIGNED NULL,
    ADD COLUMN reader_pulses INT UNSIGNED NULL,
    ADD UNIQUE KEY uq_reader_report (reader_device_id, reading_at),
    ADD CONSTRAINT fk_readings_device FOREIGN KEY (reader_device_id)
        REFERENCES devices (id) ON DELETE SET NULL;
