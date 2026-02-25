<?php
require_once '../config/database.php';

/* Protect page */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header("Location: employee_login.php");
    exit();
}

/* ================= GET VALUES ================= */

$category   = $_GET['category']   ?? '';
$department = $_GET['department'] ?? '';
$priority   = $_GET['priority']   ?? '';
$status     = $_GET['status']     ?? '';
$search     = $_GET['search']     ?? '';

// --- PAGINATION LOGIC ---
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Get total count
$count_result = $conn->query("SELECT COUNT(*) as total FROM employee_tickets");
$total_row = $count_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit);

// Main query with limit
$stmt = $conn->prepare("SELECT * FROM employee_tickets ORDER BY created_at DESC LIMIT ?, ?");
$stmt->bind_param("ii", $offset, $limit);
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Tickets | Leads Agri Helpdesk</title>
    <link rel="stylesheet" href="../css/employee-dashboard.css">
    <link rel="stylesheet" href="../css/view-tickets.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- 2️⃣ TOP NAVIGATION BAR -->
    <?php include '../includes/employee_navbar.php'; ?>

    <div class="dashboard-container">
        <div class="content-wrapper">

            <!-- 5️⃣ VIEW TICKETS PAGE – REDESIGN -->
            <div class="page-header">
                <h1 class="page-title">All Tickets</h1>
            </div>

            <!-- FILTERS CARD -->
            <div class="filter-card">
                <form method="GET" id="filterForm" class="filter-form">
                    
                    <div class="search-wrapper">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text"
                               name="search"
                               id="searchInput"
                               class="search-input"
                               placeholder="Search tickets..."
                               value="<?= htmlspecialchars($search); ?>">
                    </div>

                    <div class="filters-wrapper">
                        <div class="select-wrapper small">
                            <select name="category" onchange="submitForm()" class="filter-select">
                                <option value="">All Categories</option>
                                <option <?= $category=='Network Issue'?'selected':'' ?>>Network Issue</option>
                                <option <?= $category=='Hardware Issue'?'selected':'' ?>>Hardware Issue</option>
                                <option <?= $category=='Software Issue'?'selected':'' ?>>Software Issue</option>
                                <option <?= $category=='Email Problem'?'selected':'' ?>>Email Problem</option>
                            </select>
                            <i class="fas fa-chevron-down select-icon"></i>
                        </div>

                        <div class="select-wrapper small">
                            <select name="priority" onchange="submitForm()" class="filter-select">
                                <option value="">All Priorities</option>
                                <option <?= $priority=='Low'?'selected':'' ?>>Low</option>
                                <option <?= $priority=='Medium'?'selected':'' ?>>Medium</option>
                                <option <?= $priority=='High'?'selected':'' ?>>High</option>
                                <option <?= $priority=='Critical'?'selected':'' ?>>Critical</option>
                            </select>
                            <i class="fas fa-chevron-down select-icon"></i>
                        </div>

                        <div class="select-wrapper small">
                            <select name="status" onchange="submitForm()" class="filter-select">
                                <option value="">All Status</option>
                                <option value="Open" <?= $status=='Open'?'selected':'' ?>>Open</option>
                                <option value="In Progress" <?= $status=='In Progress'?'selected':'' ?>>In Progress</option>
                                <option value="Resolved" <?= $status=='Resolved'?'selected':'' ?>>Resolved</option>
                            </select>
                            <i class="fas fa-chevron-down select-icon"></i>
                        </div>

                        <a href="view_tickets_user.php" class="clear-btn">Clear</a>
                    </div>
                </form>
            </div>

            <!-- TABLE CARD -->
            <div class="table-card">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Subject</th>
                                <th>Category</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Attachment</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()) { ?>
                                <tr class="ticket-row" data-id="<?= $row['id']; ?>" style="cursor:pointer;">
                                    <td>#<?= $row['id']; ?></td>
                                    <td class="subject-cell">
                                        <strong><?= htmlspecialchars($row['subject']); ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars($row['category']); ?></td>
                                    
                                    <td>
                                        <span class="priority-pill priority-<?= strtolower($row['priority']); ?>">
                                            <?= htmlspecialchars($row['priority']); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="status-pill status-<?= strtolower(str_replace(' ', '-', $row['status'])); ?>">
                                            <?= htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php if(!empty($row['attachment'])) { ?>
                                            <a href="../uploads/<?= $row['attachment']; ?>" target="_blank" class="attachment-link">
                                                <i class="fas fa-paperclip"></i> View
                                            </a>
                                        <?php } else { ?>
                                            <span class="no-file">-</span>
                                        <?php } ?>
                                    </td>

                                    <td><?= date("M d, Y", strtotime($row['created_at'])); ?></td>
                                </tr>
                                <?php } ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align:center; color: #94a3b8; padding: 40px;">
                                        <div class="empty-state">
                                            <i class="fas fa-ticket-alt" style="font-size: 48px; margin-bottom: 16px; color: #cbd5e1;"></i>
                                            <p>No tickets found matching your criteria.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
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

                    <div class="page-numbers">
                        <!-- Page Numbers -->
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

    <script src="../js/employee-dashboard.js"></script>
    <script>
        let typingTimer;
        const doneTypingInterval = 600; // 600ms delay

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

        /* Dropdown auto-submit */
        function submitForm(){
            document.getElementById("filterForm").submit();
        }
    </script>
