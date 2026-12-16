<?php
declare(strict_types=1);

final class FaqRepository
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
        return $this->pdo
            ->query('SELECT * FROM faqs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')
            ->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->pdo
            ->query('SELECT * FROM faqs ORDER BY sort_order ASC, id ASC')
            ->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM faqs WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO faqs (question, answer, sort_order, is_active)
             VALUES (:question, :answer, :sort_order, :is_active)'
        );
        $stmt->execute([
            ':question' => clean_input($data['question'] ?? ''),
            ':answer' => clean_input($data['answer'] ?? ''),
            ':sort_order' => (int) ($data['sort_order'] ?? 0),
            ':is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE faqs
             SET question = :question,
                 answer = :answer,
                 sort_order = :sort_order,
                 is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':question' => clean_input($data['question'] ?? ''),
            ':answer' => clean_input($data['answer'] ?? ''),
            ':sort_order' => (int) ($data['sort_order'] ?? 0),
            ':is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);
    }

    public function toggleActive(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE faqs SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM faqs WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
