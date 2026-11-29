<?php
$statusCode = isset($statusCode) ? (int) $statusCode : \MedTrack\Core\Response::status();
$errorContext = match ($statusCode) {
    403 => ['label' => 'Akses dibatasi', 'title' => 'Halaman ini tidak dapat dibuka'],
    404 => ['label' => 'Halaman tidak ditemukan', 'title' => 'Kami tidak menemukan halaman itu'],
    419 => ['label' => 'Sesi kedaluwarsa', 'title' => 'Sesi perlu diperbarui'],
    default => ['label' => 'Gangguan layanan', 'title' => 'Permintaan belum dapat diproses'],
};
$title = $title ?? $errorContext['title'];
$message = $message ?? match ($statusCode) {
    403 => 'Akun kamu tidak memiliki akses ke halaman ini.',
    404 => 'Alamat halaman mungkin berubah atau tidak tersedia.',
    419 => 'Muat ulang halaman agar sesi dan formulir diperbarui.',
    default => 'Terjadi kendala saat memproses permintaan. Coba lagi beberapa saat.',
};
?>
<section class="empty-state page-state glass-clinical" aria-labelledby="error-title">
    <span class="empty-mark" aria-hidden="true"></span>
    <span class="eyebrow"><?= e($errorContext['label']) ?> · <?= e($statusCode) ?></span>
    <h1 id="error-title"><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
        <a class="btn btn-primary" href="/">Kembali ke halaman utama</a>
        <button class="btn btn-outline-secondary" type="button" data-page-reload>Muat ulang</button>
    </div>
</section>
