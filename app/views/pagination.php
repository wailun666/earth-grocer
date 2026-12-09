<?php
/*
    Reusable pagination bar
    Required variables:
      - $currentPage (Integer)
      - $totalPages (Integer)
      - $pageUrl (String): the base URL for page links, e.g. "category?page="
      - $isPostBack (Boolean, optional): whether to use POST forms instead of GET links
      - $extraParams (String, optional): extra query params, e.g. "&sort=name"
*/

$currentPage = $currentPage ?? null;
$totalPages = $totalPages ?? null;
$isPostBack = $isPostBack ?? false;
$pageUrl = $pageUrl ?? '';

if ($currentPage !== null && $totalPages !== null && $totalPages > 1) {
?>
<style>
    .pagination-container {
        margin-top: 20px;
        text-align: center;
    }
    .pagination-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: inline-flex;
        gap: 5px;
    }
    .pagination-item {
        display: inline-block;
    }
    .pagination-link {
        display: inline-block;
        padding: 8px 12px;
        border: 1px solid #ede7f6;
        background-color: #fff;
        color: #000;
        text-decoration: none;
        cursor: pointer;
    }
    .pagination-link:hover {
        background-color: #ede7f6;
        border-color: #ede7f6;
    }
    .pagination-item.active .pagination-link {
        background-color: #ede7f6;
        border-color: #ede7f6;
        color: #000;
        font-weight: bold;
    }
    .pagination-form {
        display: inline;
    }
    .pagination-button {
        padding: 8px 12px;
        border: 1px solid #ede7f6;
        background-color: #fff;
        color: #000;
        cursor: pointer;
        font-size: inherit;
    }
    .pagination-button:hover {
        background-color: #ede7f6;
        border-color: #ede7f6;
    }
</style>
<div class="pagination-container">
    <nav aria-label="Page navigation">
        <ul class="pagination-list">
            <?php if ($currentPage > 1): ?>
                <li class="pagination-item">
                    <?php if ($isPostBack): ?>
                        <form action="product" method="post" class="pagination-form">
                            <input type="hidden" name="page" value="<?= $currentPage - 1 ?>">
                            <button type="submit" class="pagination-button">&laquo;</button>
                        </form>
                    <?php else: ?>
                        <a class="pagination-link" href="<?= htmlspecialchars($pageUrl) ?><?= $currentPage - 1 ?>">&laquo;</a>
                    <?php endif; ?>
                </li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="pagination-item <?= ($i == $currentPage) ? 'active' : '' ?>">
                    <?php if ($isPostBack): ?>
                        <form action="product" method="post" class="pagination-form">
                            <input type="hidden" name="page" value="<?= $i ?>">
                            <button type="submit" class="pagination-button"><?= $i ?></button>
                        </form>
                    <?php else: ?>
                        <a class="pagination-link" href="<?= htmlspecialchars($pageUrl) ?><?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                </li>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
                <li class="pagination-item">
                    <?php if ($isPostBack): ?>
                        <form action="product" method="post" class="pagination-form">
                            <input type="hidden" name="page" value="<?= $currentPage + 1 ?>">
                            <button type="submit" class="pagination-button">&raquo;</button>
                        </form>
                    <?php else: ?>
                        <a class="pagination-link" href="<?= htmlspecialchars($pageUrl) ?><?= $currentPage + 1 ?>">&raquo;</a>
                    <?php endif; ?>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</div>
<?php } ?> 