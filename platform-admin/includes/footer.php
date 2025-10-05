    <!-- Footer -->
    <footer class="main-footer">
        <strong>Copyright &copy; <?php echo date('Y'); ?> <a href="#">ePaper SaaS Platform</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block">
            <b>Version</b> 1.0.0
        </div>
    </footer>

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

<!-- jQuery -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<!-- jQuery UI 1.11.4 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.12.1/jquery-ui.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.0/js/bootstrap.bundle.min.js"></script>
<!-- DataTables -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/js/jquery.dataTables.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/js/dataTables.bootstrap4.min.js"></script>
<!-- ChartJS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- AdminLTE App -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/admin-lte/3.2.0/js/adminlte.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize DataTables
    $('.data-table').DataTable({
        responsive: true,
        lengthChange: false,
        autoWidth: false,
        buttons: ["copy", "csv", "excel", "pdf", "print", "colvis"]
    });
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Confirm delete actions
    $('.confirm-delete').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
            e.preventDefault();
        }
    });
    
    // Storage usage progress bars
    $('.storage-progress').each(function() {
        var percentage = $(this).data('percentage');
        $(this).css('width', percentage + '%');
        
        if (percentage > 90) {
            $(this).removeClass('bg-success bg-warning').addClass('bg-danger');
        } else if (percentage > 75) {
            $(this).removeClass('bg-success bg-danger').addClass('bg-warning');
        } else {
            $(this).removeClass('bg-warning bg-danger').addClass('bg-success');
        }
    });
    
    // Real-time notifications
    setInterval(function() {
        // Check for new notifications (implement AJAX call here)
        // updateNotifications();
    }, 30000); // Check every 30 seconds
    
    // Format currency
    $('.currency').each(function() {
        var amount = parseFloat($(this).text());
        $(this).text('$' + amount.toFixed(2));
    });
    
    // Format file sizes
    $('.file-size').each(function() {
        var bytes = parseInt($(this).text());
        $(this).text(formatBytes(bytes));
    });
});

function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
    
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

function showNotification(message, type = 'info') {
    var alertClass = 'alert-' + type;
    var alert = $('<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' +
                  '<i class="fas fa-info-circle mr-2"></i>' + message +
                  '<button type="button" class="close" data-dismiss="alert">' +
                  '<span aria-hidden="true">&times;</span></button></div>');
    
    $('.content-wrapper').prepend(alert);
    
    setTimeout(function() {
        alert.fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
}

function updateNotifications() {
    // Implement AJAX call to check for new notifications
    $.ajax({
        url: 'controllers/get_notifications.php',
        type: 'GET',
        success: function(response) {
            // Update notification count and dropdown
            var notifications = JSON.parse(response);
            updateNotificationBadge(notifications.count);
            updateNotificationDropdown(notifications.items);
        }
    });
}

function updateNotificationBadge(count) {
    $('.navbar-badge').text(count);
    if (count > 0) {
        $('.navbar-badge').show();
    } else {
        $('.navbar-badge').hide();
    }
}

function updateNotificationDropdown(items) {
    var dropdown = $('.dropdown-menu .dropdown-item:not(.dropdown-header):not(.dropdown-footer)');
    dropdown.remove();
    
    items.forEach(function(item) {
        var notificationHtml = '<a href="#" class="dropdown-item">' +
                              '<i class="fas fa-' + item.icon + ' mr-2"></i> ' + item.message +
                              '<span class="float-right text-muted text-sm">' + item.time + '</span>' +
                              '</a><div class="dropdown-divider"></div>';
        $('.dropdown-item.dropdown-header').after(notificationHtml);
    });
}
</script>

</body>
</html>