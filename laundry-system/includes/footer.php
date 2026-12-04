</div> <!-- End of main-content -->
        
        <!-- FOOTER SEDERHANA -->
        <footer class="bg-white text-center text-muted py-3 border-top mt-auto">
            <small>
                &copy; <?= date('Y') ?> Laundry Management System. Dibuat untuk Keperluan Portfolio.
            </small>
        </footer>

    </div> <!-- End of content -->
</div> <!-- End of wrapper -->

<!-- Bootstrap 5 Bundle JS (termasuk Popper.js untuk dropdown) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Tempat untuk menambahkan custom JavaScript di halaman tertentu -->
<?php if (isset($extra_js)) echo $extra_js; ?>

</body>
</html>