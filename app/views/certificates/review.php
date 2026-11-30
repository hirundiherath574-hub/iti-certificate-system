<style>
    .rv-intro { display: flex; gap: 14px; align-items: flex-start; padding: 16px 18px; margin: 0 0 16px;
        background: #f4f7fc; border: 1px solid #dde5f2; border-left: 4px solid #c9a227; border-radius: 10px; }
    .rv-ico { flex: 0 0 auto; width: 40px; height: 40px; border-radius: 50%; background: #1b3a6b; color: #fff;
        display: flex; align-items: center; justify-content: center; }
    .rv-body h3 { margin: 0 0 4px; font-size: 16px; color: #14284b; }
    .rv-body p { margin: 0 0 10px; color: #44506a; line-height: 1.5; }
    .rv-checks { list-style: none; display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 12px; padding: 0; }
    .rv-checks li { background: #fff; border: 1px solid #c9d3e6; color: #1b3a6b; font-size: 13px; font-weight: 600;
        padding: 4px 12px 4px 10px; border-radius: 16px; }
    .rv-checks li::before { content: "\2713"; color: #2e8b57; font-weight: 700; margin-right: 6px; }
    .rv-body .rv-tips { margin: 0; font-size: 13.5px; }
</style>
<div class="card">
    <div class="rv-intro">
        <div class="rv-ico" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        </div>
        <div class="rv-body">
            <h3>Review before approving</h3>
            <p>Printed certificates cannot be edited, so a mistake means reprinting. Check every draft for:</p>
            <ul class="rv-checks">
                <li>Name spelling</li>
                <li>Course</li>
                <li>Grade</li>
                <li>Date</li>
            </ul>
            <p class="rv-tips"><b>Wrong name?</b> Use <b>Fix name</b>. &nbsp;<b>Wrong grade, date or template?</b> Use <b>Edit</b>.</p>
        </div>
    </div>


    <form method="post" id="batchForm">
        <?= csrf_field() ?>
        <?php if (is_admin()): ?>
            <div class="toolbar"><button class="btn" formaction="<?= url('certificates/approve') ?>">Approve selected</button></div>
        <?php else: ?>
            <div class="toolbar muted">An admin must approve drafts before printing.</div>
        <?php endif; ?>
        <table>
            <tr><th><input type="checkbox" data-check-all></th><th>Cert No</th><th>Name on certificate</th><th>Reg No</th><th>Course</th><th>Template</th><th>Grade</th><th>Date</th><th></th></tr>
            <?php foreach ($certs as $c): ?>
                <tr>
                    <td><input type="checkbox" name="ids[]" value="<?= (int)$c['id'] ?>"></td>
                    <td><?= e($c['cert_no']) ?></td>
                    <td><b><?= e($c['student_name']) ?></b></td>
                    <td><?= e($c['reg_no']) ?></td>
                    <td><?= e($c['course_title']) ?></td>
                    <td><?= e($c['template_name']) ?></td>
                    <td><?= e($c['grade']) ?></td>
                    <td><?= e(fmt_date($c['issued_date'])) ?></td>
                    <td class="actions">
                        <a class="btn small alt" target="_blank" href="<?= url('certificates/preview', ['id' => $c['id']]) ?>">Preview</a>
                        <a class="btn small alt" href="<?= url('certificates/edit', ['id' => $c['id']]) ?>">Edit</a>
                        <a class="btn small alt" href="<?= url('students/edit', ['id' => $c['student_id']]) ?>">Fix name</a>
                        <?php if (is_admin()): ?>
                            <button class="btn small danger" formaction="<?= url('certificates/delete') ?>" name="id" value="<?= (int)$c['id'] ?>" data-confirm-btn="Delete this draft?">Delete</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$certs): ?><tr><td colspan="9" class="muted">No drafts waiting for review.</td></tr><?php endif; ?>
        </table>
    </form>
</div>