<?php
/**
 * LUXESTAY Admin Footer Component
 * Closes main wrapper and includes JavaScript
 */
?>

</div>
<!-- End Main Wrapper -->

<!-- Toast Container -->
<div class="toast-container"></div>

<!-- Core JavaScript -->
<script src="../assets/js/core/utils.js"></script>
<script src="../assets/js/core/api.js"></script>
<script src="../assets/js/components/toast.js"></script>
<script src="../assets/js/components/modal.js"></script>
<script src="../assets/js/components/sidebar.js"></script>

<!-- Dropdown functionality -->
<script>
// Simple dropdown toggle
document.addEventListener('DOMContentLoaded', function() {
    // Dropdown toggle
    document.querySelectorAll('[data-toggle="dropdown"]').forEach(trigger => {
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdown = this.closest('.dropdown');
            const menu = dropdown.querySelector('.dropdown-menu');
            
            // Close other dropdowns
            document.querySelectorAll('.dropdown-menu.active').forEach(other => {
                if (other !== menu) other.classList.remove('active');
            });
            
            // Toggle this dropdown
            menu.classList.toggle('active');
        });
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function() {
        document.querySelectorAll('.dropdown-menu.active').forEach(menu => {
            menu.classList.remove('active');
        });
    });
    
    // Prevent dropdown from closing when clicking inside
    document.querySelectorAll('.dropdown-menu').forEach(menu => {
        menu.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });
});
</script>

<!-- Additional page-specific JavaScript -->
<?php if (isset($additionalJS)): ?>
    <?php foreach ($additionalJS as $js): ?>
        <script src="<?php echo $js; ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

</body>
</html>
