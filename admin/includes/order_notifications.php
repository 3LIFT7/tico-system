<?php
/**
 * Customer email notifications for order actions.
 * File: admin/includes/order_notifications.php
 *
 * Shared by admin/orders.php and admin/order_detail.php.
 * Each helper returns a short HTML note for the admin alert saying whether
 * the email went out. Expects $order to contain order_id, customer_name,
 * customer_email.
 */

require_once __DIR__ . '/../../includes/mailer.php';

/** Email the customer about a shipping status change. */
function notify_shipping_update(array $order, string $new_status, string $tracking_number, string $tracking_url): string {
    $statuses = [
        'Pending'    => ['#f59e0b', 'Your order has been received and is awaiting processing.'],
        'Processing' => ['#0ea5e9', 'Good news — your order is now being prepared for shipment.'],
        'Shipped'    => ['#3b82f6', 'Your order is on its way to you!'],
        'Delivered'  => ['#059669', 'Your order has been delivered. We hope everything arrived in perfect condition!'],
    ];
    [$color, $intro] = $statuses[$new_status] ?? ['#64748b', 'Your order status has been updated.'];

    $tracking_html = '';
    if ($tracking_number !== '' || $tracking_url !== '') {
        $tracking_html = '<div style="background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:16px 20px; margin:20px 0;">';
        if ($tracking_number !== '') {
            $tracking_html .= '<p style="margin:0 0 6px; color:#374151;"><strong>Tracking Number:</strong> ' . htmlspecialchars($tracking_number) . '</p>';
        }
        if ($tracking_url !== '') {
            $tracking_html .= '<p style="margin:0;"><a href="' . htmlspecialchars($tracking_url) . '" style="color:#f57c00; font-weight:600;">Track your shipment &rarr;</a></p>';
        }
        $tracking_html .= '</div>';
    }

    $content = '
        <p style="color:#374151; line-height:1.6;">' . $intro . '</p>
        <div style="text-align:center; margin:24px 0;">
            <p style="margin:0 0 8px; font-size:0.82rem; color:#9ca3af; text-transform:uppercase; letter-spacing:1px;">Order #' . (int)$order['order_id'] . ' &mdash; Status</p>
            ' . tico_mail_badge($new_status, $color) . '
        </div>
        ' . $tracking_html . '
        <p style="color:#6b7280; font-size:0.88rem; line-height:1.6;">If you have any questions about your order, just reply to this email.</p>';

    $alt = "Hi {$order['customer_name']},\n\nOrder #{$order['order_id']} status update: {$new_status}.\n"
         . ($tracking_number !== '' ? "Tracking number: {$tracking_number}\n" : '')
         . ($tracking_url !== '' ? "Track here: {$tracking_url}\n" : '');

    $sent = tico_send_mail(
        $order['customer_email'],
        $order['customer_name'],
        "Order #{$order['order_id']} Update: {$new_status}",
        'Shipping Status Update',
        $content,
        $alt
    );
    return $sent
        ? " A notification email was sent to " . htmlspecialchars($order['customer_email']) . "."
        : " <strong>Note:</strong> the notification email could not be sent (check SMTP settings).";
}

/** Email the customer a free-form message from the admin about their order. */
function notify_custom_message(array $order, string $message): string {
    $order_id = (int)$order['order_id'];

    $content = '
        <p style="color:#374151; line-height:1.6;">You have a new message from our team regarding your order <strong>#' . $order_id . '</strong>:</p>
        <div style="background:#fff; border-left:4px solid #f57c00; border-radius:8px; padding:14px 18px; margin:20px 0;">
            <p style="margin:0 0 4px; font-size:0.82rem; color:#9ca3af; text-transform:uppercase; letter-spacing:1px;">Message from our team</p>
            <p style="margin:0; color:#374151; line-height:1.6;">' . nl2br(htmlspecialchars($message)) . '</p>
        </div>
        <p style="color:#6b7280; font-size:0.88rem; line-height:1.6;">If you have any questions, just reply to this email.</p>';

    $sent = tico_send_mail(
        $order['customer_email'],
        $order['customer_name'],
        "A Message About Your Order #$order_id",
        'Message From TICO',
        $content,
        "Hi {$order['customer_name']},\n\nMessage regarding your order #$order_id:\n\n$message"
    );
    return $sent
        ? " A message email was sent to " . htmlspecialchars($order['customer_email']) . "."
        : " <strong>Note:</strong> the message email could not be sent (check SMTP settings).";
}

/** Email the customer that their order was cancelled. */
function notify_order_cancelled(array $order, string $cancellation_message): string {
    $order_id = (int)$order['order_id'];

    $content = '
        <p style="color:#374151; line-height:1.6;">We\'re sorry to let you know that your order <strong>#' . $order_id . '</strong> has been cancelled.</p>
        <div style="text-align:center; margin:24px 0;">' . tico_mail_badge('Cancelled', '#dc3545') . '</div>'
        . ($cancellation_message !== ''
            ? '<div style="background:#fff; border-left:4px solid #dc3545; border-radius:8px; padding:14px 18px; margin:20px 0;">
                   <p style="margin:0 0 4px; font-size:0.82rem; color:#9ca3af; text-transform:uppercase; letter-spacing:1px;">Message from our team</p>
                   <p style="margin:0; color:#374151; line-height:1.6;">' . nl2br(htmlspecialchars($cancellation_message)) . '</p>
               </div>'
            : '') . '
        <p style="color:#6b7280; font-size:0.88rem; line-height:1.6;">If you have any questions, you can reply to this email.</p>';

    $sent = tico_send_mail(
        $order['customer_email'],
        $order['customer_name'],
        "Order #$order_id Has Been Cancelled",
        'Order Cancellation',
        $content,
        "Hi {$order['customer_name']},\n\nYour order #$order_id has been cancelled."
        . ($cancellation_message !== '' ? "\n\nMessage from our team: $cancellation_message" : '')
    );
    return $sent
        ? " A notification email was sent to " . htmlspecialchars($order['customer_email']) . "."
        : " <strong>Note:</strong> the notification email could not be sent (check SMTP settings).";
}
