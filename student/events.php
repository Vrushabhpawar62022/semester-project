<?php
// student/events.php
require_once '../includes/auth.php';
requireRole('student');

$today = date('Y-m-d H:i:s');
$stmtUp = $pdo->prepare("SELECT * FROM events WHERE event_date >= ? ORDER BY event_date ASC");
$stmtUp->execute([$today]);
$upcomingEvents = $stmtUp->fetchAll();

$stmtPast = $pdo->prepare("SELECT * FROM events WHERE event_date < ? ORDER BY event_date DESC LIMIT 10");
$stmtPast->execute([$today]);
$pastEvents = $stmtPast->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>College Events</h2>
        <p class="text-muted">Upcoming activities, seminars, and fests.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <ul class="nav nav-tabs mb-3" id="eventTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming" type="button" role="tab" aria-controls="upcoming" aria-selected="true">Upcoming Events</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="past-tab" data-bs-toggle="tab" data-bs-target="#past" type="button" role="tab" aria-controls="past" aria-selected="false">Past Events</button>
            </li>
        </ul>
        <div class="tab-content" id="eventTabsContent">
            <div class="tab-pane fade show active" id="upcoming" role="tabpanel" aria-labelledby="upcoming-tab">
                <?php if (empty($upcomingEvents)): ?>
                    <div class="alert alert-info">No upcoming events are scheduled at this time.</div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($upcomingEvents as $event): ?>
                            <div class="col-md-6">
                                <div class="card shadow-sm h-100">
                                    <div class="card-body">
                                        <h5 class="card-title text-primary"><?= htmlspecialchars($event['title']) ?></h5>
                                        <p class="card-text text-muted mb-3"><?= nl2br(htmlspecialchars($event['description'])) ?></p>
                                        <p class="mb-1"><strong><i class="bi bi-calendar"></i> Date:</strong> <?= date('F j, Y, g:i A', strtotime($event['event_date'])) ?></p>
                                        <p class="mb-1"><strong><i class="bi bi-geo-alt"></i> Venue:</strong> <?= htmlspecialchars($event['venue'] ?? 'TBD') ?></p>
                                        <p class="mb-0"><strong><i class="bi bi-person"></i> Organizer:</strong> <?= htmlspecialchars($event['organizer'] ?? 'College Administration') ?></p>
                                    </div>
                                    <div class="card-footer bg-white border-top-0">
                                        <button class="btn btn-outline-success w-100 disabled" aria-disabled="true">Registration Configured Offline</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="tab-pane fade" id="past" role="tabpanel" aria-labelledby="past-tab">
                <?php if (empty($pastEvents)): ?>
                    <div class="alert alert-secondary">No past events recorded.</div>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($pastEvents as $event): ?>
                            <div class="list-group-item">
                                <h6 class="mb-1"><?= htmlspecialchars($event['title']) ?></h6>
                                <small class="text-muted">Held on: <?= date('M j, Y', strtotime($event['event_date'])) ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
