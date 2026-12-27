
<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/auth.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = "";
$success = "";

/* =========================================
   CSRF TOKEN
========================================= */

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* =========================================
   DELETE MESSAGE REPORT
========================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "delete"
) {
    if (
        !hash_equals(
            $_SESSION["csrf_token"],
            $_POST["csrf_token"] ?? ""
        )
    ) {
        $error = "Invalid request. Please try again.";
    } else {
        $id = (int)($_POST["id"] ?? 0);

        if ($id > 0) {
            try {
                $delete_stmt = $pdo->prepare(
                    "DELETE FROM message_logs WHERE id = ?"
                );

                $delete_stmt->execute([$id]);

                if ($delete_stmt->rowCount() > 0) {
                    $success = "Message report deleted successfully.";
                } else {
                    $error = "Message report not found.";
                }

            } catch (PDOException $e) {
                $error = "Unable to delete this message report.";
            }
        } else {
            $error = "Invalid message report ID.";
        }
    }
}

/* =========================================
   FETCH WHATSAPP MESSAGE REPORTS
========================================= */

$stmt = $pdo->query(
    "SELECT m.*, c.full_name, c.mobile
     FROM message_logs m
     LEFT JOIN contacts c ON m.contact_id = c.id
     ORDER BY m.id DESC"
);

$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_logs = count($logs);

$sent_count = 0;
$pending_count = 0;
$failed_count = 0;

foreach ($logs as $log) {
    $status = strtolower(trim($log["status"] ?? ""));

    if ($status === "sent") {
        $sent_count++;
    } elseif ($status === "pending") {
        $pending_count++;
    } elseif ($status === "failed") {
        $failed_count++;
    }
}

$page_title = "WhatsApp Message Reports";

require_once __DIR__ . "/header.php";
?>

<style>
.message-report-card {
    background: #131e32;
    border: 1px solid #263650;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 25px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.25);
}

.message-report-card h3 {
    color: #ffd700;
    margin: 0 0 20px;
    padding-bottom: 12px;
    border-bottom: 1px solid #66552c;
    font-size: 20px;
}

.report-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.report-summary-box {
    background: linear-gradient(135deg, #263650, #172238);
    border: 1px solid #354968;
    border-radius: 10px;
    padding: 18px;
    text-align: center;
}

.report-summary-box h4 {
    color: #d6bd7b;
    margin: 0 0 10px;
    font-size: 14px;
}

.report-summary-box p {
    color: #ffffff;
    font-size: 27px;
    font-weight: bold;
    margin: 0;
}

.message-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.message-report-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1100px;
}

.message-report-table th {
    background: #263650 !important;
    color: #ffd700 !important;
    padding: 13px 10px;
    text-align: left;
    border: 1px solid #354968;
    white-space: nowrap;
}

.message-report-table td {
    background: #172238 !important;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    padding: 12px 10px;
    border: 1px solid #354968;
    vertical-align: top;
}

.message-report-table tr:hover td {
    background: #20314d !important;
}

.message-report-table td.message-cell {
    min-width: 250px;
    max-width: 400px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    line-height: 1.6;
}

