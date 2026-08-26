<!-- Core JS -->
<script src="<?= base_url('assets/vendor/libs/jquery/jquery.js') ?>"></script>
<script src="<?= base_url('assets/vendor/libs/popper/popper.js') ?>"></script>
<script src="<?= base_url('assets/vendor/js/bootstrap.js') ?>"></script>
<script src="<?= base_url('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') ?>"></script>
<script src="<?= base_url('assets/vendor/js/menu.js') ?>"></script>
<script src="<?= base_url('assets/js/main.js') ?>"></script>

<!-- Library JS -->
<script src="<?= base_url('assets/vendor/libs/datatables/datatables.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/libs/select2/select2.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/libs/sweetalert2/sweetalert2.all.min.js') ?>"></script>

<!-- Inisialisasi Global -->
<script>
$(function() {
    // DataTables
if ($.fn.DataTable) {
    $('.datatable').each(function() {
        $(this).DataTable({
            responsive: true,
            autoWidth: false,
            pageLength: 10,
            lengthMenu: [5, 10, 25, 50, 100],
            bPaginate: true,
            bLengthChange: true,
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json'
            },
            columnDefs: [
                { orderable: false, targets: -1 }
            ]
        });
    });
}

    if ($.fn.select2) {
        $('.select2').each(function() {
            $(this).select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
        });
    }

    setTimeout(function() {
        $('.alert-dismissible').fadeOut('slow');
    }, 5000);
});
</script>

<?= $this->renderSection('scripts') ?>