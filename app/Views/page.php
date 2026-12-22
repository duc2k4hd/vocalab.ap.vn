<?php $canonicalPath=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);require ROOT.'/app/Views/head.php'; ?>
<header class="public-header"><a class="brand" href="/">voca<span>lab</span><i></i></a><a href="/help">Trợ giúp</a></header>
<main id="main" class="prose page"><a class="eyebrow" href="/">← Về trang chủ</a><h1><?=e($pageTitle)?></h1><p><?=e($pageBody)?></p>
<?php if(!empty($login)):?><a class="button primary" href="<?=e($loginUrl??'/auth/google')?>">Tiếp tục với Google <span aria-hidden="true">↗</span></a><p class="muted small">Bằng việc tiếp tục, bạn có thể xem <a href="/terms">Điều khoản</a> và <a href="/privacy">Chính sách riêng tư</a>. Email học tập là tùy chọn trong bước thiết lập.</p><?php endif;?>
<?php if(isset($unsubscribeToken)):?><form method="post"><button class="primary" type="submit">Ngừng email học tập</button></form><?php endif;?>
<?php if(isset($verifyToken)):?><form method="post"><button class="primary" type="submit">Xác minh email liên hệ</button></form><?php endif;?>
<?php if(!empty($showLoginRetry)):?><a class="button primary" href="/auth/google">Thử đăng nhập lại</a><?php endif;?>
</main><footer class="public-footer"><a href="/privacy">Riêng tư</a><a href="/terms">Điều khoản</a><a href="/credits">Nguồn dữ liệu</a></footer></body></html>
