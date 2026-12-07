<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;

class NotificationService
{
    public static function sendWhatsApp(string $phone, string $message): array
    {
        if ((string) App::setting('notif_wa_enabled', '0') !== '1') {
            return ['success' => false, 'message' => 'Notifikasi WhatsApp belum diaktifkan.'];
        }
        $url = trim((string) App::setting('notif_wa_api_url', ''));
        $token = trim((string) App::setting('notif_wa_api_token', ''));
        $provider = strtolower(trim((string) App::setting('notif_wa_provider', 'fonnte')));

        $target = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($target, '0')) {
            $target = '62' . substr($target, 1);
        }
        if ($url === '' || $token === '' || $target === '') {
            return ['success' => false, 'message' => 'URL API, Token WA, atau nomor tujuan kosong.'];
        }

        $headers = ['Authorization: ' . $token];
        if ($provider === 'wablas') {
            $postFields = http_build_query(['phone' => $target, 'message' => $message]);
        } elseif ($provider === 'webhook') {
            $headers[] = 'Content-Type: application/json';
            $postFields = json_encode(['phone' => $target, 'message' => $message], JSON_UNESCAPED_UNICODE);
        } else {
            // Default: Fonnte-compatible API
            $postFields = ['target' => $target, 'message' => $message];
        }

