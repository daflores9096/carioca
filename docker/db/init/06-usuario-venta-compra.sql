-- Usuario que registró la venta/compra (idempotente en instalaciones nuevas).
ALTER TABLE `venta`
  ADD COLUMN `usuario_id` INT NULL DEFAULT NULL AFTER `tot_bul`,
  ADD COLUMN `usuario_nombre` VARCHAR(50) NULL DEFAULT NULL AFTER `usuario_id`;

ALTER TABLE `compra`
  ADD COLUMN `usuario_id` INT NULL DEFAULT NULL AFTER `total_fac`,
  ADD COLUMN `usuario_nombre` VARCHAR(50) NULL DEFAULT NULL AFTER `usuario_id`;
