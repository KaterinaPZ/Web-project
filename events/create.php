<?php
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../auth.php";
require_login();
require_once __DIR__ . "/../header.php";

$uid = current_user_id();
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $desc = trim($_POST["description"] ?? "");
    $evdate = trim($_POST['evdate'] ?? "");
	  $place = trim($_POST['place'] ?? "");
	  $time = trim($_POST['appt'] ?? "");

    if ($name === "") {
        $error = "Името е задължително.";
    } else {
        $st = $conn->prepare("INSERT INTO events (name, info, owner_id, date, place, time) VALUES (?, ?, ?, ?, ?, ?)");
        $st->bind_param("sssssi", $name, $desc, $evdate, $place, $time, $uid);
        $st->execute();

        $event_id = $conn->insert_id;

        // Owner става член автоматично
        $st2 = $conn->prepare("INSERT IGNORE INTO event_members (event_id, user_id) VALUES (?, ?)");
        $st2->bind_param("ii", $event_id, $uid);
        $st2->execute();

        flash_set("success", "Събитието е създаден успешно!");
        header("Location: /alumni_club/events/index.php");
        exit;
    }
}
?>

<h2 class="page-title mb-3">Създай събитие</h2>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="card card-body" style="max-width:800px;">
  <div class="mb-3">
    <label class="form-label">Име на събитие</label>
    <input class="form-control" name="name" maxlength="150" required>
  </div>

  <div class="mb-3">
    <label class="form-label">Описание</label>
    <textarea class="form-control" name="description" rows="4"></textarea>
  </div>

  <div class="mb-3">
    <label class="form-label">Място, на което ще се проведе събитието</label>
    <input class="form-control" name="place" maxlength="150" required>
  </div>

  <div class="mb-3">
    <label for="evdate">Day of the event:</label>
	<input type="date" id="evdate" name="evdate" required>
  </div>

    <div class="mb-3">
	<label for="appt">Time of the event:</label>
	<input type="time" id="appt" name="appt">
  </div>

  <button class="btn btn-success">Създай</button>
  <a class="btn btn-link" href="/alumni_club/events/index.php">Назад</a>
</form>

<?php require_once __DIR__ . "/../footer.php"; ?>
