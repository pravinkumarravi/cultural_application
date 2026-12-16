<?php
declare(strict_types=1);

final class PaymentRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function recordPayment(string $cultrno, string $mode, float $amount): string
    {
        $ref = 'TXN' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO payments (cultrno, transaction_ref, payment_mode, amount, status)
                 VALUES (:cultrno, :ref, :mode, :amount, :status)'
            );
            $stmt->execute([
                ':cultrno' => $cultrno,
                ':ref' => $ref,
                ':mode' => $mode,
                ':amount' => $amount,
                ':status' => 'SUCCESS',
            ]);

            $upd = $this->pdo->prepare(
                'UPDATE applications SET payment_status = :status WHERE cultrno = :cultrno'
            );
            $upd->execute([
                ':status' => 'PAID',
                ':cultrno' => $cultrno,
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $ref;
    }

    public function latestForApplication(string $cultrno): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM payments WHERE cultrno = :cultrno ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':cultrno' => $cultrno]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
