
<?php
$page_title = $page_title ?? "Birthday Wishes Bot";
?>
<!DOCTYPE html>
<html lang="si">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title><?= htmlspecialchars($page_title) ?></title>

<link rel="stylesheet" href="style.css">

<style>

/* FONT FIX - SINHALA + ENGLISH */

@import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Sinhala:wght@400;500;600;700&display=swap');

html, body {
    font-family: "Noto Sans Sinhala", "Iskoola Pota",
                 "Nirmala UI", Arial, sans-serif !important;
    -webkit-font-smoothing: antialiased;
}

h1, h2, h3, h4, p, span, a, button,
label, th, td, input, select, textarea {
    font-family: "Noto Sans Sinhala", "Iskoola Pota",
                 "Nirmala UI", Arial, sans-serif !important;
    line-height: 1.6;
}

.menu-box {
    font-size: 13px !important;
    font-weight: 600;
    line-height: 1.7 !important;
}

.content {
    overflow-wrap: anywhere;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #0b1120 !important;
    color: #e5e7eb;
    font-family: Arial, sans-serif;
}

/* TOP HEADER */
.topbar {
    background: #111c30;
    border-bottom: 1px solid #263650;
    padding: 14px 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.topbar h2 {
    color: #ffffff;
    font-size: 21px;
    margin: 0;
}

.topbar span {
    color: #aab7cc;
    font-size: 13px;
}

/* MAIN LAYOUT */
.layout {
    display: block;
    width: 100%;
    max-width: 1450px;
    margin: auto;
    padding: 15px;
}

/* MENU BOXES */
.sidebar {
    width: 100%;
    margin-bottom: 18px;
}

.menu-boxes {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
}

.menu-box {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 48px;
    padding: 10px 7px;
    background: #172238;
    border: 1px solid #30415d;
    border-radius: 10px;
    color: #dbeafe !important;
    text-decoration: none !important;
    font-size: 12px;
    font-weight: 600;
    text-align: center;
    transition: .2s;
}

.menu-box:hover {
    background: #293b5b;
    border-color: #818cf8;
    color: #ffffff !important;
    transform: translateY(-2px);
}

.menu-box.logout {
    background: #3b1d2a;
    border-color: #713044;
    color: #fda4af !important;
}

.menu-box.logout:hover {
    background: #7f1d35;
    color: #ffffff !important;
}

/* PAGE CONTENT */
.content {
    width: 100%;
    min-width: 0;
    background: transparent;
    color: #e5e7eb;
}

.content > h2 {
    color: #ffffff;
    font-size: 20px;
}

.content hr {
    border: 0;
    border-top: 1px solid #263650;
}

/* TABLET */
@media(max-width: 850px) {
    .menu-boxes {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

/* MOBILE */
@media(max-width: 550px) {
    .topbar {
        padding: 12px;
    }

    .topbar h2 {
        font-size: 17px;
    }

    .topbar span {
        font-size: 11px;
    }

    .layout {
        padding: 9px;
    }

    .menu-boxes {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
    }

    .menu-box {
        min-height: 42px;
        padding: 9px 4px;
        font-size: 11px;
    }
}
</style>
</head>

<body>

<header class="topbar">

    <h2>🎂 Birthday Wishes Bot</h2>

    <span>
        Welcome,
        <?= htmlspecialchars($_SESSION["admin_username"] ?? "Admin") ?>
    </span>

</header>

<div class="layout">

    <aside class="sidebar">

        <div class="menu-boxes">

            <a class="menu-box" href="dashboard.php">
                🏠 Dashboard
            </a>

            <a class="menu-box" href="add_contact.php">
                ➕ Add Birthday
            </a>

            <a class="menu-box" href="contacts.php">
                👥 All Contacts
            </a>

            <a class="menu-box" href="today_birthdays.php">
                🎂 Today's Birthdays
            </a>

            <a class="menu-box" href="message_logs.php">
                📩 Message Reports
            </a>

            <a class="menu-box logout" href="logout.php">
                🚪 Logout
            </a>

        </div>

    </aside>

    <main class="content">

        <h2><?= htmlspecialchars($page_title) ?></h2>

        <hr>
