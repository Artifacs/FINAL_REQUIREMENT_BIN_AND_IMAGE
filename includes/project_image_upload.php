<?php

const PROJECT_IMAGE_LIMIT = 2 * 1024 * 1024;
const PROJECT_IMAGE_TYPES = [
    'image/jpeg' => 'imagejpeg',
    'image/png' => 'imagepng',
    'image/webp' => 'imagewebp',
];

/** Validate and re-encode an optional upload as one raster image. */
function project_image_upload(array $file): ?array
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new InvalidArgumentException('Choose an image no larger than 2 MB.');
    }

    $path = $file['tmp_name'] ?? null;
    if ($error !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)) {
        throw new InvalidArgumentException('The image could not be uploaded. Please select it again.');
    }
    if (($file['size'] ?? 0) > PROJECT_IMAGE_LIMIT) {
        throw new InvalidArgumentException('Choose an image no larger than 2 MB.');
    }

    $info = @getimagesize($path);
    $mime = $info['mime'] ?? '';
    $encode = PROJECT_IMAGE_TYPES[$mime] ?? null;
    if (!$encode || !function_exists('imagecreatefromstring') || !function_exists($encode)) {
        throw new InvalidArgumentException('Choose a valid JPEG, PNG, or WebP image.');
    }
    if ($info[0] > 3000 || $info[1] > 3000) {
        throw new InvalidArgumentException('Choose an image no larger than 3000 × 3000 pixels.');
    }

    $bytes = @file_get_contents($path);
    $image = $bytes === false ? false : @imagecreatefromstring($bytes);
    if ($image === false) {
        throw new InvalidArgumentException('This image could not be opened. Choose another file.');
    }
    if ($mime !== 'image/jpeg') {
        imagesavealpha($image, true);
    }
    ob_start();
    try {
        $saved = @$encode($image);
        $data = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if (!$saved || !$data || strlen($data) > PROJECT_IMAGE_LIMIT) {
        throw new InvalidArgumentException('The image is too large after processing. Choose a smaller image.');
    }
    return ['data' => $data, 'mime' => $mime];
}
