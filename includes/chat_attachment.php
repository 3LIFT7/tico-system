<?php

/**
 * Shared chat attachment handler.
 * File: includes/chat_attachment.php
 *
 * Validates and stores a file uploaded in a chat message. Used by both
 * api/chat_api.php (customer/buyer) and admin/chats.php (supplier).
 */

if (!function_exists('tico_chat_allowed_types')) {

    function tico_chat_allowed_types(): array
    {
        return [
            // images (rendered inline)
            'jpg' => 'image', 'jpeg' => 'image', 'png' => 'image',
            'gif' => 'image', 'webp' => 'image',
            // documents / files (shown as a download link)
            'pdf' => 'file', 'doc' => 'file', 'docx' => 'file',
            'xls' => 'file', 'xlsx' => 'file', 'ppt' => 'file', 'pptx' => 'file',
            'txt' => 'file', 'csv' => 'file', 'zip' => 'file',
        ];
    }

    /**
     * Validate and store an uploaded chat file.
     *
     * @return array|null ['path','name','type'] on success, null if no file sent.
     * @throws RuntimeException on an invalid/oversized/failed upload.
     */
    function tico_handle_chat_upload(?array $file): ?array
    {
        if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('File upload failed. Please try again.');
        }
        if ($file['size'] > 10 * 1024 * 1024) {
            throw new RuntimeException('File too large (maximum 10 MB).');
        }

        $orig    = $file['name'];
        $ext     = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $allowed = tico_chat_allowed_types();
        if (!isset($allowed[$ext])) {
            throw new RuntimeException('That file type is not allowed.');
        }
        $type = $allowed[$ext];

        // For images, confirm the file really is an image.
        if ($type === 'image' && @getimagesize($file['tmp_name']) === false) {
            throw new RuntimeException('That image appears to be invalid.');
        }

        $dir = __DIR__ . '/../uploads/chat/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $safe = 'chat_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . $safe)) {
            throw new RuntimeException('Could not save the file. Please try again.');
        }

        return [
            'path' => 'uploads/chat/' . $safe,   // relative to project root
            'name' => mb_substr($orig, 0, 255),
            'type' => $type,
        ];
    }

    /**
     * Build safe HTML for an attachment inside a chat bubble.
     * $prefix turns the project-root-relative stored path into one the
     * current page can reach (e.g. '../' from customer/ or admin/).
     */
    function tico_render_attachment(?string $path, ?string $name, ?string $type, string $prefix = ''): string
    {
        if (!$path) {
            return '';
        }
        $url = htmlspecialchars($prefix . $path, ENT_QUOTES);
        $nm  = htmlspecialchars($name ?? 'attachment', ENT_QUOTES);

        if ($type === 'image') {
            return '<a href="' . $url . '" target="_blank" rel="noopener">'
                 . '<img src="' . $url . '" alt="' . $nm . '" '
                 . 'style="max-width:230px;max-height:230px;border-radius:10px;display:block;margin-top:6px;cursor:pointer;"></a>';
        }
        return '<a href="' . $url . '" target="_blank" rel="noopener" download '
             . 'style="display:inline-flex;align-items:center;gap:7px;margin-top:6px;padding:8px 12px;'
             . 'background:rgba(0,0,0,0.06);border-radius:8px;color:inherit;text-decoration:none;font-size:13px;font-weight:600;max-width:230px;">'
             . '<i class="fa-solid fa-paperclip"></i> <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' . $nm . '</span></a>';
    }
}
