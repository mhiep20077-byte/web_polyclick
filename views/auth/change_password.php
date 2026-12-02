<?php
$pageTitle = 'Đổi mật khẩu — Fpoly Click';
$activeNav = 'auth';
require VIEWS_PATH . '/layouts/header.php';
$esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>

<main class="flex-1 flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-[#0B1120] border border-slate-800 rounded-2xl p-7 shadow-2xl space-y-5">
        <div class="text-center">
            <h1 class="text-2xl font-bold text-white">Đổi mật khẩu</h1>
            <p class="text-sm text-slate-400 mt-1">Cập nhật mật khẩu mới cho tài khoản của bạn</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="p-3 rounded-xl bg-rose-950/70 border border-rose-500/40 text-sm text-rose-200">
                <?= $esc($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="p-3 rounded-xl bg-emerald-950/70 border border-emerald-500/40 text-sm text-emerald-200">
                <?= $esc($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= $esc(($baseUrl ?? '') . '/change-password') ?>" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">

            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Mật khẩu hiện tại</label>
                <input type="password" name="current_password" required placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white focus:border-[#FF5A1F] focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Mật khẩu mới (tối thiểu 6 ký tự)</label>
                <input type="password" name="new_password" required minlength="6" placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white focus:border-[#FF5A1F] focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Xác nhận mật khẩu mới</label>
                <input type="password" name="confirm_password" required minlength="6" placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white focus:border-[#FF5A1F] focus:outline-none">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#FF5A1F] hover:bg-[#E04812] text-white font-semibold text-sm shadow-lg shadow-[#FF5A1F]/25 transition">
                Cập nhật mật khẩu
            </button>
        </form>
    </div>
</main>

<?php require VIEWS_PATH . '/layouts/footer.php'; ?>
