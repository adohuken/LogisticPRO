-- Migration for Professional Features
-- Add photo proof and email support

-- Add photo column to historial_seguimiento
ALTER TABLE historial_seguimiento 
ADD COLUMN foto_entrega VARCHAR(255) DEFAULT NULL AFTER longitud;

-- Add email column to paquetes for customer notifications
ALTER TABLE paquetes 
ADD COLUMN email_destinatario VARCHAR(255) DEFAULT NULL AFTER destinatario_nombre;
