<?php
/**
 * LUXESTAY Stat Card Component
 * Reusable statistic card for dashboards
 */

/**
 * Render a statistic card
 * 
 * @param array $args - Card configuration
 *   - icon: SVG icon markup
 *   - value: Main value to display
 *   - label: Card label
 *   - sublabel: Optional secondary label
 *   - trend: Optional trend indicator (e.g., "+12%")
 *   - variant: Color variant (primary, success, warning, danger, info)
 */
function renderStatCard($args) {
    $icon = $args['icon'] ?? '';
    $value = $args['value'] ?? '0';
    $label = $args['label'] ?? 'Label';
    $sublabel = $args['sublabel'] ?? null;
    $trend = $args['trend'] ?? null;
    $variant = $args['variant'] ?? 'primary';
    
    ?>
    
    <div class="stat-card stat-card-<?php echo $variant; ?>">
        <span class="stat-card-icon">
            <?php echo $icon; ?>
        </span>
        <div class="stat-card-content">
            <span class="stat-card-label"><?php echo htmlspecialchars($label); ?></span>
            <strong class="stat-card-value"><?php echo $value; ?></strong>
        </div>
        <?php if ($sublabel): ?>
            <small class="stat-card-sublabel"><?php echo htmlspecialchars($sublabel); ?></small>
        <?php endif; ?>
        <?php if ($trend): ?>
            <div class="stat-card-trend <?php echo strpos($trend, '+') === 0 ? 'positive' : 'negative'; ?>">
                <?php echo htmlspecialchars($trend); ?>
            </div>
        <?php endif; ?>
    </div>
    
    <?php
}
?>
