<?php
// admin/events.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

// Handle Actions (Create, Edit, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_event') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $event_date = trim($_POST['event_date'] ?? '');
        $venue = trim($_POST['venue'] ?? '');
        $organizer = trim($_POST['organizer'] ?? 'College Administration');

        if (empty($title) || empty($event_date) || empty($description)) {
            $error = "Please fill in all required fields (Title, Date & Time, Description).";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO events (title, description, event_date, venue, organizer) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$title, $description, $event_date, $venue, $organizer]);
                $newEventId = $pdo->lastInsertId();

                logAdminActivity($pdo, 'Created Event', 'events', $newEventId, "Title: $title (Date: $event_date)");
                $_SESSION['flash_success'] = "Event '{$title}' created successfully!";
                header("Location: events.php");
                exit;
            } catch (PDOException $e) {
                $error = "Failed to create event: " . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'edit_event') {
        $id = (int)($_POST['event_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $event_date = trim($_POST['event_date'] ?? '');
        $venue = trim($_POST['venue'] ?? '');
        $organizer = trim($_POST['organizer'] ?? 'College Administration');

        if ($id > 0 && !empty($title) && !empty($event_date) && !empty($description)) {
            try {
                $stmt = $pdo->prepare("UPDATE events SET title = ?, description = ?, event_date = ?, venue = ?, organizer = ? WHERE id = ?");
                $stmt->execute([$title, $description, $event_date, $venue, $organizer, $id]);

                logAdminActivity($pdo, 'Updated Event', 'events', $id, "Updated: $title");
                $_SESSION['flash_success'] = "Event '{$title}' updated successfully!";
                header("Location: events.php");
                exit;
            } catch (PDOException $e) {
                $error = "Failed to update event: " . $e->getMessage();
            }
        } else {
            $error = "Please fill in all required fields.";
        }
    } elseif ($_POST['action'] === 'delete_event') {
        $id = (int)($_POST['event_id'] ?? 0);
        if ($id > 0) {
            try {
                // Get title for logging
                $stmtTitle = $pdo->prepare("SELECT title FROM events WHERE id = ?");
                $stmtTitle->execute([$id]);
                $eventRow = $stmtTitle->fetch();
                $eventTitle = $eventRow['title'] ?? "ID $id";

                $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
                $stmt->execute([$id]);

                logAdminActivity($pdo, 'Deleted Event', 'events', $id, "Deleted: $eventTitle");
                $_SESSION['flash_success'] = "Event deleted successfully.";
                header("Location: events.php");
                exit;
            } catch (PDOException $e) {
                $error = "Failed to delete event: " . $e->getMessage();
            }
        }
    }
}

if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

// Statistics
$now = date('Y-m-d H:i:s');
$stats = [
    'total' => (int)$pdo->query("SELECT COUNT(*) FROM events")->fetchColumn(),
    'upcoming' => (int)$pdo->query("SELECT COUNT(*) FROM events WHERE event_date >= '$now'")->fetchColumn(),
    'past' => (int)$pdo->query("SELECT COUNT(*) FROM events WHERE event_date < '$now'")->fetchColumn(),
    'this_month' => (int)$pdo->query("SELECT COUNT(*) FROM events WHERE MONTH(event_date) = MONTH(CURRENT_DATE()) AND YEAR(event_date) = YEAR(CURRENT_DATE())")->fetchColumn()
];

// Filter & Search Parameters
$tab = $_GET['tab'] ?? 'upcoming'; // upcoming, past, all
$search = trim($_GET['search'] ?? '');

$query = "SELECT * FROM events WHERE 1=1";
$params = [];

if ($tab === 'upcoming') {
    $query .= " AND event_date >= '$now'";
} elseif ($tab === 'past') {
    $query .= " AND event_date < '$now'";
}

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR description LIKE ? OR venue LIKE ? OR organizer LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($tab === 'past') {
    $query .= " ORDER BY event_date DESC";
} else {
    $query .= " ORDER BY event_date ASC";
}

$stmtEvents = $pdo->prepare($query);
$stmtEvents->execute($params);
$eventsList = $stmtEvents->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <h2 class="fw-bold mb-1"><i class="bi bi-calendar-event-fill text-info me-2"></i>Campus Events & Activities</h2>
        <p class="text-muted mb-0">Plan, schedule, and manage academic seminars, technical symposiums, fests, and cultural events.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <button type="button" class="btn btn-primary px-4 py-2 rounded-pill fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#addEventModal">
            <i class="bi bi-calendar-plus me-2"></i>Create New Event
        </button>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show modern-card border-success" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show modern-card border-danger" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Metric Counters Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="events.php?tab=upcoming" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $tab === 'upcoming' ? 'border-primary' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Upcoming Events</div>
                        <div class="fs-3 fw-bold text-info"><?= $stats['upcoming'] ?></div>
                    </div>
                    <div class="p-3 bg-info bg-opacity-10 rounded-circle text-info">
                        <i class="bi bi-calendar-check fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="events.php?tab=past" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $tab === 'past' ? 'border-secondary' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Past / Completed</div>
                        <div class="fs-3 fw-bold text-secondary"><?= $stats['past'] ?></div>
                    </div>
                    <div class="p-3 bg-secondary bg-opacity-10 rounded-circle text-secondary">
                        <i class="bi bi-calendar-x fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="events.php?tab=all" class="text-decoration-none">
            <div class="modern-card p-3 h-100 <?= $tab === 'all' ? 'border-success' : '' ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Total Events</div>
                        <div class="fs-3 fw-bold text-white"><?= $stats['total'] ?></div>
                    </div>
                    <div class="p-3 bg-success bg-opacity-10 rounded-circle text-success">
                        <i class="bi bi-collection fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <div class="modern-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold text-uppercase">This Month</div>
                    <div class="fs-3 fw-bold text-warning"><?= $stats['this_month'] ?></div>
                </div>
                <div class="p-3 bg-warning bg-opacity-10 rounded-circle text-warning">
                    <i class="bi bi-calendar-month fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabs & Search Filter Bar -->
<div class="modern-card p-3 mb-4">
    <div class="row g-2 align-items-center">
        <div class="col-md-6">
            <div class="btn-group" role="group">
                <a href="events.php?tab=upcoming<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-sm <?= $tab === 'upcoming' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                    <i class="bi bi-stars me-1"></i>Upcoming (<?= $stats['upcoming'] ?>)
                </a>
                <a href="events.php?tab=past<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-sm <?= $tab === 'past' ? 'btn-secondary' : 'btn-outline-secondary' ?>">
                    <i class="bi bi-clock-history me-1"></i>Past Events (<?= $stats['past'] ?>)
                </a>
                <a href="events.php?tab=all<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-sm <?= $tab === 'all' ? 'btn-info text-dark' : 'btn-outline-secondary' ?>">
                    <i class="bi bi-list-ul me-1"></i>All Events (<?= $stats['total'] ?>)
                </a>
            </div>
        </div>
        <div class="col-md-6">
            <form method="get" class="d-flex gap-2">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <div class="input-group">
                    <span class="input-group-text bg-dark border-secondary text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control bg-dark border-secondary text-white" placeholder="Search events by title, venue, organizer..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <button type="submit" class="btn btn-outline-primary px-3">Search</button>
                <?php if (!empty($search)): ?>
                    <a href="events.php?tab=<?= htmlspecialchars($tab) ?>" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<!-- Events List -->
<div class="row g-4">
    <?php if (empty($eventsList)): ?>
        <div class="col-12">
            <div class="modern-card p-5 text-center my-4">
                <i class="bi bi-calendar-x display-1 text-muted opacity-50 mb-3 d-block"></i>
                <h4>No events found in this view</h4>
                <p class="text-muted mb-4">No events match your current filter. You can schedule a new event anytime!</p>
                <button type="button" class="btn btn-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#addEventModal">
                    <i class="bi bi-calendar-plus me-2"></i>Schedule an Event
                </button>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($eventsList as $event): ?>
            <?php
            $eventTimestamp = strtotime($event['event_date']);
            $isUpcoming = $eventTimestamp >= time();
            $daysDiff = floor(($eventTimestamp - time()) / 86400);

            // Styling based on proximity
            $statusBadgeClass = 'bg-secondary text-white';
            $statusText = 'Completed';
            if ($isUpcoming) {
                if ($daysDiff == 0) {
                    $statusBadgeClass = 'bg-danger text-white animate-pulse';
                    $statusText = '🔴 Happening Today!';
                } elseif ($daysDiff <= 3) {
                    $statusBadgeClass = 'bg-warning text-dark';
                    $statusText = '⚡ In ' . $daysDiff . ' day' . ($daysDiff > 1 ? 's' : '');
                } else {
                    $statusBadgeClass = 'bg-success text-white';
                    $statusText = 'In ' . $daysDiff . ' days';
                }
            }
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="modern-card shadow-sm h-100 p-4 d-flex flex-column justify-content-between position-relative border-opacity-50 <?= $isUpcoming ? 'border-primary' : 'border-secondary' ?>">
                    <div>
                        <!-- Date Badge & Status -->
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <div class="calendar-badge bg-primary bg-opacity-20 text-primary border border-primary border-opacity-50 text-center rounded-3 p-2" style="min-width: 58px;">
                                    <span class="d-block text-uppercase fw-bold" style="font-size: 0.7rem; line-height: 1;"><?= date('M', $eventTimestamp) ?></span>
                                    <span class="d-block display-6 fw-bold text-white" style="line-height: 1.1;"><?= date('j', $eventTimestamp) ?></span>
                                    <span class="d-block text-muted" style="font-size: 0.65rem;"><?= date('D', $eventTimestamp) ?></span>
                                </div>
                                <div>
                                    <span class="badge <?= $statusBadgeClass ?> mb-1 d-inline-block small"><?= $statusText ?></span>
                                    <div class="text-muted small"><i class="bi bi-clock me-1"></i><?= date('g:i A', $eventTimestamp) ?></div>
                                </div>
                            </div>

                            <!-- Dropdown for Quick Action -->
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary border-0 rounded-circle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end">
                                    <li>
                                        <button class="dropdown-item" type="button" onclick="openEditModal(<?= htmlspecialchars(json_encode($event)) ?>)">
                                            <i class="bi bi-pencil-square me-2 text-warning"></i>Edit Event
                                        </button>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form method="post" action="events.php" onsubmit="return confirm('Are you sure you want to permanently delete this event?');">
                                            <input type="hidden" name="action" value="delete_event">
                                            <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="bi bi-trash3 me-2"></i>Delete Event
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Event Title -->
                        <h5 class="fw-bold text-white mb-2"><?= htmlspecialchars($event['title']) ?></h5>

                        <!-- Event Description -->
                        <p class="text-muted small mb-3" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.5;">
                            <?= htmlspecialchars($event['description']) ?>
                        </p>
                    </div>

                    <!-- Meta Details -->
                    <div class="pt-3 border-top border-secondary border-opacity-25 mt-2">
                        <div class="small text-muted mb-2 d-flex align-items-center text-truncate">
                            <i class="bi bi-geo-alt-fill text-warning me-2 flex-shrink-0"></i>
                            <span class="text-light text-truncate" title="<?= htmlspecialchars($event['venue'] ?? 'TBD') ?>">
                                <?= htmlspecialchars($event['venue'] ?? 'Campus Main Grounds') ?>
                            </span>
                        </div>
                        <div class="small text-muted d-flex align-items-center justify-content-between">
                            <div class="text-truncate me-2">
                                <i class="bi bi-people-fill text-info me-1 flex-shrink-0"></i>
                                <span class="badge bg-secondary bg-opacity-25 text-light small"><?= htmlspecialchars($event['organizer'] ?? 'College Admin') ?></span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-2 py-0" style="font-size: 0.75rem;" onclick="openViewModal(<?= htmlspecialchars(json_encode($event)) ?>)">
                                Details &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal: Add New Event -->
<div class="modal fade" id="addEventModal" tabindex="-1" aria-labelledby="addEventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="post" action="events.php">
                <input type="hidden" name="action" value="add_event">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fw-bold" id="addEventModalLabel">
                        <i class="bi bi-calendar-plus text-primary me-2"></i>Schedule New Campus Event
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="event_title" class="form-label fw-bold">Event Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control bg-dark border-secondary text-white" id="event_title" name="title" placeholder="e.g. Annual Technical Symposium: Innovate 2026" required>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="event_date" class="form-label fw-bold">Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control bg-dark border-secondary text-white" id="event_date" name="event_date" value="<?= date('Y-m-d\TH:i', strtotime('+3 days 10:00')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="event_venue" class="form-label fw-bold">Venue / Hall Location</label>
                            <input type="text" class="form-control bg-dark border-secondary text-white" id="event_venue" name="venue" placeholder="e.g. Main Auditorium / Lab 3">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="event_organizer" class="form-label fw-bold">Organizing Body / Department</label>
                        <input type="text" class="form-control bg-dark border-secondary text-white" id="event_organizer" name="organizer" placeholder="e.g. Dept. of Computer Engineering / Cultural Committee" value="College Administration">
                    </div>

                    <div class="mb-3">
                        <label for="event_description" class="form-label fw-bold">Event Description & Program Details <span class="text-danger">*</span></label>
                        <textarea class="form-control bg-dark border-secondary text-white" id="event_description" name="description" rows="5" placeholder="Provide full details: schedule, participating eligibility, chief guests, rules, and student instructions..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-calendar-check me-1"></i>Publish Event</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Event -->
<div class="modal fade" id="editEventModal" tabindex="-1" aria-labelledby="editEventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <form method="post" action="events.php">
                <input type="hidden" name="action" value="edit_event">
                <input type="hidden" name="event_id" id="edit_event_id">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fw-bold" id="editEventModalLabel">
                        <i class="bi bi-pencil-square text-warning me-2"></i>Edit Campus Event
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_title" class="form-label fw-bold">Event Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control bg-dark border-secondary text-white" id="edit_title" name="title" required>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_date" class="form-label fw-bold">Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control bg-dark border-secondary text-white" id="edit_date" name="event_date" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_venue" class="form-label fw-bold">Venue / Hall Location</label>
                            <input type="text" class="form-control bg-dark border-secondary text-white" id="edit_venue" name="venue">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit_organizer" class="form-label fw-bold">Organizing Body / Department</label>
                        <input type="text" class="form-control bg-dark border-secondary text-white" id="edit_organizer" name="organizer">
                    </div>

                    <div class="mb-3">
                        <label for="edit_description" class="form-label fw-bold">Event Description & Program Details <span class="text-danger">*</span></label>
                        <textarea class="form-control bg-dark border-secondary text-white" id="edit_description" name="description" rows="5" required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning text-dark px-4 fw-semibold"><i class="bi bi-save me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: View Full Event Details -->
<div class="modal fade" id="viewEventModal" tabindex="-1" aria-labelledby="viewEventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title fw-bold" id="viewEventTitle">Event Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="p-3 bg-secondary bg-opacity-10 border border-secondary border-opacity-25 rounded-3 mb-3">
                    <div class="mb-2"><strong class="text-white"><i class="bi bi-calendar-event me-2 text-primary"></i>Date & Time:</strong> <span id="viewEventDate" class="text-light"></span></div>
                    <div class="mb-2"><strong class="text-white"><i class="bi bi-geo-alt me-2 text-warning"></i>Venue:</strong> <span id="viewEventVenue" class="text-light"></span></div>
                    <div><strong class="text-white"><i class="bi bi-people me-2 text-info"></i>Organizer:</strong> <span id="viewEventOrganizer" class="text-light"></span></div>
                </div>
                <h6 class="fw-bold text-white mb-2">Description & Schedule:</h6>
                <div class="text-muted small" id="viewEventDescription" style="white-space: pre-wrap; line-height: 1.6;"></div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function openEditModal(event) {
    document.getElementById('edit_event_id').value = event.id;
    document.getElementById('edit_title').value = event.title;
    document.getElementById('edit_venue').value = event.venue || '';
    document.getElementById('edit_organizer').value = event.organizer || '';
    document.getElementById('edit_description').value = event.description || '';
    
    // Format datetime string for input[type=datetime-local]
    if (event.event_date) {
        const dt = new Date(event.event_date);
        const y = dt.getFullYear();
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const d = String(dt.getDate()).padStart(2, '0');
        const h = String(dt.getHours()).padStart(2, '0');
        const min = String(dt.getMinutes()).padStart(2, '0');
        document.getElementById('edit_date').value = `${y}-${m}-${d}T${h}:${min}`;
    }

    const modal = new bootstrap.Modal(document.getElementById('editEventModal'));
    modal.show();
}

function openViewModal(event) {
    document.getElementById('viewEventTitle').textContent = event.title;
    document.getElementById('viewEventVenue').textContent = event.venue || 'Campus Main Grounds';
    document.getElementById('viewEventOrganizer').textContent = event.organizer || 'College Administration';
    document.getElementById('viewEventDescription').textContent = event.description || 'No description provided.';
    
    if (event.event_date) {
        const dt = new Date(event.event_date);
        document.getElementById('viewEventDate').textContent = dt.toLocaleString();
    }

    const modal = new bootstrap.Modal(document.getElementById('viewEventModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
