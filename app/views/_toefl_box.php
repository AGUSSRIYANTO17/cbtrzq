<?php /** @var ?array $toefl hasil Toefl::summarize() */ if (!$toefl) return; ?>
<div class="card border-info mb-3"><div class="card-body">
  <h2 class="h6 mb-2"><i class="bi bi-translate"></i> Skor TOEFL ITP <span class="badge text-bg-secondary fw-normal">estimasi</span></h2>
  <div class="table-responsive"><table class="table table-sm align-middle mb-2">
    <thead><tr><th>Bagian</th><th class="text-end">Benar</th><th class="text-end">Jumlah Soal</th><th class="text-end">Skor Skala</th></tr></thead><tbody>
    <?php foreach ($toefl['sections'] as $sec): ?>
    <tr><td><?= e($sec['label']) ?></td><td class="text-end"><?= (int) $sec['correct'] ?></td><td class="text-end"><?= (int) $sec['total'] ?></td><td class="text-end fw-semibold"><?= (int) $sec['scaled'] ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($toefl['total'] !== null): ?><tfoot><tr class="table-info"><th colspan="3">Skor Total (310 - 677)</th><th class="text-end fs-5"><?= (int) $toefl['total'] ?></th></tr></tfoot><?php endif; ?>
  </table></div>
  <div class="small text-secondary"><?= $toefl['total'] === null ? 'Skor total hanya dihitung bila ujian memuat ketiga bagian (Listening, Structure, Reading). ' : '' ?>Konversi memakai perkiraan linear, bukan tabel resmi ETS.</div>
</div></div>
