<?php
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../auth.php";
require_once __DIR__ . "/../header.php";

$uid = current_user_id();
$q = trim($_GET["q"] ?? "");
$only_mine = isset($_GET["mine"]) && $_GET["mine"] === "1";


if ($only_mine && $uid !== null) {
    $like = "%" . $q . "%";
    $st = $conn->prepare("
        SELECT c.*,
        (SELECT COUNT(*) FROM event_members em WHERE em.event_id = c.id) AS members_count
        FROM events c
        JOIN event_members em2 ON em2.event_id = c.id AND em2.user_id = ?
        WHERE c.name LIKE ?
        ORDER BY c.created_at DESC
    ");
    $st->bind_param("is", $uid, $like);
    $st->execute();
    $res = $st->get_result();
} else {
    if ($q !== "") {
        $like = "%" . $q . "%";
        $st = $conn->prepare("
            SELECT c.*,
            (SELECT COUNT(*) FROM event_members em WHERE em.event_id = c.id) AS members_count
            FROM events c
            WHERE c.name LIKE ?
            ORDER BY c.created_at DESC
        ");
        $st->bind_param("s", $like);
        $st->execute();
        $res = $st->get_result();
    } else {
        $res = $conn->query("
            SELECT c.*,
            (SELECT COUNT(*) FROM event_members em WHERE em.event_id = c.id) AS members_count
            FROM events c
            ORDER BY c.created_at DESC
        ");
    }
}

?>

<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
  <div>
    <h2 class="mb-1 fw-bold">Събития</h2>
    <div class="card-muted">Включи се в събитие.</div>
  </div>
  <a class="btn btn-primary" href="/alumni_club/events/create.php">
    <i class="fa-solid fa-plus me-1"></i> Създай събитие
  </a>
</div>

<form class="card card-body mb-4" method="get">
  <div class="row g-2 align-items-center">
    <div class="col-md-7">
      <div class="input-group">
        <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
        <input class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Търси събитие по име...">
      </div>
    </div>
    <div class="col-md-3">
      <div class="form-check mt-1">
        <input class="form-check-input" type="checkbox" name="mine" value="1" id="mine"
               <?= $only_mine ? "checked" : "" ?> <?= $uid ? "" : "disabled" ?>>
        <label class="form-check-label" for="mine">Моите събития</label>
      </div>
      <?php if (!$uid): ?><div class="card-muted">Влез, за да активираш.</div><?php endif; ?>
    </div>
    <div class="col-md-2 d-grid">
      <button class="btn btn-soft"><i class="fa-solid fa-filter me-1"></i> Филтър</button>
    </div>
  </div>
</form>

<div class="row g-3">
<?php while ($c = $res->fetch_assoc()):

    $current_event_id = $c['id'];
    $is_member = false;
    $is_owner = ($uid !== null && (int)$c["owner_id"] === $uid);

    if ($uid) {
        $check_stmt = $conn->prepare("SELECT 1 FROM event_members WHERE event_id = ? AND user_id = ? LIMIT 1");
        $check_stmt->bind_param("ii", $current_event_id, $uid);
        $check_stmt->execute();
        $is_member = (bool)$check_stmt->get_result()->fetch_assoc();
    }
  ?>
  <div class="col-md-6">
    <?php if ($uid && ($uid != $is_owner)): ?>
        <?php if ($is_member): ?>
          <form action="leave.php" method="POST">
            <input type="hidden" name="event_id" value="<?= $current_event_id ?>">
            <button type="submit" class="btn btn-danger btn-sm">Напусни</button>
          </form>
        <?php else: ?>
          <form action="join.php" method="POST">
            <input type="hidden" name="event_id" value="<?= $current_event_id ?>">
            <button type="submit" class="btn btn-success btn-sm">Присъедини се</button>
          </form>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($uid && ($uid == $is_owner)): ?>
      <a class="btn btn-soft btn-sm" href="/alumni_club/events/edit_event.php?id=<?= (int)$current_event_id ?>">
            <i class="fa-solid me-1"></i> Редактирай евент
      </a>
    <?php endif; ?>
    <div class="card card-hover h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between gap-2">
          <div>
            <h5 class="mb-1 fw-bold"><?= htmlspecialchars($c["name"]) ?></h5>
            <div class="card-muted">
              <i class="fa-solid fa-users me-1"></i> <?= (int)$c["members_count"] ?> членове
              <span class="mx-2">•</span>
              <i class="fa-regular fa-clock me-1"></i> <?= htmlspecialchars($c["created_at"]) ?>
            </div>
            <p><?= htmlspecialchars($c["info"]) ?></p>

            <a>Място <?= htmlspecialchars($c["place"]) ?></a>
            <a>Дата <?= htmlspecialchars($c["date"]) ?></a>
            <a>Час <?= htmlspecialchars($c["time"]) ?></a>
          </div>
        </div>

        <hr>
        <div class="card-muted"><?= nl2br(htmlspecialchars($c["description"] ?? "")) ?></div>

      </div>
    </div>
  </div>
<?php endwhile; ?>
</div>

<?php require_once __DIR__ . "/../footer.php"; ?>