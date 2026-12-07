<?php
session_start();

$LABS = [
    'Computer Lab 1',
    'Computer Lab 2',
    'Physics Lab',
    'Chemistry Lab',
    'Biology Lab',
    'Electronics Lab',
    'Language Lab',
];

$LABELS = [
    'name'       => 'Name',
    'phone'      => 'Phone No.',
    'email'      => 'Email',
    'id_no'      => 'Matric No. / Staff No.',
    'department' => 'Department / Faculty',
    'lab'        => 'Laboratory',
    'usage_date' => 'Usage Date',
    'start_time' => 'Start Time',
    'end_time'   => 'End Time',
    'num_users'  => 'Number of Users',
    'supervisor' => 'Supervisor / Lecturer Name',
    'equipment'  => 'Equipment Required',
    'purpose'    => 'Purpose of Use',
];

function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

$errors = $_SESSION['errors'] ?? [];
$old    = $_SESSION['old'] ?? [];
$flash  = $_SESSION['flash'] ?? '';
$method = $_SESSION['method'] ?? '';
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['flash']);

// Retrieve saved data
$data = null;
if ($method === 'session') {
    $data = $_SESSION['data'] ?? null;
} elseif ($method === 'cookies') {
    $data = isset($_COOKIE['data']) ? json_decode($_COOKIE['data'], true) : null;
} elseif ($method === 'mysql') {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=application_db;charset=utf8mb4", "root", "");
        $data = $pdo->query("SELECT * FROM lab_requests ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $ex) { $data = null; }
}

function err($errors, $k) {
    return isset($errors[$k]) ? '<div class="invalid-feedback d-block">'.e($errors[$k]).'</div>' : '';
}
function cls($errors, $k) { return isset($errors[$k]) ? ' is-invalid' : ''; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Laboratory Usage Application Form</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="row justify-content-center">
    <div class="col-lg-8">

      <form action="process.php" method="post" novalidate>

        <div class="text-end mb-3">
          <button type="submit" name="method" value="session" class="btn btn-primary">Session</button>
          <button type="submit" name="method" value="cookies" class="btn btn-warning">Cookies</button>
          <button type="submit" name="method" value="mysql"   class="btn btn-success">MySQL</button>
        </div>

        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white text-center py-3">
            <h3 class="mb-0">Laboratory Usage Application Form</h3>
          </div>

          <div class="card-body">
            <?php if ($flash): ?>
              <div class="alert alert-success"><?= e($flash) ?></div>
            <?php endif; ?>

            <h6 class="text-muted mb-3">Applicant Information</h6>

            <div class="mb-3">
              <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
              <input type="text" id="name" name="name" class="form-control<?= cls($errors,'name') ?>" value="<?= e($old['name'] ?? '') ?>">
              <?= err($errors,'name') ?>
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="id_no" class="form-label">Matric No. / Staff No. <span class="text-danger">*</span></label>
                <input type="text" id="id_no" name="id_no" class="form-control<?= cls($errors,'id_no') ?>" value="<?= e($old['id_no'] ?? '') ?>">
                <?= err($errors,'id_no') ?>
              </div>
              <div class="col-md-6 mb-3">
                <label for="department" class="form-label">Department / Faculty <span class="text-danger">*</span></label>
                <input type="text" id="department" name="department" class="form-control<?= cls($errors,'department') ?>" value="<?= e($old['department'] ?? '') ?>">
                <?= err($errors,'department') ?>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="phone" class="form-label">Phone No. <span class="text-danger">*</span></label>
                <input type="text" id="phone" name="phone" placeholder="e.g. 012-3456789" class="form-control<?= cls($errors,'phone') ?>" value="<?= e($old['phone'] ?? '') ?>">
                <?= err($errors,'phone') ?>
              </div>
              <div class="col-md-6 mb-3">
                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                <input type="text" id="email" name="email" class="form-control<?= cls($errors,'email') ?>" value="<?= e($old['email'] ?? '') ?>">
                <?= err($errors,'email') ?>
              </div>
            </div>

            <hr>
            <h6 class="text-muted mb-3">Laboratory Usage Information</h6>

            <div class="mb-3">
              <label for="lab" class="form-label">Laboratory <span class="text-danger">*</span></label>
              <select id="lab" name="lab" class="form-select<?= cls($errors,'lab') ?>">
                <option value="">-- Select Laboratory --</option>
                <?php foreach ($LABS as $l): ?>
                  <option value="<?= e($l) ?>" <?= ($old['lab'] ?? '') === $l ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
              </select>
              <?= err($errors,'lab') ?>
            </div>

            <div class="row">
              <div class="col-md-4 mb-3">
                <label for="usage_date" class="form-label">Date <span class="text-danger">*</span></label>
                <input type="date" id="usage_date" name="usage_date" min="<?= date('Y-m-d') ?>" class="form-control<?= cls($errors,'usage_date') ?>" value="<?= e($old['usage_date'] ?? '') ?>">
                <?= err($errors,'usage_date') ?>
              </div>
              <div class="col-md-4 mb-3">
                <label for="start_time" class="form-label">Start Time <span class="text-danger">*</span></label>
                <input type="time" id="start_time" name="start_time" class="form-control<?= cls($errors,'start_time') ?>" value="<?= e($old['start_time'] ?? '') ?>">
                <?= err($errors,'start_time') ?>
              </div>
              <div class="col-md-4 mb-3">
                <label for="end_time" class="form-label">End Time <span class="text-danger">*</span></label>
                <input type="time" id="end_time" name="end_time" class="form-control<?= cls($errors,'end_time') ?>" value="<?= e($old['end_time'] ?? '') ?>">
                <?= err($errors,'end_time') ?>
              </div>
            </div>

            <div class="row">
              <div class="col-md-4 mb-3">
                <label for="num_users" class="form-label">Number of Users <span class="text-danger">*</span></label>
                <input type="number" id="num_users" name="num_users" min="1" max="100" class="form-control<?= cls($errors,'num_users') ?>" value="<?= e($old['num_users'] ?? '') ?>">
                <?= err($errors,'num_users') ?>
              </div>
              <div class="col-md-8 mb-3">
                <label for="supervisor" class="form-label">Supervisor / Lecturer Name <span class="text-danger">*</span></label>
                <input type="text" id="supervisor" name="supervisor" class="form-control<?= cls($errors,'supervisor') ?>" value="<?= e($old['supervisor'] ?? '') ?>">
                <?= err($errors,'supervisor') ?>
              </div>
            </div>

            <div class="mb-3">
              <label for="equipment" class="form-label">Equipment Required</label>
              <textarea id="equipment" name="equipment" rows="2" class="form-control<?= cls($errors,'equipment') ?>" placeholder="e.g. Projector, 20 computers, microscope"><?= e($old['equipment'] ?? '') ?></textarea>
              <?= err($errors,'equipment') ?>
            </div>

            <div class="mb-3">
              <label for="purpose" class="form-label">Purpose of Use <span class="text-danger">*</span></label>
              <textarea id="purpose" name="purpose" rows="3" class="form-control<?= cls($errors,'purpose') ?>"><?= e($old['purpose'] ?? '') ?></textarea>
              <?= err($errors,'purpose') ?>
            </div>

            <hr>
            <div class="small text-muted">
              <div><b>Session:</b> data is lost when the browser is closed</div>
              <div><b>Cookies:</b> data is lost when it expires</div>
              <div><b>MySQL:</b> data is stored permanently</div>
            </div>
          </div>
        </div>
      </form>

      <?php if ($data): ?>
      <div class="card shadow-sm mt-4">
        <div class="card-header bg-primary text-white">Saved Data (<?= e(strtoupper($method)) ?>)</div>
        <div class="card-body p-0">
          <table class="table mb-0">
            <?php foreach ($LABELS as $key => $label): ?>
              <tr><th class="w-25"><?= e($label) ?></th><td><?= nl2br(e($data[$key] ?? '')) ?></td></tr>
            <?php endforeach; ?>
          </table>
        </div>
      </div>
      <?php endif; ?>

    </div>
  </div>
</div>
</body>
</html>