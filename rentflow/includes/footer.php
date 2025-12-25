<?php
/**
 * RentFlow - Footer Template
 * 
 * Common footer for all pages
 * Includes closing tags and common scripts
 * 
 * @package RentFlow
 * @version 1.0.0
 */
?>
    </main> <!-- Close main-content from header -->

    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-content">
                <div class="footer-left">
                    <p>&copy; <?php echo date('Y'); ?> RentFlow. All rights reserved.</p>
                    <p>Developed by <strong>Deepak</strong> | Gaya, Bihar</p>
                </div>
                <div class="footer-right">
                    <p>Version 1.0.0</p>
                    <p>Property Management System</p>
                </div>
				<div style="right:10px; z-index:9999;">
								    <button onclick="location.reload(true)" style="padding:8px 16px; background:#ef4444; color:white; border:none; border-radius:6px; cursor:pointer;">
								        🔄 Refresh (Ctrl+Shift+R)
								    </button>
								</div>
            </div>
        </div>
    </footer>

    <!-- Common JavaScript -->
    <script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
    
    <!-- Page specific JavaScript (if exists) -->
    <?php if (isset($page_js)): ?>
        <script src="<?php echo BASE_URL; ?>/assets/js/<?php echo $page_js; ?>"></script>
    <?php endif; ?>

    <!-- Mobile Menu Toggle Script -->
    <script>
        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const mobileToggle = document.getElementById('mobileMenuToggle');
            const mainNav = document.getElementById('mainNav');
            
            if (mobileToggle && mainNav) {
                mobileToggle.addEventListener('click', function() {
                    mainNav.classList.toggle('active');
                    this.classList.toggle('active');
                });

                // Close menu when clicking outside
                document.addEventListener('click', function(event) {
                    if (!event.target.closest('.main-header')) {
                        mainNav.classList.remove('active');
                        mobileToggle.classList.remove('active');
                    }
                });
            }
        });
    </script>
</body>
</html>
