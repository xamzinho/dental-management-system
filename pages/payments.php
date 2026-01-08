<?php
$patients = $pdo->query("SELECT patient_id, CONCAT(first_name,' ',last_name) AS name FROM patients ORDER BY patient_id DESC")->fetchAll();

$msg = null; $err = null;

$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : null;
$editRow = null;
if ($editId) {
  $stmt = $pdo->prepare("SELECT * FROM payments WHERE payment_id=? LIMIT 1");
  $stmt->execute([$editId]);
  $editRow = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (isset($_POST['delete_payment'])) {
      $id = (int)$_POST['delete_payment'];
      $pdo->prepare("DELETE FROM payments WHERE payment_id=?")->execute([$id]);
      $msg = 'Payment deleted.';
      if ($editId === $id) { $editId = null; $editRow = null; }
    } elseif (isset($_POST['update_payment'])) {
      $id = (int)$_POST['update_payment'];
      $stmt = $pdo->prepare("UPDATE payments SET patient_id=?, amount=?, payment_date=?, method=?, notes=? WHERE payment_id=?");
      $stmt->execute([
        (int)$_POST['patient_id'],
        (float)$_POST['amount'],
        $_POST['payment_date'],
        $_POST['method'] ?? '',
        trim($_POST['notes'] ?? ''),
        $id,
      ]);
      $msg = 'Payment updated.';
      $editId = $id;
      $editRow = $pdo->prepare("SELECT * FROM payments WHERE payment_id=?");
      $editRow->execute([$id]);
      $editRow = $editRow->fetch();
    } elseif (isset($_POST['create_payment'])) {
      $stmt = $pdo->prepare("INSERT INTO payments(patient_id,amount,payment_date,method,notes) VALUES(?,?,?,?,?)");
      $stmt->execute([
        (int)$_POST['patient_id'],
        (float)$_POST['amount'],
        $_POST['payment_date'],
        $_POST['method'] ?? '',
        trim($_POST['notes'] ?? ''),
      ]);
      $msg = 'Payment recorded successfully.';
    }
  } catch (Throwable $e) { $err = $e->getMessage(); }
}

$list = $pdo->query(
  "SELECT pay.payment_id, pay.amount, pay.payment_date, pay.method, pay.notes,
          CONCAT(p.first_name,' ',p.last_name) AS patient,
          pay.patient_id
     FROM payments pay
     JOIN patients p ON p.patient_id=pay.patient_id
    ORDER BY pay.payment_date ASC, pay.created_at ASC
    LIMIT 100"
)->fetchAll();

$form = [
  'patient_id' => $editRow['patient_id'] ?? '',
  'amount' => $editRow['amount'] ?? '',
  'payment_date' => $editRow['payment_date'] ?? '',
  'method' => $editRow['method'] ?? '',
  'notes' => $editRow['notes'] ?? '',
];
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="h3 m-0">Payments</h1>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger">Error: <?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-12">
    <div class="card card-glass p-3">
      <h2 class="h5"><?= $editId ? 'Edit Payment' : 'Record Payment' ?></h2>
      <form method="post" class="mt-3">
        <?php if ($editId): ?>
          <input type="hidden" name="update_payment" value="<?= (int)$editId ?>" />
        <?php else: ?>
          <input type="hidden" name="create_payment" value="1" />
        <?php endif; ?>
        <div class="mb-2">
          <label class="form-label">Patient</label>
          <select name="patient_id" class="form-select" required>
            <option value="" disabled <?= $form['patient_id']===''?'selected':''; ?>>--select--</option>
            <?php foreach ($patients as $p): ?>
              <option value="<?= (int)$p['patient_id'] ?>" <?= $form['patient_id']==$p['patient_id']?'selected':''; ?>><?= htmlspecialchars($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-2">
          <div class="col-md-6">
            <label class="form-label">Amount</label>
            <input type="number" step="0.01" name="amount" class="form-control" required value="<?= htmlspecialchars($form['amount']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Date</label>
            <input type="date" name="payment_date" class="form-control" required value="<?= htmlspecialchars($form['payment_date']) ?>">
          </div>
        </div>
        <div class="mb-2 mt-1">
          <label class="form-label">Method</label>
          <select name="method" class="form-select" required>
            <option value="" disabled <?= $form['method']===''?'selected':''; ?>>--select--</option>
            <option value="Cash" <?= $form['method']==='Cash'?'selected':''; ?>>Cash</option>
            <option value="Card" <?= $form['method']==='Card'?'selected':''; ?>>Card</option>
            <option value="EVC" <?= $form['method']==='EVC'?'selected':''; ?>>EVC</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Notes</label>
          <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($form['notes']) ?></textarea>
        </div>
        <button class="btn btn-primary"><i class="bi bi-cash-coin me-1"></i> <?= $editId ? 'Update Payment' : 'Save Payment' ?></button>
        <?php if ($editId): ?><a class="btn btn-outline-light ms-2" href="index.php?page=payments">Cancel</a><?php endif; ?>
      </form>
    </div>
  </div>

  <div class="col-12">
    <div class="card card-glass p-3 mt-2">
      <h2 class="h6">Recent Payments</h2>
      <div class="table-responsive mt-2">
        <table class="table table-dark table-dark-glass table-hover align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Patient</th>
              <th>Amount</th>
              <th>Method</th>
              <th>Date</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$list): ?>
              <tr><td colspan="6" class="text-center text-secondary">No payments yet.</td></tr>
            <?php else: $i=0; foreach ($list as $row): $i++; ?>
              <tr>
                <td><?= $i ?></td>
                <td><?= htmlspecialchars($row['patient']) ?></td>
                <td>$<?= number_format($row['amount'], 2) ?></td>
                <td><?= htmlspecialchars($row['method']) ?></td>
                <td><?= htmlspecialchars($row['payment_date']) ?></td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-light" href="index.php?page=payments&edit_id=<?= (int)$row['payment_id'] ?>"><i class="bi bi-pencil"></i></a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this payment?');">
                    <input type="hidden" name="delete_payment" value="<?= (int)$row['payment_id'] ?>" />
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
