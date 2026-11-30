<?php $canPrint = can('certificates.print'); ?>
<div class="card">
    <div class="card-head">
        <form method="get" class="filters">
            <input type="hidden" name="r" value="certificates/index">
            <input name="q" placeholder="Name / reg no / cert no" value="<?= e($f['q']) ?>">
            <select name="status">
                <option value="">All status</option>
                <?php foreach (['draft', 'approved', 'printed', 'revoked'] as $st): ?>
                    <option value="<?= $st ?>" <?= $f['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="course_id">
                <option value="0">All courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$f['course_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn">Filter</button>
        </form>
        <?php if (can('certificates.create')): ?>
        <div>
            <a class="btn" href="<?= url('certificates/create') ?>">+ Single</a>
            <a class="btn alt" href="<?= url('certificates/bulk') ?>">+ Bulk</a>
        </div>
        <?php endif; ?>
    </div>

    <form method="post" id="batchForm">
        <?= csrf_field() ?>
        <?php if ($canPrint): ?>
        <div class="toolbar">
            <button class="btn" formaction="<?= url('certificates/printBatch') ?>" formtarget="_blank">Print selected (merged PDF, A-Z)</button>
            <span class="muted">Only approved / printed certificates are included.</span>
        </div>
        <?php endif; ?>
        <table>
            <tr><?php if ($canPrint): ?><th><input type="checkbox" data-check-all></th><?php endif; ?><th>Cert No</th><th>Student</th><th>Course</th><th>Template</th><th>Issued</th><th>Grade</th><th>Status</th><th></th></tr>
            <?php foreach ($certs as $c): ?>
                <tr>
                    <?php if ($canPrint): ?><td><input type="checkbox" name="ids[]" value="<?= (int)$c['id'] ?>"></td><?php endif; ?>
                    <td><?= e($c['cert_no']) ?></td>
                    <td><?= e($c['student_name']) ?><br><small class="muted"><?= e($c['reg_no']) ?></small></td>
                    <td><?= e($c['course_title']) ?></td>
                    <td><?= e($c['template_name']) ?></td>
                    <td><?= e(fmt_date($c['issued_date'])) ?></td>
                    <td><?= e($c['grade']) ?></td>
                    <td><?= status_badge($c['status']) ?></td>
                    <td class="actions">
                        <a class="btn small alt" target="_blank" href="<?= url('certificates/preview', ['id' => $c['id']]) ?>">Preview</a>
                        <?php if ($canPrint && in_array($c['status'], ['approved', 'printed'], true)): ?>
                            <a class="btn small" target="_blank" href="<?= url('certificates/pdf', ['id' => $c['id']]) ?>">PDF</a>
                        <?php endif; ?>
                        <?php if ($c['status'] === 'draft' && can('certificates.review')): ?>
                            <a class="btn small alt" href="<?= url('certificates/edit', ['id' => $c['id']]) ?>">Edit</a>
                        <?php endif; ?>
                        <?php if (is_admin() && $c['status'] !== 'revoked' && $c['status'] !== 'draft'): ?>
                            <button class="btn small danger" formaction="<?= url('certificates/revoke') ?>" name="id" value="<?= (int)$c['id'] ?>" data-confirm-btn="Revoke this certificate?">Revoke</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$certs): ?><tr><td colspan="<?= $canPrint ? 9 : 8 ?>" class="muted">No certificates found.</td></tr><?php endif; ?>
        </table>
    </form>
</div>