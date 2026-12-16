<?php
declare(strict_types=1);

final class HelpdeskRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function createTicket(array $data): string
    {
        $ticketNo = 'HD' . date('Ymd') . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

        $stmt = $this->pdo->prepare(
            'INSERT INTO helpdesk_tickets
            (ticket_no, is_registered, cultrno, applicant_name, mobile_no, email, category, subject, message, status)
            VALUES
            (:ticket_no, :is_registered, :cultrno, :applicant_name, :mobile_no, :email, :category, :subject, :message, :status)'
        );
        $stmt->execute([
            ':ticket_no' => $ticketNo,
            ':is_registered' => !empty($data['is_registered']) ? 1 : 0,
            ':cultrno' => strtoupper(clean_input($data['cultrno'] ?? '')),
            ':applicant_name' => clean_input($data['applicant_name'] ?? ''),
            ':mobile_no' => clean_input($data['mobile_no'] ?? ''),
            ':email' => strtolower(clean_input($data['email'] ?? '')),
            ':category' => clean_input($data['category'] ?? ''),
            ':subject' => clean_input($data['subject'] ?? ''),
            ':message' => clean_input($data['message'] ?? ''),
            ':status' => 'OPEN',
        ]);

        return $ticketNo;
    }

    public function findTicket(string $ticketNo): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM helpdesk_tickets WHERE ticket_no = :ticket_no LIMIT 1');
        $stmt->execute([':ticket_no' => strtoupper(clean_input($ticketNo))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
