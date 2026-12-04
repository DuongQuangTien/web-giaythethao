<div class="site-search">
    <form action="products.php" method="get" role="search" aria-label="Tìm kiếm sản phẩm">
        <input type="search" name="q" aria-label="Tên giày hoặc thương hiệu" placeholder="Tìm tên giày, thương hiệu…"
               maxlength="120" autocomplete="off">
        <button type="submit" aria-expanded="false" aria-controls="site-search-suggestions">Tìm kiếm</button>
    </form>
    <div id="site-search-suggestions" class="site-search-suggestions" hidden>
        <p class="site-search-status" role="status"></p>
        <ul class="site-search-results"></ul>
        <a class="site-search-all" href="products.php" hidden>Xem tất cả kết quả</a>
    </div>
</div>
<script src="site-search.js" defer></script>
