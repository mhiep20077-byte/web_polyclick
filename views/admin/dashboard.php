<?php
$pageTitle = 'Quản trị hệ thống — Fpoly Click';
$activeNav = 'admin';
require VIEWS_PATH . '/layouts/header.php';
$esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-white">Bảng điều khiển Quản trị viên</h1>
            <p class="text-sm text-slate-400">Giám sát tài nguyên lưu trữ, thống kê xử lý ảnh và quản lý người dùng.</p>
        </div>
        <button type="button" id="btn-admin-cleanup"
                class="px-4 py-2.5 rounded-xl bg-[#FF5A1F] hover:bg-[#E04812] text-white text-sm font-semibold shadow-lg shadow-[#FF5A1F]/25 transition">
            🧹 Dọn dẹp file tạm (&gt; 24h)
        </button>
    </div>

    <!-- 4 Thẻ thống kê -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-[#0B1120] border border-slate-800 rounded-2xl p-5">
            <p class="text-xs text-slate-400 uppercase tracking-wider">Tổng số người dùng</p>
            <p class="text-3xl font-bold text-white mt-2"><?= (int) $totalUsers ?></p>
        </div>
        <div class="bg-[#0B1120] border border-slate-800 rounded-2xl p-5">
            <p class="text-xs text-slate-400 uppercase tracking-wider">Dự án ảnh đã lưu</p>
            <p class="text-3xl font-bold text-[#FF5A1F] mt-2"><?= (int) $totalProjects ?></p>
        </div>
        <div class="bg-[#0B1120] border border-slate-800 rounded-2xl p-5">
            <p class="text-xs text-slate-400 uppercase tracking-wider">Dung lượng đang chiếm</p>
            <p class="text-3xl font-bold text-emerald-400 mt-2"><?= $esc((string) $storageMb) ?> <span class="text-base font-normal text-slate-400">MB</span></p>
        </div>
        <div class="bg-[#0B1120] border border-slate-800 rounded-2xl p-5">
            <p class="text-xs text-slate-400 uppercase tracking-wider">Định dạng phổ biến nhất</p>
            <p class="text-3xl font-bold text-sky-400 mt-2"><?= $esc($topFormat) ?></p>
        </div>
    </section>

    <!-- Quản lý người dùng -->
    <section class="bg-[#0B1120] border border-slate-800 rounded-2xl p-6 space-y-4">
        <h2 class="text-lg font-semibold text-white">Danh sách tài khoản</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 text-xs uppercase">
                        <th class="py-2.5 px-3">ID</th>
                        <th class="py-2.5 px-3">Họ tên</th>
                        <th class="py-2.5 px-3">Email</th>
                        <th class="py-2.5 px-3">Quyền</th>
                        <th class="py-2.5 px-3">Trạng thái</th>
                        <th class="py-2.5 px-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70 text-slate-200">
                    <?php foreach ($users as $u): ?>
                        <?php $isSelf = ((int) $u['id'] === (int) ($adminUser['id'] ?? 0)); ?>
                        <tr>
                            <td class="py-2.5 px-3 font-mono text-xs text-slate-400">#<?= (int) $u['id'] ?></td>
                            <td class="py-2.5 px-3 font-medium"><?= $esc($u['full_name']) ?></td>
                            <td class="py-2.5 px-3 text-slate-300"><?= $esc($u['email']) ?></td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $u['role'] === 'admin' ? 'bg-amber-500/20 text-amber-300' : 'bg-slate-800 text-slate-300' ?>">
                                    <?= $esc(strtoupper($u['role'])) ?>
                                </span>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded text-xs font-semibold <?= ($u['status'] ?? 'active') === 'active' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' ?>">
                                    <?= ($u['status'] ?? 'active') === 'active' ? 'Hoạt động' : 'Đã khóa' ?>
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-right space-x-2">
                                <?php if ($isSelf): ?>
                                    <span class="text-xs text-slate-500 italic">Tài khoản hiện tại</span>
                                <?php else: ?>
                                    <button type="button" data-id="<?= (int) $u['id'] ?>"
                                            class="btn-toggle-role px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 border border-slate-700">
                                        Đổi quyền
                                    </button>
                                    <button type="button" data-id="<?= (int) $u['id'] ?>"
                                            class="btn-toggle-status px-2.5 py-1 rounded-lg bg-rose-950/70 hover:bg-rose-900 text-xs text-rose-200 border border-rose-500/30">
                                        <?= ($u['status'] ?? 'active') === 'active' ? 'Khóa' : 'Mở khóa' ?>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script>
(() => {
    const BASE = window.FPOLY_BASE_URL || '';
    const CSRF = window.FPOLY_CSRF_TOKEN || '';

    async function postAdmin(endpoint, payload = {}) {
        const fd = new FormData();
        fd.append('csrf_token', CSRF);
        Object.entries(payload).forEach(([k, v]) => fd.append(k, v));
        const res = await fetch(`${BASE}${endpoint}`, { method: 'POST', body: fd });
        return res.json();
    }

    document.getElementById('btn-admin-cleanup')?.addEventListener('click', async () => {
        const data = await postAdmin('/api/admin/cleanup');
        alert(data.message || 'Đã hoàn tất dọn dẹp.');
        if (data.success) location.reload();
    });

    document.querySelectorAll('.btn-toggle-status').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const data = await postAdmin('/api/admin/user-status', { user_id: btn.dataset.id });
            if (data.success) location.reload();
            else alert(data.message || 'Lỗi thao tác');
        });
    });

    document.querySelectorAll('.btn-toggle-role').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const data = await postAdmin('/api/admin/user-role', { user_id: btn.dataset.id });
            if (data.success) location.reload();
            else alert(data.message || 'Lỗi thao tác');
        });
    });
})();
</script>

<?php require VIEWS_PATH . '/layouts/footer.php'; ?>
