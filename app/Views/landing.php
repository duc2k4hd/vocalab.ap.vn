<?php
require ROOT.'/app/Views/head.php';
$landingTopics = [];
$landingLessons = [];
$wordCount = 0;
try {
    $wordCount = (int)App\Repositories\DB::run('SELECT COUNT(*) FROM words')->fetchColumn();
    $landingTopics = App\Repositories\DB::all('SELECT slug, title, description FROM topics ORDER BY id LIMIT 10');
    $landingLessons = App\Repositories\DB::all("SELECT id, level, unit_number, title, objective, is_checkpoint FROM lessons WHERE status='published' ORDER BY position LIMIT 12");
} catch (Throwable) {}
$topicTones = ['blue','amber','mint','violet','rose','cyan'];
$wordLabel = $wordCount > 0 ? number_format($wordCount, 0, ',', '.').'+' : '106.000+';
?>
<header class="public-header lp-header">
  <a class="brand" href="/" aria-label="VocaLab trang chủ">voca<span>lab</span><i></i></a>
  <nav aria-label="Điều hướng chính">
    <a href="#topics">Chủ đề</a>
    <a href="#path">Lộ trình</a>
    <a href="#method">Cách học</a>
    <a href="#questions">Câu hỏi</a>
  </nav>
  <div class="header-actions">
    <button class="theme-toggle" data-theme-toggle aria-label="Đổi giao diện">
      <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg>
    </button>
    <a class="button primary compact" href="/login">Đăng nhập <span aria-hidden="true">↗</span></a>
  </div>
</header>