.status-label {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.status-sent {
    background: #164b35;
    color: #7dffb0;
    border: 1px solid #258354;
}

.status-pending {
    background: #51421b;
    color: #ffe28a;
    border: 1px solid #94752a;
}

.status-failed {
    background: #512626;
    color: #ffaaaa;
    border: 1px solid #963d3d;
}

.status-other {
    background: #263650;
    color: #d6bd7b;
    border: 1px solid #526783;
}

.whatsapp-send-btn {
    display: inline-block;
    padding: 9px 13px;
    background: #168c50;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    text-decoration: none;
    border-radius: 7px;
    font-size: 13px;
    font-weight: bold;
    white-space: nowrap;
    border: 1px solid #24b86b;
    transition: 0.2s;
}

.whatsapp-send-btn:hover {
    background: #20aa62;
    transform: translateY(-2px);
}

.whatsapp-disabled {
    color: #9aa9bd;
    font-size: 12px;
}

.delete-report-btn {
    display: inline-block;
    padding: 9px 13px;
    background: #8b2525;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    border: 1px solid #c74747;
    border-radius: 7px;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
    white-space: nowrap;
    transition: 0.2s;
}

.delete-report-btn:hover {
    background: #bd3030;
    transform: translateY(-2px);
}

.no-reports {
    text-align: center;
    padding: 35px 15px;
    color: #d6bd7b;
    background: #172238;
    border: 1px dashed #66552c;
    border-radius: 8px;
}

.alert-message {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-weight: bold;
}

.alert-success {
    background: #164b35;
    color: #7dffb0;
    border: 1px solid #258354;
}

.alert-error {
    background: #512626;
    color: #ffaaaa;
    border: 1px solid #963d3d;
}

@media (max-width: 600px) {
    .message-report-card {
        padding: 13px;
    }

    .message-report-card h3 {
        font-size: 17px;
    }

    .report-summary {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<div class="message-report-card">

    <h3>📋 යැවූ පණිවිඩ වාර්තා</h3>

    <?php if ($success !== ""): ?>
        <div class="alert-message alert-success">
            <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert-message alert-error">
            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <!-- SUMMARY CARDS -->
    <div class="report-summary">

        <div class="report-summary-box">
            <h4>සියලුම වාර්තා</h4>
            <p><?= $total_logs ?></p>
        </div>

        <div class="report-summary-box">
            <h4>යැවූ පණිවිඩ</h4>
            <p><?= $sent_count ?></p>
        </div>

        <div class="report-summary-box">
            <h4>Pending</h4>
            <p><?= $pending_count ?></p>
        </div>

        <div class="report-summary-box">
            <h4>Failed</h4>
            <p><?= $failed_count ?></p>
        </div>

    </div>

    <!-- MESSAGE REPORT TABLE -->
    <?php if ($logs): ?>

        <div class="message-table-wrapper">

            <table class="message-report-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Name</th>
                        <th>Mobile</th>
                        <th>Message</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>WhatsApp</th>
                        <th>Delete</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($logs as $log): ?>

                        <?php
                        $status = strtolower(trim($log["status"] ?? ""));

                        $status_class = "status-other";

                        if ($status === "sent") {
                            $status_class = "status-sent";
                        } elseif ($status === "pending") {
                            $status_class = "status-pending";
                        } elseif ($status === "failed") {
                            $status_class = "status-failed";
                        }

                        /* FORMAT WHATSAPP MOBILE NUMBER */

                        $mobile = preg_replace(
                            '/[^0-9]/',
                            '',
                            $log["mobile"] ?? ""
                        );

                        if (strlen($mobile) === 10 && $mobile[0] === "0") {
                            $mobile = "94" . substr($mobile, 1);
                        } elseif (strlen($mobile) === 9) {
                            $mobile = "94" . $mobile;
                        }

                        $valid_mobile = preg_match(
                            '/^94[0-9]{9}$/',
                            $mobile
                        );

                        $message = $log["message"] ?? "";

                        $whatsapp_url = "";

                        if ($valid_mobile && $message !== "") {
                            $whatsapp_url = "https://wa.me/"
                                . $mobile
                                . "?text="
                                . rawurlencode($message);
                        }
                        ?>

                        <tr>

                            <td>
                                <?= (int)$log["id"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $log["full_name"] ?? "Deleted Contact",
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $log["mobile"] ?? "",
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td class="message-cell">
                                <?= htmlspecialchars(
                                    $message,
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $log["sent_date"] ?? "",
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <span class="status-label <?= $status_class ?>">
                                    <?= htmlspecialchars(
                                        $log["status"] ?? "",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($whatsapp_url !== ""): ?>

                                    <a
                                        class="whatsapp-send-btn"
                                        href="<?= htmlspecialchars(
                                            $whatsapp_url,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        💬 Send WhatsApp
                                    </a>

                                <?php else: ?>

                                    <span class="whatsapp-disabled">
                                        Invalid Mobile / Message
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <form
                                    method="POST"
                                    style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to permanently delete this message report?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars(
                                            $_SESSION["csrf_token"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$log["id"] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="delete-report-btn"
                                    >
                                        🗑 Delete
                                    </button>

                                </form>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="no-reports">
            <h3>📭</h3>
            <p>තවම පණිවිඩ වාර්තා නැත.</p>
        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . "/footer.php"; ?>
