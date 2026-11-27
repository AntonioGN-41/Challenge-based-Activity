<?php
/**
 * Acceso a datos de la entidad fuerte `criaturas`. Todas las consultas usan sentencias preparadas.
 */
declare(strict_types=1);

final class CreatureRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Construye el WHERE a partir de los filtros; los marcadores son únicos (prepares nativos). */
    private function where(array $f, array &$params): string
    {
        $w = [];
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w[] = '(nombre LIKE :q1 OR nombre_alma LIKE :q2 OR zona_castillo LIKE :q3)';
            $params[':q1'] = $params[':q2'] = $params[':q3'] = $like;
        }
        if (($f['zona'] ?? '') !== '') {
            $w[] = 'zona_castillo = :zona';
            $params[':zona'] = $f['zona'];
        }
        if (($f['alma'] ?? '') !== '') {
            $w[] = 'tipo_alma = :alma';
            $params[':alma'] = $f['alma'];
        }
        if (($f['jefe'] ?? '') !== '') {
            $w[] = 'es_jefe = :jefe';
            $params[':jefe'] = (int) $f['jefe'];
        }
        return $w ? 'WHERE ' . implode(' AND ', $w) : '';
    }

    /** Lista paginada en servidor: ['rows','total','pages','page']. */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        $params = [];
        $where = $this->where($filters, $params);

        $st = $this->pdo->prepare("SELECT COUNT(*) FROM criaturas $where");
        $st->execute($params);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);

        $st = $this->pdo->prepare("SELECT * FROM criaturas $where ORDER BY numero_bestiario ASC LIMIT :lim OFFSET :off");
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $st->bindValue(':off', ($page - 1) * $perPage, PDO::PARAM_INT);
        $st->execute();

        return ['rows' => $st->fetchAll(), 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM criaturas WHERE id_criatura = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function numberExists(int $number, ?int $excludeId = null): bool
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM criaturas WHERE numero_bestiario = :n AND id_criatura <> :id');
        $st->execute([':n' => $number, ':id' => $excludeId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }

    public function nextNumber(): int
    {
        return (int) $this->pdo->query('SELECT COALESCE(MAX(numero_bestiario), 0) + 1 FROM criaturas')->fetchColumn();
    }

    private const COLS = ['numero_bestiario', 'nombre', 'zona_castillo', 'puntos_vida', 'experiencia',
        'debilidad_elemental', 'resistencia_elemental', 'nombre_alma', 'tipo_alma', 'es_jefe', 'descripcion'];

    public function create(array $d): int
    {
        $cols = implode(', ', self::COLS);
        $ph = implode(', ', array_map(fn($c) => ':' . $c, self::COLS));
        $st = $this->pdo->prepare("INSERT INTO criaturas ($cols) VALUES ($ph)");
        $st->execute($this->bind($d));
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $set = implode(', ', array_map(fn($c) => "$c = :$c", self::COLS));
        $st = $this->pdo->prepare("UPDATE criaturas SET $set WHERE id_criatura = :id");
        $st->execute($this->bind($d) + [':id' => $id]);
    }

    /** Los botines se eliminan en cascada (ON DELETE CASCADE). */
    public function delete(int $id): bool
    {
        $st = $this->pdo->prepare('DELETE FROM criaturas WHERE id_criatura = :id');
        $st->execute([':id' => $id]);
        return $st->rowCount() > 0;
    }

    private function bind(array $d): array
    {
        $out = [];
        foreach (self::COLS as $c) {
            $out[':' . $c] = $d[$c];
        }
        return $out;
    }
}
