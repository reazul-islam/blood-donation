<?php
require_once 'includes/functions.php';
require_admin();

// ---------- Donor profile + donation history (admin-donor-view.php?id=5) ----------
$view_id = (int) ($_GET['id'] ?? 0);

// Load the donor (only normal users, not admins)
$stmt = $pdo->prepare("SELECT u.*, a.name AS area_name
                       FROM users u
                       LEFT JOIN areas a ON a.id = u.area_id
                       WHERE u.id = ? AND u.role = 'user'");
$stmt->execute([$view_id]);
$donor = $stmt->fetch();

if (!$donor) {
    set_flash('error', 'Donor not found.');
    redirect('admin-donors.php');
}

// Every request this donor accepted, newest first
$stmt = $pdo->prepare("SELECT t.status AS tx_status, t.created_at AS accepted_at,
                              r.id AS request_id, r.blood_group, r.donation_date, r.patient_problem,
                              r.status AS request_status,
                              s.name AS seeker_name, ra.name AS area_name
                       FROM donation_requests_transactions t
                       JOIN donation_requests r ON r.id = t.donation_request_id
                       JOIN users s ON s.id = r.blood_seeker_id
                       LEFT JOIN areas ra ON ra.id = r.area_id
                       WHERE t.doner_id = ?
                       ORDER BY t.created_at DESC");
$stmt->execute([$view_id]);
$history = $stmt->fetchAll();

// Count the totals for the summary cards
$total_accepted  = count($history);
$total_completed = 0;
foreach ($history as $h) {
    if ($h['tx_status'] == TX_COMPLETED) {
        $total_completed++;
    }
}

$next_date  = next_donation_date($donor['last_donation_date']);
$user_status = [USER_ACTIVE => 'Active', USER_UNAVAILABLE => 'Unavailable', USER_INACTIVE => 'Inactive'];

$page_title = 'Doner: ' . $donor['name'];
$active = 'doners';
require 'includes/header.php';
?>

  <main class="mx-auto max-w-6xl px-4 py-10">
    <a href="admin-donors.php" class="text-sm font-medium text-brand-700 hover:underline">&larr; Back to doners</a>

    <!-- Profile -->
    <section class="mt-4 rounded-2xl bg-white p-6 shadow-sm">
      <div class="flex items-center gap-4">
        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-brand-100 text-xl font-bold text-brand-700" aria-hidden="true"><?= e(initials($donor['name'])) ?></div>
        <div>
          <h1 class="text-2xl font-bold text-gray-900"><?= e($donor['name']) ?></h1>
          <p class="text-gray-500">Blood group <span class="font-semibold text-brand-600"><?= e($donor['blood_group']) ?></span></p>
        </div>
      </div>

      <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
        <div><dt class="text-gray-500">Mobile</dt><dd class="font-medium text-gray-900"><?= e($donor['mobile_no']) ?></dd></div>
        <div><dt class="text-gray-500">Area</dt><dd class="font-medium text-gray-900"><?= e($donor['area_name'] ?: '-') ?></dd></div>
        <div><dt class="text-gray-500">Date of birth</dt><dd class="font-medium text-gray-900"><?= e(format_date($donor['dob'])) ?></dd></div>
        <div><dt class="text-gray-500">NID</dt><dd class="font-medium text-gray-900"><?= e($donor['nid'] ?: '-') ?></dd></div>
        <div><dt class="text-gray-500">Status</dt><dd class="font-medium text-gray-900"><?= e($user_status[$donor['status']] ?? 'Unknown') ?></dd></div>
        <div><dt class="text-gray-500">Verified</dt><dd class="font-medium text-gray-900"><?= $donor['is_verified'] ? 'Yes' : 'No' ?></dd></div>
        <div><dt class="text-gray-500">Last donation</dt><dd class="font-medium text-gray-900"><?= e(format_date($donor['last_donation_date'], 'Never')) ?></dd></div>
        <div><dt class="text-gray-500">Can donate again</dt><dd class="font-medium text-gray-900"><?= e(format_date($next_date, 'Now')) ?></dd></div>
        <div>
          <dt class="text-gray-500">Availability</dt>
          <dd class="font-medium text-gray-900"><?= is_donor_available($donor) ? 'Available' : 'Not available' ?></dd>
        </div>
      </dl>
    </section>

    <!-- Summary -->
    <div class="mt-6 grid gap-4 sm:grid-cols-2">
      <div class="rounded-2xl bg-white p-5 shadow-sm">
        <p class="text-sm text-gray-500">Requests accepted</p>
        <p class="text-3xl font-bold text-gray-900"><?= $total_accepted ?></p>
      </div>
      <div class="rounded-2xl bg-white p-5 shadow-sm">
        <p class="text-sm text-gray-500">Donations completed</p>
        <p class="text-3xl font-bold text-brand-600"><?= $total_completed ?></p>
      </div>
    </div>

    <!-- Donation history -->
    <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm">
      <h2 class="text-lg font-bold text-gray-900">Blood donation history</h2>

      <?php if (!$history) { ?>
        <p class="mt-4 text-sm text-gray-500">This donor has not accepted any request yet.</p>
      <?php } else { ?>
        <div class="mt-4 overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-100 text-gray-500">
              <tr>
                <th class="py-2 pr-4 font-medium">Request</th>
                <th class="py-2 pr-4 font-medium">Patient / seeker</th>
                <th class="py-2 pr-4 font-medium">Group</th>
                <th class="py-2 pr-4 font-medium">Area</th>
                <th class="py-2 pr-4 font-medium">Donation date</th>
                <th class="py-2 pr-4 font-medium">Accepted on</th>
                <th class="py-2 pr-4 font-medium">Donor status</th>
                <th class="py-2 font-medium">Request status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
              <?php foreach ($history as $h) { ?>
                <tr>
                  <td class="py-3 pr-4 text-gray-400">#<?= (int) $h['request_id'] ?></td>
                  <td class="py-3 pr-4">
                    <p class="font-medium text-gray-900"><?= e($h['seeker_name']) ?></p>
                    <p class="text-xs text-gray-500"><?= e($h['patient_problem'] ?: '-') ?></p>
                  </td>
                  <td class="py-3 pr-4 font-semibold text-brand-600"><?= e($h['blood_group']) ?></td>
                  <td class="py-3 pr-4"><?= e($h['area_name'] ?: '-') ?></td>
                  <td class="py-3 pr-4 whitespace-nowrap"><?= e(format_date($h['donation_date'])) ?></td>
                  <td class="py-3 pr-4 whitespace-nowrap"><?= e(format_date($h['accepted_at'])) ?></td>
                  <td class="py-3 pr-4"><?= e(tx_status_label($h['tx_status'])) ?></td>
                  <td class="py-3"><?= request_status_badge($h['request_status']) ?></td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      <?php } ?>
    </section>
  </main>
<?php require 'includes/footer.php'; ?>
