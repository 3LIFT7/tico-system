<?php
/**
 * Shared Email Helper
 * File: includes/mailer.php
 *
 * Usage:
 *   require_once __DIR__ . '/../includes/mailer.php';
 *   $sent = tico_send_mail($email, $name, 'Subject', 'Heading', '<p>HTML content...</p>', 'Plain text fallback');
 *
 * Sending is best-effort: failures are logged via error_log() and false is
 * returned so the calling page can continue (a failed email must never block
 * an admin action).
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!function_exists('tico_load_env')) {
    function tico_load_env(): void {
        static $loaded = false;
        if ($loaded) return;
        $loaded = true;

        $path = __DIR__ . '/../.env';
        if (!file_exists($path)) return;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '#')) continue;
            [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
            $key   = trim($key);
            $value = trim(trim($value), '"\'');
            if ($key !== '' && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
}

if (!function_exists('tico_send_mail')) {
    /**
     * Send a branded TICO email.
     *
     * @param string $toEmail     Recipient email address
     * @param string $toName      Recipient display name
     * @param string $subject     Email subject line
     * @param string $heading     Heading shown inside the email body
     * @param string $contentHtml HTML fragment for the body (already escaped where needed)
     * @param string $altBody     Plain-text fallback (auto-derived from HTML if empty)
     */
    function tico_send_mail(string $toEmail, string $toName, string $subject, string $heading, string $contentHtml, string $altBody = ''): bool {
        tico_load_env();

        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            error_log("[TICO Mailer] Invalid recipient address: $toEmail");
            return false;
        }
        if (empty($_ENV['SMTP_USER']) || empty($_ENV['SMTP_PASS'])) {
            error_log("[TICO Mailer] SMTP credentials missing in .env — email to $toEmail not sent.");
            return false;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = $_ENV['SMTP_USER'];
            $mail->Password   = $_ENV['SMTP_PASS'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int)($_ENV['SMTP_PORT'] ?? 587);
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($_ENV['SMTP_USER'], 'TICO System');
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = '
                <div style="font-family: Inter, Arial, sans-serif; max-width: 520px; margin: 0 auto; padding: 32px; background: #f9fafb; border-radius: 12px;">
                    <div style="text-align: center; margin-bottom: 24px;">
                        <h1 style="color: #f57c00; font-size: 2rem; margin: 0;">TICO</h1>
                        <p style="color: #6b7280; font-size: 0.9rem; margin-top: 4px;">AL-Tarteel Investment Co. Ltd.</p>
                    </div>
                    <h2 style="color: #111827; font-size: 1.3rem; margin-bottom: 8px;">' . htmlspecialchars($heading) . '</h2>
                    <p style="color: #374151; line-height: 1.6;">Hi <strong>' . htmlspecialchars($toName) . '</strong>,</p>
                    ' . $contentHtml . '
                    <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 24px 0;">
                    <p style="color: #9ca3af; font-size: 0.8rem; text-align: center;">&copy; ' . date('Y') . ' AL-Tarteel Investment Co. Ltd. (TICO)</p>
                </div>';
            $mail->AltBody = $altBody !== '' ? $altBody : trim(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $contentHtml)));

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("[TICO Mailer] Failed to send '$subject' to $toEmail: " . $mail->ErrorInfo);
            return false;
        }
    }
}

if (!function_exists('tico_mail_badge')) {
    /** Small colored status pill for use inside email bodies. */
    function tico_mail_badge(string $text, string $color = '#f57c00'): string {
        return '<span style="display:inline-block; background:' . $color . '; color:#fff; padding:4px 14px; border-radius:999px; font-size:0.85rem; font-weight:700; letter-spacing:0.5px;">'
            . htmlspecialchars($text) . '</span>';
    }
}

if (!function_exists('tico_send_order_receipt')) {
    /**
     * Fetch order details and send a beautifully formatted HTML receipt to the customer.
     */
    function tico_send_order_receipt(PDO $pdo, $order_ids): bool {
        if (!is_array($order_ids)) {
            $order_ids = [$order_ids];
        }
        if (empty($order_ids)) return false;

        $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
        
        $stmt = $pdo->prepare("
            SELECT o.*, oi.quantity, oi.unit_price, oi.subtotal, p.product_name, u.name as user_name, u.email as user_email
            FROM orders o
            JOIN order_items oi ON o.order_id = oi.order_id
            JOIN products p ON oi.product_id = p.product_id
            JOIN users u ON o.user_id = u.user_id
            WHERE o.order_id IN ($placeholders)
            ORDER BY o.order_id ASC
        ");
        $stmt->execute($order_ids);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($items)) return false;

        $user_name = $items[0]['user_name'];
        $user_email = $items[0]['user_email'];

        $orders_data = [];
        foreach ($items as $item) {
            $oid = $item['order_id'];
            if (!isset($orders_data[$oid])) {
                $orders_data[$oid] = [
                    'total_amount' => $item['total_amount'],
                    'items' => []
                ];
            }
            $orders_data[$oid]['items'][] = $item;
        }

        $html = '<p style="margin-bottom:20px;">Thank you for your purchase! Here is your receipt:</p>';
        $html .= '<div style="background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:20px;">';
        
        $total_paid = 0;
        foreach ($orders_data as $oid => $data) {
            $html .= '<h3 style="margin:0 0 12px 0; color:#111827; font-size:1.1rem;">Order #' . htmlspecialchars($oid) . '</h3>';
            foreach ($data['items'] as $item) {
                $html .= '<div style="display:flex; justify-content:space-between; margin-bottom:8px;">';
                $html .= '<span style="color:#4b5563;">' . htmlspecialchars($item['product_name']) . ' <span style="font-size:0.85rem;color:#9ca3af;">(Qty: ' . $item['quantity'] . ')</span></span>';
                $item_total = $item['quantity'] * $item['unit_price'];
                $html .= '<span style="color:#111827; font-weight:600;">SDG ' . number_format((float)$item_total, 2) . '</span>';
                $html .= '</div>';
            }
            
            $items_total = array_sum(array_map(function($i) { return $i['quantity'] * $i['unit_price']; }, $data['items']));
            $shipping = $data['total_amount'] - $items_total;
            
            if ($shipping > 0) {
                $html .= '<div style="display:flex; justify-content:space-between; margin-bottom:8px;">';
                $html .= '<span style="color:#4b5563;">Shipping</span>';
                $html .= '<span style="color:#111827; font-weight:600;">SDG ' . number_format((float)$shipping, 2) . '</span>';
                $html .= '</div>';
            }
            
            $html .= '<div style="display:flex; justify-content:space-between; margin-top:12px; margin-bottom:16px; font-weight:600; padding-top:12px; border-top:1px dashed #e5e7eb;">';
            $html .= '<span>Order Total</span>';
            $html .= '<span>SDG ' . number_format((float)$data['total_amount'], 2) . '</span>';
            $html .= '</div>';
            
            $total_paid += $data['total_amount'];
        }
        
        $html .= '<hr style="border:none; border-top:1px solid #e5e7eb; margin:16px 0;">';
        $html .= '<div style="display:flex; justify-content:space-between; font-size:1.1rem; font-weight:700;">';
        $html .= '<span>Grand Total</span>';
        $html .= '<span style="color:#059669;">SDG ' . number_format((float)$total_paid, 2) . '</span>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '<p style="margin-top:24px; color:#6b7280; font-size:0.9rem;">You can track your order status in your TICO dashboard. If you made payment via Bank Transfer, please remember to send us your proof of payment.</p>';

        return tico_send_mail($user_email, $user_name, 'Your TICO Order Receipt', 'Order Confirmed!', $html);
    }
}
