<?php

const MIME_GAMBAR_UPLOAD = ['image/jpeg', 'image/png', 'image/webp'];
const MIME_PDF_UPLOAD = ['application/pdf'];
const MIME_LAMPIRAN_PENGADUAN_UPLOAD = ['image/jpeg', 'image/png', 'application/pdf'];

function mime_upload_valid(string $tmpFile, array $mimeValid): bool
{
    if ($tmpFile === '' || !is_uploaded_file($tmpFile)) {
        return false;
    }

    if (!function_exists('finfo_open')) {
        return false;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        return false;
    }

    $mime = finfo_file($finfo, $tmpFile);
    finfo_close($finfo);

    return is_string($mime) && in_array($mime, $mimeValid, true);
}
