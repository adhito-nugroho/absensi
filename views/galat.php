<div class="mx-auto max-w-xl">
  <div class="card">
    <div class="card-body text-center">
      <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-rose-50 text-rose-600">
        <?= ikon('alert', 'h-7 w-7') ?>
      </div>
      <h1 class="mt-4 text-lg font-semibold text-slate-900"><?= e($judul ?? 'Terjadi kesalahan') ?></h1>
      <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500"><?= e($pesan ?? '') ?></p>
      <div class="mt-5 flex flex-wrap justify-center gap-2">
        <a href="<?= e(url('beranda')) ?>" class="btn btn-primary">
          <?= ikon('beranda', 'h-4 w-4') ?> Kembali ke beranda
        </a>
        <button type="button" onclick="history.back()" class="btn btn-secondary">
          <?= ikon('panah', 'h-4 w-4') ?> Halaman sebelumnya
        </button>
      </div>
    </div>
  </div>
</div>
