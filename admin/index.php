<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../db.php';

$loginError = '';

// Handle Login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (verifyAdminCredentials($username, $password)) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $username;
        $_SESSION['admin_login_time'] = time();
        header('Location: /admin');
        exit;
    } else {
        $loginError = 'Invalid admin credentials. Please verify your username and password.';
    }
}

$isLoggedIn = isAdminLoggedIn();
$pdo = getDBConnection();

// Fetch inquiries & statistics if logged in
$inquiries = [];
$stats = ['total' => 0, 'new' => 0, 'in_progress' => 0, 'replied' => 0];

if ($isLoggedIn && $pdo) {
    try {
        // Stats
        $statStmt = $pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_count,
            SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied_count
            FROM inquiries");
        $res = $statStmt->fetch();
        if ($res) {
            $stats['total'] = (int)$res['total'];
            $stats['new'] = (int)$res['new_count'];
            $stats['in_progress'] = (int)$res['in_progress_count'];
            $stats['replied'] = (int)$res['replied_count'];
        }

        // List
        $stmt = $pdo->query("SELECT * FROM inquiries ORDER BY id DESC LIMIT 200");
        $inquiries = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Admin query error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $isLoggedIn ? 'Inquiries Dashboard' : 'Admin Login'; ?> | Radinfo Tech</title>
  <link rel="icon" type="image/png" href="/assets/images/logo-white.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <base href="/admin/">
  <link rel="stylesheet" href="/admin/admin.css">
  <style id="admin-embedded-styles">
/* ============================================
   RADINFO TECH - Admin Portal Styles (Unslopped)
   ============================================ */

:root {
  --bg-canvas: #09090D;
  --bg-surface: #111117;
  --bg-surface-raised: #181822;
  --bg-surface-hover: #20202D;
  --border-subtle: rgba(255, 255, 255, 0.07);
  --border-strong: rgba(255, 255, 255, 0.14);
  
  --text-main: #F4F4F6;
  --text-muted: #8E8E9C;
  --text-dim: #5C5C6E;

  --accent-crimson: #E4294B;
  --accent-crimson-hover: #F04E6A;
  --accent-crimson-tint: rgba(228, 41, 75, 0.12);

  --status-new-bg: rgba(228, 41, 75, 0.12);
  --status-new-text: #FF6482;
  --status-prog-bg: rgba(245, 158, 11, 0.12);
  --status-prog-text: #FBBF24;
  --status-rep-bg: rgba(16, 185, 129, 0.12);
  --status-rep-text: #34D399;
  --status-arc-bg: rgba(107, 114, 128, 0.15);
  --status-arc-text: #9CA3AF;

  --font-sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  --font-mono: 'JetBrains Mono', monospace;
}

*, *::before, *::after {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  font-family: var(--font-sans);
  background: var(--bg-canvas);
  color: var(--text-main);
  line-height: 1.5;
  -webkit-font-smoothing: antialiased;
  min-height: 100vh;
}

/* ==================== LOGIN SCREEN ==================== */
.login-view {
  display: flex;
  align-items: center;
  justify-content: center;
  background: radial-gradient(circle at 50% 10%, rgba(228, 41, 75, 0.05) 0%, transparent 60%), var(--bg-canvas);
}

.login-wrapper {
  width: 100%;
  max-width: 420px;
  padding: 24px;
  margin: auto;
}

.login-box {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  padding: 36px 32px;
  box-shadow: 0 12px 36px rgba(0, 0, 0, 0.45);
}

.login-brand {
  text-align: center;
  margin-bottom: 28px;
}

.admin-logo {
  max-height: 38px;
  margin-bottom: 16px;
  display: inline-block;
}

.admin-title {
  font-size: 17px;
  font-weight: 600;
  color: var(--text-main);
  letter-spacing: -0.01em;
}

.admin-subtitle {
  font-size: 13px;
  color: var(--text-muted);
  margin-top: 4px;
}

.alert {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 14px;
  border-radius: 8px;
  font-size: 13px;
  margin-bottom: 20px;
}

.alert-error {
  background: rgba(228, 41, 75, 0.1);
  border: 1px solid rgba(228, 41, 75, 0.25);
  color: #FF859C;
}

.form-field {
  margin-bottom: 18px;
}

.form-field label {
  display: block;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted);
  margin-bottom: 6px;
  letter-spacing: 0.02em;
}

.input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.field-icon {
  position: absolute;
  left: 12px;
  color: var(--text-dim);
  pointer-events: none;
}

.input-wrap input {
  width: 100%;
  padding: 11px 14px 11px 36px;
  background: var(--bg-surface-raised);
  border: 1px solid var(--border-subtle);
  border-radius: 8px;
  color: var(--text-main);
  font-family: inherit;
  font-size: 14px;
  transition: all 0.2s ease;
}

.input-wrap input:focus {
  outline: none;
  border-color: var(--accent-crimson);
  background: var(--bg-surface-hover);
  box-shadow: 0 0 0 3px rgba(228, 41, 75, 0.15);
}

.pw-toggle {
  position: absolute;
  right: 12px;
  background: none;
  border: none;
  color: var(--text-dim);
  cursor: pointer;
  display: flex;
  align-items: center;
  padding: 4px;
}

.pw-toggle:hover {
  color: var(--text-main);
}

.login-footer {
  margin-top: 24px;
  text-align: center;
}

.back-link {
  font-size: 12px;
  color: var(--text-muted);
  text-decoration: none;
  transition: color 0.15s;
}

.back-link:hover {
  color: var(--text-main);
}

/* ==================== BUTTONS ==================== */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-family: inherit;
  font-size: 13px;
  font-weight: 600;
  border-radius: 8px;
  padding: 10px 16px;
  cursor: pointer;
  text-decoration: none;
  transition: all 0.18s ease;
  border: 1px solid transparent;
}

