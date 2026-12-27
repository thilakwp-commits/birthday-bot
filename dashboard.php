
<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/auth.php";

$page_title = "Dashboard";

/* =====================================
   BASIC STATISTICS
===================================== */

// Total Contacts
$total = (int)$pdo->query(
    "SELECT COUNT(*) FROM contacts"
)->fetchColumn();

// Today's Birthdays
$today = (int)$pdo->query(
    "SELECT COUNT(*) FROM contacts
     WHERE DATE_FORMAT(birth_date,'%m-%d') =
           DATE_FORMAT(CURDATE(),'%m-%d')"
)->fetchColumn();

// WhatsApp Messages Sent This Year
$sent = (int)$pdo->query(
    "SELECT COUNT(*) FROM message_logs
     WHERE status = 'Sent'
     AND YEAR(sent_date) = YEAR(CURDATE())"
)->fetchColumn();

// Upcoming Birthdays - Next 7 Days
$upcoming = (int)$pdo->query(
    "SELECT COUNT(*) FROM contacts
     WHERE DATE_FORMAT(birth_date,'%m-%d') IN (
        DATE_FORMAT(CURDATE() + INTERVAL 1 DAY,'%m-%d'),
        DATE_FORMAT(CURDATE() + INTERVAL 2 DAY,'%m-%d'),
        DATE_FORMAT(CURDATE() + INTERVAL 3 DAY,'%m-%d'),
        DATE_FORMAT(CURDATE() + INTERVAL 4 DAY,'%m-%d'),
        DATE_FORMAT(CURDATE() + INTERVAL 5 DAY,'%m-%d'),
        DATE_FORMAT(CURDATE() + INTERVAL 6 DAY,'%m-%d'),
        DATE_FORMAT(CURDATE() + INTERVAL 7 DAY,'%m-%d')
     )"
)->fetchColumn();

// Today's Birthday List
$todayList = $pdo->query(
    "SELECT * FROM contacts
     WHERE DATE_FORMAT(birth_date,'%m-%d') =
           DATE_FORMAT(CURDATE(),'%m-%d')
     ORDER BY full_name"
)->fetchAll(PDO::FETCH_ASSOC);


/* =====================================
   MONTHLY BIRTHDAY CALENDAR
===================================== */

$currentYear = (int)date("Y");
$currentMonth = (int)date("n");
$currentDay = (int)date("j");

$monthNames = [
    1 => "January",
    2 => "February",
    3 => "March",
    4 => "April",
    5 => "May",
    6 => "June",
    7 => "July",
    8 => "August",
    9 => "September",
    10 => "October",
    11 => "November",
    12 => "December"
];

$weekDays = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

$daysInMonth = cal_days_in_month(
    CAL_GREGORIAN,
    $currentMonth,
    $currentYear
);

$firstDay = (int)date(
    "N",
    strtotime("$currentYear-$currentMonth-01")
);


/* =====================================
   FETCH CURRENT MONTH BIRTHDAYS
===================================== */

$monthStmt = $pdo->prepare(
    "SELECT full_name, mobile, birth_date
     FROM contacts
     WHERE MONTH(birth_date) = ?
     ORDER BY DAY(birth_date), full_name"
);

$monthStmt->execute([$currentMonth]);

$monthBirthdays = $monthStmt->fetchAll(PDO::FETCH_ASSOC);

// Group birthdays by day
$birthdayDays = [];

foreach ($monthBirthdays as $person) {
    $day = (int)date("j", strtotime($person["birth_date"]));
    $birthdayDays[$day][] = $person;
}


/* =====================================
   MONTHLY BIRTHDAY STATISTICS
===================================== */

$monthlyCounts = array_fill(1, 12, 0);

$chartQuery = $pdo->query(
    "SELECT MONTH(birth_date) AS month_number,
            COUNT(*) AS total
     FROM contacts
     GROUP BY MONTH(birth_date)"
);

foreach ($chartQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $monthlyCounts[(int)$row["month_number"]] = (int)$row["total"];
}

$maxCount = max(1, max($monthlyCounts));


require_once __DIR__ . "/header.php";
?>

