<?php
require_once __DIR__ . '/../../helpers/HtmlHelper.php';
require_once __DIR__ . '/../../helpers/Icons.php';

// Config defaults
$title = $listConfig['title'] ?? 'List';
$addUrl = $listConfig['add_url'] ?? '';
$addText = $listConfig['add_text'] ?? 'Add New';
$search = $listConfig['search'] ?? null;
$columns = $listConfig['columns'] ?? [];
$actions = $listConfig['actions'] ?? [];
$pagination = $listConfig['pagination'] ?? null;
$listData = $listData ?? [];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="/earth_grocer/public/css/cms.css">
</head>

<body>

    <div class="page-layout">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <main class="page-content">
            <div class="container">
                <div class="page-header">
                    <h2><?= htmlspecialchars($title) ?></h2>
                    <?php if ($addUrl): ?>
                        <a href="<?= htmlspecialchars($addUrl) ?>" class="button">
                            <?= Icons::get('plus') ?> <?= htmlspecialchars($addText) ?>
                        </a>
                    <?php endif; ?>
                </div>

                <?php flash_alert(); ?>

                <?php // Search Filters Section 
                ?>
                <?php if ($search && !empty($search['fields'])): ?>
                    <section class="search-section">
                        <h3><?= Icons::get('search') ?> Search Filters</h3>
                        <form action="<?= htmlspecialchars($search['action'] ?? '') ?>" method="<?= $search['method'] ?? 'GET' ?>">

                            <?php // Hidden fields 
                            ?>
                            <?php foreach (($search['hidden'] ?? []) as $name => $value): ?>
                                <input type="hidden" name="<?= htmlspecialchars($name) ?>" value="<?= htmlspecialchars($value) ?>">
                            <?php endforeach; ?>

                            <div class="search-fields">
                                <?php foreach ($search['fields'] as $field): ?>
                                    <?php
                                    $type = $field['type'] ?? 'text';
                                    $name = $field['name'] ?? '';
                                    $label = $field['label'] ?? '';
                                    $value = $_GET[$name] ?? $field['value'] ?? '';
                                    $placeholder = $field['placeholder'] ?? '';
                                    $options = $field['options'] ?? [];
                                    ?>
                                    <div class="form-group">
                                        <?php if ($label): ?>
                                            <label for="<?= $name ?>"><?= htmlspecialchars($label) ?></label>
                                        <?php endif; ?>

                                        <?php if ($type === 'select'): ?>
                                            <select id="<?= $name ?>" name="<?= $name ?>">
                                                <?php foreach ($options as $optVal => $optLabel): ?>
                                                    <option value="<?= htmlspecialchars($optVal) ?>" <?= $value == $optVal ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($optLabel) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php else: ?>
                                            <input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>"
                                                value="<?= htmlspecialchars($value) ?>"
                                                placeholder="<?= htmlspecialchars($placeholder) ?>">
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="search-actions">
                                <?php if (!empty($search['reset_url'])): ?>
                                    <a href="<?= htmlspecialchars($search['reset_url']) ?>" class="button secondary">
                                        <?= Icons::get('times') ?> Reset
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($search['show_export'])): ?>
                                    <button type="button" id="exportExcel" value="<?= htmlspecialchars($search['export_name'] ?? 'Export') ?>" class="button secondary">
                                        <?= Icons::get('file-excel') ?> Export
                                    </button>
                                <?php endif; ?>
                                <button type="submit" class="button">
                                    <?= Icons::get('search') ?> Search
                                </button>
                            </div>
                        </form>
                    </section>
                <?php endif; ?>

                <section>
                    <?php if (empty($listData)): ?>
                        <div class="empty-state">
                            <?= Icons::get('inbox') ?>
                            <p>No records found.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <?php foreach ($columns as $col): ?>
                                            <th><?= htmlspecialchars($col['label'] ?? '') ?></th>
                                        <?php endforeach; ?>
                                        <?php if (!empty($actions)): ?>
                                            <th>Actions</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($listData as $row): ?>
                                        <tr>
                                            <?php foreach ($columns as $col): ?>
                                                <td>
                                                    <?php if (isset($col['render']) && is_callable($col['render'])): ?>
                                                        <?= $col['render']($row) ?>
                                                    <?php else: ?>
                                                        <?= htmlspecialchars($row[$col['key']] ?? '') ?>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>

                                            <?php if (!empty($actions)): ?>
                                                <td class="actions">
                                                    <?php foreach ($actions as $action): ?>
                                                        <?php
                                                        $actionType = $action['type'] ?? 'custom';
                                                        if (is_callable($actionType)) {
                                                            $actionType = $actionType($row);
                                                        }
                                                        
                                                        // Handle toggle type - dynamic action based on row data
                                                        if ($actionType === 'toggle' && isset($action['render']) && is_callable($action['render'])) {
                                                            $toggleData = $action['render']($row);
                                                            $actionUrl = $toggleData['url'] ?? '';
                                                            $actionLabel = $toggleData['label'] ?? 'Action';
                                                            $actionIcon = isset($toggleData['icon']) ? Icons::get($toggleData['icon']) : '';
                                                            $actionColor = $toggleData['color'] ?? '#666';
                                                            $confirm = $toggleData['confirm'] ?? '';
                                                            $onclick = $confirm ? "onclick=\"return confirm('" . htmlspecialchars($confirm) . "')\"" : '';
                                                            ?>
                                                            <a href="<?= htmlspecialchars($actionUrl) ?>"
                                                                class="button"
                                                                style="padding: 6px 12px; font-size: 12px; background: <?= $actionColor ?>; border-color: <?= $actionColor ?>;"
                                                                <?= $onclick ?>>
                                                                <?= $actionIcon ? $actionIcon . ' ' : '' ?><?= htmlspecialchars($actionLabel) ?>
                                                            </a>
                                                            <?php
                                                            continue;
                                                        }
                                                        
                                                        $actionUrl = preg_replace_callback('/\{(\w+)\}/', fn($m) => htmlspecialchars($row[$m[1]] ?? ''), $action['url'] ?? '');
                                                        $confirm = $action['confirm'] ?? '';
                                                        if (is_callable($confirm)) {
                                                            $confirm = $confirm($row);
                                                        }


                                                        $onclick = $confirm ? "onclick=\"return confirm('" . htmlspecialchars($confirm) . "')\"" : '';

                                                        // Set class, label and icon based on type
                                                        switch ($actionType) {
                                                            case 'edit':
                                                                $actionClass = 'button secondary';
                                                                $actionLabel = 'Edit';
                                                                break;
                                                            case 'delete':
                                                                $actionClass = 'button danger';
                                                                $actionLabel = 'Delete';
                                                                break;
                                                            case 'deactivate':
                                                                $actionClass = 'button danger';
                                                                $actionLabel = 'Deactivate';
                                                                break;
                                                            case 'activate':
                                                                $actionClass = 'button safe';
                                                                $actionLabel = 'Activate';
                                                                break;
                                                            default:
                                                                $actionClass = 'button secondary';
                                                                $actionLabel = ucfirst($actionType);
                                                        }
                                                        ?>
                                                        <a href="<?= $actionUrl ?>"
                                                            class="<?= $actionClass ?>"
                                                            style="padding: 6px 12px; font-size: 12px;"
                                                            <?= $onclick ?>><?= htmlspecialchars($actionLabel) ?>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php // Pagination 
                        ?>
                        <?php if ($pagination && $pagination['total_pages'] > 1): ?>
                            <div class="pagination">
                                <?php
                                $currentPage = $pagination['current_page'] ?? 1;
                                $totalPages = $pagination['total_pages'] ?? 1;
                                $baseUrl = $pagination['base_url'] ?? '?page=';
                                ?>

                                <?php if ($currentPage > 1): ?>
                                    <a href="<?= $baseUrl . ($currentPage - 1) ?>" class="button secondary">&laquo; Prev</a>
                                <?php endif; ?>

                                <?php
                                $start = max(1, $currentPage - 2);
                                $end = min($totalPages, $currentPage + 2);

                                if ($start > 1): ?>
                                    <a href="<?= $baseUrl ?>1" class="button secondary">1</a>
                                    <?php if ($start > 2): ?>
                                        <span class="ellipsis">...</span>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php for ($i = $start; $i <= $end; $i++): ?>
                                    <a href="<?= $baseUrl . $i ?>"
                                        class="button <?= $i === $currentPage ? 'active' : 'secondary' ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>

                                <?php if ($end < $totalPages): ?>
                                    <?php if ($end < $totalPages - 1): ?>
                                        <span class="ellipsis">...</span>
                                    <?php endif; ?>
                                    <a href="<?= $baseUrl . $totalPages ?>" class="button secondary"><?= $totalPages ?></a>
                                <?php endif; ?>

                                <?php if ($currentPage < $totalPages): ?>
                                    <a href="<?= $baseUrl . ($currentPage + 1) ?>" class="button secondary">Next &raquo;</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>

    <?php if (!empty($search['show_export'])): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
        <script src="/earth_grocer/public/js/export.js"></script>
        <script>
            initExcelExport('exportExcel', <?= !empty($actions) ? 'true' : 'false' ?>);
        </script>
    <?php endif; ?>

</body>

</html>