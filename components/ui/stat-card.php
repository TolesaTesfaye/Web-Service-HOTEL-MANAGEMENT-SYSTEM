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
    
    $variantClass = 'stat-card-' . $variant;
    ?>
    
    <div class="stat-card <?php echo $variantClass; ?>">
        <div class="stat-card-icon">
            <?php echo $icon; ?>
        </div>
        <div class="stat-card-content">
            <div class="stat-card-label"><?php echo htmlspecialchars($label); ?></div>
            <div class="stat-card-value"><?php echo $value; ?></div>
            <?php if ($sublabel): ?>
                <div class="stat-card-sublabel"><?php echo htmlspecialchars($sublabel); ?></div>
            <?php endif; ?>
            <?php if ($trend): ?>
                <div class="stat-card-trend <?php echo strpos($trend, '+') === 0 ? 'positive' : 'negative'; ?>">
                    <?php echo htmlspecialchars($trend); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php
}
?>
