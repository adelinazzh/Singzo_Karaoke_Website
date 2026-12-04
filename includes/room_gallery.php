<?php

$roomGalleryType = strtolower($room['nama_type']);
if (!in_array($roomGalleryType, array('small', 'medium', 'vip'), true)) {
    $roomGalleryType = 'vip';
}
$roomGalleryVariant = isset($roomGalleryVariant)
    && in_array($roomGalleryVariant, array('card', 'detail', 'booking'), true)
    ? $roomGalleryVariant
    : 'card';
$roomGalleryId = 'room-gallery-' . (int) $room['id_room'];
$roomGalleryImages = array();

for ($imageNumber = 1; $imageNumber <= 3; $imageNumber++) {
    $imagePath = 'assets/images/rooms/' . $roomGalleryType . '-' . $imageNumber . '.jpg';
    $imageFile = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $imagePath);
    if (is_file($imageFile)) {
        $roomGalleryImages[] = array(
            'path' => $imagePath,
            'number' => $imageNumber
        );
    }
}
?>
<div id="<?php echo e($roomGalleryId); ?>"
     class="carousel slide room-gallery room-gallery--<?php echo e($roomGalleryVariant); ?> room-visual--<?php echo e($roomGalleryType); ?>"
     data-room-gallery
     role="region"
     aria-roledescription="carousel"
     aria-label="Galeri foto <?php echo e($room['nama_room']); ?>">
    <div class="carousel-inner">
        <?php if ($roomGalleryImages) { ?>
            <?php foreach ($roomGalleryImages as $index => $image) { ?>
                <div class="carousel-item<?php echo $index === 0 ? ' active' : ''; ?>">
                    <img class="d-block w-100"
                         src="<?php echo e(appUrl($image['path'])); ?>"
                         alt="<?php echo e($room['nama_room']); ?> - foto <?php echo (int) $image['number']; ?>"
                         loading="lazy"
                         decoding="async">
                </div>
            <?php } ?>
        <?php } else { ?>
            <div class="carousel-item active">
                <div class="room-gallery__placeholder">
                    <i class="bi bi-image" aria-hidden="true"></i>
                    <span>Foto ruangan belum tersedia</span>
                    <small><?php echo e($roomGalleryType); ?>-1.jpg / <?php echo e($roomGalleryType); ?>-2.jpg / <?php echo e($roomGalleryType); ?>-3.jpg</small>
                </div>
            </div>
        <?php } ?>
    </div>
    <?php if (count($roomGalleryImages) > 1) { ?>
        <div class="carousel-indicators">
            <?php foreach ($roomGalleryImages as $index => $image) { ?>
                <button type="button"
                        data-bs-target="#<?php echo e($roomGalleryId); ?>"
                        data-bs-slide-to="<?php echo (int) $index; ?>"
                        class="<?php echo $index === 0 ? 'active' : ''; ?>"
                        aria-label="Tampilkan foto <?php echo (int) ($index + 1); ?>"
                        <?php echo $index === 0 ? 'aria-current="true"' : ''; ?>></button>
            <?php } ?>
        </div>
        <button class="carousel-control-prev" type="button"
                data-bs-target="#<?php echo e($roomGalleryId); ?>"
                data-bs-slide="prev"
                aria-label="Foto sebelumnya">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        </button>
        <button class="carousel-control-next" type="button"
                data-bs-target="#<?php echo e($roomGalleryId); ?>"
                data-bs-slide="next"
                aria-label="Foto berikutnya">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
        </button>
    <?php } ?>
    <span class="room-visual__type"><?php echo e($room['nama_type']); ?> room</span>
</div>