<!-- Ticket Details Modal -->
<div id="ticketModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Ticket Details</h2>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body" id="modalBody">
            <!-- Content loaded via AJAX -->
            <div style="text-align:center; padding: 20px;">Loading...</div>
        </div>
    </div>
</div>

<script>
// Modal Logic
const modal = document.getElementById('ticketModal');
const modalBody = document.getElementById('modalBody');

document.querySelectorAll('.ticket-row').forEach(row => {
    row.addEventListener('click', function() {
        const ticketId = this.getAttribute('data-id');
        openModal(ticketId);
    });
});

function openModal(id) {
    modal.style.display = 'flex';
    modalBody.innerHTML = '<div style="text-align:center; padding: 20px;">Loading...</div>';

    fetch(`get_ticket_details.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                modalBody.innerHTML = `<p style="color:red; text-align:center;">${data.error}</p>`;
                return;
            }

            const statusClass = 'badge-' + (data.status ? data.status.toLowerCase().replace(' ', '-') : 'default');
            const priorityClass = 'badge-' + (data.priority ? data.priority.toLowerCase() : 'default');

            // --- SECTION 1: HEADER AREA ---
            let html = `
                <div class="modal-section-header">
                    <div class="modal-title-large">${escapeHtml(data.subject)}</div>
                    <div class="modal-meta-row">
                        <span class="modal-badge ${statusClass}">${data.status}</span>
                        <span class="modal-badge ${priorityClass}">${data.priority}</span>
                        <span class="modal-id-badge">#${data.id}</span>
                    </div>
                </div>
            `;

            // --- SECTION 2: DETAILS GRID ---
            html += `<div class="modal-grid">`;

            // Row 1: Created By & Company
            html += `
                <div class="modal-info-group">
                    <span class="modal-info-label">Created By</span>
                    <span class="modal-info-value">${escapeHtml(data.created_by_name)}</span>
                </div>
            `;

            html += `
                <div class="modal-info-group">
                    <span class="modal-info-label">Company</span>
                    <span class="modal-info-value">${data.company ? escapeHtml(data.company) : '-'}</span>
                </div>
            `;

            // Row 2: Department & Assigned To
            html += `
                <div class="modal-info-group">
                    <span class="modal-info-label">Department</span>
                    <span class="modal-info-value">${escapeHtml(data.department)}</span>
                </div>
            `;

            // Assigned To (Show "-" if empty)
             html += `
                <div class="modal-info-group">
                    <span class="modal-info-label">Assigned To</span>
                    <span class="modal-info-value">${data.assigned_department ? escapeHtml(data.assigned_department) : '-'}</span>
                </div>
            `;
            
            // Row 3: Created At & Last Updated
            html += `
                <div class="modal-info-group">
                    <span class="modal-info-label">Created At</span>
                    <span class="modal-info-value">${new Date(data.created_at).toLocaleString()}</span>
                </div>
            `;

             html += `
                <div class="modal-info-group">
                    <span class="modal-info-label">Last Updated</span>
                    <span class="modal-info-value">${data.updated_at ? new Date(data.updated_at).toLocaleString() : '-'}</span>
                </div>
            `;

            // Extra Fields: Impact, Urgency, Attachment (Only render if NOT empty/null/-)
            if (data.impact && data.impact !== '-') {
                html += `
                    <div class="modal-info-group">
                        <span class="modal-info-label">Impact</span>
                        <span class="modal-info-value">${escapeHtml(data.impact)}</span>
                    </div>
                `;
            }

            if (data.urgency && data.urgency !== '-') {
                 html += `
                    <div class="modal-info-group">
                        <span class="modal-info-label">Urgency</span>
                        <span class="modal-info-value">${escapeHtml(data.urgency)}</span>
                    </div>
                `;
            }

             if (data.attachment) {
                html += `
                    <div class="modal-info-group" style="grid-column: span 2;">
                        <span class="modal-info-label">Attachment</span>
                        <span class="modal-info-value">
                            <a href="../uploads/${data.attachment}" target="_blank" style="color:#2563eb; text-decoration:none; display:flex; align-items:center; gap:6px;">
                                <i class="fas fa-paperclip"></i> View Attachment
                            </a>
                        </span>
                    </div>
                `;
            }

            html += `</div>`; // End Grid

            // --- SECTION 3: DESCRIPTION ---
            html += `
                <div class="modal-description-section">
                    <div class="modal-description-card">
                         <span class="modal-info-label" style="display:block; margin-bottom:12px;">Description</span>
                        <div class="modal-description-text">${escapeHtml(data.description)}</div>
                    </div>
                </div>
            `;

            modalBody.innerHTML = html;
        })
        .catch(err => {
            console.error(err);
            modalBody.innerHTML = '<p style="color:red; text-align:center;">Failed to load details.</p>';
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
