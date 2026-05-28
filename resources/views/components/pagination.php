<?php
/**
 * Pagination component.
 * Variables expected: $totalRecords, $currentPage, $totalPages, $queryParams (array)
 */
if (!isset($totalPages) || $totalPages <= 1) return;

$params = $queryParams ?? [];
function buildPageUrl(int $page, array $params): string {
    $params['page'] = $page;
    return '?' . http_build_query($params);
}
?>
<nav aria-label="Page navigation" class="mt-3">
    <ul class="pagination pagination-sm justify-content-center flex-wrap">
        <!-- Previous -->
        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= buildPageUrl($currentPage - 1, $params) ?>" aria-label="Previous">
                <span aria-hidden="true">&laquo;</span>
            </a>
        </li>

        <?php
        $start = max(1, $currentPage - 2);
        $end   = min($totalPages, $currentPage + 2);
        if ($start > 1): ?>
            <li class="page-item"><a class="page-link" href="<?= buildPageUrl(1, $params) ?>">1</a></li>
            <?php if ($start > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
        <?php endif; ?>

        <?php for ($i = $start; $i <= $end; $i++): ?>
            <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                <a class="page-link" href="<?= buildPageUrl($i, $params) ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>

        <?php if ($end < $totalPages): ?>
            <?php if ($end < $totalPages - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
            <li class="page-item"><a class="page-link" href="<?= buildPageUrl($totalPages, $params) ?>"><?= $totalPages ?></a></li>
        <?php endif; ?>

        <!-- Next -->
        <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= buildPageUrl($currentPage + 1, $params) ?>" aria-label="Next">
                <span aria-hidden="true">&raquo;</span>
            </a>
        </li>
    </ul>
    <p class="text-center text-muted small">
        Page <?= $currentPage ?> of <?= $totalPages ?>
        (<?= number_format($totalRecords) ?> total records)
    </p>
</nav>
