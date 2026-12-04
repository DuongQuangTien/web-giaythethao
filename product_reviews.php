<?php
const PRODUCTS_WITH_REVIEW_SUMMARY = 'SELECT products.*, review_summary.rating_average,
    COALESCE(review_summary.rating_count, 0) AS rating_count FROM products
    LEFT JOIN (
        SELECT product_id, AVG(rating) AS rating_average, COUNT(*) AS rating_count
        FROM product_reviews GROUP BY product_id
    ) AS review_summary ON review_summary.product_id = products.id';

function render_product_rating(?float $average, int $count): void
{
    if ($count === 0 || $average === null) {
        echo '<span class="review-rating review-rating-empty">Chưa có đánh giá</span>';
        return;
    }
    $stars = round($average * 2) / 2;
    ?>
    <span class="review-rating">
        <span class="review-stars" aria-hidden="true"><?php
            for ($position = 1; $position <= 5; $position++) {
                if ($stars >= $position) {
                    echo '★';
                } elseif ($stars + 0.5 === (float) $position) {
                    echo '<span class="review-star-half">☆</span>';
                } else {
                    echo '☆';
                }
            }
        ?></span>
        <span><?= number_format($average, 1, ',', '.') ?>/5 · <?= $count ?> đánh giá</span>
    </span>
    <?php
}
