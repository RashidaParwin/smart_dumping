// assets/js/main.js
// Global JavaScript for Smart Dumping Spot Reporter

$(document).ready(function() {

    // ---- Flash Message Auto-dismiss ----
    setTimeout(function() {
        $('.alert-dismissible').fadeOut(500, function() { $(this).remove(); });
    }, 5000);

    // ---- Bootstrap Tooltips Init ----
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function(el) { new bootstrap.Tooltip(el); });

    // ---- Notification Modal Load ----
    $('#notificationModal').on('show.bs.modal', function() {
        loadNotifications();
    });

    // ---- Image Preview on File Input ----
    $(document).on('change', 'input[type="file"][data-preview]', function() {
        var previewTarget = $(this).data('preview');
        var files = this.files;
        var $container = $(previewTarget);
        $container.html('');
        if (files) {
            Array.from(files).forEach(function(file) {
                if (file.type.startsWith('image/')) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        $container.append(
                            '<img src="' + e.target.result + '" class="rounded me-2 mb-2" style="width:80px;height:80px;object-fit:cover;">'
                        );
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    });

    // ---- Global Search (if search input exists) ----
    var $searchInput = $('#globalSearchInput');
    var $searchResults = $('#globalSearchResults');
    var searchTimeout;
    if ($searchInput.length) {
        $searchInput.on('keyup', function() {
            clearTimeout(searchTimeout);
            var q = $(this).val().trim();
            if (q.length < 2) { $searchResults.html('').hide(); return; }
            searchTimeout = setTimeout(function() {
                $.getJSON(BASE_URL + 'ajax/search.php', { q: q }, function(data) {
                    var html = '';
                    if (data.complaints && data.complaints.length) {
                        html += '<div class="p-2 fw-bold text-success small">Complaints</div>';
                        data.complaints.forEach(function(c) {
                            html += '<a href="' + BASE_URL + 'officer/verify_complaints.php?id=' + c.id + '" class="dropdown-item small">' +
                                '<i class="bi bi-exclamation-triangle me-1"></i>' + c.title + ' <span class="text-muted">(' + c.complaint_number + ')</span></a>';
                        });
                    }
                    if (data.users && data.users.length) {
                        html += '<div class="p-2 fw-bold text-success small">Users</div>';
                        data.users.forEach(function(u) {
                            html += '<a href="' + BASE_URL + 'admin/users/index.php?search=' + u.email + '" class="dropdown-item small">' +
                                '<i class="bi bi-person me-1"></i>' + u.name + '</a>';
                        });
                    }
                    if (data.teams && data.teams.length) {
                        html += '<div class="p-2 fw-bold text-success small">Teams</div>';
                        data.teams.forEach(function(t) {
                            html += '<a href="' + BASE_URL + 'admin/teams/index.php" class="dropdown-item small">' +
                                '<i class="bi bi-truck me-1"></i>' + t.name + '</a>';
                        });
                    }
                    if (!html) { html = '<div class="p-3 text-muted small">No results found.</div>'; }
                    $searchResults.html(html).show();
                });
            }, 300);
        });
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#globalSearchInput, #globalSearchResults').length) {
                $searchResults.hide();
            }
        });
    }
});

// ---- Notification Functions ----
function loadNotifications() {
    $.getJSON(BASE_URL + 'ajax/notifications.php', { action: 'list' }, function(data) {
        var $list = $('#notificationList');
        $list.html('');
        if (data.length === 0) {
            $list.html('<div class="p-4 text-center text-muted"><i class="bi bi-bell-slash fs-1 d-block mb-2"></i>No notifications</div>');
            return;
        }
        data.forEach(function(n) {
            var readClass = n.is_read == 1 ? 'text-muted' : 'fw-semibold';
            $list.append(
                '<div class="list-group-item d-flex justify-content-between align-items-start ' + readClass + '">' +
                '<div class="me-2"><small class="text-success">' + n.type + '</small><br>' + n.message +
                '<br><small class="text-muted">' + n.created_at + '</small></div>' +
                '<button class="btn btn-sm btn-outline-danger" onclick="deleteNotification(' + n.id + ')"><i class="bi bi-trash"></i></button>' +
                '</div>'
            );
        });
    });
}

function markAllNotificationsRead() {
    $.post(BASE_URL + 'ajax/notifications.php', { action: 'mark_all_read' }, function(data) {
        loadNotifications();
        $('.notification-count').text('0').hide();
    }, 'json');
}

function deleteNotification(id) {
    $.post(BASE_URL + 'ajax/notifications.php', { action: 'delete', id: id }, function(data) {
        loadNotifications();
    }, 'json');
}

// ---- Confirm Delete Helper ----
function confirmDelete(msg) {
    return confirm(msg || 'Are you sure you want to delete this? This action cannot be undone.');
}

// ---- BASE_URL for JS (set from PHP in header or inline) ----
var BASE_URL = BASE_URL || '/smart_dumping/';
