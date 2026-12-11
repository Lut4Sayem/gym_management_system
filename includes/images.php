<?php
// Photos live in images/<key>.jpg (or .png/.webp). A key with no file shows initials or a plain tile.

// Keys that reuse another photo.
const IMAGE_ALIASES = [
    'banner-admin' => 'banner', 'banner-reception' => 'banner', 'banner-trainer' => 'banner', 'banner-member' => 'banner',
    'action-register' => 'hero', 'action-members' => 'about', 'action-receipt' => 'equipment-dumbbell-set',
];

// URL of the photo for $key, or null if there is none.
function img(string $key, string $base = ''): ?string
{
    $key = IMAGE_ALIASES[$key] ?? $key;
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        if (is_file(__DIR__ . "/../images/$key.$ext")) {
            return $base . "images/$key.$ext";
        }
    }
    return null;
}

// "Dumbbell Set" -> "equipment-dumbbell-set"
function equipment_img_key(string $name): string
{
    return 'equipment-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
}
