<?php
include_once __DIR__ . '/include/header.php';
require_once __DIR__ . '/include/role_matrix.php';

$matrix = managementRoleMatrix();
?>

<h1 style="margin-top:0;">Management Role Matrix</h1>
<p style="color:#6b7280;">Role-wise responsibilities and permission mapping</p>

<div class="card" style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f3f4f6;text-align:left;">
                <th style="padding:12px;border-bottom:1px solid #e5e7eb;">Role</th>
                <th style="padding:12px;border-bottom:1px solid #e5e7eb;">Permissions</th>
                <th style="padding:12px;border-bottom:1px solid #e5e7eb;">Primary Work</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($matrix as $role => $cfg): ?>
                <tr>
                    <td style="padding:12px;border-bottom:1px solid #f1f5f9;"><strong><?php echo htmlspecialchars($role); ?></strong></td>
                    <td style="padding:12px;border-bottom:1px solid #f1f5f9;">
                        <?php foreach (($cfg['permissions'] ?? []) as $p): ?>
                            <span style="display:inline-block;background:#eef2ff;color:#3730a3;border-radius:999px;padding:4px 8px;font-size:12px;margin:2px;">
                                <?php echo htmlspecialchars($p); ?>
                            </span>
                        <?php endforeach; ?>
                    </td>
                    <td style="padding:12px;border-bottom:1px solid #f1f5f9;">
                        <ul style="margin:0;padding-left:18px;line-height:1.6;">
                            <?php foreach (($cfg['work'] ?? []) as $w): ?>
                                <li><?php echo htmlspecialchars($w); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include_once __DIR__ . '/include/footer.php'; ?>