.btn-primary {
  background: var(--accent-crimson);
  color: #FFFFFF;
}

.btn-primary:hover {
  background: var(--accent-crimson-hover);
  box-shadow: 0 4px 14px rgba(228, 41, 75, 0.25);
}

.btn-secondary {
  background: var(--bg-surface-raised);
  border-color: var(--border-subtle);
  color: var(--text-main);
}

.btn-secondary:hover {
  background: var(--bg-surface-hover);
  border-color: var(--border-strong);
}

.btn-ghost {
  background: transparent;
  color: var(--text-muted);
}

.btn-ghost:hover {
  background: var(--bg-surface-raised);
  color: var(--text-main);
}

.btn-danger-ghost {
  background: transparent;
  color: #FF859C;
}

.btn-danger-ghost:hover {
  background: rgba(228, 41, 75, 0.12);
  color: #FFA3B5;
}

.btn-block {
  width: 100%;
}

.btn-sm {
  padding: 7px 12px;
  font-size: 12px;
}

/* ==================== DASHBOARD LAYOUT ==================== */
.dashboard-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.dash-header {
  height: 64px;
  background: var(--bg-surface);
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 28px;
  position: sticky;
  top: 0;
  z-index: 50;
}

.dash-brand {
  display: flex;
  align-items: center;
  gap: 12px;
  text-decoration: none;
}

.dash-logo {
  max-height: 28px;
}

.dash-badge {
  font-size: 11px;
  font-weight: 600;
  color: var(--accent-crimson);
  background: var(--accent-crimson-tint);
  border: 1px solid rgba(228, 41, 75, 0.25);
  padding: 2px 8px;
  border-radius: 4px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.dash-search-bar {
  flex: 1;
  max-width: 440px;
  margin: 0 32px;
  position: relative;
  display: flex;
  align-items: center;
}

.dash-search-bar svg {
  position: absolute;
  left: 12px;
  color: var(--text-dim);
  pointer-events: none;
}

.dash-search-bar input {
  width: 100%;
  padding: 8px 14px 8px 36px;
  background: var(--bg-surface-raised);
  border: 1px solid var(--border-subtle);
  border-radius: 7px;
  color: var(--text-main);
  font-family: inherit;
  font-size: 13px;
  transition: all 0.18s;
}

.dash-search-bar input:focus {
  outline: none;
  border-color: var(--border-strong);
  background: var(--bg-surface-hover);
}

.dash-header-right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.user-pill {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 12px;
  background: var(--bg-surface-raised);
  border: 1px solid var(--border-subtle);
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.online-indicator {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #10B981;
  box-shadow: 0 0 8px rgba(16, 185, 129, 0.5);
}

/* ==================== CONTENT & METRICS ==================== */
.dash-content {
  flex: 1;
  padding: 32px 28px;
}

.dash-container {
  max-width: 1380px;
  margin: 0 auto;
}

.metrics-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  margin-bottom: 28px;
}

.metric-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 10px;
  padding: 20px 22px;
  transition: transform 0.18s, border-color 0.18s;
}

