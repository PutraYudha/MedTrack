<?php $title = $title ?? 'Terjadi kesalahan'; ?>
<section class="empty-state page-state">
    <span class="empty-mark" aria-hidden="true">!</span>
    <h1><?= e($title) ?></h1>
    <p><?= e($message ?? 'Permintaan belum dapat diproses.') ?></p>
    <a class="btn btn-primary" href="/">Kembali ke halaman utama</a>
</section>
