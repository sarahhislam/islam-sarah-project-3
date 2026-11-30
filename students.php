<?php
require_once 'db.php';

function e(string $val): string {
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

$sql = "
    SELECT 
        s.student_id,
        s.first_name,
        s.last_name,
        s.project_title,
        s.email,
        s.phone,
        t.slot_label
    FROM students s
    JOIN timeslots t ON s.slot_id = t.slot_id
    ORDER BY t.slot_id ASC, s.last_name ASC, s.first_name ASC
";
$result = $conn->query($sql);

$slotSummary = $conn->query("SELECT t.slot_label, COUNT(s.student_id) AS booked_seats, (t.max_seats - COUNT(s.student_id)) AS remaining_seats, t.max_seats FROM timeslots t LEFT JOIN students s ON t.slot_id = s.slot_id GROUP BY t.slot_id, t.slot_label, t.max_seats ORDER BY t.slot_id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registered Students</title>
    <link rel="stylesheet" href="style.css?v=6">
</head>
<body>
<div class="page-wrapper">
    <header class="site-header">
        <div class="header-top">
            <div>
                <span class="badge">Course Capstone Portal</span>
                <h1>Registered Students Roster</h1>
                <p class="subtitle">Total Registered: <strong><?= (int)$result->num_rows ?> / 36</strong> across 6 presentation slots.</p>
            </div>



        </div>
        <nav class="nav-bar" aria-label="Primary Navigation">
            <a href="index.php">Project Demo Registration</a>
            <a href="students.php" class="active">Registered Students</a>
        </nav>
    </header>


    <section class="slot-pills">
        <?php while ($s = $slotSummary->fetch_assoc()):
            $isFull = ((int)$s['remaining_seats'] <= 0);
        ?>


            <div class="slot-pill <?= $isFull ? 'pill-full' : '' ?>">
                <span class="pill-time"><?= e($s['slot_label']) ?></span>
                <span class="pill-count">
                    <?= (int)$s['booked_seats'] ?>/<?= (int)$s['max_seats'] ?> booked
                    (<?= (int)$s['remaining_seats'] ?> left)
                </span>
            </div>
        <?php endwhile; ?>
    </section>



    <main class="card">
        <?php if ($result->num_rows > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>First Name</th>
                            <th>Last Name</th>
                            <th>Project Title</th>
                            <th>Email Address</th>
                            <th>Phone Number</th>
                            <th>Time Slot</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>


                                <td class="mono"><?= e($row['student_id']) ?></td>
                                <td><?= e($row['first_name']) ?></td>
                                <td><?= e($row['last_name']) ?></td>
                                <td><?= e($row['project_title']) ?></td>
                                <td><?= e($row['email']) ?></td>
                                <td class="mono"><?= e($row['phone']) ?></td>
                                <td><span class="slot-tag"><?= e($row['slot_label']) ?></span></td>


                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>


            <div class="empty-state">
                <p>No students have registered yet.</p>
                <a href="index.php" class="btn btn-primary">Register the First Student</a>

                
            </div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>