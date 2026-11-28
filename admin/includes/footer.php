    <footer class="text-center text-muted small py-3 mt-4 border-top">
        &copy; 2026 TICO (AL-Tarteel Investment Co. Ltd.) &mdash; Admin Panel
    </footer>
    </div> <!-- /.container-fluid -->
    </div> <!-- /#content -->

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            // Sidebar Toggle Logic for Mobile
            $('#sidebarCollapse').on('click', function() {
                $('#sidebar, #content').toggleClass('active');
            });

            // Initialize any DataTables dynamically if they have the .datatable class
            if ($('.datatable').length) {
                $('.datatable').DataTable({
                    "pageLength": 10,
                    "lengthChange": false,
                    "order": [] // Respect server-side ordering initially
                });
            }
        });
    </script>
    </body>

    </html>