<?php
/**
 * LUXESTAY Manager Footer Component
 * Closes main content and includes necessary scripts
 */
?>

</main>
</div> <!-- End main-wrapper -->
</div> <!-- End app-container -->

<!-- Scripts -->
<script src="../assets/js/components/sidebar.js"></script>
<script src="../assets/js/components/dropdown.js"></script>
<script src="../assets/js/components/modal.js"></script>
<script src="../assets/js/components/toast.js"></script>

<!-- Page-specific scripts -->
<?php if (isset($customJS)): ?>
    <?php foreach ($customJS as $js): ?>
        <script src="<?php echo $js; ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

</body>
</html>
