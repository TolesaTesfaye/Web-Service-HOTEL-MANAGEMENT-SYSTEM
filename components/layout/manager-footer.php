<?php
/**
 * LUXESTAY Manager Footer Component
 * Closes main wrapper and includes shared JavaScript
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
<script src="../assets/js/components/dropdown.js"></script>

<!-- Additional page-specific JavaScript -->
<?php
$pageScripts = array_merge($additionalJS ?? [], $customJS ?? []);
if (!empty($pageScripts)):
    foreach ($pageScripts as $js):
?>
    <script src="<?php echo $js; ?>"></script>
<?php
    endforeach;
endif;
?>

</body>
</html>
