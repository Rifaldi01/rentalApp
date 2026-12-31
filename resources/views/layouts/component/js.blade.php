<!-- Bootstrap JS -->
<script src="{{URL::to('assets/js/bootstrap.bundle.min.js')}}"></script>
<!--plugins-->
<script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{URL::to('assets/js/jquery.min.js')}}"></script>
<script src="{{URL::to('assets/plugins/simplebar/js/simplebar.min.js')}}"></script>
<script src="{{URL::to('assets/plugins/metismenu/js/metisMenu.min.js')}}"></script>
<script src="{{URL::to('assets/plugins/perfect-scrollbar/js/perfect-scrollbar.js')}}"></script>
<script src="{{URL::to('assets/plugins/vectormap/jquery-jvectormap-2.0.2.min.js')}}"></script>
<script src="{{URL::to('assets/plugins/vectormap/jquery-jvectormap-world-mill-en.js')}}"></script>
<script src="{{URL::to('assets/plugins/chartjs/js/chart.js')}}"></script>
<script src="{{URL::to('assets/js/index.js')}}"></script>
<script src="{{URL::to('assets/plugins/datatable/js/jquery.dataTables.min.js')}}"></script>
<script src="{{URL::to('assets/plugins/datatable/js/dataTables.bootstrap5.min.js')}}"></script>
<script src="{{URL::to('assets/plugins/select2/js/select2.min.js')}}"></script>
<script src="{{URL::to('assets/plugins/select2/js/select2-custom.js')}}"></script>
<script src="{{URL::to('assets/plugins/fancy-file-uploader/jquery.ui.widget.js')}}"></script>
    <script src="{{URL::to('assets/plugins/fancy-file-uploader/jquery.fileupload.js')}}"></script>
	<script src="{{URL::to('assets/plugins/fancy-file-uploader/jquery.iframe-transport.js')}}"></script>
	<script src="{{URL::to('assets/plugins/fancy-file-uploader/jquery.fancy-fileupload.js')}}"></script>
    <script src="{{URL::to('assets/plugins/Drag-And-Drop/dist/imageuploadify.min.js')}}"></script>
<!--app JS-->
    <script>
		$('#fancy-file-upload').FancyFileUpload({
			params: {
				action: 'fileuploader'
			},
		});
	</script>
	<script>
		$(document).ready(function () {
			$('#image-uploadify').imageuploadify();
		})
	</script>
<script src="{{URL::to('assets/js/app.js')}}"></script>
<script>
	new PerfectScrollbar(".app-container")
</script>
<script>
	$(document).ready(function() {
		$('#example').DataTable();
	  } );
</script>
<script>
	$(document).ready(function() {
		var table = $('#example2').DataTable( {
			lengthChange: false,
			buttons: [ 'copy', 'excel', 'pdf', 'print']
		} );

		table.buttons().container()
			.appendTo( '#example2_wrapper .col-md-6:eq(0)' );
	} );
</script>
<script>
	$(document).ready(function() {
		var table = $('#example3').DataTable( {
			lengthChange: false,
			buttons: [ 'pdf', 'print']
		} );

		table.buttons().container()
			.appendTo( '#example3_wrapper .col-md-6:eq(0)' );
	} );
</script>
<script>
    $(document).ready(function() {
        var table = $('#example4').DataTable({
            lengthChange: false,
            buttons: [{
                extend: 'pdf',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5]
                },
                customize: function(doc) {
                    doc.content[1].alignment = 'center';
                }
            }, {
                extend: 'print',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5]
                },
                customize: function(win) {
                    $(win.document.body).find('table').addClass('table-center');
                }
            }]
        });

        table.buttons().container()
            .appendTo('#example4_wrapper .col-md-6:eq(0)');
    });
</script>
<script>
	$(function () {
		$('[data-bs-toggle="popover"]').popover();
		$('[data-bs-toggle="tooltip"]').tooltip();
	})
</script>
<script src="https://unpkg.com/feather-icons"></script>
<script>
    feather.replace()
</script>
<script>
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-tool="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })
</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {

        const modalElement = document.getElementById('hostingWarningModal');

        if (!modalElement) {
            return;
        }

        // Cek apakah popup sudah ditampilkan pada sesi login ini.
        const popupShown = sessionStorage.getItem('hostingWarningShown');

        if (!popupShown) {

            const hostingModal = new bootstrap.Modal(modalElement);

            hostingModal.show();

            // Tandai bahwa popup sudah pernah ditampilkan.
            sessionStorage.setItem('hostingWarningShown', 'true');
        }

    });
</script>
<script>
(function ($) {
    function initializeSelect2(root) {
        if (!$ || !$.fn || !$.fn.select2) return;

        $(root).find('select').addBack('select').filter(function () {
            return !this.classList.contains('select2-hidden-accessible')
                && !this.closest('.dataTables_length')
                && !this.closest('.swal2-container')
                && !this.matches('[data-no-select2], .no-select2');
        }).each(function () {
            var $select = $(this);
            var $modal = $select.closest('.modal');

            $select.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: $select.data('placeholder') || 'Pilih opsi',
                allowClear: !$select.prop('required'),
                dropdownParent: $modal.length ? $modal : $(document.body)
            });
        });
    }

    window.initializeSelect2 = initializeSelect2;
    $(function () {
        initializeSelect2(document);
    });
})(window.jQuery);
</script>
<script src="{{ asset('js/integration-web-push.js') }}" defer></script>
@stack('js')