.metric-card:hover {
  border-color: var(--border-strong);
}

.metric-label {
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.metric-value {
  font-size: 32px;
  font-weight: 700;
  margin: 8px 0 4px;
  font-family: var(--font-sans);
  letter-spacing: -0.02em;
}

.metric-hint {
  font-size: 12px;
  color: var(--text-dim);
}

.highlight-red { color: #FF6482; }
.highlight-amber { color: #FBBF24; }
.highlight-green { color: #34D399; }

/* ==================== TOOLBAR & TABLE ==================== */
.table-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
}

.filter-tabs {
  display: flex;
  gap: 6px;
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  padding: 4px;
  border-radius: 8px;
}

.tab-btn {
  background: transparent;
  border: none;
  color: var(--text-muted);
  font-family: inherit;
  font-size: 13px;
  font-weight: 500;
  padding: 6px 14px;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s;
}

.tab-btn:hover {
  color: var(--text-main);
}

.tab-btn.active {
  background: var(--bg-surface-raised);
  color: var(--text-main);
  font-weight: 600;
}

.toolbar-stats {
  font-size: 13px;
  color: var(--text-muted);
}

.table-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 10px;
  overflow: hidden;
}

.table-responsive {
  width: 100%;
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.data-table th {
  padding: 12px 18px;
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-muted);
  border-bottom: 1px solid var(--border-subtle);
  background: var(--bg-surface);
}

.data-table td {
  padding: 14px 18px;
  font-size: 13px;
  border-bottom: 1px solid var(--border-subtle);
  vertical-align: middle;
}

.data-table tbody tr {
  transition: background 0.15s;
}

.data-table tbody tr:hover {
  background: rgba(255, 255, 255, 0.02);
}

.col-id {
  font-family: var(--font-mono);
  font-size: 12px;
  color: var(--text-dim);
}

.date-main {
  font-weight: 500;
  color: var(--text-main);
}

.date-sub {
  font-size: 11px;
  color: var(--text-dim);
}

.client-name {
  font-weight: 600;
  color: var(--text-main);
}

.client-meta {
  font-size: 11px;
  color: var(--text-dim);
  font-family: var(--font-mono);
}

.link-email {
  color: #FF859C;
  text-decoration: none;
  font-weight: 500;
}

.link-email:hover {
  text-decoration: underline;
}

.contact-phone {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 3px;
}

.link-phone {
  color: var(--text-muted);
  text-decoration: none;
  font-size: 12px;
  font-family: var(--font-mono);
}

.link-phone:hover {
  color: var(--text-main);
}

.link-wa {
  font-size: 11px;
  color: #34D399;
  text-decoration: none;
  font-weight: 600;
  background: rgba(16, 185, 129, 0.1);
  padding: 1px 6px;
  border-radius: 4px;
}

.link-wa:hover {
  background: rgba(16, 185, 129, 0.2);
}

.service-pill {
  display: inline-block;
  background: var(--bg-surface-raised);
  border: 1px solid var(--border-subtle);
  padding: 3px 10px;
  border-radius: 12px;
  font-size: 12px;
  color: var(--text-main);
}

/* Status Dropdown */
.status-select {
  padding: 5px 10px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
  border: 1px solid transparent;
  cursor: pointer;
  background: transparent;
  font-family: inherit;
  transition: all 0.15s;
}

.status-select.status-new {
  background: var(--status-new-bg);
  color: var(--status-new-text);
  border-color: rgba(228, 41, 75, 0.3);
}

.status-select.status-in_progress {
  background: var(--status-prog-bg);
  color: var(--status-prog-text);
  border-color: rgba(245, 158, 11, 0.3);
}

.status-select.status-replied {
  background: var(--status-rep-bg);
  color: var(--status-rep-text);
  border-color: rgba(16, 185, 129, 0.3);
}

.status-select.status-archived {
  background: var(--status-arc-bg);
  color: var(--status-arc-text);
  border-color: rgba(107, 114, 128, 0.3);
}

.status-select option {
  background: var(--bg-surface-raised);
  color: var(--text-main);
}

/* Action Buttons */
.col-actions {
  text-align: right;
  white-space: nowrap;
}

.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 5px 9px;
  font-size: 12px;
  font-weight: 500;
  border-radius: 6px;
  border: 1px solid var(--border-subtle);
  background: var(--bg-surface-raised);
  color: var(--text-main);
  cursor: pointer;
  transition: all 0.15s;
}

.action-btn:hover {
  background: var(--bg-surface-hover);
  border-color: var(--border-strong);
}

.action-danger {
  color: #FF859C;
}

.action-danger:hover {
  background: rgba(228, 41, 75, 0.15);
  border-color: rgba(228, 41, 75, 0.3);
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: var(--text-muted);
}

.empty-state svg {
  color: var(--text-dim);
  margin-bottom: 14px;
}

.empty-state p {
  font-size: 16px;
  font-weight: 600;
  color: var(--text-main);
  margin-bottom: 6px;
}

.empty-state span {
  font-size: 13px;
  color: var(--text-dim);
}

/* ==================== MODAL ==================== */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.7);
  backdrop-filter: blur(4px);
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 100;
  padding: 20px;
}

