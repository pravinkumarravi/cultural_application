<?php
declare(strict_types=1);

final class OtpService
{
    public static function generate(PDO $pdo, string $mobile): string
    {
        $otp = (string) random_int(100000, 999999);
        $expiresAt = date('Y-m-d H:i:s', time() + 600);

        $stmt = $pdo->prepare(
            'INSERT INTO otp_verifications (session_id, mobile_no, otp_code, expires_at, verified)
             VALUES (:sid, :mobile, :otp, :exp, 0)'
        );
        $stmt->execute([
            ':sid' => session_id(),
            ':mobile' => $mobile,
            ':otp' => $otp,
            ':exp' => $expiresAt,
        ]);

        if (defined('LOG_DIR')) {
            if (!is_dir(LOG_DIR)) {
                mkdir(LOG_DIR, 0775, true);
            }
            @file_put_contents(
                LOG_DIR . '/otp_debug.log',
                sprintf("[%s] Mobile: %s | OTP: %s\n", date('Y-m-d H:i:s'), $mobile, $otp),
                FILE_APPEND
            );
        }

        return $otp;
    }

    public static function verify(PDO $pdo, string $mobile, string $otpInput): bool
    {
        $stmt = $pdo->prepare(
            'SELECT id, otp_code, expires_at FROM otp_verifications
             WHERE session_id = :sid AND mobile_no = :mobile AND verified = 0
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([
            ':sid' => session_id(),
            ':mobile' => $mobile,
        ]);
        $row = $stmt->fetch();

        if (!$row || $row['otp_code'] !== $otpInput || strtotime((string) $row['expires_at']) < time()) {
            return false;
        }

        $pdo->prepare('UPDATE otp_verifications SET verified = 1 WHERE id = :id')
            ->execute([':id' => $row['id']]);

        return true;
    }
}
