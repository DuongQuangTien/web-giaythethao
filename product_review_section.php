<section id="reviews" class="product-reviews" aria-labelledby="reviews-title">
    <h2 id="reviews-title">Đánh giá sản phẩm</h2>
    <?php render_product_rating($product['rating_average'], $reviewCount); ?>

    <?php if ($reviewSaved && $reviewError === ''): ?>
        <p class="review-alert review-alert-success" role="status">Đánh giá của bạn đã được lưu.</p>
    <?php endif; ?>
    <?php if ($reviewError !== ''): ?>
        <p class="review-alert" role="alert"><?= htmlspecialchars($reviewError) ?></p>
    <?php endif; ?>

    <div class="review-layout">
        <div class="review-form-panel" id="review-form" tabindex="-1">
            <h3><?= $ownReview ? 'Chỉnh sửa đánh giá của bạn' : 'Viết đánh giá' ?></h3>
            <?php if ($reviewUserId): ?>
                <p>Bạn có thể đánh giá dù đã mua hay chưa. Tên đăng nhập sẽ hiển thị cùng đánh giá.</p>
                <form class="review-form" method="post" action="products_detail.php?id=<?= $id ?>#reviews">
                    <input type="hidden" name="action" value="save_review">
                    <input type="hidden" name="review_token" value="<?= htmlspecialchars($_SESSION['product_review_token']) ?>">
                    <fieldset class="review-choice">
                        <legend>Chọn số sao</legend>
                        <div class="review-options">
                            <?php for ($star = 1; $star <= 5; $star++): ?>
                                <label class="review-option">
                                    <input type="radio" name="rating" value="<?= $star ?>" aria-label="<?= $star ?> sao"
                                           required <?= $selectedRating === $star ? 'checked' : '' ?>>
                                    <span aria-hidden="true"><?= $star ?> ★</span>
                                </label>
                            <?php endfor; ?>
                        </div>
                    </fieldset>
                    <label>
                        <span class="review-comment-label">Nhận xét <small>(không bắt buộc)</small></span>
                        <textarea name="comment" rows="4" maxlength="1200"><?= htmlspecialchars($reviewComment) ?></textarea>
                    </label>
                    <button class="review-submit" type="submit"><?= $ownReview ? 'Lưu chỉnh sửa' : 'Gửi đánh giá' ?></button>
                </form>
            <?php else: ?>
                <p>Đăng nhập để chấm sao hoặc chia sẻ nhận xét về sản phẩm này.</p>
                <a class="review-submit" href="login.php?review_product=<?= $id ?>">Đăng nhập để đánh giá</a>
            <?php endif; ?>
        </div>

        <div class="review-list">
            <h3>Đánh giá từ khách hàng</h3>
            <?php if ($reviews->num_rows === 0): ?>
                <p class="review-empty">Sản phẩm này chưa có đánh giá.</p>
            <?php endif; ?>
            <?php while ($review = $reviews->fetch_assoc()): ?>
                <article class="review-entry">
                    <div class="review-entry-header">
                        <strong><?= htmlspecialchars($review['userName']) ?></strong>
                        <?php if ($review['purchased']): ?>
                            <span class="review-verified">Đã mua hàng</span>
                        <?php endif; ?>
                    </div>
                    <div class="review-date">
                        <span class="review-stars" aria-label="<?= (int) $review['rating'] ?> trên 5 sao" role="img">
                            <?= str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']) ?>
                        </span>
                        <time datetime="<?= date('Y-m-d', strtotime($review['updated_at'])) ?>">
                            <?= date('d/m/Y', strtotime($review['updated_at'])) ?>
                        </time>
                    </div>
                    <?php if ($review['comment'] !== ''): ?>
                        <p><?= htmlspecialchars($review['comment']) ?></p>
                    <?php endif; ?>
                </article>
            <?php endwhile; ?>

            <?php if ($reviewPageCount > 1): ?>
                <nav class="review-pages" aria-label="Phân trang đánh giá">
                    <?php if ($reviewPage > 1): ?>
                        <a href="products_detail.php?id=<?= $id ?>&amp;review_page=<?= $reviewPage - 1 ?>#reviews">← Trang trước</a>
                    <?php endif; ?>
                    <span>Trang <?= $reviewPage ?>/<?= $reviewPageCount ?></span>
                    <?php if ($reviewPage < $reviewPageCount): ?>
                        <a href="products_detail.php?id=<?= $id ?>&amp;review_page=<?= $reviewPage + 1 ?>#reviews">Trang sau →</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</section>
