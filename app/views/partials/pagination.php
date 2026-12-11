<?php
/** @var \App\Core\Paginator $paginator */
if (!$paginator->hasPages()) {
    echo '<div class="text-muted small mt-2">' . (int) $paginator->total . ' registro(s).</div>';
    return;
}
$start = max(1, $paginator->page - 2);
$end = min($paginator->lastPage, $paginator->page + 2);
?>
<nav class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
  <div class="text-muted small">
    Mostrando <?= (int) $paginator->from() ?>-<?= (int) $paginator->to() ?> de <?= (int) $paginator->total ?>
  </div>
  <ul class="pagination pagination-sm mb-0">
    <li class="page-item <?= $paginator->page <= 1 ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e($paginator->url(max(1, $paginator->page - 1))) ?>">&laquo;</a>
    </li>
    <?php for ($i = $start; $i <= $end; $i++): ?>
      <li class="page-item <?= $i === $paginator->page ? 'active' : '' ?>">
        <a class="page-link" href="<?= e($paginator->url($i)) ?>"><?= $i ?></a>
      </li>
    <?php endfor; ?>
    <li class="page-item <?= $paginator->page >= $paginator->lastPage ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e($paginator->url(min($paginator->lastPage, $paginator->page + 1))) ?>">&raquo;</a>
    </li>
  </ul>
</nav>
