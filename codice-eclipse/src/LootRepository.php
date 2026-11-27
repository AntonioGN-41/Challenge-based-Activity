<?php
/**
 * Acceso a datos de la entidad débil `botines` y a la consulta INNER JOIN con `criaturas`.
 */
declare(strict_types=1);

final class LootRepository
{
    /** Consulta JOIN mostrada también en la interfaz (sección "Botines y Drops"). */
    public const JOIN_SQL = "SELECT b.nombre_objeto, b.tipo_objeto, b.rareza, b.probabilidad_estrellas,\n"
        . "       b.descripcion_efecto, c.id_criatura, c.nombre AS criatura,\n"
        . "       c.zona_castillo, c.tipo_alma, c.nombre_alma\n"
        . "FROM botines b\n"
        . "INNER JOIN criaturas c ON c.id_criatura = b.id_criatura\n"
        . "WHERE ... -- filtros preparados\n"
        . "ORDER BY c.numero_bestiario, b.numero_botin\n"
        . "LIMIT ? OFFSET ?";

    public function __construct(private PDO $pdo)
    {
    }

    public function forCreature(int $idCriatura): array
    {
        $st = $this->pdo->prepare('SELECT * FROM botines WHERE id_criatura = :id ORDER BY numero_botin');
        $st->execute([':id' => $idCriatura]);
        return $st->fetchAll();
    }

    public function find(int $idCriatura, int $numero): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM botines WHERE id_criatura = :id AND numero_botin = :n');
        $st->execute([':id' => $idCriatura, ':n' => $numero]);
        return $st->fetch() ?: null;
    }

    public function create(int $idCriatura, array $d): void
    {
        $st = $this->pdo->prepare(
            'INSERT INTO botines (id_criatura, numero_botin, nombre_objeto, tipo_objeto, rareza, probabilidad_estrellas, descripcion_efecto)
             VALUES (:id, :n, :obj, :tipo, :rar, :est, :efecto)'
        );
        $st->execute($this->bind($idCriatura, $d));
    }

    public function update(int $idCriatura, array $d): void
    {
        $st = $this->pdo->prepare(
            'UPDATE botines SET nombre_objeto = :obj, tipo_objeto = :tipo, rareza = :rar,
                    probabilidad_estrellas = :est, descripcion_efecto = :efecto
             WHERE id_criatura = :id AND numero_botin = :n'
        );
        $st->execute($this->bind($idCriatura, $d));
    }

    public function delete(int $idCriatura, int $numero): bool
    {
        $st = $this->pdo->prepare('DELETE FROM botines WHERE id_criatura = :id AND numero_botin = :n');
        $st->execute([':id' => $idCriatura, ':n' => $numero]);
        return $st->rowCount() > 0;
    }

    private function bind(int $id, array $d): array
    {
        return [':id' => $id, ':n' => $d['numero_botin'], ':obj' => $d['nombre_objeto'], ':tipo' => $d['tipo_objeto'],
                ':rar' => $d['rareza'], ':est' => $d['probabilidad_estrellas'], ':efecto' => $d['descripcion_efecto']];
    }

    /** Lista del INNER JOIN con filtros y paginación en servidor. */
    public function joinPaginate(array $f, int $page, int $perPage): array
    {
        $w = [];
        $params = [];
        if (($f['q'] ?? '') !== '') {
            $w[] = '(b.nombre_objeto LIKE :q1 OR c.nombre LIKE :q2)';
            $params[':q1'] = $params[':q2'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        if (($f['rareza'] ?? '') !== '') {
            $w[] = 'b.rareza = :rareza';
            $params[':rareza'] = $f['rareza'];
        }
        if (($f['zona'] ?? '') !== '') {
            $w[] = 'c.zona_castillo = :zona';
            $params[':zona'] = $f['zona'];
        }
        if (($f['alma'] ?? '') !== '') {
            $w[] = 'c.tipo_alma = :alma';
            $params[':alma'] = $f['alma'];
        }
        $where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
        $from = 'FROM botines b INNER JOIN criaturas c ON c.id_criatura = b.id_criatura';

        $st = $this->pdo->prepare("SELECT COUNT(*) $from $where");
        $st->execute($params);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);

        $st = $this->pdo->prepare(
            "SELECT b.nombre_objeto, b.tipo_objeto, b.rareza, b.probabilidad_estrellas, b.descripcion_efecto,
                    c.id_criatura, c.nombre AS criatura, c.zona_castillo, c.tipo_alma, c.nombre_alma
             $from $where ORDER BY c.numero_bestiario, b.numero_botin LIMIT :lim OFFSET :off"
        );
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $st->bindValue(':off', ($page - 1) * $perPage, PDO::PARAM_INT);
        $st->execute();

        return ['rows' => $st->fetchAll(), 'total' => $total, 'pages' => $pages, 'page' => $page];
    }
}
