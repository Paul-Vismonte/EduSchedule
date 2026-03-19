-- Add denied_at column to teachers table
ALTER TABLE teachers 
ADD COLUMN denied_at TIMESTAMP NULL DEFAULT NULL,
ADD COLUMN denied_by INT NULL,
ADD CONSTRAINT fk_denied_by_admin 
    FOREIGN KEY (denied_by) REFERENCES admins(id) 
    ON DELETE SET NULL;