.modal-backdrop.open {
  display: flex;
}

.modal-dialog {
  background: var(--bg-surface);
  border: 1px solid var(--border-strong);
  border-radius: 12px;
  width: 100%;
  max-width: 580px;
  box-shadow: 0 16px 48px rgba(0, 0, 0, 0.6);
  animation: modalIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes modalIn {
  from { opacity: 0; transform: scale(0.96); }
  to { opacity: 1; transform: scale(1); }
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 20px 24px;
  border-bottom: 1px solid var(--border-subtle);
}

.modal-title {
  font-size: 18px;
  font-weight: 600;
  color: var(--text-main);
}

.modal-subtitle {
  font-size: 12px;
  color: var(--text-muted);
}

.modal-close {
  background: none;
  border: none;
  color: var(--text-muted);
  font-size: 24px;
  cursor: pointer;
  line-height: 1;
}

.modal-close:hover {
  color: var(--text-main);
}

.modal-body {
  padding: 24px;
}

.modal-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.modal-field label {
  display: block;
  font-size: 11px;
  font-weight: 600;
  color: var(--text-dim);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 4px;
}

.modal-val {
  font-size: 14px;
  font-weight: 500;
  color: var(--text-main);
}

.modal-link {
  color: #FF859C;
  text-decoration: none;
}

.modal-link:hover {
  text-decoration: underline;
}

.modal-message-box {
  background: var(--bg-surface-raised);
  border: 1px solid var(--border-subtle);
  border-radius: 8px;
  padding: 16px;
  font-size: 14px;
  line-height: 1.6;
  color: var(--text-main);
  max-height: 220px;
  overflow-y: auto;
  white-space: pre-wrap;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 16px 24px;
  border-top: 1px solid var(--border-subtle);
  background: rgba(0, 0, 0, 0.15);
}

/* Responsive */
@media (max-width: 1024px) {
  .metrics-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .dash-header {
    padding: 0 16px;
    flex-wrap: wrap;
    height: auto;
    padding-top: 12px;
    padding-bottom: 12px;
    gap: 12px;
  }
  .dash-search-bar {
    order: 3;
    max-width: 100%;
    margin: 0;
    width: 100%;
  }
  .metrics-grid {
    grid-template-columns: 1fr;
  }
  .table-toolbar {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
  }
}

  </style>
</head>
<body class="<?php echo $isLoggedIn ? 'dashboard-view' : 'login-view'; ?>">

<?php if (!$isLoggedIn): ?>
  <!-- ==================== LOGIN SCREEN ==================== -->
  <div class="login-wrapper">
    <div class="login-box">
      <div class="login-brand">
        <img src="/assets/images/logo-white.png" alt="Radinfo Tech" class="admin-logo">
        <div class="admin-title">Client Relationship Management</div>
        <p class="admin-subtitle">Secure access for authorized administrators</p>
      </div>

      <?php if (!empty($loginError)): ?>
        <div class="alert alert-error">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
          <span><?php echo htmlspecialchars($loginError); ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="login-form">
        <input type="hidden" name="action" value="login">
        
        <div class="form-field">
          <label for="username">Admin Username</label>
          <div class="input-wrap">
            <svg class="field-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
            <input type="text" id="username" name="username" placeholder="Enter username" required autofocus autocomplete="username">
          </div>
        </div>

        <div class="form-field">
          <label for="password">Password</label>
          <div class="input-wrap">
            <svg class="field-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            <input type="password" id="password" name="password" placeholder="Enter password" required autocomplete="current-password">
            <button type="button" class="pw-toggle" onclick="togglePasswordVisibility()">
              <svg id="eye-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
          <span>Authenticate & Access</span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
        </button>
      </form>

      <div class="login-footer">
        <a href="/" class="back-link">&larr; Return to Radinfo Tech Main Website</a>
      </div>
    </div>
  </div>

<?php else: ?>
  <!-- ==================== ADMIN DASHBOARD ==================== -->
  <div class="dashboard-layout">
    <!-- Top Nav -->
    <header class="dash-header">
      <div class="dash-header-left">
        <a href="/admin" class="dash-brand">
          <img src="/assets/images/logo-white.png" alt="Radinfo Tech" class="dash-logo">
          <span class="dash-badge">CRM Control</span>
        </a>
      </div>

      <div class="dash-search-bar">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        <input type="text" id="inquirySearch" placeholder="Search inquiries by name, email, phone, or service..." onkeyup="filterInquiries()">
      </div>

      <div class="dash-header-right">
        <a href="/admin/api.php?action=export_csv" class="btn btn-secondary btn-sm" title="Export inquiries as CSV">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
          <span>Export CSV</span>
        </a>
        <a href="/" target="_blank" class="btn btn-ghost btn-sm" title="Open main website in new tab">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
          <span>View Site</span>
        </a>
        <div class="user-pill">
          <span class="online-indicator"></span>
          <span class="user-name">Admin</span>
        </div>
        <a href="/admin/logout.php" class="btn btn-danger-ghost btn-sm" title="Sign out of Admin Dashboard">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
          <span>Sign Out</span>
        </a>
      </div>
    </header>

    <!-- Main Content -->
    <main class="dash-content">
      <div class="dash-container">
        
        <!-- Metrics Row -->
        <div class="metrics-grid">
          <div class="metric-card">
            <div class="metric-label">Total Inquiries</div>
            <div class="metric-value" id="stat-total"><?php echo $stats['total']; ?></div>
            <div class="metric-hint">All-time client submissions</div>
          </div>
          <div class="metric-card metric-card-alert">
            <div class="metric-label">New / Unread</div>
            <div class="metric-value highlight-red" id="stat-new"><?php echo $stats['new']; ?></div>
            <div class="metric-hint">Awaiting review</div>
          </div>
          <div class="metric-card">
            <div class="metric-label">In Progress</div>
            <div class="metric-value highlight-amber" id="stat-in-progress"><?php echo $stats['in_progress']; ?></div>
            <div class="metric-hint">Currently being handled</div>
          </div>
          <div class="metric-card">
            <div class="metric-label">Replied & Closed</div>
            <div class="metric-value highlight-green" id="stat-replied"><?php echo $stats['replied']; ?></div>
            <div class="metric-hint">Client contacted</div>
          </div>
        </div>

        <!-- Filter Tabs & Actions -->
        <div class="table-toolbar">
          <div class="filter-tabs">
            <button class="tab-btn active" onclick="setFilter('all', this)">All (<?php echo $stats['total']; ?>)</button>
            <button class="tab-btn" onclick="setFilter('new', this)">New (<?php echo $stats['new']; ?>)</button>
            <button class="tab-btn" onclick="setFilter('in_progress', this)">In Progress (<?php echo $stats['in_progress']; ?>)</button>
            <button class="tab-btn" onclick="setFilter('replied', this)">Replied (<?php echo $stats['replied']; ?>)</button>
          </div>
          <div class="toolbar-stats">
            Showing <strong id="visible-count"><?php echo count($inquiries); ?></strong> inquiries
          </div>
        </div>

        <!-- Inquiries Table Card -->
        <div class="table-card">
          <div class="table-responsive">
            <table class="data-table" id="inquiriesTable">
              <thead>
                <tr>
                  <th style="width: 60px;">ID</th>
                  <th style="width: 140px;">Date & Time</th>
                  <th>Client</th>
                  <th>Contact Details</th>
                  <th>Service Requested</th>
                  <th style="width: 130px;">Status</th>
                  <th style="width: 150px; text-align: right;">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($inquiries)): ?>
                  <tr class="empty-row">
                    <td colspan="7">
                      <div class="empty-state">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                        <p>No client inquiries found in the database yet.</p>
                        <span>When clients submit the contact form on your website, their messages will appear here instantly.</span>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($inquiries as $inq): ?>
                    <?php 
                      $statusClass = 'status-' . $inq['status']; 
                      $fullPhone = trim(($inq['country_code'] ?? '+91') . ' ' . ($inq['phone'] ?? ''));
                      $cleanDigits = preg_replace('/[^0-9]/', '', $fullPhone);
                    ?>
                    <tr class="inquiry-row" data-status="<?php echo htmlspecialchars($inq['status']); ?>" data-id="<?php echo $inq['id']; ?>">
                      <td class="col-id">#<?php echo $inq['id']; ?></td>
                      <td class="col-date">
                        <div class="date-main"><?php echo date('M d, Y', strtotime($inq['created_at'])); ?></div>
                        <div class="date-sub"><?php echo date('h:i A', strtotime($inq['created_at'])); ?></div>
                      </td>
                      <td class="col-client">
                        <div class="client-name"><?php echo htmlspecialchars($inq['full_name']); ?></div>
                        <div class="client-meta"><?php echo htmlspecialchars($inq['ip_address'] ?? 'Online Inquiry'); ?></div>
                      </td>
                      <td class="col-contact">
                        <div class="contact-email">
                          <a href="mailto:<?php echo htmlspecialchars($inq['email']); ?>" class="link-email" title="Click to email client">
                            <?php echo htmlspecialchars($inq['email']); ?>
                          </a>
                        </div>
                        <div class="contact-phone">
                          <a href="tel:<?php echo htmlspecialchars($fullPhone); ?>" class="link-phone" title="Click to call">
                            <?php echo htmlspecialchars($fullPhone); ?>
                          </a>
                          <?php if (!empty($cleanDigits)): ?>
                            <a href="https://wa.me/<?php echo $cleanDigits; ?>?text=Hello%20<?php echo urlencode($inq['full_name']); ?>%2C%20thank%20you%20for%20contacting%20Radinfo%20Tech." target="_blank" class="link-wa" title="Open in WhatsApp">
                              WhatsApp &rarr;
                            </a>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td class="col-service">
                        <span class="service-pill"><?php echo htmlspecialchars($inq['service']); ?></span>
                      </td>
                      <td class="col-status">
                        <select class="status-select <?php echo $statusClass; ?>" onchange="updateInquiryStatus(<?php echo $inq['id']; ?>, this.value, this)">
                          <option value="new" <?php echo $inq['status'] === 'new' ? 'selected' : ''; ?>>New</option>
                          <option value="in_progress" <?php echo $inq['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                          <option value="replied" <?php echo $inq['status'] === 'replied' ? 'selected' : ''; ?>>Replied</option>
                          <option value="archived" <?php echo $inq['status'] === 'archived' ? 'selected' : ''; ?>>Archived</option>
                        </select>
                      </td>
                      <td class="col-actions">
                        <button class="action-btn" onclick="viewInquiry(<?php echo $inq['id']; ?>)" title="View Full Inquiry">
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                          <span>View</span>
                        </button>
                        <button class="action-btn action-danger" onclick="deleteInquiry(<?php echo $inq['id']; ?>)" title="Delete Inquiry">
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </main>
  </div>

  <!-- Detail Modal -->
  <div class="modal-backdrop" id="detailModal">
    <div class="modal-dialog">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="modalClientName">Inquiry Details</h3>
          <span class="modal-subtitle" id="modalTimestamp">Received on ...</span>
        </div>
        <button class="modal-close" onclick="closeModal()">&times;</button>
      </div>
      <div class="modal-body">
        <div class="modal-grid">
          <div class="modal-field">
            <label>Service Requested</label>
            <div class="modal-val" id="modalService">...</div>
          </div>
          <div class="modal-field">
            <label>Status</label>
            <div class="modal-val" id="modalStatusBadge">...</div>
          </div>
          <div class="modal-field">
            <label>Email Address</label>
            <div class="modal-val"><a href="#" id="modalEmailLink" class="modal-link">...</a></div>
          </div>
          <div class="modal-field">
            <label>Phone Number</label>
            <div class="modal-val"><a href="#" id="modalPhoneLink" class="modal-link">...</a></div>
          </div>
        </div>

        <div class="modal-field" style="margin-top: 18px;">
          <label>Client Message</label>
          <div class="modal-message-box" id="modalMessage">...</div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" onclick="closeModal()">Close</button>
        <a href="#" id="modalReplyBtn" class="btn btn-primary">Reply via Email &rarr;</a>
      </div>
    </div>
  </div>

<?php endif; ?>

<script id="admin-embedded-scripts">
/**
 * Radinfo Tech - Admin Dashboard Client Scripts
 */

function togglePasswordVisibility() {
  const pwInput = document.getElementById('password');
  const eyeIcon = document.getElementById('eye-icon');
  if (!pwInput) return;

  if (pwInput.type === 'password') {
    pwInput.type = 'text';
    eyeIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
  } else {
    pwInput.type = 'password';
    eyeIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
  }
}

let currentFilter = 'all';

function setFilter(status, btnElement) {
  currentFilter = status;
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  btnElement.classList.add('active');
  applyFilters();
}

function filterInquiries() {
  applyFilters();
}

function applyFilters() {
  const searchQuery = (document.getElementById('inquirySearch')?.value || '').toLowerCase().trim();
  const rows = document.querySelectorAll('.inquiry-row');
  let visibleCount = 0;

  rows.forEach(row => {
    const rowStatus = row.getAttribute('data-status');
    const textContent = row.textContent.toLowerCase();

    const matchesStatus = (currentFilter === 'all' || rowStatus === currentFilter);
    const matchesSearch = (!searchQuery || textContent.includes(searchQuery));

    if (matchesStatus && matchesSearch) {
      row.style.display = '';
      visibleCount++;
    } else {
      row.style.display = 'none';
    }
  });

  const countElem = document.getElementById('visible-count');
  if (countElem) countElem.textContent = visibleCount;
}

async function updateInquiryStatus(id, newStatus, selectElement) {
  const oldClass = Array.from(selectElement.classList).find(c => c.startsWith('status-'));
  
  try {
    const formData = new FormData();
    formData.append('action', 'update_status');
    formData.append('id', id);
    formData.append('status', newStatus);

    const res = await fetch('/admin/api.php', {
      method: 'POST',
      body: formData
    });
    const result = await res.json();

    if (result.status === 'success') {
      if (oldClass) selectElement.classList.remove(oldClass);
      selectElement.classList.add('status-' + newStatus);

      // Update row data-status
      const row = selectElement.closest('.inquiry-row');
      if (row) row.setAttribute('data-status', newStatus);

      // Update metrics if visible
      recalcMetrics();
    } else {
      alert('Failed to update status: ' + (result.message || 'Unknown error'));
    }
  } catch (err) {
    alert('Network error while updating status');
  }
}

function recalcMetrics() {
  const rows = document.querySelectorAll('.inquiry-row');
  let total = rows.length;
  let newCount = 0;
  let progCount = 0;
  let repCount = 0;

  rows.forEach(r => {
    const s = r.getAttribute('data-status');
    if (s === 'new') newCount++;
    else if (s === 'in_progress') progCount++;
    else if (s === 'replied') repCount++;
  });

  const elTotal = document.getElementById('stat-total');
  const elNew = document.getElementById('stat-new');
  const elProg = document.getElementById('stat-in-progress');
  const elRep = document.getElementById('stat-replied');

  if (elTotal) elTotal.textContent = total;
  if (elNew) elNew.textContent = newCount;
  if (elProg) elProg.textContent = progCount;
  if (elRep) elRep.textContent = repCount;
}

async function deleteInquiry(id) {
  if (!confirm(`Are you sure you want to permanently delete inquiry #${id}?`)) {
    return;
  }

  try {
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);

    const res = await fetch('/admin/api.php', {
      method: 'POST',
      body: formData
    });
    const result = await res.json();

    if (result.status === 'success') {
      const row = document.querySelector(`.inquiry-row[data-id="${id}"]`);
      if (row) {
        row.style.opacity = '0';
        setTimeout(() => {
          row.remove();
          recalcMetrics();
          applyFilters();
        }, 200);
      }
    } else {
      alert('Failed to delete: ' + (result.message || 'Unknown error'));
    }
  } catch (err) {
    alert('Error connecting to server.');
  }
}

