<div class="card">
    <div class="card-head"><h3>Users</h3><a class="btn" href="<?= url('users/create') ?>">+ Add user</a></div>
    <table>
        <tr><th>Name</th><th>Email</th><th>Role</th><th>Last login</th><th>Created</th><th></th></tr>
        <?php foreach ($users as $u): ?>
            <?php $ll = $lastLogin[(int)$u['id']] ?? null; ?>
            <tr>
                <td><?= e($u['name']) ?><?= (int)$u['id'] === $me ? ' <span class="muted">(you)</span>' : '' ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e(role_label($u['role'])) ?></td>
                <td>
                    <?php if ($ll): ?>
                        <?= e($ll['created_at']) ?>
                        <?php if (!empty($ll['ip'])): ?><span class="muted">(<?= e($ll['ip']) ?>)</span><?php endif; ?>
                    <?php else: ?>
                        <span class="muted">Never</span>
                    <?php endif; ?>
                </td>
                <td><?= e($u['created_at']) ?></td>
                <td class="actions">
                    <a class="btn small" href="<?= url('users/edit', ['id' => $u['id']]) ?>">Edit</a>
                    <a class="btn small alt" href="<?= url('users/password', ['id' => $u['id']]) ?>">Reset password</a>
                    <?php if ((int)$u['id'] !== $me): ?>
                    <form method="post" action="<?= url('users/delete') ?>" data-confirm="Delete this user?">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button class="btn small danger">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>