        $res = self::httpPost($url, $postFields, $headers);
        self::logNotif('WA', $target, $res['success'], $res['message']);
        return $res;
    }

    public static function sendTelegram(string $message, ?string $chatId = null): array
    {
        if ((string) App::setting('notif_tg_enabled', '0') !== '1') {
            return ['success' => false, 'message' => 'Notifikasi Telegram belum diaktifkan.'];
        }
        $botToken = trim((string) App::setting('notif_tg_bot_token', ''));
        $targetChat = trim((string) ($chatId ?: App::setting('notif_tg_chat_id', '')));

        if ($botToken === '' || $targetChat === '') {
            return ['success' => false, 'message' => 'Bot Token atau Chat ID Telegram kosong.'];
        }

        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $res = self::httpPost($url, [
            'chat_id' => $targetChat,
            'text' => $message,
            'parse_mode' => 'HTML',
        ]);
        self::logNotif('TELEGRAM', $targetChat, $res['success'], $res['message']);
        return $res;
    }

    public static function sendEmail(string $to, string $subject, string $htmlBody): array
    {
        if ((string) App::setting('notif_email_enabled', '0') !== '1') {
            return ['success' => false, 'message' => 'Notifikasi Email belum diaktifkan.'];
        }
        $to = trim($to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Alamat email tujuan tidak valid.'];
        }

        $fromName = trim((string) App::setting('notif_email_from_name', '')) ?: App::appName();
        $fromEmail = trim((string) App::setting('notif_email_from_address', 'noreply@pmi-jateng.or.id'));
        $host = trim((string) App::setting('notif_email_smtp_host', ''));
        $port = (int) App::setting('notif_email_smtp_port', 587);
        $enc = strtolower(trim((string) App::setting('notif_email_smtp_encryption', 'tls')));
        $user = trim((string) App::setting('notif_email_smtp_user', ''));
        $pass = (string) App::setting('notif_email_smtp_pass', '');

        if ($host === '') {
            $headers = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\nFrom: {$fromName} <{$fromEmail}>\r\n";
            $ok = @mail($to, $subject, $htmlBody, $headers);
            $msg = $ok ? 'Email terkirim via PHP mail().' : 'Gagal mengirim email via PHP mail() (konfigurasi SMTP disarankan).';
            self::logNotif('EMAIL', $to, $ok, $msg);
            return ['success' => $ok, 'message' => $msg];
        }

        try {
            self::smtpSend($host, $port, $enc, $user, $pass, $fromEmail, $fromName, $to, $subject, $htmlBody);
            self::logNotif('EMAIL', $to, true, 'Terkirim via SMTP');
            return ['success' => true, 'message' => 'Email berhasil dikirim via SMTP.'];
        } catch (\Throwable $e) {
            self::logNotif('EMAIL', $to, false, $e->getMessage());
            return ['success' => false, 'message' => 'SMTP Error: ' . $e->getMessage()];
        }
    }

    public static function notifyRegistration(array $orang, array $kegiatan, string $noRegistrasi): void
    {
        if ((string) App::setting('notif_on_register', '1') !== '1') {
            return;
        }
        $nama = $orang['nama_lengkap'] ?? 'Peserta';
        $eventNama = $kegiatan['nama_kegiatan'] ?? 'Kegiatan PMI';

        if (!empty($orang['no_hp'])) {
            $waMsg = "Halo *{$nama}*,\nPendaftaran Anda pada *{$eventNama}* berhasil diterima.\nNo. Registrasi: *{$noRegistrasi}*\n\nSilakan cek status verifikasi & QR Code Anda melalui Portal Peserta.\n_PMI Provinsi Jawa Tengah_";
            self::sendWhatsApp((string) $orang['no_hp'], $waMsg);
        }
        if (!empty($orang['email'])) {
            $html = "<p>Yth. <strong>" . e($nama) . "</strong>,</p><p>Pendaftaran Anda pada kegiatan <strong>" . e($eventNama) . "</strong> telah berhasil diterima dengan Nomor Registrasi <strong>" . e($noRegistrasi) . "</strong>.</p><p>Salam Kemanusiaan,<br>PMI Provinsi Jawa Tengah</p>";
            self::sendEmail((string) $orang['email'], "Bukti Pendaftaran: {$eventNama} ({$noRegistrasi})", $html);
        }
        $tgMsg = "<b>Pendaftaran Baru</b>\nKegiatan: " . e($eventNama) . "\nNama: " . e($nama) . "\nNo. Reg: <code>" . e($noRegistrasi) . "</code>";
        self::sendTelegram($tgMsg);
    }

    public static function notifyVerification(array $peserta, string $status, string $catatan = ''): void
    {
        if ((string) App::setting('notif_on_verify', '1') !== '1') {
            return;
        }
        $nama = $peserta['snapshot_nama'] ?? 'Peserta';
        $noReg = $peserta['no_registrasi'] ?? '';
        $statusText = strtoupper(str_replace('_', ' ', $status));

        if (!empty($peserta['snapshot_no_hp'])) {
            $waMsg = "Halo *{$nama}* ({$noReg}),\nStatus verifikasi dokumen Anda saat ini: *{$statusText}*." . ($catatan !== '' ? "\nCatatan: {$catatan}" : '') . "\n_PMI Provinsi Jawa Tengah_";
            self::sendWhatsApp((string) $peserta['snapshot_no_hp'], $waMsg);
        }
        if (!empty($peserta['snapshot_email'])) {
            $html = "<p>Yth. <strong>" . e($nama) . "</strong> ({$noReg}),</p><p>Status verifikasi dokumen Anda saat ini: <strong>{$statusText}</strong>.</p>" . ($catatan !== '' ? "<p>Catatan petugas: " . e($catatan) . "</p>" : '');
            self::sendEmail((string) $peserta['snapshot_email'], "Update Verifikasi Dokumen ({$noReg})", $html);
        }
    }

    private static function httpPost(string $url, array|string $postFields, array $headers = []): array
    {
        if (!function_exists('curl_init')) {
            return ['success' => false, 'message' => 'Ekstensi PHP cURL tidak tersedia.'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 12,
        ]);
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err !== '') {
            return ['success' => false, 'message' => 'Koneksi gagal: ' . $err];
        }
        if ($code >= 200 && $code < 300) {
            return ['success' => true, 'message' => "Terkirim (HTTP {$code})."];
        }
        return ['success' => false, 'message' => "HTTP {$code}: " . mb_strimwidth((string) $resp, 0, 180, '...')];
    }

    private static function smtpSend(
        string $host,
        int $port,
        string $enc,
        string $user,
        string $pass,
        string $fromEmail,
        string $fromName,
        string $to,
        string $subject,
        string $htmlBody
    ): void {
        $remote = ($enc === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $sock = @stream_socket_client($remote, $errno, $errstr, 12);
        if (!$sock) {
            throw new \RuntimeException("Tidak dapat terhubung ke {$host}:{$port} ({$errstr})");
        }
        $read = static function () use ($sock): string {
            $out = '';
            while ($line = fgets($sock, 515)) {
                $out .= $line;
                if (isset($line[3]) && $line[3] === ' ') break;
            }
            return $out;
        };
        $cmd = static function (string $c, string $expect) use ($sock, $read): void {
            fwrite($sock, $c . "\r\n");
            $r = $read();
            if (!str_starts_with($r, $expect)) {
                throw new \RuntimeException("SMTP rejected ({$c}): " . trim($r));
            }
        };

        $read();
        $cmd('EHLO localhost', '250');
        if ($enc === 'tls') {
            $cmd('STARTTLS', '220');
            stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $cmd('EHLO localhost', '250');
        }
        if ($user !== '') {
            $cmd('AUTH LOGIN', '334');
            $cmd(base64_encode($user), '334');
            $cmd(base64_encode($pass), '235');
        }
        $cmd("MAIL FROM:<{$fromEmail}>", '250');
        $cmd("RCPT TO:<{$to}>", '250');
        $cmd('DATA', '354');

        $headers = [
            "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$fromEmail}>",
            "To: <{$to}>",
            "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
        ];
        $payload = implode("\r\n", $headers) . "\r\n\r\n" . $htmlBody . "\r\n.";
        fwrite($sock, $payload . "\r\n");
        $r = $read();
        if (!str_starts_with($r, '250')) {
            throw new \RuntimeException('SMTP DATA failed: ' . trim($r));
        }
        fwrite($sock, "QUIT\r\n");
        fclose($sock);
    }

    private static function logNotif(string $channel, string $target, bool $ok, string $detail): void
    {
        try {
            $logDir = App::config('paths.logs');
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            $line = sprintf("[%s] [%s] %s -> %s : %s\n", date('Y-m-d H:i:s'), $channel, $ok ? 'OK' : 'FAIL', $target, $detail);
            @file_put_contents($logDir . '/notifications.log', $line, FILE_APPEND);
        } catch (\Throwable) {
        }
    }
}