<style>

/* =====================================
   PROFESSIONAL DASHBOARD
===================================== */

.dashboard-dark {
    width: 100%;
    max-width: 1400px;
    margin: auto;
    padding: 15px;
    color: #e5e7eb;
    box-sizing: border-box;
}

.dashboard-dark * {
    box-sizing: border-box;
}

/* WELCOME HEADER */

.dashboard-welcome {
    position: relative;
    overflow: hidden;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 25px;
    margin-bottom: 22px;
    border: 1px solid #3b5274;
    border-radius: 16px;
    background:
        radial-gradient(circle at 90% 20%, rgba(99,91,219,.25), transparent 35%),
        linear-gradient(120deg, #1c2b43, #111c30 70%);
    box-shadow: 0 8px 25px rgba(0,0,0,.25);
}

.welcome-content {
    position: relative;
    z-index: 1;
}

.welcome-label {
    color: #a5b4fc;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 9px;
}

.dashboard-welcome h1 {
    color: #ffffff;
    font-size: 26px;
    margin: 0 0 8px;
    font-weight: 800;
}

.dashboard-welcome p {
    color: #aab7cc;
    font-size: 13px;
    margin: 0;
}

.welcome-date {
    position: relative;
    z-index: 1;
    min-width: 145px;
    text-align: center;
    padding: 14px 18px;
    border-radius: 12px;
    background: rgba(8,17,32,.55);
    border: 1px solid #52658a;
}

.welcome-date .date-day {
    color: #ffd700;
    font-size: 28px;
    font-weight: 800;
    line-height: 1.2;
}

.welcome-date .date-month {
    color: #ffffff;
    font-size: 12px;
    margin-top: 5px;
}

.welcome-date .date-year {
    color: #94a3b8;
    font-size: 11px;
    margin-top: 3px;
}


/* =====================================
   QUICK ACTIONS
===================================== */

.quick-actions {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 22px;
}

.quick-action {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    padding: 14px;
    text-decoration: none;
    background: #131e32;
    border: 1px solid #30415d;
    border-radius: 11px;
    transition: .25s ease;
}

.quick-action:hover {
    transform: translateY(-3px);
    border-color: #8178ee;
    background: #1c2b43;
    box-shadow: 0 7px 18px rgba(0,0,0,.22);
}

.quick-icon {
    width: 40px;
    height: 40px;
    min-width: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-size: 20px;
    background: #263650;
}

.quick-text {
    min-width: 0;
}

.quick-text strong {
    display: block;
    color: #ffffff;
    font-size: 12px;
    margin-bottom: 4px;
}

.quick-text small {
    display: block;
    color: #94a3b8;
    font-size: 10px;
}


/* =====================================
   STATISTICS CARDS
===================================== */

.dashboard-cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.dark-card {
    position: relative;
    overflow: hidden;
    background: linear-gradient(145deg, #1c2b43, #131e32);
    border: 1px solid #354968;
    border-radius: 13px;
    padding: 18px;
    min-width: 0;
    box-shadow: 0 5px 16px rgba(0,0,0,.2);
    transition: .25s ease;
}

.dark-card:hover {
    transform: translateY(-3px);
    border-color: #667ba1;
}

.dark-card::after {
    content: "";
    position: absolute;
    width: 75px;
    height: 75px;
    border-radius: 50%;
    right: -28px;
    bottom: -35px;
    background: rgba(255,255,255,.035);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}

.stat-title {
    color: #aab7cc;
    font-size: 12px;
    font-weight: 600;
}

.stat-icon {
    width: 39px;
    height: 39px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
}

.icon-blue { background: #1e3a5f; }
.icon-pink { background: #512344; }
.icon-green { background: #164b3b; }
.icon-purple { background: #352b59; }

.stat-number {
    color: #ffffff;
    font-size: 31px;
    font-weight: 800;
    margin-top: 14px;
    line-height: 1.2;
}

.stat-footer {
    color: #8291a9;
    font-size: 10px;
    margin-top: 7px;
}


/* =====================================
   COMMON PANELS
===================================== */

.dashboard-panel {
    background: #131e32;
    border: 1px solid #263650;
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 20px;
    min-width: 0;
    box-shadow: 0 5px 16px rgba(0,0,0,.18);
}

.panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 18px;
    padding-bottom: 13px;
    border-bottom: 1px solid #354968;
}

.panel-heading h2 {
    color: #ffd700;
    font-size: 17px;
    margin: 0;
}

.panel-heading p {
    color: #94a3b8;
    font-size: 11px;
    margin: 5px 0 0;
}

.date-badge {
    display: inline-block;
    background: #352b59;
    color: #c4b5fd;
    padding: 7px 11px;
    border-radius: 7px;
    font-size: 11px;
    white-space: nowrap;
    border: 1px solid #51417d;
}


/* =====================================
   CALENDAR
===================================== */

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 6px;
}

.calendar-weekday {
    text-align: center;
    color: #d6bd7b;
    font-size: 11px;
    font-weight: 700;
    padding: 10px 2px;
}

.calendar-day {
    min-height: 72px;
    background: #1a2941;
    border: 1px solid #30415d;
    border-radius: 9px;
    padding: 8px;
    min-width: 0;
}

.calendar-day.empty {
    background: transparent;
    border: 1px dashed #263650;
}

.calendar-day.today {
    border: 1px solid #818cf8;
    background: #242d52;
    box-shadow: inset 0 0 0 1px rgba(129,140,248,.15);
}

.calendar-day.has-birthday {
    background: #30234e;
    border-color: #7956c5;
}

.calendar-day.today.has-birthday {
    border-color: #a78bfa;
    background: #3b2b64;
}

.day-number {
    color: #e2e8f0;
    font-size: 13px;
    font-weight: 700;
}

.calendar-day.today .day-number {
    color: #a5b4fc;
}

.birthday-count {
    display: block;
    margin-top: 6px;
    color: #d8b4fe;
    font-size: 9px;
    line-height: 1.4;
    overflow-wrap: anywhere;
    font-weight: 600;
}

.calendar-legend {
    display: flex;
    gap: 18px;
    flex-wrap: wrap;
    margin-top: 15px;
    color: #94a3b8;
    font-size: 11px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 7px;
}

.legend-dot {
    width: 10px;
    height: 10px;
    border-radius: 3px;
    background: #7956c5;
}

.legend-dot.today-dot {
    background: #818cf8;
}


/* =====================================
   TABLES
===================================== */

.table-responsive {
    width: 100%;
    overflow-x: auto;
    border-radius: 9px;
}

.birthday-table {
    width: 100%;
    min-width: 350px;
    border-collapse: collapse;
    background: #172238 !important;
}

.birthday-table thead {
    display: table-header-group !important;
}

.birthday-table tbody {
    display: table-row-group !important;
}

.birthday-table tr {
    display: table-row !important;
}

.birthday-table th,
.birthday-table td {
    display: table-cell !important;
    padding: 12px !important;
    text-align: left !important;
    border: 1px solid #354968 !important;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    font-size: 12px;
}

.birthday-table th {
    background: #263650 !important;
    color: #ffd700 !important;
    -webkit-text-fill-color: #ffd700 !important;
    font-weight: 700;
    white-space: nowrap;
}

.birthday-table td {
    background: #172238 !important;
}

.birthday-table tbody tr:hover td {
    background: #20314d !important;
}

.birthday-table .person-name {
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    font-weight: 600;
}

.birthday-table .mobile-number {
    color: #93c5fd !important;
    -webkit-text-fill-color: #93c5fd !important;
    white-space: nowrap;
}

.table-section-title {
    color: #ffd700;
    font-size: 15px;
    margin: 22px 0 12px;
}


/* =====================================
   MONTHLY CHART
===================================== */

.chart-area {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 8px;
    height: 205px;
    padding: 12px 4px 0;
    border-bottom: 1px solid #34445e;
}

.chart-column {
    flex: 1;
    min-width: 0;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
}

.chart-value {
    color: #c4b5fd;
    font-size: 10px;
    margin-bottom: 5px;
    font-weight: 700;
}

.chart-bar-space {
    width: 100%;
    height: 145px;
    display: flex;
    align-items: flex-end;
    justify-content: center;
}

.chart-bar {
    width: 65%;
    max-width: 38px;
    min-height: 3px;
    background: linear-gradient(180deg, #818cf8, #635bdb);
    border-radius: 6px 6px 0 0;
    transition: .3s;
}

.chart-bar:hover {
    background: linear-gradient(180deg, #c4b5fd, #8b5cf6);
}

.chart-month {
    color: #94a3b8;
    font-size: 10px;
    margin-top: 8px;
}


/* =====================================
   EMPTY STATE AND BUTTONS
===================================== */

.empty-birthday {
    text-align: center;
    padding: 32px 10px;
    color: #94a3b8;
}

.empty-birthday .cake {
    font-size: 42px;
}

.empty-birthday h3 {
    color: #ffffff;
    font-size: 16px;
    margin: 12px 0 7px;
}

.empty-birthday p {
    font-size: 12px;
}

.dark-btn {
    display: inline-block;
    text-decoration: none;
    background: linear-gradient(135deg, #635bdb, #493fa9);
    color: #ffffff !important;
    padding: 11px 18px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    margin-top: 16px;
    border: 1px solid #8178ee;
    transition: .2s;
}

.dark-btn:hover {
    background: linear-gradient(135deg, #8178ee, #635bdb);
    transform: translateY(-2px);
}


/* =====================================
   RESPONSIVE DESIGN
===================================== */

@media(max-width: 950px) {
    .dashboard-cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .quick-actions {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 600px) {
    .dashboard-dark {
        padding: 8px 5px;
    }

    .dashboard-welcome {
        padding: 17px;
        gap: 10px;
    }

    .dashboard-welcome h1 {
        font-size: 19px;
    }

    .dashboard-welcome p {
        font-size: 11px;
    }

    .welcome-date {
        min-width: 90px;
        padding: 10px 8px;
    }

    .welcome-date .date-day {
        font-size: 22px;
    }

    .welcome-date .date-month {
        font-size: 10px;
    }

    .welcome-date .date-year {
        font-size: 9px;
    }

    .welcome-label {
        font-size: 9px;
    }

    .dashboard-cards {
        gap: 8px;
    }

    .dark-card {
        padding: 12px;
    }

    .stat-title {
        font-size: 10px;
    }

    .stat-icon {
        width: 30px;
        height: 30px;
        font-size: 15px;
    }

    .stat-number {
        font-size: 24px;
        margin-top: 9px;
    }

    .stat-footer {
        font-size: 9px;
    }

    .quick-actions {
        gap: 8px;
    }

    .quick-action {
        padding: 10px;
        gap: 8px;
    }

    .quick-icon {
        width: 32px;
        height: 32px;
        min-width: 32px;
        font-size: 16px;
    }

    .quick-text strong {
        font-size: 10px;
    }

    .quick-text small {
        font-size: 9px;
    }

    .dashboard-panel {
        padding: 12px;
    }

    .panel-heading h2 {
        font-size: 15px;
    }

    .calendar-grid {
        gap: 3px;
    }

    .calendar-day {
        min-height: 51px;
        padding: 5px 3px;
        border-radius: 6px;
    }

    .calendar-weekday {
        font-size: 9px;
        padding: 7px 0;
    }

    .day-number {
        font-size: 11px;
    }

    .birthday-count {
        font-size: 8px;
    }

    .chart-area {
        height: 165px;
        gap: 3px;
    }

    .chart-bar-space {
        height: 110px;
    }

    .chart-month {
        font-size: 8px;
    }

    .chart-value {
        font-size: 9px;
    }

    .birthday-table th,
    .birthday-table td {
        padding: 9px 7px !important;
        font-size: 11px;
    }
}

@media(max-width: 360px) {
    .dashboard-welcome h1 {
        font-size: 16px;
    }

    .welcome-date {
        min-width: 75px;
    }

    .stat-number {
        font-size: 21px;
    }

    .calendar-day {
        min-height: 45px;
    }

    .quick-text strong {
        font-size: 9px;
    }
}

</style>


<div class="dashboard-dark">

    <!-- WELCOME HEADER -->

    <div class="dashboard-welcome">

        <div class="welcome-content">

            <div class="welcome-label">
                BIRTHDAY WISHES MANAGEMENT SYSTEM
            </div>

            <h1>Welcome to Dashboard 👋</h1>

            <p>
                Manage your contacts and birthday wishes from one place.
            </p>

        </div>

        <div class="welcome-date">

            <div class="date-day">
                <?= date("d") ?>
            </div>

            <div class="date-month">
                <?= date("F") ?>
            </div>

            <div class="date-year">
                <?= date("Y") ?>
            </div>

        </div>

    </div>


    <!-- QUICK ACTIONS -->

    <div class="quick-actions">

        <a href="add_contact.php" class="quick-action">

            <div class="quick-icon">➕</div>

            <div class="quick-text">
                <strong>Add New Contact</strong>
                <small>Register a birthday</small>
            </div>

        </a>


        <a href="contacts.php" class="quick-action">

            <div class="quick-icon">👥</div>

            <div class="quick-text">
                <strong>Manage Contacts</strong>
                <small>View all contacts</small>
            </div>

        </a>


        <a href="today_birthdays.php" class="quick-action">

            <div class="quick-icon">🎂</div>

            <div class="quick-text">
                <strong>Birthday Wishes</strong>
                <small>Today's celebrations</small>
            </div>

        </a>


        <a href="message_logs.php" class="quick-action">

            <div class="quick-icon">📨</div>

            <div class="quick-text">
                <strong>Message History</strong>
                <small>View sent messages</small>
            </div>

        </a>

    </div>


    <!-- STATISTICS CARDS -->

    <div class="dashboard-cards">

        <div class="dark-card">

            <div class="stat-top">

                <span class="stat-title">Total Contacts</span>

                <span class="stat-icon icon-blue">👥</span>

            </div>

            <div class="stat-number">
                <?= number_format($total) ?>
            </div>

            <div class="stat-footer">
                Registered birthday contacts
            </div>

        </div>


        <div class="dark-card">

            <div class="stat-top">

                <span class="stat-title">Today's Birthdays</span>

                <span class="stat-icon icon-pink">🎂</span>

            </div>

            <div class="stat-number">
                <?= number_format($today) ?>
            </div>

            <div class="stat-footer">
                People celebrating today
            </div>

        </div>


        <div class="dark-card">

            <div class="stat-top">

                <span class="stat-title">Upcoming Birthdays</span>

                <span class="stat-icon icon-purple">📅</span>

            </div>

            <div class="stat-number">
                <?= number_format($upcoming) ?>
            </div>

            <div class="stat-footer">
                Birthdays in the next 7 days
            </div>

        </div>


        <div class="dark-card">

            <div class="stat-top">

                <span class="stat-title">Messages Sent</span>

                <span class="stat-icon icon-green">💬</span>

            </div>

            <div class="stat-number">
                <?= number_format($sent) ?>
            </div>

            <div class="stat-footer">
                Messages marked as sent this year
            </div>

        </div>

    </div>


    <!-- MONTHLY BIRTHDAY CALENDAR -->

    <div class="dashboard-panel">

        <div class="panel-heading">

            <div>
                <h2>📅 Monthly Birthday Calendar</h2>

                <p>
                    <?= htmlspecialchars($monthNames[$currentMonth]) ?>
                    <?= $currentYear ?>
                </p>
            </div>

            <span class="date-badge">
                <?= count($monthBirthdays) ?> Birthdays
            </span>

        </div>


        <div class="calendar-grid">

            <?php foreach ($weekDays as $weekDay): ?>

                <div class="calendar-weekday">
                    <?= htmlspecialchars($weekDay) ?>
                </div>

            <?php endforeach; ?>


            <!-- EMPTY SPACES BEFORE FIRST DAY -->

            <?php for ($i = 1; $i < $firstDay; $i++): ?>

                <div class="calendar-day empty"></div>

            <?php endfor; ?>


            <!-- CALENDAR DAYS -->

            <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>

                <?php
                    $hasBirthday = isset($birthdayDays[$day]);
                    $isToday = ($day === $currentDay);
                ?>

                <div class="calendar-day
                    <?= $hasBirthday ? 'has-birthday' : '' ?>
                    <?= $isToday ? 'today' : '' ?>">

                    <div class="day-number">
                        <?= $day ?>
                    </div>

                    <?php if ($hasBirthday): ?>

                        <span class="birthday-count">
                            🎂 <?= count($birthdayDays[$day]) ?>
                            Birthday<?= count($birthdayDays[$day]) > 1 ? 's' : '' ?>
                        </span>

                    <?php endif; ?>

                </div>

            <?php endfor; ?>

        </div>


        <!-- CALENDAR LEGEND -->

        <div class="calendar-legend">

            <div class="legend-item">
                <span class="legend-dot"></span>
                Birthday
            </div>

            <div class="legend-item">
                <span class="legend-dot today-dot"></span>
                Today
            </div>

        </div>


        <!-- BIRTHDAYS THIS MONTH -->

        <?php if ($monthBirthdays): ?>

            <h3 class="table-section-title">
                🎂 Birthdays This Month
            </h3>

            <div class="table-responsive">

                <table class="birthday-table">

                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Name</th>
                            <th>Mobile</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($monthBirthdays as $person): ?>

                            <tr>

                                <td>
                                    <?= date("d M", strtotime($person["birth_date"])) ?>
                                </td>

                                <td class="person-name">
                                    <?= htmlspecialchars(
                                        $person["full_name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td class="mobile-number">
                                    <?= htmlspecialchars(
                                        $person["mobile"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p style="color:#94a3b8;font-size:12px;">
                මෙම මාසයේ උපන්දිනයන් නැත.
            </p>

        <?php endif; ?>

    </div>


    <!-- MONTHLY BIRTHDAY STATISTICS CHART -->

    <div class="dashboard-panel">

        <div class="panel-heading">

            <div>
                <h2>📊 Monthly Birthday Statistics</h2>
                <p>Birthday distribution by month</p>
            </div>

            <span class="date-badge">
                All Contacts
            </span>

        </div>


        <div class="chart-area">

            <?php foreach ($monthNames as $monthNumber => $monthName): ?>

                <?php

                    $count = $monthlyCounts[$monthNumber];

                    $height = $count > 0
                        ? max(5, ($count / $maxCount) * 100)
                        : 2;

                ?>

                <div class="chart-column">

                    <div class="chart-value">
                        <?= $count ?>
                    </div>

                    <div class="chart-bar-space">

                        <div
                            class="chart-bar"
                            style="height:<?= $height ?>%;"
                            title="<?= htmlspecialchars($monthName) ?>: <?= $count ?> birthdays">
                        </div>

                    </div>

                    <div class="chart-month">
                        <?= substr($monthName, 0, 3) ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>


    <!-- TODAY'S BIRTHDAY LIST -->

    <div class="dashboard-panel">

        <div class="panel-heading">

            <div>
                <h2>🎂 Today's Birthday List</h2>
                <p>People celebrating their birthday today</p>
            </div>

            <span class="date-badge">
                <?= date("d M Y") ?>
            </span>

        </div>


        <?php if (!$todayList): ?>

            <div class="empty-birthday">

                <div class="cake">🎂</div>

                <h3>අද උපන්දිනය ඇති අය නැත.</h3>

                <p>There are no birthdays today.</p>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="birthday-table">

                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Mobile</th>
                            <th>Birthday</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($todayList as $person): ?>

                            <tr>

                                <td class="person-name">
                                    <?= htmlspecialchars(
                                        $person["full_name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td class="mobile-number">
                                    <?= htmlspecialchars(
                                        $person["mobile"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <span class="date-badge">
                                        <?= date(
                                            "d-m-Y",
                                            strtotime($person["birth_date"])
                                        ) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


            <a class="dark-btn" href="today_birthdays.php">
                🎁 View Birthday Wishes →
            </a>

        <?php endif; ?>

    </div>

</div>


<?php require_once __DIR__ . "/footer.php"; ?>
