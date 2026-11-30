<?php $tzList = $timezones ?? DateTimeZone::listIdentifiers(); ?>
<style>
    .set-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; align-items:start; }
    @media (max-width: 1000px) { .set-grid { grid-template-columns:1fr; } }
    .set-grid .card { margin-bottom:0; }
    .set-sub { margin:22px 0 8px; padding-top:14px; border-top:1px solid #eef0f4; font-size:15px; }
    .set-sub:first-of-type { margin-top:6px; padding-top:0; border-top:0; }
    .img-row { display:flex; gap:14px; align-items:flex-start; padding:12px 0; border-bottom:1px solid #eef0f4; }
    .img-row:last-of-type { border-bottom:0; }
    .img-prev { width:110px; height:78px; border:1px solid #dfe3ea; border-radius:6px; flex:0 0 auto;
        display:flex; align-items:center; justify-content:center; overflow:hidden;
        background:repeating-conic-gradient(#f0f2f6 0% 25%, #fff 0% 50%) 50% / 16px 16px; }
    .img-prev img { max-width:100%; max-height:100%; }
    .img-none { font-size:12px; color:#889; text-align:center; padding:4px; }
    .img-info { flex:1; min-width:0; }
    .img-info b { display:block; margin-bottom:2px; }
    .img-info small { color:#667; display:block; margin-bottom:6px; }
</style>

<?php if (!$writable): ?>
    <div class="alert error">The file <b>app/config/app.php</b> is not writable. Settings cannot be saved until it is made writable.</div>
<?php endif; ?>

<div class="set-grid">
    <div class="card">
        <h3>Institute details</h3>
        <form method="post" action="<?= url('settings/save') ?>">
            <?= csrf_field() ?>

            <h4 class="set-sub">Institute</h4>
            <label>System name *
                <input name="app_name" required maxlength="100" value="<?= e($cfg['app_name'] ?? '') ?>"></label>
            <label>Institute name * <small>(printed at the top of every certificate, use " - " to split it into two lines)</small>
                <input name="institute" required maxlength="150" value="<?= e($cfg['institute'] ?? '') ?>"></label>
            <label>Address
                <input name="institute_address" maxlength="200" value="<?= e($cfg['institute_address'] ?? '') ?>"></label>
            <label>Phone
                <input name="institute_phone" maxlength="30" value="<?= e($cfg['institute_phone'] ?? '') ?>"></label>
            <label>Email
                <input type="email" name="institute_email" maxlength="100" value="<?= e($cfg['institute_email'] ?? '') ?>"></label>

            <h4 class="set-sub">Certificates</h4>
            <label>Certificate number prefix * <small>(for example ITI-GAL-2026-)</small>
                <input name="cert_prefix" required maxlength="30" value="<?= e($cfg['cert_prefix'] ?? '') ?>"></label>
            <p class="muted" style="margin-top:-6px">Certificates already created keep their numbers. Change the prefix only before you create the certificates of a new year or batch.</p>
            <label>Director name * <small>(printed under the signature)</small>
                <input name="signatory_1_name" required maxlength="100" value="<?= e($cfg['signatory_1_name'] ?? '') ?>"></label>
            <label>Director title
                <input name="signatory_1_title" maxlength="100" value="<?= e($cfg['signatory_1_title'] ?? '') ?>"></label>
            <label>Second signatory name <small>(optional)</small>
                <input name="signatory_2_name" maxlength="100" value="<?= e($cfg['signatory_2_name'] ?? '') ?>"></label>
            <label>Second signatory title
                <input name="signatory_2_title" maxlength="100" value="<?= e($cfg['signatory_2_title'] ?? '') ?>"></label>
            <label>Footer text <small>(small line printed at the bottom of each certificate)</small>
                <input name="cert_footer" maxlength="150" value="<?= e($cfg['cert_footer'] ?? '') ?>"></label>

            <h4 class="set-sub">QR code</h4>
            <label>Base URL <small>(the website address used inside the QR code)</small>
                <input name="base_url" maxlength="200" placeholder="https://certificates.example.lk"
                       value="<?= e($cfg['base_url'] ?? '') ?>"></label>
            <p class="muted" style="margin-top:-6px">Leave empty while testing on this computer. For real certificates enter the address of the server where this system is hosted, otherwise the QR code cannot be opened from a phone. Certificates printed earlier keep their old QR code.</p>

            <h4 class="set-sub">System</h4>
            <label>Time zone
                <select name="timezone">
                    <?php foreach ($tzList as $tz): ?>
                        <option value="<?= e($tz) ?>"<?= $tz === ($cfg['timezone'] ?? '') ? ' selected' : '' ?>><?= e($tz) ?></option>
                    <?php endforeach; ?>
                </select></label>
            <label>Rows on dashboard lists <small>(3 to 20)</small>
                <input type="number" name="dashboard_rows" min="3" max="20" required value="<?= e((string)($cfg['dashboard_rows'] ?? 5)) ?>"></label>
            <label>Failed logins before warning <small>(3 to 20)</small>
                <input type="number" name="max_failed_logins" min="3" max="20" required value="<?= e((string)($cfg['max_failed_logins'] ?? 5)) ?>"></label>

            <button class="btn">Save settings</button>
        </form>
    </div>

    <div class="card">
        <h3>Certificate images</h3>
        <form method="post" action="<?= url('settings/images') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <?php foreach ($images as $key => [$file, $label, $hint]): ?>
                <?php $f = $files[$key] ?? null; ?>
                <div class="img-row">
                    <div class="img-prev">
                        <?php if ($f): ?>
                            <img src="<?= asset('img/' . $f['file']) ?>?v=<?= (int)$f['v'] ?>" alt="">
                        <?php else: ?>
                            <span class="img-none">Not uploaded</span>
                        <?php endif; ?>
                    </div>
                    <div class="img-info">
                        <b><?= e($label) ?></b>
                        <small><?= e($hint) ?></small>
                        <input type="file" name="img_<?= e($key) ?>" accept="image/png,image/jpeg">
                        <?php if ($f): ?>
                            <label style="display:block;margin-top:6px;font-weight:normal">
                                <input type="checkbox" name="remove[<?= e($key) ?>]" value="1"> Remove this image
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <p class="muted">PNG or JPG, up to 4 MB and 3000 x 3000 pixels. Choose only the images you want to change.</p>
            <button class="btn">Save images</button>
        </form>
    </div>
</div>