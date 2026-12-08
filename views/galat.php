<div class="mx-auto max-w-xl rounded-xl border border-red-200 bg-white p-6 shadow-sm">
  <h1 class="text-lg font-semibold text-red-700"><?= e($judul ?? 'Terjadi kesalahan') ?></h1>
  <p class="mt-2 text-sm text-slate-600"><?= e($pesan ?? '') ?></p>
  <a href="<?= e(url('beranda')) ?>"
     class="mt-4 inline-block rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white
            shadow-sm transition hover:bg-brand-700">Kembali ke beranda</a>
</div>
