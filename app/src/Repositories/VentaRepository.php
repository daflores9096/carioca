<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\ListQuery;
use App\Support\Schema;
use PDO;

final class VentaRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    private function ready(): void
    {
        Schema::ensureUsuarioOnDocumento($this->pdo, 'venta');
        Schema::ensureDocumentoNomLength($this->pdo);
    }

    public function paginate(ListQuery $query): array
    {
        $this->ready();
        $where = '';
        $params = [];
        if ($query->q !== '') {
            $where = 'WHERE CAST(cod_fac AS CHAR) LIKE :q1 OR nom_cli LIKE :q2 OR usuario_nombre LIKE :q3';
            $like = '%' . $query->q . '%';
            $params = ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM venta $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT cod_fac, fecha_fac, cod_cli, nom_cli, dire_cli, traspaso, total_fac, tot_bul,
                       usuario_id, usuario_nombre
                FROM venta
                $where
                ORDER BY {$query->sort} {$query->dir}
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue('limit', $query->perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', $query->offset(), PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $query->page,
            'per_page' => $query->perPage,
        ];
    }

    public function findHeader(int $codFac): ?array
    {
        $this->ready();
        $stmt = $this->pdo->prepare(
            'SELECT cod_fac, fecha_fac, cod_cli, nom_cli, dire_cli, traspaso, total_fac, tot_bul,
                    usuario_id, usuario_nombre
             FROM venta WHERE cod_fac = :cod LIMIT 1'
        );
        $stmt->execute(['cod' => $codFac]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array{data:list<array>, total:int, page:int, per_page:int, total_ventas:float}
     */
    public function paginateByCliente(int $codCli, ListQuery $query): array
    {
        $this->ready();
        $params = ['cod' => $codCli];

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM venta WHERE cod_cli = :cod');
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sumStmt = $this->pdo->prepare('SELECT COALESCE(SUM(total_fac), 0) FROM venta WHERE cod_cli = :cod');
        $sumStmt->execute($params);
        $totalVentas = (float) $sumStmt->fetchColumn();

        $sql = "SELECT cod_fac, fecha_fac, cod_cli, nom_cli, total_fac
                FROM venta
                WHERE cod_cli = :cod
                ORDER BY {$query->sort} {$query->dir}
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue('cod', $codCli, PDO::PARAM_INT);
        $stmt->bindValue('limit', $query->perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', $query->offset(), PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $query->page,
            'per_page' => $query->perPage,
            'total_ventas' => $totalVentas,
        ];
    }

    public function findLines(int $codFac): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.Id AS id, a.cod_fac, a.cod_item, a.bultos, a.cant_fac, a.precio_uni, a.importe_fac,
                    i.nom_item, i.unid_item, i.caja_item, i.precio_item
             FROM venta_aux a
             LEFT JOIN item i ON i.cod_item = a.cod_item
             WHERE a.cod_fac = :cod
             ORDER BY a.Id'
        );
        $stmt->execute(['cod' => $codFac]);
        return $stmt->fetchAll();
    }

    public function exists(int $codFac): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM venta WHERE cod_fac = :cod LIMIT 1');
        $stmt->execute(['cod' => $codFac]);
        return (bool) $stmt->fetchColumn();
    }

    public function nextCode(): int
    {
        $stmt = $this->pdo->query(
            "SELECT COALESCE(MAX(cod_fac), 0)
             FROM venta
             WHERE nom_cli <> 'INVENTARIO INICIAL'"
        );
        $max = (int) $stmt->fetchColumn();
        return $max + 1;
    }

    public function insertHeader(array $data): void
    {
        $this->ready();
        $stmt = $this->pdo->prepare(
            'INSERT INTO venta (cod_fac, fecha_fac, cod_cli, nom_cli, dire_cli, traspaso, total_fac, tot_bul, usuario_id, usuario_nombre)
             VALUES (:cod_fac, :fecha_fac, :cod_cli, :nom_cli, :dire_cli, :traspaso, :total_fac, :tot_bul, :usuario_id, :usuario_nombre)'
        );
        $stmt->execute([
            'cod_fac' => $data['cod_fac'],
            'fecha_fac' => $data['fecha_fac'],
            'cod_cli' => $data['cod_cli'],
            'nom_cli' => $data['nom_cli'],
            'dire_cli' => $data['dire_cli'],
            'traspaso' => $data['traspaso'],
            'total_fac' => $data['total_fac'],
            'tot_bul' => $data['tot_bul'],
            'usuario_id' => $data['usuario_id'],
            'usuario_nombre' => $data['usuario_nombre'],
        ]);
    }

    public function insertLine(array $data): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO venta_aux (cod_fac, cod_item, bultos, cant_fac, precio_uni, importe_fac)
             VALUES (:cod_fac, :cod_item, :bultos, :cant_fac, :precio_uni, :importe_fac)'
        );
        $stmt->execute($data);
    }

    public function deleteHeader(int $codFac): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM venta WHERE cod_fac = :cod');
        $stmt->execute(['cod' => $codFac]);
    }

    public function deleteLines(int $codFac): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM venta_aux WHERE cod_fac = :cod');
        $stmt->execute(['cod' => $codFac]);
    }
}
