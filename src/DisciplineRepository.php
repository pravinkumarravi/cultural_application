<?php
declare(strict_types=1);

final class DisciplineRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActive(): array
    {
        $stmt = $this->pdo->query(
            'SELECT * FROM disciplines WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['norms'] = $this->decodeNorms((string) ($row['norms_json'] ?? '[]'));
        }
        return $rows;
    }

    public function findActiveById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM disciplines WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['norms'] = $this->decodeNorms((string) ($row['norms_json'] ?? '[]'));
        return $row;
    }

    public function findActiveByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM disciplines WHERE code = :code AND is_active = 1 LIMIT 1');
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['norms'] = $this->decodeNorms((string) ($row['norms_json'] ?? '[]'));
        return $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT * FROM disciplines ORDER BY sort_order ASC, id ASC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['norms'] = $this->decodeNorms((string) ($row['norms_json'] ?? '[]'));
        }
        return $rows;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM disciplines WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['norms'] = $this->decodeNorms((string) ($row['norms_json'] ?? '[]'));
        return $row;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO disciplines (code, title, instrument, level_label, gender_constraint, min_age, max_age, age_cutoff_date, image_path, norms_json, sort_order, is_active)
             VALUES (:code, :title, :instrument, :level_label, :gender_constraint, :min_age, :max_age, :age_cutoff_date, :image_path, :norms_json, :sort_order, :is_active)'
        );
        $stmt->execute([
            ':code' => clean_input($data['code'] ?? ''),
            ':title' => clean_input($data['title'] ?? ''),
            ':instrument' => clean_input($data['instrument'] ?? ''),
            ':level_label' => clean_input($data['level_label'] ?? 'Pay Level-2'),
            ':gender_constraint' => clean_input($data['gender_constraint'] ?? 'M'),
            ':min_age' => max(14, (int) ($data['min_age'] ?? 18)),
            ':max_age' => max(0, (int) ($data['max_age'] ?? 30)),
            ':age_cutoff_date' => clean_input($data['age_cutoff_date'] ?? '2026-07-01'),
            ':image_path' => clean_input($data['image_path'] ?? 'assets/img/disciplines/guitar_male.jpg'),
            ':norms_json' => json_encode($data['norms'] ?? [], JSON_UNESCAPED_SLASHES),
            ':sort_order' => (int) ($data['sort_order'] ?? 0),
            ':is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE disciplines
             SET code = :code,
                 title = :title,
                 instrument = :instrument,
                 level_label = :level_label,
                 gender_constraint = :gender_constraint,
                 min_age = :min_age,
                 max_age = :max_age,
                 age_cutoff_date = :age_cutoff_date,
                 image_path = :image_path,
                 norms_json = :norms_json,
                 sort_order = :sort_order,
                 is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':code' => clean_input($data['code'] ?? ''),
            ':title' => clean_input($data['title'] ?? ''),
            ':instrument' => clean_input($data['instrument'] ?? ''),
            ':level_label' => clean_input($data['level_label'] ?? 'Pay Level-2'),
            ':gender_constraint' => clean_input($data['gender_constraint'] ?? 'M'),
            ':min_age' => max(14, (int) ($data['min_age'] ?? 18)),
            ':max_age' => max(0, (int) ($data['max_age'] ?? 30)),
            ':age_cutoff_date' => clean_input($data['age_cutoff_date'] ?? '2026-07-01'),
            ':image_path' => clean_input($data['image_path'] ?? ''),
            ':norms_json' => json_encode($data['norms'] ?? [], JSON_UNESCAPED_SLASHES),
            ':sort_order' => (int) ($data['sort_order'] ?? 0),
            ':is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);
    }

    public function toggleActive(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE disciplines SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM disciplines WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * @return string[]
     */
    private function decodeNorms(string $json): array
    {
        $decoded = json_decode($json, true);
        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }
}
