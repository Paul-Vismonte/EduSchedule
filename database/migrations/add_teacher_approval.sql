-- Add is_approved column to teachers table
ALTER TABLE teachers 
ADD COLUMN is_approved BOOLEAN DEFAULT FALSE,
ADD COLUMN approved_at TIMESTAMP NULL DEFAULT NULL,
ADD COLUMN approved_by INT NULL,
ADD CONSTRAINT fk_approved_by_admin 
    FOREIGN KEY (approved_by) REFERENCES admins(id) 
    ON DELETE SET NULL;
