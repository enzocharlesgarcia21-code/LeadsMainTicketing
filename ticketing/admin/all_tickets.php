<?php
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

/* ================= GET VALUES ================= */

$category   = $_GET['category']   ?? '';
$department = $_GET['department'] ?? '';
$priority   = $_GET['priority']   ?? '';
$status     = $_GET['status']     ?? '';
$search     = $_GET['search']     ?? '';

$query = "
SELECT employee_tickets.*, users.name, users.email
FROM employee_tickets
JOIN users ON employee_tickets.user_id = users.id
WHERE 1
";

/* ================= FILTERS ================= */

if (!empty($category)) {
    $category = $conn->real_escape_string($category);
    $query .= " AND employee_tickets.category = '$category'";
}

if (!empty($department)) {
    $department = $conn->real_escape_string($department);
    $query .= " AND employee_tickets.department = '$department'";
}

if (!empty($priority)) {
    $priority = $conn->real_escape_string($priority);
    $query .= " AND employee_tickets.priority = '$priority'";
}

if (!empty($status)) {

    if ($status === 'unread') {
        $query .= " AND employee_tickets.is_read = 0";
    } else {
        $status = $conn->real_escape_string($status);
        $query .= " AND employee_tickets.status = '$status'";
    }
}

if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $query .= " AND (
        users.name LIKE '%$search%' OR
        users.email LIKE '%$search%' OR
        employee_tickets.category LIKE '%$search%'
    )";
}

// --- PAGINATION LOGIC ---
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Count total records (reuse the WHERE clause from $query)
$from_pos = strpos($query, "FROM employee_tickets");
if ($from_pos !== false) {
    $count_query = "SELECT COUNT(*) as total " . substr($query, $from_pos);
    $total_result = $conn->query($count_query);
    $total_row = $total_result->fetch_assoc();
    $total_records = $total_row['total'];
} else {
    $total_records = 0;
}

$total_pages = ceil($total_records / $limit);

$query .= " ORDER BY employee_tickets.created_at DESC LIMIT ?, ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $offset, $limit);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Tickets</title>
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>

