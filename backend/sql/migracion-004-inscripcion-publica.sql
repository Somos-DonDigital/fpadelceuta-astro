-- Inscripción pública (sin sesión): se guardan los nombres de la pareja tal y como se escribieron,
-- para no mostrar nunca a nadie el nombre de la ficha de otra persona a partir de su DNI.
ALTER TABLE inscripciones ADD COLUMN nombres_escritos VARCHAR(400) NULL AFTER pagador_previsto;
