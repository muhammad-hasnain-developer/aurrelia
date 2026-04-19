<?php
/**
 * LUXEHOME - Admin Footer
 */
?>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Admin JS -->
    <script>
    // Confirm delete
    document.querySelectorAll('.confirm-delete').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item?')) {
                e.preventDefault();
            }
        });
    });
    
    // Image preview
    document.querySelectorAll('.image-input').forEach(input => {
        input.addEventListener('change', function() {
            const preview = document.querySelector(this.dataset.preview);
            if (preview && this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });
    
    // Slug generator
    document.querySelectorAll('.slug-source').forEach(input => {
        input.addEventListener('input', function() {
            const target = document.querySelector(this.dataset.slugTarget);
            if (target) {
                target.value = this.value.toLowerCase()
                    .replace(/[^a-z0-9\-]/g, '-')
                    .replace(/-+/g, '-')
                    .replace(/^-|-$/g, '');
            }
        });
    });
    </script>
</body>
</html>
<?php
// Flush output buffer to prevent blank pages
if (ob_get_level()) {
    ob_flush();
}
flush();
?>
