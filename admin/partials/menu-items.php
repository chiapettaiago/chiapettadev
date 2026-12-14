<?php
$headings = ['/admin/posts'=>'Conteúdo', '/admin/aparencia'=>'Site', '/admin/backups'=>'Sistema'];
?>
<ul class="cms-tree">
    <?php foreach ($adminMenu as $item):
        $active = cms_menu_group_active($currentPath, $currentQuery, $item);
        $label = htmlspecialchars($item['label']);
    ?>
        <?php if (isset($headings[$item['href']])): ?>
            <li class="tree-heading"><?= $headings[$item['href']] ?></li>
        <?php endif; ?>
        <li>
            <?php if (!empty($item['children'])): ?>
                <details name="<?= $menuGroup ?>" <?= $active ? 'open class="current-group"' : '' ?>>
                    <summary class="tree-row" aria-label="<?= $label ?>" title="<?= $label ?>">
                        <i aria-hidden="true" class="<?= htmlspecialchars($item['icon']) ?>"></i>
                        <span><?= $label ?></span>
                        <i aria-hidden="true" class="fas fa-chevron-right tree-arrow"></i>
                    </summary>
                    <ul>
                        <?php foreach ($item['children'] as $child): ?>
                            <li>
                                <a href="<?= htmlspecialchars($child['href']) ?>" <?= cms_menu_item_active($currentPath, $currentQuery, $child) ? 'aria-current="page"' : '' ?>>
                                    <?= htmlspecialchars($child['label']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php else: ?>
                <a class="tree-row" href="<?= htmlspecialchars($item['href']) ?>" title="<?= $label ?>" aria-label="<?= $label ?>" <?= $active ? 'aria-current="page"' : '' ?>>
                    <i aria-hidden="true" class="<?= htmlspecialchars($item['icon']) ?>"></i>
                    <span><?= $label ?></span>
                </a>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
