            </main>
        </div>
    </div>
    <script src="<?php echo e(url('assets/js/toast.js')); ?>"></script>
    <script src="<?php echo e(url('assets/js/admin-modal.js')); ?>"></script>
    <script>
        // Basic sidebar toggle for admin
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menu-toggle');
            if(menuToggle) {
                menuToggle.addEventListener('click', function() {
                    document.getElementById('sidebar').classList.toggle('active');
                    document.getElementById('sidebar-overlay').classList.toggle('active');
                });
            }
        });
    </script>
</body>
</html>
