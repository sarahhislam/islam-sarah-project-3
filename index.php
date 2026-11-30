<?php
require_once 'db.php';

function e(string $val): string {
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

function isValidStrictEmail(string $email): bool {
    if (substr_count($email, '@') !== 1) {
        return false;
    }
    [$local, $domain] = explode('@', $email);

    if (!preg_match('/^[A-Za-z0-9]+$/', $local)) {
        return false;
    }
    if (strlen($domain) < 3 || strlen($domain) > 80) {
        return false;
    }

    $labels = explode('.', $domain);
    if (count($labels) < 2) {
        return false;
    }
    foreach ($labels as $label) {
        if (!preg_match('/^[A-Za-z0-9]{1,20}$/', $label)) {
            return false;
        }
    }
    return true;
}

$errors = [];
$values = [
    'student_id'    => '',
    'first_name'    => '',
    'last_name'     => '',
    'project_title' => '',
    'email'         => '',
    'phone'         => '',
    'slot_id'       => ''
];

$successMsg = '';
$confirmMove = false;
$existingSlotLabel = '';
$newSlotLabel = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['student_id']    = trim($_POST['student_id'] ?? '');
    $values['first_name']    = trim($_POST['first_name'] ?? '');
    $values['last_name']     = trim($_POST['last_name'] ?? '');
    $values['project_title'] = trim($_POST['project_title'] ?? '');
    $values['email']         = trim($_POST['email'] ?? '');
    $values['phone']         = trim($_POST['phone'] ?? '');
    $values['slot_id']       = trim($_POST['slot_id'] ?? '');
    $confirmSwitch           = isset($_POST['confirm_switch']) && $_POST['confirm_switch'] === '1';








    if (!preg_match('/^[0-9]{8}$/', $values['student_id'])) {
        $errors['student_id'] = 'Student ID must be exactly 8 numeric digits (e.g., 12345678).';
    }
    if ($values['first_name'] === '' || !preg_match('/^[A-Za-z]+$/', $values['first_name'])) {
        $errors['first_name'] = 'First name is required and must contain alphabetic letters only (A–Z).';
    }
    if ($values['last_name'] === '' || !preg_match('/^[A-Za-z]+$/', $values['last_name'])) {
        $errors['last_name'] = 'Last name is required and must contain alphabetic letters only (A–Z).';
    }
    if ($values['project_title'] === '') {
        $errors['project_title'] = 'Project title cannot be empty.';
    }
    if (!isValidStrictEmail($values['email'])) {
        $errors['email'] = 'Email must be alphanumeric@domain with dot-separated alphanumeric labels (1–20 chars each, max 80 chars total).';
    }
    if (!preg_match('/^[0-9]{3}-[0-9]{3}-[0-9]{4}$/', $values['phone'])) {
        $errors['phone'] = 'Phone number must strictly follow the format 999-999-9999.';
    }
    if ($values['slot_id'] === '' || !ctype_digit($values['slot_id'])) {
        $errors['slot_id'] = 'Please select an available demonstration time slot.';
    }

    if (empty($errors)) {
        $slotIdInt = (int)$values['slot_id'];

        try {
            $conn->begin_transaction();















            $lockSlot = $conn->prepare("SELECT slot_id, slot_label, max_seats FROM timeslots WHERE slot_id = ? FOR UPDATE");
            $lockSlot->bind_param("i", $slotIdInt);
            $lockSlot->execute();
            $targetSlot = $lockSlot->get_result()->fetch_assoc();
            $lockSlot->close();

            if (!$targetSlot) {
                $conn->rollback();
                $errors['slot_id'] = 'Selected time slot does not exist.';
            } else {









                $countStmt = $conn->prepare("SELECT COUNT(*) AS booked FROM students WHERE slot_id = ?");
                $countStmt->bind_param("i", $slotIdInt);
                $countStmt->execute();
                $bookedCount = (int)$countStmt->get_result()->fetch_assoc()['booked'];
                $countStmt->close();

                $remainingSeats = (int)$targetSlot['max_seats'] - $bookedCount;






                $checkStudent = $conn->prepare("
                    SELECT s.slot_id, t.slot_label 
                    FROM students s 
                    JOIN timeslots t ON s.slot_id = t.slot_id 
                    WHERE s.student_id = ? 
                    FOR UPDATE
                ");
                $checkStudent->bind_param("s", $values['student_id']);
                $checkStudent->execute();
                $existingRes = $checkStudent->get_result()->fetch_assoc();
                $checkStudent->close();

                $isSameSlot = ($existingRes && (int)$existingRes['slot_id'] === $slotIdInt);

                if ($remainingSeats <= 0 && !$isSameSlot) {
                    $conn->rollback();
                    $errors['slot_id'] = 'That time slot has 0 seats remaining. Please choose another slot.';
                } elseif ($existingRes && !$isSameSlot && !$confirmSwitch) {




                    $conn->rollback();
                    $confirmMove = true;
                    $existingSlotLabel = $existingRes['slot_label'];
                    $newSlotLabel = $targetSlot['slot_label'];
                } elseif ($existingRes) {




                    $updStmt = $conn->prepare("
                        UPDATE students 
                        SET first_name = ?, last_name = ?, project_title = ?, email = ?, phone = ?, slot_id = ? 
                        WHERE student_id = ?
                    ");
                    $updStmt->bind_param(
                        "sssssis",
                        $values['first_name'],
                        $values['last_name'],
                        $values['project_title'],
                        $values['email'],
                        $values['phone'],
                        $slotIdInt,
                        $values['student_id']
                    );
                    $updStmt->execute();
                    $updStmt->close();
                    $conn->commit();

                    $actionText = $isSameSlot ? "updated for" : "moved to";
                    $successMsg = "Registration {$actionText} " . e($targetSlot['slot_label']) .
                                  " for " . e($values['first_name'] . " " . $values['last_name']) .
                                  " (ID: " . e($values['student_id']) . ").";
                    $values = array_fill_keys(array_keys($values), '');
                } else {





                    $insStmt = $conn->prepare("
                        INSERT INTO students (student_id, first_name, last_name, project_title, email, phone, slot_id)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $insStmt->bind_param(
                        "ssssssi",
                        $values['student_id'],
                        $values['first_name'],
                        $values['last_name'],
                        $values['project_title'],
                        $values['email'],
                        $values['phone'],
                        $slotIdInt
                    );
                    $insStmt->execute();
                    $insStmt->close();
                    $conn->commit();

                    $successMsg = "Registration confirmed! " . e($values['first_name'] . " " . $values['last_name']) .
                                  " (ID: " . e($values['student_id']) . ") is registered for " .
                                  e($targetSlot['slot_label']) . ".";
                    $values = array_fill_keys(array_keys($values), '');
                }
            }
        } catch (Throwable $ex) {
            if ($conn->errno) {
                $conn->rollback();
            }
            $errors['slot_id'] = 'A database error occurred while processing your registration. Please try again.';
        }
    }
}




$slots = [];
$slotsQuery = $conn->query("SELECT t.slot_id, t.slot_label, t.max_seats, COUNT(s.student_id) AS booked_seats, (t.max_seats - COUNT(s.student_id)) AS remaining_seats FROM timeslots t LEFT JOIN students s ON t.slot_id = s.slot_id GROUP BY t.slot_id, t.slot_label, t.max_seats ORDER BY t.slot_id ASC");
while ($row = $slotsQuery->fetch_assoc()) {
    $slots[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Demo Registration</title>
    <link rel="stylesheet" href="style.css?v=6">
</head>
<body>
<div class="page-wrapper">
    <header class="site-header">
        <div class="header-top">
            <div>
                <span class="badge">Course Capstone Portal</span>
                <h1>Student Project Demo Registration</h1>
                <p class="subtitle">Reserve your 1-hour presentation window (6 seats maximum per session).</p>
            </div>
        </div>
        <nav class="nav-bar" aria-label="Primary Navigation">
            <a href="index.php" class="active">Project Demo Registration</a>
            <a href="students.php">Registered Students</a>
        </nav>
    </header>

    <main class="card">
        <?php if ($successMsg !== ''): ?>
            <div class="banner banner-success" role="status">
                <strong>Success:</strong> <?= $successMsg ?>
            </div>
        <?php endif; ?>

        <?php if ($confirmMove): ?>
            <div class="banner banner-warning" role="alert">
                <strong>Existing Reservation Found:</strong> Student ID <strong><?= e($values['student_id']) ?></strong> is currently booked in
                <strong><?= e($existingSlotLabel) ?></strong>.<br><br>
                Click <strong>Confirm Slot Change</strong> below to release your previous seat and move to
                <strong><?= e($newSlotLabel) ?></strong>, or click <strong>Cancel</strong> to keep your original slot.
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="banner banner-error" role="alert">
                <strong>Please correct the highlighted fields below before submitting.</strong>
            </div>
        <?php endif; ?>

        <form id="regForm" method="POST" action="index.php" novalidate>
            <div class="form-grid">
                <div class="form-group">
                    <label for="student_id">Student ID <span class="hint">(8 digits)</span></label>
                    <input type="text" id="student_id" name="student_id" maxlength="8" inputmode="numeric"
                           placeholder="12345678"
                           class="<?= isset($errors['student_id']) ? 'input-error' : '' ?>"
                           value="<?= e($values['student_id']) ?>">
                    <div class="error-msg" id="err_student_id"><?= e($errors['student_id'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number <span class="hint">(999-999-9999)</span></label>
                    <input type="text" id="phone" name="phone" maxlength="12"
                           placeholder="313-555-1234"
                           class="<?= isset($errors['phone']) ? 'input-error' : '' ?>"
                           value="<?= e($values['phone']) ?>">
                    <div class="error-msg" id="err_phone"><?= e($errors['phone'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label for="first_name">First Name <span class="hint">(letters only)</span></label>
                    <input type="text" id="first_name" name="first_name"
                           placeholder="Sarah"
                           class="<?= isset($errors['first_name']) ? 'input-error' : '' ?>"
                           value="<?= e($values['first_name']) ?>">
                    <div class="error-msg" id="err_first_name"><?= e($errors['first_name'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name <span class="hint">(letters only)</span></label>
                    <input type="text" id="last_name" name="last_name"
                           placeholder="Islam"
                           class="<?= isset($errors['last_name']) ? 'input-error' : '' ?>"
                           value="<?= e($values['last_name']) ?>">
                    <div class="error-msg" id="err_last_name"><?= e($errors['last_name'] ?? '') ?></div>
                </div>

                <div class="form-group full-width">
                    <label for="project_title">Project Title</label>
                    <input type="text" id="project_title" name="project_title" maxlength="150"
                           placeholder="Enter your demonstration project title"
                           class="<?= isset($errors['project_title']) ? 'input-error' : '' ?>"
                           value="<?= e($values['project_title']) ?>">
                    <div class="error-msg" id="err_project_title"><?= e($errors['project_title'] ?? '') ?></div>
                </div>

                <div class="form-group full-width">
                    <label for="email">Email Address</label>
                    <input type="text" id="email" name="email" maxlength="120"
                           placeholder="sarah123@wayne.edu"
                           class="<?= isset($errors['email']) ? 'input-error' : '' ?>"
                           value="<?= e($values['email']) ?>">
                    <div class="error-msg" id="err_email"><?= e($errors['email'] ?? '') ?></div>
                </div>

                <div class="form-group full-width">
                    <label for="slot_id">Demonstration Time Slot</label>
                    <select id="slot_id" name="slot_id" class="<?= isset($errors['slot_id']) ? 'input-error' : '' ?>">
                        <option value="">-- Select an Available Time Slot --</option>
                        <?php foreach ($slots as $slot):
                            $rem = (int)$slot['remaining_seats'];
                            $isFull = ($rem <= 0);
                            $selected = ((string)$values['slot_id'] === (string)$slot['slot_id']) ? 'selected' : '';
                            $seatText = $rem === 1 ? '1 seat remaining' : "{$rem} seats remaining";
                        ?>
                            <option value="<?= (int)$slot['slot_id'] ?>" <?= $isFull ? 'disabled' : '' ?> <?= $selected ?>>
                                <?= e($slot['slot_label']) ?>, <?= $seatText ?><?= $isFull ? ' — FULL' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="error-msg" id="err_slot_id"><?= e($errors['slot_id'] ?? '') ?></div>
                </div>
            </div>

            <div class="form-actions">
                <?php if ($confirmMove): ?>
                    <input type="hidden" name="confirm_switch" value="1">
                    <button type="submit" class="btn btn-crimson">Confirm Slot Change</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                <?php else: ?>
                    <button type="submit" class="btn btn-primary">Register for Demo</button>
                <?php endif; ?>
            </div>
        </form>
    </main>
</div>

<script>




document.getElementById('phone').addEventListener('input', function(e) {
    const digits = e.target.value.replace(/\D/g, '').slice(0, 10);
    if (digits.length > 6) {
        e.target.value = digits.slice(0, 3) + '-' + digits.slice(3, 6) + '-' + digits.slice(6);
    } else if (digits.length > 3) {
        e.target.value = digits.slice(0, 3) + '-' + digits.slice(3);
    } else {
        e.target.value = digits;
    }
});

document.getElementById('regForm').addEventListener('submit', function(e) {
    let valid = true;

    function setError(id, msg) {
        const input = document.getElementById(id);
        const errBox = document.getElementById('err_' + id);
        if (msg) {
            input.classList.add('input-error');
            errBox.textContent = msg;
            valid = false;
        } else {
            input.classList.remove('input-error');
            errBox.textContent = '';
        }
    }

    const idVal    = document.getElementById('student_id').value.trim();
    const fnameVal = document.getElementById('first_name').value.trim();
    const lnameVal = document.getElementById('last_name').value.trim();
    const titleVal = document.getElementById('project_title').value.trim();
    const emailVal = document.getElementById('email').value.trim();
    const phoneVal = document.getElementById('phone').value.trim();
    const slotVal  = document.getElementById('slot_id').value;

    setError('student_id', /^[0-9]{8}$/.test(idVal) ? '' : 'Student ID must be exactly 8 numeric digits (e.g., 12345678).');
    setError('first_name', /^[A-Za-z]+$/.test(fnameVal) ? '' : 'First name is required and must contain alphabetic letters only (A–Z).');
    setError('last_name', /^[A-Za-z]+$/.test(lnameVal) ? '' : 'Last name is required and must contain alphabetic letters only (A–Z).');
    setError('project_title', titleVal.length > 0 ? '' : 'Project title cannot be empty.');

    let emailValid = false;
    const atParts = emailVal.split('@');
    if (atParts.length === 2) {
        const [local, domain] = atParts;
        const labels = domain.split('.');
        if (/^[A-Za-z0-9]+$/.test(local) && domain.length >= 3 && domain.length <= 80 && labels.length >= 2) {
            emailValid = labels.every(lbl => /^[A-Za-z0-9]{1,20}$/.test(lbl));
        }
    }
    setError('email', emailValid ? '' : 'Email must be alphanumeric@domain with dot-separated alphanumeric labels (1–20 chars each, max 80 chars total).');
    setError('phone', /^[0-9]{3}-[0-9]{3}-[0-9]{4}$/.test(phoneVal) ? '' : 'Phone number must strictly follow the format 999-999-9999.');
    setError('slot_id', slotVal !== '' ? '' : 'Please select an available demonstration time slot.');

    if (!valid) {
        e.preventDefault();
    }
});
</script>
</body>
</html>