<main id="main" class="lp-main">
  <noscript>
    <style>.demo-options,.audio-button,#demo-next,.theme-toggle,.lp-car-btn{display:none}.lp-reveal{opacity:1!important;transform:none!important}</style>
    <p class="wrap small muted" style="padding-top:12px">Bạn vẫn đọc được đầy đủ nội dung và đăng nhập. Bài thử tương tác cần JavaScript.</p>
  </noscript>

  <!-- 1. HERO (Travel Bee / Wanderly bright blue + warm amber accent + interactive collage) -->
  <section class="lp-hero">
    <div class="lp-hero-bg" aria-hidden="true"></div>
    <div class="wrap lp-hero-grid">
      <div class="lp-hero-copy">
        <span class="lp-badge">
          <span class="lp-badge-dot"></span>
          Nền tảng học từ vựng tiếng Anh cho người Việt
        </span>

        <h1>
          Học từ vựng<br>
          <span class="lp-blue">dễ nhớ hơn</span><br>
          mỗi ngày.
          <svg class="lp-underline" viewBox="0 0 260 18" aria-hidden="true">
            <path d="M4 13C62 4 176 2 256 12" pathLength="1"/>
          </svg>
        </h1>

        <p class="lp-lead">
          Hiểu đúng <strong>một nghĩa trong ngữ cảnh</strong>, nghe mẫu, tập nói và ôn lại đúng lúc bằng SM-2. Không nhồi nhét, không đoán mò.
        </p>

        <div class="hero-actions">
          <a class="button primary lp-cta-btn" href="/auth/google">Bắt đầu miễn phí với Google <span aria-hidden="true">↗</span></a>
          <a class="text-link" href="#try">Thử một bài học <span aria-hidden="true">↓</span></a>
        </div>

        <svg class="lp-doodle-arrow" viewBox="0 0 92 54" aria-hidden="true">
          <path d="M6 10c26-6 36 14 26 24-9 9-18-5-7-14 14-12 42 4 58 22" pathLength="1"/>
          <path d="M74 44l10 1-2-10" pathLength="1"/>
        </svg>
      </div>

      <!-- Asymmetric Floating Collage + Interactive Mini Lesson -->
      <div class="lp-collage" id="try" data-parallax-group>
        <div class="lp-float-chip chip-a" data-depth="0.18">
          <span class="lp-chip-dot amber"></span>
          <div>
            <strong>SM-2</strong>
            <span>Ôn đúng lúc nhớ</span>
          </div>
        </div>

        <div class="lp-float-chip chip-b" data-depth="-0.14">
          <span class="lp-chip-dot blue"></span>
          <div>
            <strong><?=e($wordLabel)?></strong>
            <span>Mục từ Anh–Việt</span>
          </div>
        </div>

        <div class="hero-preview lp-demo-card" data-depth="0.06">
          <div class="preview-top">
            <span class="eyebrow">BÀI HỌC THỬ · TƯƠNG TÁC</span>
            <span class="small muted" id="demo-step">01 / 03</span>
          </div>
          <div class="mini-progress"><span id="demo-progress"></span></div>
          <div class="demo-content">
            <p class="muted small" style="margin-bottom:6px">Một từ quen. Một cách học rõ ràng.</p>
            <h2 lang="en">hello<span class="word-dot">.</span></h2>
            <p class="ipa">/həˈləʊ/ <span class="tag">thán từ</span></p>
            <button class="audio-button" data-speak="Hello, my name is Lan." aria-label="Nghe câu Hello, my name is Lan.">
              <span aria-hidden="true">◖))</span> Nghe mẫu
            </button>
            <p class="example" lang="en">“Hello, my name is Lan.”</p>
            <p id="demo-prompt">Trong câu này, “hello” có nghĩa gì?</p>
            <div class="demo-options">
              <button data-answer="false">Hẹn gặp lại</button>
              <button data-answer="true">Xin chào <span aria-hidden="true">↗</span></button>
            </div>
            <p id="demo-feedback" class="small" role="status">Bài thử không lưu vào tiến độ của bạn.</p>
            <button id="demo-next" class="primary" hidden>Thử nhớ lại →</button>
          </div>
          <div class="preview-bottom">
            <span class="status-dot"></span> HỌC MỘT NGHĨA, HIỂU MỘT NGỮ CẢNH
          </div>
        </div>
      </div>
    </div>

    <!-- Floating Quick-Start / Dictionary Bar (like Wanderly / Travelora search bar) -->
    <div class="wrap lp-float-bar-wrap">
      <form class="lp-float-bar" action="/app/dictionary" method="get" role="search" aria-label="Tra nhanh từ điển VocaLab">
        <div class="lp-fb-field">
          <span class="lp-fb-lbl">Tra nhanh từ vựng</span>
          <input type="search" name="q" placeholder="Nhập từ: book, journey, give up…" autocomplete="off">
        </div>
        <div class="lp-fb-divider" aria-hidden="true"></div>
        <div class="lp-fb-field lp-fb-narrow">
          <span class="lp-fb-lbl">Mục tiêu</span>
          <span class="lp-fb-static">Foundation → C2</span>
        </div>
        <div class="lp-fb-divider" aria-hidden="true"></div>
        <div class="lp-fb-field lp-fb-narrow">
          <span class="lp-fb-lbl">Lịch ôn</span>
          <span class="lp-fb-static">SM-2 tự động</span>
        </div>
        <button type="submit" class="button primary lp-fb-submit">Tìm &amp; học →</button>
      </form>
    </div>
  </section>

  <!-- 2. 4 Trust / Value Strip -->
  <section class="wrap lp-trust lp-reveal">
    <div class="lp-trust-item">
      <span class="lp-trust-ico blue">Aa</span>
      <div><strong><?=e($wordLabel)?> mục từ</strong><span>Từ điển Anh–Việt &amp; IPA đầy đủ</span></div>
    </div>
    <div class="lp-trust-item">
      <span class="lp-trust-ico amber">↻</span>
      <div><strong>Ôn tập SM-2</strong><span>Tách lịch cho nghe, nhớ &amp; nhận diện</span></div>
    </div>
    <div class="lp-trust-item">
      <span class="lp-trust-ico mint">♪</span>
      <div><strong>Nghe &amp; tập nói</strong><span>Ghi âm và nghe lại theo nhịp riêng</span></div>
    </div>
    <div class="lp-trust-item">
      <span class="lp-trust-ico violet">PWA</span>
      <div><strong>Học mọi thiết bị</strong><span>Cài lên màn hình chính, có gói offline</span></div>
    </div>
  </section>

  <!-- 3. Oval Categories (Travel Bee style, real topics from DB) -->
  <?php if ($landingTopics): ?>
  <section id="topics" class="wrap lp-section lp-reveal">
    <div class="lp-sec-head">
      <div>
        <h2>Chủ đề <span class="lp-amber-line">từ vựng</span></h2>
        <p class="muted">Chọn chủ đề gần với cuộc sống và công việc để bắt đầu nhanh.</p>
      </div>
      <a class="button compact" href="/app/dictionary">Khám phá từ điển →</a>
    </div>
    <div class="lp-ovals">
      <?php foreach ($landingTopics as $i => $t): $tone = $topicTones[$i % count($topicTones)]; ?>
      <a class="lp-oval tone-<?=$tone?>" href="/app/dictionary?topic=<?=rawurlencode($t['slug'])?>">
        <span class="lp-oval-frame">
          <span class="lp-oval-num"><?=sprintf('%02d', $i + 1)?></span>
          <strong class="lp-oval-title"><?=e($t['title'])?></strong>
        </span>
        <span class="lp-oval-lbl"><?=e($t['title'])?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- 4. Popular Lessons Carousel (real published lessons from DB) -->
  <section id="path" class="lp-band">
    <div class="wrap lp-reveal">
      <div class="lp-sec-head">
        <div>
          <h2>Lộ trình <span class="lp-amber-line">nổi bật</span></h2>
          <p class="muted">Bắt đầu từ Foundation, tiến dần theo khung tham khảo A1–C2.</p>
        </div>
        <div class="lp-car-controls">
          <button type="button" class="lp-car-btn" data-carousel-prev aria-label="Bài trước">←</button>
          <button type="button" class="lp-car-btn primary" data-carousel-next aria-label="Bài tiếp">→</button>
        </div>
      </div>

      <div class="lp-carousel" data-carousel>
        <?php foreach ($landingLessons as $i => $l): $tone = $topicTones[$i % count($topicTones)]; ?>
        <article class="lp-lesson-card">
          <div class="lp-lc-top tone-<?=$tone?>">
            <span class="lp-lc-level"><?=e($l['level'])?></span>
            <span class="lp-lc-unit">Unit <?=(int)$l['unit_number']?></span>
          </div>
          <div class="lp-lc-body">
            <h3><?=e($l['title'])?></h3>
            <p><?=e($l['objective'])?></p>
            <div class="lp-lc-foot">
              <span class="small muted"><?=$l['is_checkpoint']?'Checkpoint':'Bài học ngắn'?></span>
              <a class="button compact" href="/app/lesson/<?=(int)$l['id']?>">Học ngay →</a>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>

      <div style="margin-top:22px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
        <div class="level-line" style="margin:0;flex:1;min-width:260px">
          <span class="current">Foundation<small>Đang mở</small></span>
          <span>A1 — A2<small>Tham khảo</small></span>
          <span>B1 — B2<small>Tham khảo</small></span>
          <span>C1 — C2<small>Tham khảo</small></span>
        </div>
        <a class="text-link" href="/learning-method">Đọc về phương pháp học →</a>
      </div>
    </div>
  </section>

  <!-- 5. 2-Column Interactive Method + Journey (Travel Bee Book Car / Hotel split) -->
  <section id="method" class="method wrap lp-reveal">
    <div class="section-heading">
      <p class="eyebrow">CÁCH HỌC · TỪ ĐẦU ĐẾN TỰ TIN</p>
      <h2>Từ lần đầu gặp,<br>đến lúc <span class="lp-blue">tự nói thành câu.</span></h2>
      <p class="muted">Mỗi bước có đúng một việc cần làm. Bạn không phải tự đoán hôm nay nên học gì.</p>
      <a class="button primary" href="/auth/google" style="margin-top:10px">Tạo lộ trình của bạn →</a>
    </div>
    <div class="journey" aria-label="Các bước học">
      <svg class="journey-line" viewBox="0 0 12 600" preserveAspectRatio="none" aria-hidden="true"><path d="M6 0 L6 600" pathLength="1"/></svg>
      <?php foreach([
        ['Gặp từ trong ngữ cảnh','Một nghĩa rõ ràng, một câu gần gũi. Không trộn nhiều nghĩa khác nhau vào cùng một thẻ.'],
        ['Nghe, rồi thử nhớ','Nghe mẫu, chọn nghĩa và tự gõ lại. Nhận ra từ và chủ động nhớ lại là hai kỹ năng riêng.'],
        ['Tập nói theo nhịp riêng','Nghe mẫu, ghi âm và nghe lại. Khi chưa có dịch vụ đánh giá, VocaLab không tự bịa điểm số.'],
        ['Gặp lại đúng lúc','Lịch SM-2 điều chỉnh theo mức nhớ. Quên một từ không phải bắt đầu lại từ đầu.'],
        ['Dùng từ vào câu','Luyện trong câu ngắn, xem lại lỗi và hỏi gia sư AI khi dịch vụ được cấu hình.'],
      ] as $i => [$title, $body]): ?>
      <article class="journey-step lp-step-card">
        <span class="step-number"><?=sprintf('%02d',$i+1)?></span>
        <div><h3><?=e($title)?></h3><p><?=e($body)?></p></div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 6. Word Orbit + 4-stage Shared-Word Story -->
  <div class="word-orbit wrap" aria-label="Từng từ nối thành câu: I learn a little every day">
    <svg viewBox="0 0 600 65" aria-hidden="true"><path d="M10 50C130 5 200 60 300 30S450 55 590 15" pathLength="1"/></svg>
    <span>I</span><span>learn</span><span>a little</span><span>every day.</span>
  </div>

  <section class="wrap recall-section lp-reveal">
    <div class="section-heading">
      <p class="eyebrow">ÔN ĐÚNG LÚC · SM-2</p>
      <h2>Học ít một.<br><span class="lp-amber-line">Ghi nhớ dài hơn.</span></h2>
      <p class="muted">Sau khi thử nhớ và xem đáp án, tự đánh giá mức nhớ. SM-2 đưa từ khó trở lại sớm hơn và giữ riêng lịch ôn từng kỹ năng.</p>
      <a class="text-link" href="/how-it-works">Xem một ngày học diễn ra thế nào →</a>
    </div>
    <?php require __DIR__.'/story.php'; ?>
  </section>

  <!-- 7. FAQ -->
  <section id="questions" class="wrap faq lp-reveal">
    <p class="eyebrow">CÂU HỎI THƯỜNG GẶP</p>
    <h2>Bắt đầu nhẹ nhàng.</h2>
    <?php foreach([
      ['Mất gốc có học được không?','Có. Bạn có thể bắt đầu ở Foundation, với nghĩa và câu ngắn. Không bắt buộc làm bài xác định điểm xuất phát.'],
      ['Có cần bật micro không?','Không. Bạn chỉ cấp quyền khi nhấn ghi âm và có thể để sau. Không có điểm âm vị khi dịch vụ đánh giá chưa được cấu hình.'],
      ['Từ điển có những gì?','Có các mục từ, nghĩa tiếng Việt, ví dụ và IPA từ nguồn được ghi tại trang Nguồn dữ liệu. Có chức năng báo lỗi theo từng nghĩa.'],
      ['Nhắc học có bắt buộc không?','Không. Bạn tự bật trong Cài đặt và có thể ngừng bằng link trong email.'],
      ['Tôi có thể cài trên điện thoại không?','Có thể thêm webapp/PWA ra màn hình chính trên Android và iOS.'],
      ['Dữ liệu của tôi được dùng thế nào?','Tiến độ và ghi chú gắn riêng với tài khoản. Nội dung chỉ gửi đến AI khi bạn bật đồng ý. Xem Chính sách riêng tư để biết chi tiết.'],
    ] as [$q,$a]): ?>
    <details><summary><?=e($q)?><span aria-hidden="true">+</span></summary><p><?=e($a)?></p></details>
    <?php endforeach; ?>
  </section>

  <!-- 8. Blue Gradient CTA Banner -->
  <section class="wrap lp-reveal" style="padding-bottom:64px">
    <div class="lp-cta-banner">
      <div>
        <span class="lp-banner-eyebrow">BẮT ĐẦU TỪ HÔM NAY</span>
        <h2>Không cần học thật nhiều.<br>Hãy học theo lộ trình rõ ràng.</h2>
        <p>Lưu tiến độ trên mọi thiết bị, ôn tập thông minh với SM-2.</p>
      </div>
      <div class="lp-banner-actions">
        <a class="button lp-btn-white" href="/auth/google">Bắt đầu với Google ↗</a>
        <a class="button lp-btn-outline" href="/learning-method">Xem phương pháp</a>
      </div>
    </div>
  </section>
