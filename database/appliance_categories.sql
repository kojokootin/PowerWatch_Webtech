/* @author enoch.nartey */

ALTER TABLE appliances
    ADD COLUMN category ENUM('cooling', 'cooking', 'lighting', 'entertainment', 'charging', 'other')
    NOT NULL DEFAULT 'other' AFTER name;
