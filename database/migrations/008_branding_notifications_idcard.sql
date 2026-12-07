-- Migration 008: App Logo & Favicon, Notification Settings (WA/Telegram/Email), ID Card Header Option
SET NAMES utf8mb4;

ALTER TABLE `template_idcard`
  ADD COLUMN `show_default_header` TINYINT(1) NOT NULL DEFAULT 1 AFTER `warna_aksen`;

INSERT INTO `pengaturan` (`setting_key`, `setting_value`, `setting_group`, `deskripsi`) VALUES
('app_logo_path', '', 'branding', 'Path file Logo Aplikasi (PNG/JPG/SVG)'),
('app_favicon_path', '', 'branding', 'Path file Favicon Aplikasi (PNG/ICO/SVG)'),
('notif_wa_enabled', '0', 'notifikasi', 'Aktifkan Notifikasi WhatsApp (1=Ya, 0=Tidak)'),
('notif_wa_provider', 'fonnte', 'notifikasi', 'Provider Gateway WhatsApp (fonnte/wablas/webhook)'),
('notif_wa_api_url', 'https://api.fonnte.com/send', 'notifikasi', 'URL Endpoint API Gateway WhatsApp'),
('notif_wa_api_token', '', 'notifikasi', 'Token / API Key Gateway WhatsApp'),
('notif_tg_enabled', '0', 'notifikasi', 'Aktifkan Notifikasi Telegram Bot (1=Ya, 0=Tidak)'),
('notif_tg_bot_token', '', 'notifikasi', 'Token Bot Telegram (@BotFather)'),
('notif_tg_chat_id', '', 'notifikasi', 'Chat ID / Group ID Tujuan Telegram'),
('notif_email_enabled', '0', 'notifikasi', 'Aktifkan Notifikasi Email (1=Ya, 0=Tidak)'),
('notif_email_from_name', 'SIM-KEGIATAN PMI Prov. Jawa Tengah', 'notifikasi', 'Nama Pengirim Email'),
('notif_email_from_address', 'noreply@pmi-jateng.or.id', 'notifikasi', 'Alamat Email Pengirim'),
('notif_email_smtp_host', '', 'notifikasi', 'Host SMTP Server (mis. smtp.gmail.com)'),
('notif_email_smtp_port', '587', 'notifikasi', 'Port SMTP (587=TLS, 465=SSL)'),
('notif_email_smtp_encryption', 'tls', 'notifikasi', 'Enkripsi SMTP (tls/ssl/none)'),
('notif_email_smtp_user', '', 'notifikasi', 'Username / Email SMTP'),
('notif_email_smtp_pass', '', 'notifikasi', 'Password / App Password SMTP'),
('notif_on_register', '1', 'notifikasi', 'Kirim notifikasi otomatis saat peserta mendaftar'),
('notif_on_verify', '1', 'notifikasi', 'Kirim notifikasi otomatis saat verifikasi/persetujuan dokumen')
ON DUPLICATE KEY UPDATE `setting_group` = VALUES(`setting_group`), `deskripsi` = VALUES(`deskripsi`);
