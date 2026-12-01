-- Nombres largos (hasta 200) en catálogo y documentos.
ALTER TABLE `item`
  MODIFY COLUMN `nom_item` VARCHAR(200) NOT NULL;

ALTER TABLE `cliente`
  MODIFY COLUMN `nom_cli` VARCHAR(200) NOT NULL;

ALTER TABLE `proveedor`
  MODIFY COLUMN `nom_pro` VARCHAR(200) NOT NULL;

ALTER TABLE `venta`
  MODIFY COLUMN `nom_cli` VARCHAR(200) NOT NULL;

ALTER TABLE `compra`
  MODIFY COLUMN `nom_pro` VARCHAR(200) NOT NULL;
