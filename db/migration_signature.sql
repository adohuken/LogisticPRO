-- Add signature and notes columns to historial_seguimiento
ALTER TABLE historial_seguimiento 
ADD COLUMN firma_entrega VARCHAR(255) DEFAULT NULL AFTER foto_entrega,
ADD COLUMN notas_entrega TEXT DEFAULT NULL AFTER firma_entrega;