</main>

<footer class="lp-footer">
  <div class="wrap lp-footer-grid">
    <div>
      <a class="brand" href="/">voca<span>lab</span><i></i></a>
      <p class="small muted" style="margin-top:10px;max-width:280px">Một không gian học từ vựng tiếng Anh rõ ràng, nhẹ nhàng và có căn cứ cho người Việt.</p>
    </div>
    <div>
      <h3>Học tập</h3>
      <a href="/learning-method">Phương pháp học</a>
      <a href="/how-it-works">Cách hoạt động</a>
      <a href="/features">Tính năng</a>
      <a href="/app/dictionary">Từ điển Anh–Việt</a>
    </div>
    <div>
      <h3>Hỗ trợ</h3>
      <a href="/help">Trợ giúp</a>
      <a href="/login">Đăng nhập</a>
      <a href="/credits">Nguồn dữ liệu</a>
    </div>
    <div>
      <h3>Pháp lý</h3>
      <a href="/privacy">Chính sách riêng tư</a>
      <a href="/terms">Điều khoản sử dụng</a>
    </div>
  </div>
  <div class="wrap lp-footer-bottom">
    <span class="small muted">© <?=date('Y')?> VocaLab · vocalab.ap.vn</span>
    <span class="small muted">Thiết kế cho người Việt học tiếng Anh mỗi ngày.</span>
  </div>
</footer>
</body></html>
