<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
$user_email = 'Account';

if ($user_id > 0 && isset($conn)) {
    $user_query = $conn->query("SELECT email FROM users WHERE id = $user_id");
    if ($user_query && $user_query->num_rows > 0) {
        $user_email = $user_query->fetch_assoc()['email'];
    }
}

// Helper to check active link
function isActive($page) {
    return basename($_SERVER['PHP_SELF']) == $page ? 'active' : '';
}
?>
<nav class="navbar">
    <div class="nav-left">
        <div class="logo-icon">
            <i class="fas fa-leaf"></i>
        </div>
        <div class="brand-name">Leads Agri Helpdesk</div>
        <button class="navbar-toggler" id="navbarToggler">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="navbar-collapse" id="navbarCollapse">
        <div class="nav-center">
            <a href="dashboard.php" class="nav-link <?= isActive('dashboard.php') ?>">Dashboard</a>
            <a href="request_ticket.php" class="nav-link <?= isActive('request_ticket.php') ?>">Request Ticket</a>
            <a href="my_tickets.php" class="nav-link <?= isActive('my_tickets.php') ?>">My Tickets</a>
            <a href="view_tickets_user.php" class="nav-link <?= isActive('view_tickets_user.php') ?>">View Tickets</a>
        </div>

        <div class="nav-right">
            <div class="notification-bell">
                <i class="fas fa-bell"></i>
                <span class="notification-dot"></span>
            </div>

            <div class="user-menu">
                <button class="user-btn">
                    <i class="fas fa-user-circle"></i>
                    <?= htmlspecialchars($user_email); ?>
                    <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
                </button>
                <div class="user-dropdown">
                    <a href="my_tickets.php" class="dropdown-item">My Profile</a>
                    <a href="logout.php" class="dropdown-item">Logout</a>
                </div>
            </div>
        </div>
    </div>
</nav>