async function viewInquiry(id) {
  try {
    const res = await fetch(`/admin/api.php?action=get_inquiry&id=${id}`);
    const result = await res.json();

    if (result.status === 'success' && result.data) {
      const item = result.data;
      const fullPhone = (item.country_code || '+91') + ' ' + (item.phone || '');

      document.getElementById('modalClientName').textContent = item.full_name || 'Client Inquiry';
      document.getElementById('modalTimestamp').textContent = `Received on ${item.created_at || ''} (IP: ${item.ip_address || 'N/A'})`;
      document.getElementById('modalService').textContent = item.service || 'N/A';
      document.getElementById('modalStatusBadge').innerHTML = `<span class="service-pill" style="text-transform: capitalize;">${item.status}</span>`;
      
      const emailLink = document.getElementById('modalEmailLink');
      emailLink.textContent = item.email || '';
      emailLink.href = `mailto:${item.email}?subject=Re:%20Inquiry%20from%20Radinfo%20Tech`;

      const phoneLink = document.getElementById('modalPhoneLink');
      phoneLink.textContent = fullPhone;
      phoneLink.href = `tel:${fullPhone.replace(/\s+/g, '')}`;

      document.getElementById('modalMessage').textContent = item.message || '';

      const replyBtn = document.getElementById('modalReplyBtn');
      replyBtn.href = `mailto:${item.email}?subject=Re:%20Inquiry%20regarding%20${encodeURIComponent(item.service)}&body=Hello%20${encodeURIComponent(item.full_name)}%2C%0A%0AThank%20you%20for%20reaching%20out%20to%20Radinfo%20Tech.`;

      document.getElementById('detailModal').classList.add('open');
    } else {
      alert('Could not load inquiry details.');
    }
  } catch (e) {
    alert('Network error loading details.');
  }
}

function closeModal() {
  document.getElementById('detailModal')?.classList.remove('open');
}

// Close modal on escape key
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') closeModal();
});

</script>
<script src="/admin/admin.js"></script>
</body>
</html>