<div class="admin-page">
    
    <!-- Admin Navbar -->
    <header class="admin-navbar">
        <div class="admin-navbar-left">
            <div class="admin-logo-icon">LA</div>
            <div>
                <div class="admin-logo-text-main">Leads Agri Helpdesk</div>
                <div class="admin-logo-text-sub">Admin</div>
            </div>
        </div>

        <nav class="admin-navbar-center">
            <a href="dashboard.php" class="admin-nav-link">Dashboard</a>
            <a href="all_tickets.php" class="admin-nav-link active">All Tickets</a>
        </nav>

        <div class="admin-navbar-right">
            <div class="admin-user-dropdown">
                <button class="admin-user-pill">
                    <span class="admin-user-icon">👤</span>
                    <span class="admin-user-email">
                        <?= htmlspecialchars($_SESSION['email'] ?? 'Admin'); ?>
                    </span>
                    <span class="admin-arrow">▾</span>
                </button>
                <div class="admin-dropdown-menu">
                    <a href="../employee/employee_login.php">User Login</a>
                    <a href="admin_login.php">Admin Login</a>
                    <a href="logout.php" class="logout-link">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <div class="admin-container">
        <div class="admin-content">

            <?php if(isset($_SESSION['success'])): ?>
                <div class="admin-notice">
                    <?= $_SESSION['success']; ?>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <div class="admin-page-header">
                <div>
                    <h1 class="admin-page-title">All Tickets</h1>
                    <p class="admin-page-subtitle">Manage and track all support tickets.</p>
                </div>
            </div>

            <!-- FILTERS -->
            <div class="admin-card filter-card">
                <form method="GET" id="filterForm">
                    <div class="filter-row">
                        <input type="text"
                               name="search"
                               id="searchInput"
                               class="filter-input"
                               placeholder="Search name, email or category..."
                               value="<?= htmlspecialchars($search); ?>">

                        <select name="category" class="filter-select" onchange="submitForm()">
                            <option value="">All Category</option>
                            <option value="Network Issue" <?= $category=='Network Issue'?'selected':'' ?>>Network Issue</option>
                            <option value="Hardware Issue" <?= $category=='Hardware Issue'?'selected':'' ?>>Hardware Issue</option>
                            <option value="Software Issue" <?= $category=='Software Issue'?'selected':'' ?>>Software Issue</option>
                        </select>

                        <select name="department" class="filter-select" onchange="submitForm()">
                            <option value="">All Department</option>
                            <option value="IT" <?= $department=='IT'?'selected':'' ?>>IT</option>
                            <option value="HR" <?= $department=='HR'?'selected':'' ?>>HR</option>
                            <option value="Marketing" <?= $department=='Marketing'?'selected':'' ?>>Marketing</option>
                            <option value="Admin" <?= $department=='Admin'?'selected':'' ?>>Admin</option>
                            <option value="Technical" <?= $department=='Technical'?'selected':'' ?>>Technical</option>
                            <option value="Accounting" <?= $department=='Accounting'?'selected':'' ?>>Accounting</option>
                            <option value="Supply Chain" <?= $department=='Supply Chain'?'selected':'' ?>>Supply Chain</option>
                            <option value="MPDC" <?= $department=='MPDC'?'selected':'' ?>>MPDC</option>
                            <option value="E-Comm" <?= $department=='E-Comm'?'selected':'' ?>>E-Comm</option>
                        </select>

                        <select name="priority" class="filter-select" onchange="submitForm()">
                            <option value="">All Priority</option>
                            <option value="Low" <?= $priority=='Low'?'selected':'' ?>>Low</option>
                            <option value="Medium" <?= $priority=='Medium'?'selected':'' ?>>Medium</option>
                            <option value="High" <?= $priority=='High'?'selected':'' ?>>High</option>
                            <option value="Critical" <?= $priority=='Critical'?'selected':'' ?>>Critical</option>
                        </select>

                        <select name="status" class="filter-select" onchange="submitForm()">
                            <option value="">All Status</option>
                            <option value="Open" <?= $status=='Open'?'selected':'' ?>>Open</option>
                            <option value="In Progress" <?= $status=='In Progress'?'selected':'' ?>>In Progress</option>
                            <option value="Resolved" <?= $status=='Resolved'?'selected':'' ?>>Resolved</option>
                            <option value="unread" <?= $status=='unread'?'selected':'' ?>>Unread</option>
                        </select>

                        <a href="all_tickets.php" class="clear-btn">Clear Filters</a>
                    </div>
                </form>
            </div>

            <!-- TABLE -->
            <div class="admin-card table-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Requested By</th>
                                <th>Original Dept</th>
                                <th>Assigned Dept</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $result->fetch_assoc()) { ?>
                            <tr class="ticket-row" data-id="<?= $row['id']; ?>" style="cursor:pointer; <?= $row['is_read'] == 0 ? 'background:rgba(59, 130, 246, 0.08);' : ''; ?>">
                                <td>#<?= $row['id']; ?></td>
                                <td>
                                    <div class="user-info">
                                        <strong><?= htmlspecialchars($row['name']); ?></strong><br>
                                        <small><?= htmlspecialchars($row['email']); ?></small>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($row['department']); ?></td>
                                <td><?= htmlspecialchars($row['assigned_department']); ?></td>
                                <td>
                                    <span class="badge badge-<?= strtolower($row['priority']); ?>">
                                        <?= htmlspecialchars($row['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-<?= strtolower(str_replace(' ', '', $row['status'])); ?>">
                                        <?= htmlspecialchars($row['status']); ?>
                                    </span>
                                    <?php if($row['is_read'] == 0): ?>
                                        <span class="new-badge">NEW</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date("M d, Y", strtotime($row['created_at'])); ?></td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION UI -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination-glass">
                    <!-- Previous Link -->
                    <a href="?page=<?= $page - 1; ?>&search=<?= urlencode($search); ?>&category=<?= urlencode($category); ?>&department=<?= urlencode($department); ?>&priority=<?= urlencode($priority); ?>&status=<?= urlencode($status); ?>" 
                       class="page-btn prev <?= ($page <= 1) ? 'disabled' : ''; ?>">
                        Previous
                    </a>

                    <!-- Page Numbers -->
                    <div class="page-numbers">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?= $i; ?>&search=<?= urlencode($search); ?>&category=<?= urlencode($category); ?>&department=<?= urlencode($department); ?>&priority=<?= urlencode($priority); ?>&status=<?= urlencode($status); ?>" 
                               class="page-btn <?= ($i == $page) ? 'active' : ''; ?>">
                                <?= $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>

                    <!-- Next Link -->
                    <a href="?page=<?= $page + 1; ?>&search=<?= urlencode($search); ?>&category=<?= urlencode($category); ?>&department=<?= urlencode($department); ?>&priority=<?= urlencode($priority); ?>&status=<?= urlencode($status); ?>" 
                       class="page-btn next <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        Next
                    </a>
                </div>
                <?php endif; ?>

            </div>

        </div>
    </div>
</div>

<script>
let typingTimer;
const doneTypingInterval = 600;

const searchInput = document.getElementById("searchInput");

searchInput.addEventListener("keyup", function () {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(doneTyping, doneTypingInterval);
});

searchInput.addEventListener("keydown", function () {
    clearTimeout(typingTimer);
});

function doneTyping() {
    document.getElementById("filterForm").submit();
}

function submitForm(){
    document.getElementById("filterForm").submit();
}
</script>
<script src="../js/admin.js"></script>
<!-- Ticket Details Modal -->
<div id="ticketModal" class="modal-overlay">
    <div class="modal-content" id="modalContent">
        <!-- Content injected via JS -->
    </div>
</div>

<script>
// Modal Logic
const modal = document.getElementById('ticketModal');
const modalContent = document.getElementById('modalContent');

document.querySelectorAll('.ticket-row').forEach(row => {
    row.addEventListener('click', function() {
        const ticketId = this.getAttribute('data-id');
        openModal(ticketId);
    });
});

function openModal(id) {
    modal.style.display = 'flex';
    modalContent.innerHTML = '<div style="padding:40px; text-align:center; color:#64748b;">Loading details...</div>';

    fetch(`get_ticket_details.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                modalContent.innerHTML = `<div style="padding:40px; text-align:center; color:#ef4444;">${data.error}</div>`;
                return;
            }

            // Status & Priority Logic
            const statusSlug = data.status ? data.status.toLowerCase().replace(/\s+/g, '') : 'default';
            const prioritySlug = data.priority ? data.priority.toLowerCase() : 'default';

            // Helper for Info Rows
            const renderInfo = (label, value) => `
                <div class="tm-info-group">
                    <span class="tm-label">${label}</span>
                    <span class="tm-value">${value ? escapeHtml(String(value)) : '-'}</span>
                </div>
            `;

            // Helper for Attachment
            const renderAttachment = (filename) => `
                <div class="tm-attachment">
                    <div class="tm-file-info">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                        <span>${escapeHtml(filename)}</span>
                    </div>
                    <a href="../uploads/${filename}" target="_blank" class="tm-download-btn">Download</a>
                </div>
            `;

            // Build HTML
            let html = `
                <div class="tm-header">
                    <div class="tm-header-left">
                        <div class="tm-title">${escapeHtml(data.subject)}</div>
                        <div class="tm-chips">
                            <span class="tm-chip tm-chip-${statusSlug}">${escapeHtml(data.status)}</span>
                            <span class="tm-chip tm-chip-${prioritySlug}">${escapeHtml(data.priority)}</span>
                            <span class="tm-id">#${data.id}</span>
                        </div>
                    </div>
                    <button class="tm-close-btn" onclick="closeModal()">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>

                <div class="tm-body">
                    <div class="tm-info-col">
                        <span class="tm-section-title">Ticket Information</span>
                        ${renderInfo('Created By', data.created_by_name)}
                        ${renderInfo('Email', data.created_by_email)}
                        ${renderInfo('Department', data.department)}
                        ${renderInfo('Company', data.company)}
                        ${renderInfo('Created At', new Date(data.created_at).toLocaleString())}
                        ${renderInfo('Last Updated', data.updated_at ? new Date(data.updated_at).toLocaleString() : '-')}
                        ${renderInfo('Assigned To', data.assigned_department)}
                    </div>

                    <div class="tm-desc-col">
                        <span class="tm-section-title">Description</span>
                        <div class="tm-desc-card">
                            <div class="tm-desc-text">${escapeHtml(data.description)}</div>
                            ${data.attachment ? renderAttachment(data.attachment) : ''}
                        </div>
                        
                        ${(data.impact && data.impact !== '-') ? `<div style="margin-top:20px;">${renderInfo('Impact', data.impact)}</div>` : ''}
                        ${(data.urgency && data.urgency !== '-') ? `<div style="margin-top:10px;">${renderInfo('Urgency', data.urgency)}</div>` : ''}
                    </div>
                </div>

                <div class="tm-footer">
                    <!-- Visual Only Dropdowns as requested -->
                    <select class="tm-select">
                        <option>Change Status</option>
                        <option>Open</option>
                        <option>In Progress</option>
                        <option>Resolved</option>
                    </select>

                    <select class="tm-select">
                        <option>Assign Department</option>
                        <option>IT</option>
                        <option>HR</option>
                        <option>Marketing</option>
                        <option>Admin</option>
                    </select>

                    <button class="tm-btn tm-btn-secondary" onclick="closeModal()">Close</button>
                    <a href="update_ticket.php?id=${data.id}" class="tm-btn tm-btn-primary" style="text-decoration:none;">Edit Ticket</a>
                </div>
            `;

            modalContent.innerHTML = html;
        })
        .catch(err => {
            console.error(err);
            modalContent.innerHTML = '<div style="padding:40px; text-align:center; color:#ef4444;">Failed to load details.</div>';
        });
}

function closeModal() {
    modal.style.display = 'none';
}

function escapeHtml(text) {
    if (!text) return '';
    return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

// Close on outside click
window.onclick = function(event) {
    if (event.target == modal) {
        closeModal();
    }
}
</script>
</body>
</html>
