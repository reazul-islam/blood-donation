<?php
require_once 'includes/functions.php';
require_login();

$user = current_user();

// ---------- "View blood request" link: mark as read, then go to the request ----------
$open_id = (int) ($_GET['open'] ?? 0);
if ($open_id > 0) {
    $stmt = $pdo->prepare('SELECT donation_request_id FROM notifications WHERE id = ? AND user_id = ?');
    $stmt->execute([$open_id, $user['id']]);
    $request_id = $stmt->fetchColumn();

    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $stmt->execute([$open_id, $user['id']]);

    if ($request_id) {
        redirect('requests.php?request=' . (int) $request_id . '#request-' . (int) $request_id);
    }
    redirect('notifications.php');
}

// ---------- Handle buttons (mark as read, delete, clear all) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Delete one notification (only my own)
    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM notifications WHERE id = ? AND user_id = ?');
        $stmt->execute([(int) ($_POST['id'] ?? 0), $user['id']]);
        set_flash('success', 'Notification deleted.');
    }

    // Mark one notification as read (only my own)
    if ($action === 'mark_read') {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        $stmt->execute([(int) ($_POST['id'] ?? 0), $user['id']]);
    }

    // Mark all my notifications as read
    if ($action === 'mark_all_read') {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $stmt->execute([$user['id']]);
        set_flash('success', 'All notifications marked as read.');
    }

    // Clear all my notifications
    if ($action === 'clear_all') {
        $stmt = $pdo->prepare('DELETE FROM notifications WHERE user_id = ?');
        $stmt->execute([$user['id']]);
        set_flash('success', 'All notifications cleared.');
    }

    redirect('notifications.php');
}

// ---------- Load my notifications ----------
$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

$unread_total = 0;
foreach ($notifications as $n) {
    if (!$n['is_read']) {
        $unread_total++;
    }
}

$page_title = 'Notifications';
$active = 'notifications';
require 'includes/header.php';
?>

  <main class="mx-auto max-w-2xl px-4 py-10">
    <div class="flex items-center justify-between">
      <h1 class="text-3xl font-bold text-gray-900">Notifications</h1>
      <?php if (count($notifications) > 0) { ?>
        <div class="flex gap-2">
        <?php if ($unread_total > 0) { ?>
          <form method="post" action="notifications.php">
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700">Mark all as read</button>
          </form>
        <?php } ?>
        <form method="post" action="notifications.php" onsubmit="return confirm('Clear all notifications?')">
          <input type="hidden" name="action" value="clear_all">
          <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Clear all</button>
        </form>
        </div>
      <?php } ?>
    </div>

    <?php if (count($notifications) === 0) { ?>
      <p class="mt-6 rounded-2xl bg-white p-6 text-center text-gray-500 shadow-sm">You have no notifications.</p>
    <?php } ?>

    <ul class="mt-6 space-y-3">
      <?php foreach ($notifications as $n) { ?>
        <li class="flex items-start justify-between gap-4 rounded-2xl p-4 shadow-sm <?= $n['is_read'] ? 'bg-white' : 'border-l-4 border-brand-600 bg-brand-50' ?>">
          <div>
            <p class="text-sm text-gray-900 <?= $n['is_read'] ? 'font-medium' : 'font-bold' ?>"><?= e($n['message']) ?></p>
            <p class="mt-1 text-xs text-gray-400"><?= e(format_datetime($n['created_at'])) ?></p>
            <?php if ($n['donation_request_id']) { ?>
              <a href="notifications.php?open=<?= (int) $n['id'] ?>" class="mt-2 inline-block text-sm font-semibold text-brand-600 hover:underline">View blood request</a>
            <?php } ?>
          </div>
          <div class="flex shrink-0 gap-3">
            <?php if (!$n['is_read']) { ?>
              <form method="post" action="notifications.php">
                <input type="hidden" name="action" value="mark_read">
                <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                <button type="submit" class="text-sm font-medium text-brand-600 hover:underline">Mark as read</button>
              </form>
            <?php } ?>
            <form method="post" action="notifications.php">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
              <button type="submit" class="text-sm text-gray-400 hover:text-brand-600" aria-label="Delete notification">Delete</button>
            </form>
          </div>
        </li>
      <?php } ?>
    </ul>
  </main>

<?php require 'includes/footer.php'; ?>
