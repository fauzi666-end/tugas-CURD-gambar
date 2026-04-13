<?php
function createThumbnail($source_path, $target_path, $width, $height) {
    list($orig_width, $orig_height, $type) = getimagesize($source_path);
    
    switch ($type) {
        case IMAGETYPE_JPEG:
            $source_image = imagecreatefromjpeg($source_path);
            break;
        case IMAGETYPE_PNG:
            $source_image = imagecreatefrompng($source_path);
            break;
        case IMAGETYPE_GIF:
            $source_image = imagecreatefromgif($source_path);
            break;
        default:
            return false;
    }

    $thumb_image = imagecreatetruecolor($width, $height);

    // Handle transparency for PNG and GIF
    if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
        imagealphablending($thumb_image, false);
        imagesavealpha($thumb_image, true);
        $transparent = imagecolorallocatealpha($thumb_image, 255, 255, 255, 127);
        imagefilledrectangle($thumb_image, 0, 0, $width, $height, $transparent);
    }

    imagecopyresampled($thumb_image, $source_image, 0, 0, 0, 0, $width, $height, $orig_width, $orig_height);

    switch ($type) {
        case IMAGETYPE_JPEG:
            imagejpeg($thumb_image, $target_path, 90);
            break;
        case IMAGETYPE_PNG:
            imagepng($thumb_image, $target_path);
            break;
        case IMAGETYPE_GIF:
            imagegif($thumb_image, $target_path);
            break;
    }

    imagedestroy($source_image);
    imagedestroy($thumb_image);
    return true;
}

function getProfileImage($image_name, $username) {
    $path = "uploads/" . $image_name;
    if (!empty($image_name) && file_exists($path) && $image_name !== 'default.png' && $image_name !== 'default_thumb.png') {
        return $path;
    }
    // Fallback ke UI Avatars jika file tidak ada atau default
    return "https://ui-avatars.com/api/?name=" . urlencode($username) . "&background=random&color=fff";
}
?>
