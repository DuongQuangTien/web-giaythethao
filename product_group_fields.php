<div class="form-group">
    <label for="product_group" class="required">Nhóm sản phẩm</label>
    <select id="product_group" name="product_group" class="form-control product-group-select" required>
        <?php foreach (PRODUCT_GROUPS as $groupKey => $group): ?>
            <option value="<?= $groupKey ?>"<?= $selectedProductGroup === $groupKey ? ' selected' : '' ?>>
                <?= htmlspecialchars($group['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group shoe-type-field">
    <label for="type">Bộ lọc dành cho giày</label>
    <select id="type" name="type" class="form-control">
        <option value="">Chưa phân loại</option>
        <?php foreach (SHOE_TYPES as $typeCode => $label): ?>
            <option value="<?= $typeCode ?>"<?= $selectedShoeType === $typeCode ? ' selected' : '' ?>>
                <?= $typeCode ?> · <?= htmlspecialchars($label) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
